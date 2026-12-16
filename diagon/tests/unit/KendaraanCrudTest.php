<?php

use App\Libraries\Bengkel;
use App\Libraries\Gagal;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class KendaraanCrudTest extends CIUnitTestCase
{
    protected $db;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('sqlite3')) {
            $this->markTestSkipped('The SQLite3 extension is required for the in-memory model tests.');
        }
        $this->db = Database::connect([
            'DSN' => '',
            'hostname' => '',
            'username' => '',
            'password' => '',
            'database' => ':memory:',
            'DBDriver' => 'SQLite3',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug' => true,
            'charset' => 'utf8',
            'DBCollat' => '',
            'swapPre' => '',
            'encrypt' => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => [],
            'port' => 3306,
            'foreignKeys' => false,
        ], false);
        $this->db->initialize();
        $this->createSchema();
    }

    protected function tearDown(): void
    {
        $this->db->close();
        parent::tearDown();
    }

    public function testCustomerVehicleOwnershipAndDuplicateRulesRemainEnforced(): void
    {
        $bengkel = new Bengkel($this->db, ['id' => 7, 'role' => 'pelanggan']);
        $bengkel->simpanKendaraan(['plat' => 'b 1234 ab', 'merek' => 'Toyota', 'user_id' => 99]);
        $vehicle = $this->db->query('SELECT * FROM kendaraan')->getRowArray();
        $this->assertSame(7, (int) $vehicle['user_id']);
        $this->assertSame('B 1234 AB', $vehicle['plat_nomor']);

        $this->expectException(Gagal::class);
        $bengkel->simpanKendaraan(['plat' => 'B 1234 AB', 'merek' => 'Toyota']);
    }

    public function testCustomerCannotEditOrDeleteAnotherCustomersVehicle(): void
    {
        $this->db->table('kendaraan')->insert([
            'user_id' => 8,
            'plat_nomor' => 'D 1234 CD',
            'merek_model' => 'Honda',
        ]);
        $bengkel = new Bengkel($this->db, ['id' => 7, 'role' => 'pelanggan']);

        try {
            $bengkel->simpanKendaraan(['id' => 1, 'plat' => 'D 1234 CD', 'merek' => 'Honda']);
            $this->fail('Expected another customer\'s vehicle to be rejected.');
        } catch (Gagal $e) {
            $this->assertSame('Kendaraan tidak ditemukan atau bukan milik Anda.', $e->getMessage());
        }

        try {
            $bengkel->hapusKendaraan(1);
            $this->fail('Expected another customer\'s vehicle to be rejected.');
        } catch (Gagal $e) {
            $this->assertSame('Kendaraan tidak ditemukan atau bukan milik Anda.', $e->getMessage());
        }
        $this->assertSame(1, $this->db->table('kendaraan')->countAllResults());
    }

    public function testAdminCanCreateAndEditVehicleForCustomer(): void
    {
        $customerId = $this->createUser('Pelanggan', 'pelanggan.uji', 'pelanggan');
        $bengkel = new Bengkel($this->db, ['id' => 99, 'role' => 'admin']);
        $bengkel->simpanKendaraan([
            'plat' => 'B 1234 AB',
            'merek' => 'Toyota',
            'user_id' => (string) $customerId,
        ]);
        $this->assertSame($customerId, (int) $this->db->table('kendaraan')->get()->getRowArray()['user_id']);

        $bengkel->simpanKendaraan([
            'id' => 1,
            'plat' => 'D 1234 CD',
            'merek' => 'Honda',
            'user_id' => (string) $customerId,
        ]);
        $vehicle = $this->db->table('kendaraan')->get()->getRowArray();
        $this->assertSame('D 1234 CD', $vehicle['plat_nomor']);
        $this->assertSame('Honda', $vehicle['merek_model']);
    }

    public function testAdminCanDeleteUnusedVehicleAndOwnerCannotWriteVehicleData(): void
    {
        $this->db->table('kendaraan')->insert(['user_id' => 7, 'plat_nomor' => 'B 123 AB', 'merek_model' => 'Toyota']);
        (new Bengkel($this->db, ['id' => 1, 'role' => 'admin']))->hapusKendaraan(1);
        $this->assertSame(0, $this->db->table('kendaraan')->countAllResults());

        $this->expectExceptionMessage('Anda tidak berhak melakukan aksi ini.');
        (new Bengkel($this->db, ['id' => 9, 'role' => 'owner']))->simpanKendaraan([
            'plat' => 'B 123 AB',
            'merek' => 'Toyota',
        ]);
    }

    public function testVehicleWithServiceHistoryCannotBeDeleted(): void
    {
        $this->db->table('kendaraan')->insert(['user_id' => 7, 'plat_nomor' => 'B 123 AB', 'merek_model' => 'Toyota']);
        $this->db->table('servis')->insert(['kendaraan_id' => 1]);
        $bengkel = new Bengkel($this->db, ['id' => 1, 'role' => 'admin']);

        $this->expectExceptionMessage('Kendaraan sudah memiliki riwayat servis dan tidak dapat dihapus.');
        $bengkel->hapusKendaraan(1);
    }

    public function testSparepartDeletionSnapshotsReferencesBeforeRemovingForeignKeys(): void
    {
        $this->db->table('sparepart')->insert(['kode' => 'SP-1', 'nama' => 'Filter', 'harga_jual' => 100, 'stok_awal' => 2, 'stok' => 2]);
        $this->db->table('rekomendasi_servis')->insert(['sparepart_id' => 1]);
        $this->db->table('pemakaian_sparepart')->insert(['sparepart_id' => 1]);
        $this->db->table('stok_log')->insert(['sparepart_id' => 1]);
        $this->db->table('invoice_item')->insert(['sparepart_id' => 1]);

        (new Bengkel($this->db, ['id' => 1, 'role' => 'admin']))->hapusSparepart(1);

        $this->assertSame('Filter', $this->db->table('rekomendasi_servis')->get()->getRowArray()['sparepart_nama_snapshot']);
        $this->assertSame('SP-1', $this->db->table('pemakaian_sparepart')->get()->getRowArray()['sparepart_kode_snapshot']);
        $this->assertNull($this->db->table('stok_log')->get()->getRowArray()['sparepart_id']);
        $this->assertNull($this->db->table('invoice_item')->get()->getRowArray()['sparepart_id']);
        $this->assertSame(0, $this->db->table('sparepart')->countAllResults());
    }

    public function testSparepartUpdateDoesNotChangeStockOrActivation(): void
    {
        $this->db->table('sparepart')->insert([
            'kode' => 'SP-3',
            'nama' => 'Part',
            'harga_jual' => 10,
            'stok_awal' => 9,
            'stok' => 5,
            'stok_minimum' => 1,
            'is_active' => 0,
        ]);

        (new Bengkel($this->db, ['id' => 1, 'role' => 'admin']))->simpanSparepart([
            'id' => 1,
            'kode' => 'SP-4',
            'nama' => 'Updated',
            'harga_jual' => 15,
            'stok_minimum' => 2,
        ]);

        $part = $this->db->table('sparepart')->get()->getRowArray();
        $this->assertSame('SP-4', $part['kode']);
        $this->assertSame(5, (int) $part['stok']);
        $this->assertSame(0, (int) $part['is_active']);
    }

    public function testSparepartDeletionSupportsUnreferencedAndInactiveItems(): void
    {
        $this->db->table('sparepart')->insert(['kode' => 'SP-1', 'nama' => 'Seed']);
        $this->db->table('sparepart')->insert(['kode' => 'SP-2', 'nama' => 'Inactive', 'is_active' => 0]);
        $bengkel = new Bengkel($this->db, ['id' => 1, 'role' => 'admin']);

        $bengkel->hapusSparepart(1);
        $bengkel->hapusSparepart(2);
        $this->assertSame(0, $this->db->table('sparepart')->countAllResults());
    }

    public function testSparepartUpdateRejectsMissingId(): void
    {
        $this->expectExceptionMessage('Sparepart tidak ditemukan.');
        (new Bengkel($this->db, ['id' => 1, 'role' => 'admin']))->simpanSparepart([
            'id' => 5,
            'kode' => 'SP-5',
            'nama' => 'Part',
            'harga_jual' => 10,
        ]);
    }

    public function testInactiveSparepartCannotReceiveStock(): void
    {
        $this->db->table('sparepart')->insert(['kode' => 'SP-1', 'nama' => 'Part', 'is_active' => 0]);

        $this->expectExceptionMessage('Sparepart tidak ditemukan atau sudah dinonaktifkan.');
        (new Bengkel($this->db, ['id' => 1, 'role' => 'admin']))->stokMasuk(1, 5);
    }

    public function testServiceDeletionSnapshotsNameAndMasterStatusCanToggle(): void
    {
        $this->db->table('jasa')->insert(['nama' => 'Tune up', 'harga' => 100]);
        $this->db->table('rekomendasi_servis')->insert(['jasa_id' => 1]);
        $bengkel = new Bengkel($this->db, ['id' => 1, 'role' => 'admin']);

        $bengkel->hapusJasa(1);
        $this->assertSame('Tune up', $this->db->table('rekomendasi_servis')->get()->getRowArray()['jasa_nama_snapshot']);

        $this->db->table('jasa')->insert(['nama' => 'Tune up 2', 'harga' => 100, 'is_active' => 0]);
        $bengkel->ubahStatusJasa(2, true);
        $this->assertSame(1, (int) $this->db->table('jasa')->where('id', 2)->get()->getRowArray()['is_active']);
    }

    public function testServiceMasterUpdateAndDeletionPreserveValidationAndActivation(): void
    {
        $bengkel = new Bengkel($this->db, ['id' => 1, 'role' => 'admin']);
        try {
            $bengkel->simpanJasa(['id' => 4, 'nama' => 'Tune up', 'harga' => 10]);
            $this->fail('Expected missing service catalog item to be rejected.');
        } catch (Gagal $e) {
            $this->assertSame('Jasa tidak ditemukan.', $e->getMessage());
        }

        $this->db->table('jasa')->insert(['nama' => 'Part used', 'harga' => 10, 'is_active' => 0]);
        $bengkel->simpanJasa(['id' => 1, 'nama' => 'Updated', 'harga' => 20]);
        $this->assertSame(0, (int) $this->db->table('jasa')->where('id', 1)->get()->getRowArray()['is_active']);

        $this->db->table('jasa')->insert(['nama' => 'Unused', 'harga' => 10]);
        $bengkel->hapusJasa(2);
        $this->assertSame(1, $this->db->table('jasa')->countAllResults());
    }

    public function testOwnerCannotToggleOrDeleteMasterData(): void
    {
        $bengkel = new Bengkel($this->db, ['id' => 9, 'role' => 'owner']);
        $actions = [
            fn () => $bengkel->ubahStatusSparepart(1, false),
            fn () => $bengkel->ubahStatusJasa(1, false),
            fn () => $bengkel->ubahStatusPengguna(1, false),
            fn () => $bengkel->hapusSparepart(1),
            fn () => $bengkel->hapusJasa(1),
            fn () => $bengkel->hapusPengguna(1),
        ];

        foreach ($actions as $action) {
            try {
                $action();
                $this->fail('Expected owner write access to be rejected.');
            } catch (Gagal $e) {
                $this->assertSame('Anda tidak berhak melakukan aksi ini.', $e->getMessage());
            }
        }
    }

    public function testUsedBankAccountIsDeactivatedInsteadOfDeleted(): void
    {
        $this->db->table('rekening_bank')->insert([
            'nama_bank' => 'Bank Uji',
            'nomor_rekening' => '12345678',
            'nama_pemilik' => 'Pemilik',
        ]);
        $this->db->table('pembayaran')->insert(['rekening_bank_id' => 1]);

        (new Bengkel($this->db, ['id' => 1, 'role' => 'admin']))->hapusRekeningBank(1);

        $this->assertSame(0, (int) $this->db->table('rekening_bank')->get()->getRowArray()['is_active']);
    }

    public function testUserDeletionKeepsHistoricalNameSnapshotsAndProtectsCurrentAdmin(): void
    {
        $this->db->table('users')->insert([
            'nama' => 'Pelanggan',
            'username' => 'pelanggan',
            'email' => 'p@example.test',
            'password' => 'hash',
            'role' => 'pelanggan',
        ]);
        $this->db->table('servis')->insert(['pelanggan_id' => 1]);
        $bengkel = new Bengkel($this->db, ['id' => 99, 'role' => 'admin']);
        $bengkel->hapusPengguna(1);
        $this->assertSame('Pelanggan', $this->db->table('servis')->get()->getRowArray()['pelanggan_nama_snapshot']);
        $this->assertSame(0, $this->db->table('users')->countAllResults());

        $this->db->table('users')->insert([
            'nama' => 'Admin',
            'username' => 'admin',
            'email' => 'a@example.test',
            'password' => 'hash',
            'role' => 'admin',
        ]);
        $self = new Bengkel($this->db, ['id' => 2, 'role' => 'admin']);
        $this->expectExceptionMessage('Anda tidak bisa menghapus akun sendiri.');
        $self->hapusPengguna(2);
    }

    public function testLastActiveAdminCannotBeDeleted(): void
    {
        $this->db->table('users')->insert([
            'nama' => 'Admin Target',
            'username' => 'admin.target',
            'email' => 'admin-target@example.test',
            'password' => 'hash',
            'role' => 'admin',
        ]);

        $this->expectExceptionMessage('Akun admin aktif terakhir tidak dapat dihapus.');
        (new Bengkel($this->db, ['id' => 99, 'role' => 'admin']))->hapusPengguna(1);
    }

    public function testInactiveDefaultUserCanBeDeleted(): void
    {
        $this->createUser('Owner default', 'owner.default', 'owner', 0);

        (new Bengkel($this->db, ['id' => 99, 'role' => 'admin']))->hapusPengguna(1);

        $this->assertSame(0, $this->db->table('users')->countAllResults());
    }

    public function testBookingUsesSelectedVehicleAndKeepsNormalPriority(): void
    {
        $this->db->table('users')->insert([
            'nama' => 'Mekanik',
            'username' => 'mekanik',
            'email' => 'm@example.test',
            'password' => 'hash',
            'role' => 'mekanik',
        ]);
        $this->db->table('kendaraan')->insert(['user_id' => 7, 'plat_nomor' => 'B 123 AB', 'merek_model' => 'Toyota']);
        $this->db->table('slot_jam')->insert(['id' => 1, 'jam' => '08:00:00', 'is_active' => 1]);
        $date = date('Y-m-d', strtotime('next Saturday'));

        $id = (new Bengkel($this->db, ['id' => 7, 'role' => 'pelanggan']))->booking([
            'kendaraan_id' => 1,
            'tgl' => $date,
            'slot_id' => 1,
            'keluhan' => 'Mesin bergetar',
            'prioritas' => 'Urgent',
        ]);

        $service = $this->db->table('servis')->where('id', $id)->get()->getRowArray();
        $this->assertSame(7, (int) $service['pelanggan_id']);
        $this->assertSame(1, (int) $service['kendaraan_id']);
        $this->assertSame('Normal', $service['prioritas']);
        $this->assertSame('Waiting', $service['status']);
    }

    public function testBookingAllowsSunday(): void
    {
        $this->createUser('Mekanik', 'mekanik.uji', 'mekanik');
        $this->db->table('kendaraan')->insert(['user_id' => 7, 'plat_nomor' => 'B 123 AB', 'merek_model' => 'Toyota']);
        $this->db->table('slot_jam')->insert(['id' => 1, 'jam' => '08:00:00', 'is_active' => 1]);
        $date = date('Y-m-d', strtotime('next Sunday'));

        $id = (new Bengkel($this->db, ['id' => 7, 'role' => 'pelanggan']))->booking([
            'kendaraan_id' => 1,
            'tgl' => $date,
            'slot_id' => 1,
            'keluhan' => 'Periksa rem',
        ]);

        $this->assertSame($date, $this->db->table('servis')->where('id', $id)->get()->getRowArray()['tgl_booking']);
    }

    private function createUser(string $name, string $username, string $role, int $active = 1): int
    {
        $this->db->table('users')->insert([
            'nama' => $name,
            'username' => $username,
            'email' => $username . '@example.test',
            'password' => 'hash',
            'role' => $role,
            'is_active' => $active,
        ]);

        return (int) $this->db->insertID();
    }

    private function createSchema(): void
    {
        $this->db->query("CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, username TEXT, email TEXT,
            no_hp TEXT, password TEXT, role TEXT, is_active INTEGER DEFAULT 1
        )");
        $this->db->query("CREATE TABLE kendaraan (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, pemilik_nama_snapshot TEXT,
            plat_nomor TEXT, merek_model TEXT
        )");
        $this->db->query("CREATE TABLE servis (
            id INTEGER PRIMARY KEY AUTOINCREMENT, no_wo TEXT, pelanggan_id INTEGER,
            pelanggan_nama_snapshot TEXT, nama_walkin TEXT, no_hp_walkin TEXT,
            kendaraan_id INTEGER, mekanik_id INTEGER, mekanik_nama_snapshot TEXT,
            jenis_kedatangan TEXT, prioritas TEXT DEFAULT 'Normal', keluhan TEXT,
            tgl_booking TEXT, slot_id INTEGER, status TEXT DEFAULT 'Waiting',
            alasan_penolakan TEXT, diagnosis TEXT, estimasi_final INTEGER DEFAULT 0,
            catatan_revisi TEXT
        )");
        $this->db->query('CREATE TABLE sparepart (
            id INTEGER PRIMARY KEY AUTOINCREMENT, kode TEXT, nama TEXT, harga_jual NUMERIC,
            stok_awal INTEGER DEFAULT 0, stok INTEGER DEFAULT 0, stok_minimum INTEGER DEFAULT 0,
            is_active INTEGER DEFAULT 1
        )');
        $this->db->query('CREATE TABLE jasa (
            id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, harga NUMERIC, is_active INTEGER DEFAULT 1
        )');
        $this->db->query('CREATE TABLE rekomendasi_servis (
            id INTEGER PRIMARY KEY AUTOINCREMENT, servis_id INTEGER, temuan TEXT, tindakan TEXT,
            urgensi TEXT, sparepart_id INTEGER, sparepart_kode_snapshot TEXT, sparepart_nama_snapshot TEXT,
            jumlah INTEGER, jasa_id INTEGER, jasa_nama_snapshot TEXT, harga_jasa NUMERIC,
            harga_sparepart NUMERIC, is_tambahan INTEGER, dikirim_at TEXT, keputusan TEXT,
            penjelasan_admin TEXT, diputuskan_at TEXT, diputuskan_oleh INTEGER, diputuskan_oleh_nama_snapshot TEXT,
            sudah_dikerjakan INTEGER DEFAULT 0
        )');
        $this->db->query('CREATE TABLE pemakaian_sparepart (
            id INTEGER PRIMARY KEY AUTOINCREMENT, servis_id INTEGER, rekomendasi_id INTEGER,
            sparepart_id INTEGER, sparepart_kode_snapshot TEXT, sparepart_nama_snapshot TEXT,
            jumlah INTEGER, harga_satuan NUMERIC, dicatat_oleh INTEGER, dicatat_oleh_nama_snapshot TEXT
        )');
        $this->db->query('CREATE TABLE stok_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT, sparepart_id INTEGER, sparepart_kode_snapshot TEXT,
            sparepart_nama_snapshot TEXT, jenis TEXT, jumlah INTEGER, servis_id INTEGER, user_id INTEGER,
            pelaku_nama_snapshot TEXT
        )');
        $this->db->query('CREATE TABLE invoice_item (
            id INTEGER PRIMARY KEY AUTOINCREMENT, invoice_id INTEGER, tipe TEXT, deskripsi TEXT,
            sparepart_id INTEGER, jumlah INTEGER, harga_satuan NUMERIC
        )');
        $this->db->query('CREATE TABLE invoice (
            id INTEGER PRIMARY KEY AUTOINCREMENT, dibuat_oleh INTEGER, dibuat_oleh_nama_snapshot TEXT
        )');
        $this->db->query('CREATE TABLE rekening_bank (
            id INTEGER PRIMARY KEY AUTOINCREMENT, nama_bank TEXT, nomor_rekening TEXT,
            nama_pemilik TEXT, is_active INTEGER DEFAULT 1
        )');
        $this->db->query('CREATE TABLE pembayaran (
            id INTEGER PRIMARY KEY AUTOINCREMENT, invoice_id INTEGER, rekening_bank_id INTEGER,
            nominal NUMERIC, status_verifikasi TEXT, dibatalkan_at TEXT,
            dikonfirmasi_oleh INTEGER, dikonfirmasi_oleh_nama_snapshot TEXT,
            diverifikasi_oleh INTEGER, diverifikasi_oleh_nama_snapshot TEXT,
            dibatalkan_oleh INTEGER, dibatalkan_oleh_nama_snapshot TEXT
        )');
        $this->db->query('CREATE TABLE penomoran (
            jenis TEXT NOT NULL, tahun INTEGER NOT NULL, terakhir INTEGER NOT NULL,
            PRIMARY KEY (jenis, tahun)
        )');
        $this->db->query('CREATE TABLE slot_jam (id INTEGER PRIMARY KEY, jam TEXT, is_active INTEGER)');
        $this->db->query('CREATE TABLE riwayat_status (
            id INTEGER PRIMARY KEY AUTOINCREMENT, servis_id INTEGER, status TEXT, user_id INTEGER,
            user_nama_snapshot TEXT
        )');
        $this->db->query('CREATE TABLE notifikasi (
            id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, user_nama_snapshot TEXT,
            servis_id INTEGER, judul TEXT, pesan TEXT
        )');
        $this->db->query('CREATE TABLE qc_servis (
            id INTEGER PRIMARY KEY AUTOINCREMENT, servis_id INTEGER, pemeriksa_id INTEGER,
            pemeriksa_nama_snapshot TEXT, jenis TEXT, checklist TEXT, hasil TEXT, catatan TEXT
        )');
    }
}
