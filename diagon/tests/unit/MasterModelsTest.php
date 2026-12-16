<?php

use App\Models\JasaModel;
use App\Models\KonfigurasiPembayaranModel;
use App\Models\KendaraanModel;
use App\Models\RekeningBankModel;
use App\Models\SparepartModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class MasterModelsTest extends CIUnitTestCase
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
        $this->db->query('CREATE TABLE kendaraan (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NULL,
            pemilik_nama_snapshot VARCHAR(100),
            plat_nomor VARCHAR(15),
            merek_model VARCHAR(100)
        )');
        $this->db->query('CREATE TABLE sparepart (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kode VARCHAR(30),
            nama VARCHAR(100),
            harga_jual DECIMAL(12,2),
            stok_awal INTEGER,
            stok INTEGER,
            stok_minimum INTEGER,
            is_active INTEGER DEFAULT 1
        )');
        $this->db->query('CREATE TABLE jasa (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama VARCHAR(100),
            harga DECIMAL(12,2),
            is_active INTEGER DEFAULT 1
        )');
        $this->db->query('CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama VARCHAR(100),
            username VARCHAR(50),
            email VARCHAR(100),
            no_hp VARCHAR(20),
            password VARCHAR(255),
            role VARCHAR(20),
            is_active INTEGER DEFAULT 1
        )');
        $this->db->query('CREATE TABLE konfigurasi_pembayaran (
            id INTEGER PRIMARY KEY,
            qris_file VARCHAR(255),
            nama_bank VARCHAR(80),
            nomor_rekening VARCHAR(80),
            nama_pemilik VARCHAR(120)
        )');
        $this->db->query('INSERT INTO konfigurasi_pembayaran (id) VALUES (1)');
        $this->db->query('CREATE TABLE rekening_bank (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama_bank VARCHAR(80),
            nomor_rekening VARCHAR(80),
            nama_pemilik VARCHAR(120),
            is_active INTEGER DEFAULT 1
        )');
        $this->db->query('CREATE TABLE pembayaran (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            rekening_bank_id INTEGER NULL
        )');
    }

    protected function tearDown(): void
    {
        $this->db->close();
        parent::tearDown();
    }

    public function testVehicleModelPersistsAndFindsOwnedVehicles(): void
    {
        $vehicles = new KendaraanModel($this->db);
        $this->assertTrue($vehicles->saveVehicle(null, 4, 'AB 123 CD', 'Motor Uji'));
        $this->assertSame(4, $vehicles->findOwner(1)['user_id']);
        $this->assertFalse($vehicles->plateExistsExcept('AB 123 CD', 1));
        $this->assertTrue($vehicles->plateExistsExcept('AB 123 CD', 2));
        $this->assertNotNull($vehicles->findForOwner(1, 4));
        $this->assertNull($vehicles->findForOwner(1, 5));

        $this->assertTrue($vehicles->saveVehicle(1, 5, 'AB 123 CD', 'Motor Baru'));
        $this->assertSame('Motor Baru', $vehicles->find(1)['merek_model']);
    }

    public function testSparepartAndServiceModelsSaveAndCheckMasterData(): void
    {
        $spareparts = new SparepartModel($this->db);
        $services = new JasaModel($this->db);
        $this->assertTrue($spareparts->saveMaster(null, 'SP-01', 'Oli Uji', 25000, 2, 8));
        $this->assertTrue($spareparts->exists(1));
        $this->assertFalse($spareparts->codeExistsExcept('SP-01', 1));
        $this->assertTrue($spareparts->codeExistsExcept('SP-01', 2));
        $this->assertTrue($spareparts->saveMaster(1, 'SP-02', 'Oli Baru', 27000, 3));
        $this->assertSame(8, (int) $spareparts->find(1)['stok']);

        $this->assertTrue($services->saveMaster(null, 'Jasa Uji', 40000));
        $this->assertTrue($services->exists(1));
        $this->assertFalse($services->nameExistsExcept('Jasa Uji', 1));
        $this->assertTrue($services->nameExistsExcept('Jasa Uji', 2));
    }

    public function testUserModelChecksDuplicateIdentityExcludingCurrentAccount(): void
    {
        $users = new UserModel($this->db);
        $users->createAccount([
            'nama' => 'Admin Uji',
            'username' => 'admin.uji',
            'email' => 'admin@example.test',
            'no_hp' => '08123456789',
            'password' => 'hash',
            'role' => 'admin',
        ]);
        $users->createAccount([
            'nama' => 'Admin Kedua',
            'username' => 'admin.dua',
            'email' => 'admin2@example.test',
            'no_hp' => '08123456780',
            'password' => 'hash',
            'role' => 'admin',
        ]);

        $this->assertFalse($users->identityExistsExcept('admin.uji', 'admin@example.test', 1));
        $this->assertTrue($users->identityExistsExcept('admin.uji', 'another@example.test', 2));
        $this->assertSame(1, $users->countActiveAdminsExcept(1));
        $this->assertSame(['id' => 1, 'is_active' => 1, 'role' => 'admin'], $users->findStatus(1));
    }

    public function testPaymentConfigurationAndBankModelsPreserveAccountHistory(): void
    {
        $configuration = new KonfigurasiPembayaranModel($this->db);
        $this->assertTrue($configuration->updateQris('qris_file.jpg'));
        $this->assertSame('qris_file.jpg', $configuration->getConfiguration()['qris_file']);

        $accounts = new RekeningBankModel($this->db);
        $this->assertTrue($accounts->saveAccount(null, [
            'nama_bank' => 'Bank Uji',
            'nomor_rekening' => '1234567890',
            'nama_pemilik' => 'Pemilik Uji',
            'is_active' => 1,
        ], false));
        $this->assertTrue($accounts->saveAccount(null, [
            'nama_bank' => 'Bank Nonaktif',
            'nomor_rekening' => '0987654321',
            'nama_pemilik' => 'Pemilik Lain',
            'is_active' => 0,
        ], false));
        $this->assertCount(1, $accounts->activeAccounts());
        $this->assertCount(2, $accounts->allAccounts());
        $this->assertTrue($accounts->duplicateExists('Bank Uji', '1234567890', 2));
        $this->assertFalse($accounts->duplicateExists('Bank Uji', '1234567890', 1));

        $this->db->query('INSERT INTO pembayaran (rekening_bank_id) VALUES (1)');
        $this->assertTrue($accounts->hasPaymentHistory(1));
        $this->assertTrue($accounts->saveAccount(1, [
            'nama_bank' => 'Bank Diubah',
            'nomor_rekening' => '1234567890',
            'nama_pemilik' => 'Pemilik Uji',
            'is_active' => 0,
        ], true));
        $this->assertSame('Bank Uji', $accounts->findAccount(1)['nama_bank']);
        $this->assertSame(0, (int) $accounts->findAccount(1)['is_active']);
        $this->assertTrue($accounts->removeOrDeactivate(1, true));
        $this->assertNotNull($accounts->findAccount(1));
        $this->assertTrue($accounts->removeOrDeactivate(2, false));
        $this->assertNull($accounts->findAccount(2));
    }
}
