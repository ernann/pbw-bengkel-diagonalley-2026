<?php

namespace App\Libraries;

use App\Models\UserModel;
use App\Models\JasaModel;
use App\Models\KonfigurasiPembayaranModel;
use App\Models\KendaraanModel;
use App\Models\PenomoranModel;
use App\Models\RiwayatStatusModel;
use App\Models\RekeningBankModel;
use App\Models\ServisModel;
use App\Models\SparepartModel;
use App\Models\SlotJamModel;

/**
 * Seluruh aturan alur servis. Controller hanya meneruskan input ke sini.
 * Setiap aksi dijalankan di dalam transaksi oleh controller.
 */
class Bengkel
{
    public function __construct(private $db, private array $user = [])
    {
    }

    /* ---------- bantuan ---------- */
    private function wajib(bool $syarat, string $pesan): void
    {
        if (! $syarat) {
            throw new Gagal($pesan);
        }
    }

    private function peran(string ...$peran): void
    {
        $this->wajib(in_array($this->user['role'] ?? '', $peran, true), 'Anda tidak berhak melakukan aksi ini.');
    }

    private function uid(): int
    {
        return (int) $this->user['id'];
    }

    public static function plat(string $p): string
    {
        $r = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $p));

        return preg_match('/^([A-Z]{1,2})(\d{1,4})([A-Z]{0,3})$/', $r, $m) ? trim("$m[1] $m[2] $m[3]") : $r;
    }

    private function log(int $sid, string $teks): void
    {
        (new RiwayatStatusModel($this->db))->addEntry($sid, mb_substr($teks, 0, 250), $this->uid());
    }

    private function status(int $sid, string $st): void
    {
        (new ServisModel($this->db))->update($sid, ['status' => $st]);
        $this->log($sid, $st);
    }

    private function notif($uid, ?int $sid, string $judul, string $pesan): void
    {
        if ($uid) {
            (new \App\Models\NotificationModel($this->db))->createNotification((int) $uid, $sid, $judul, $pesan);
        }
    }

    private function notifAdmin(int $sid, string $judul, string $pesan): void
    {
        foreach ((new UserModel($this->db))->activeAdminIds() as $a) {
            $this->notif($a['id'], $sid, $judul, $pesan);
        }
    }

    /** Ambil servis, kunci barisnya, dan pastikan status serta hak akses benar. */
    private function servis(int $id, array $status = []): array
    {
        $s = (new ServisModel($this->db))->findForUpdate($id);
        $this->wajib($s !== null && $this->bolehLihat($s), 'Servis tidak ditemukan.');
        $this->wajib(! $status || in_array($s['status'], $status, true), 'Aksi tidak berlaku untuk status "' . $s['status'] . '".');

        return $s;
    }

    public function bolehLihat(array $s): bool
    {
        return match ($this->user['role'] ?? '') {
            'admin', 'owner' => true,
            'mekanik'        => (int) $s['mekanik_id'] === $this->uid(),
            'pelanggan'      => (int) $s['pelanggan_id'] === $this->uid(),
            default          => false,
        };
    }

    private function nomor(string $jenis, string $awalan): string
    {
        $th = (int) date('Y');
        // LAST_INSERT_ID(1) menjaga nomor pertama tiap tahun tetap benar.
        $n = (new PenomoranModel($this->db))->nextNumber($jenis, $th);

        return sprintf('%s-%d-%06d', $awalan, $th, $n);
    }

    /* ---------- akun ---------- */
    public function daftar(array $d, string $role = 'pelanggan'): void
    {
        $nama = trim($d['nama'] ?? '');
        $user = strtolower(trim($d['username'] ?? ''));
        $email = strtolower(trim($d['email'] ?? ''));
        $hp = preg_replace('/[\s-]/', '', $d['no_hp'] ?? '');
        $pw = (string) ($d['password'] ?? '');
        $this->wajib($nama !== '' && mb_strlen($nama) <= 100, 'Nama wajib diisi (maksimal 100 karakter).');
        $this->wajib((bool) preg_match('/^[a-z0-9_.]{3,50}$/', $user), 'Username 3-50 karakter: huruf, angka, titik, atau garis bawah.');
        $this->wajib((bool) filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 100, 'Email tidak valid.');
        $this->wajib((bool) preg_match('/^\+?\d{9,15}$/', $hp), 'Nomor HP harus 9-15 angka.');
        $this->wajib(strlen($pw) >= 8, 'Password minimal 8 karakter.');
        $users = new UserModel($this->db);
        $this->wajib(! $users->usernameOrEmailExists($user, $email), 'Username atau email sudah dipakai.');
        if (! $users->createAccount([
            'nama' => $nama,
            'username' => $user,
            'email' => $email,
            'no_hp' => $hp,
            'password' => password_hash($pw, PASSWORD_DEFAULT),
            'role' => $role,
        ])) {
            throw new \RuntimeException('Akun tidak dapat disimpan.');
        }
    }

    /* ---------- kendaraan & booking ---------- */
    private function kendaraanBaru(?int $pemilik, string $plat, string $merek): array
    {
        $plat = self::plat($plat);
        $merek = trim($merek);
        $this->wajib($plat !== '' && strlen($plat) <= 15 && $merek !== '' && mb_strlen($merek) <= 100, 'Isi plat nomor dan merek kendaraan dengan benar.');
        $kendaraanModel = new KendaraanModel($this->db);
        $k = $kendaraanModel->findByPlate($plat);
        if (! $k) {
            $kendaraanModel->saveVehicle(null, $pemilik, $plat, $merek);

            return $kendaraanModel->findByPlate($plat);
        }
        if ($pemilik && ! $k['user_id']) {
            $kendaraanModel->update($k['id'], ['user_id' => $pemilik]);
            $k['user_id'] = $pemilik;
        }
        $this->wajib(! $pemilik || (int) $k['user_id'] === $pemilik, 'Plat nomor sudah terdaftar atas pelanggan lain. Hubungi admin.');

        return $k;
    }

    public function tambahKendaraan(string $plat, string $merek): void
    {
        $this->peran('pelanggan');
        $this->kendaraanBaru($this->uid(), $plat, $merek);
    }

    public function simpanKendaraan(array $d): void
    {
        $this->peran('admin', 'pelanggan');
        $id = (int) ($d['id'] ?? 0);
        $plat = self::plat(trim((string) ($d['plat'] ?? '')));
        $merek = trim((string) ($d['merek'] ?? ''));
        $this->wajib($plat !== '' && strlen($plat) <= 15 && $merek !== '' && mb_strlen($merek) <= 100,
            'Isi plat nomor dan merek kendaraan dengan benar.');

        if (($this->user['role'] ?? '') === 'admin') {
            $pemilikInput = trim((string) ($d['user_id'] ?? ''));
            if ($pemilikInput === '') {
                $pemilik = null;
            } else {
                $this->wajib(ctype_digit($pemilikInput) && (int) $pemilikInput > 0, 'Pilih pelanggan yang valid.');
                $pemilik = (int) $pemilikInput;
                $this->wajib((new UserModel($this->db))->customerExists($pemilik), 'Pelanggan tidak ditemukan.');
            }
        } else {
            $pemilik = $this->uid();
        }

        $kendaraanModel = new KendaraanModel($this->db);
        $lama = $id ? $kendaraanModel->findOwner($id) : null;
        if ($id) {
            $this->wajib($lama !== null, 'Kendaraan tidak ditemukan.');
            $this->wajib(($this->user['role'] ?? '') === 'admin' || (int) $lama['user_id'] === $this->uid(),
                'Kendaraan tidak ditemukan atau bukan milik Anda.');
        }
        $this->wajib(! $kendaraanModel->plateExistsExcept($plat, $id),
            'Plat nomor sudah terdaftar.');
        $kendaraanModel->saveVehicle($id ?: null, $pemilik, $plat, $merek);
    }

    public function hapusKendaraan(int $id): void
    {
        $this->peran('admin', 'pelanggan');
        $ownerId = ($this->user['role'] ?? '') === 'admin' ? null : $this->uid();
        $kendaraanModel = new KendaraanModel($this->db);
        $kendaraan = $id > 0 ? $kendaraanModel->findForOwner($id, $ownerId) : null;
        $this->wajib($kendaraan !== null, 'Kendaraan tidak ditemukan atau bukan milik Anda.');
        $this->wajib(! $kendaraanModel->hasServiceHistory($id),
            'Kendaraan sudah memiliki riwayat servis dan tidak dapat dihapus.');
        $kendaraanModel->deleteVehicle($id);
    }

    public function kapasitas(): int
    {
        return (new UserModel($this->db))->countActiveMechanics();
    }

    /** Daftar slot pada satu tanggal beserta ketersediaannya. */
    public function slot(string $tgl): array
    {
        $kap = $this->kapasitas();

        $servisModel = new ServisModel($this->db);

        return array_map(function ($s) use ($tgl, $kap, $servisModel) {
            $n = $servisModel->activeCountForSlot($tgl, (int) $s['id']);
            $s['jam'] = substr($s['jam'], 0, 5);
            $s['penuh'] = $n >= $kap;
            $s['lewat'] = $tgl !== '' && strtotime("$tgl {$s['jam']}") <= time();

            return $s;
        }, (new SlotJamModel($this->db))->activeSlots());
    }

    public function jadwalMekanik(string $tgl): array
    {
        $sesi = [
            ['id' => 1, 'mulai' => '08.00', 'selesai' => '10.00'],
            ['id' => 2, 'mulai' => '10.00', 'selesai' => '13.00'],
            ['id' => 3, 'mulai' => '13.00', 'selesai' => '15.00'],
            ['id' => 4, 'mulai' => '15.00', 'selesai' => '17.00'],
        ];
        $mekanik = (new UserModel($this->db))->activeMechanics();
        $penugasan = (new ServisModel($this->db))->scheduleForDate($tgl);

        $hasil = [];
        foreach ($mekanik as $m) {
            $barisSesi = [];
            foreach ($sesi as $ses) {
                $penugasanSesi = array_values(array_filter($penugasan, fn ($p) =>
                    (int) $p['mekanik_id'] === (int) $m['id'] && (int) $p['slot_id'] === (int) $ses['id']
                ));
                $status = 'Tersedia';
                $detail = null;
                if ($penugasanSesi) {
                    $p = $penugasanSesi[0];
                    $status = in_array($p['status'], ['Inspection','In Progress','Waiting for Parts','Admin Review'], true)
                        ? 'Sedang Servis'
                        : 'Terjadwal';
                    $detail = $p;
                }
                $barisSesi[] = [
                    'id' => $ses['id'],
                    'mulai' => $ses['mulai'],
                    'selesai' => $ses['selesai'],
                    'status' => $status,
                    'detail' => $detail,
                ];
            }
            $hasil[] = ['id' => (int) $m['id'], 'nama' => $m['nama'], 'sesi' => $barisSesi];
        }
        return $hasil;
    }

    public function booking(array $d): int
    {
        $this->peran('pelanggan');
        $keluhan = trim($d['keluhan'] ?? '');
        $tgl = $d['tgl'] ?? '';
        $this->wajib($keluhan !== '', 'Isi keluhan kendaraan.');
        $this->wajib((bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) && $tgl >= date('Y-m-d'), 'Pilih tanggal booking yang belum lewat.');
        $slot = null;
        foreach ($this->slot($tgl) as $s) {
            if ((int) $s['id'] === (int) ($d['slot_id'] ?? 0)) {
                $slot = $s;
            }
        }
        $this->wajib($slot !== null, 'Pilih jam booking.');
        $this->wajib(! $slot['penuh'] && ! $slot['lewat'], 'Jam tersebut sudah penuh atau lewat, pilih jam lain.');
        $kid = (int) ($d['kendaraan_id'] ?? 0);
        $k = $kid ? (new KendaraanModel($this->db))->findOwned($kid, $this->uid())
            : $this->kendaraanBaru($this->uid(), $d['plat'] ?? '', $d['merek'] ?? '');
        $this->wajib($k !== null, 'Kendaraan tidak ditemukan.');
        $wo = $this->nomor('WO', 'WO');
        $id = (new ServisModel($this->db))->createOnlineBooking([
            'no_wo' => $wo,
            'pelanggan_id' => $this->uid(),
            'kendaraan_id' => $k['id'],
            'jenis_kedatangan' => 'Online',
            'prioritas' => 'Normal',
            'keluhan' => $keluhan,
            'tgl_booking' => $tgl,
            'slot_id' => $slot['id'],
        ]);
        $this->log($id, 'Waiting');
        $this->notifAdmin($id, 'Booking baru', "Booking $wo menunggu pemeriksaan.");

        return $id;
    }

    public function walkin(array $d): int
    {
        $this->peran('admin');
        $nama = trim($d['nama'] ?? '');
        $hp = preg_replace('/[\s-]/', '', $d['no_hp'] ?? '');
        $keluhan = trim($d['keluhan'] ?? '');
        $tgl = (string) ($d['tgl'] ?? date('Y-m-d'));
        $slot = (int) ($d['slot_id'] ?? 0);
        $this->wajib($nama !== '' && $keluhan !== '', 'Lengkapi nama pelanggan dan keluhan.');
        $this->wajib((bool) preg_match('/^\+?\d{9,15}$/', $hp), 'Nomor HP harus 9-15 angka.');
        $this->wajib((bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) && $tgl >= date('Y-m-d'), 'Pilih tanggal pelayanan yang belum lewat.');
        $this->wajib(in_array($slot, [1,2,3,4], true), 'Pilih sesi pelayanan Walk-In.');
        $k = $this->kendaraanBaru(null, $d['plat'] ?? '', $d['merek'] ?? '');
        $wo = $this->nomor('WO', 'WO');
        $id = (new ServisModel($this->db))->createWalkIn([
            'no_wo' => $wo,
            'pelanggan_id' => $k['user_id'],
            'nama_walkin' => $nama,
            'no_hp_walkin' => $hp,
            'kendaraan_id' => $k['id'],
            'jenis_kedatangan' => 'Walk-in',
            'prioritas' => empty($d['urgent']) ? 'Normal' : 'Urgent',
            'keluhan' => $keluhan,
            'tgl_booking' => $tgl,
            'slot_id' => $slot,
        ]);
        $this->log($id, 'Waiting');
        if (! empty($d['mekanik_id'])) {
            $this->tugaskan($id, (int) $d['mekanik_id'], empty($d['urgent']) ? 'Normal' : 'Urgent');
        }

        return $id;
    }

    /* ---------- antrean ---------- */
    public function tugaskan(int $id, int $mekanik, string $prioritas, string $tgl = '', int $slot = 0): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Waiting', 'Assigned']);
        $this->wajib((new UserModel($this->db))->isActiveMechanic($mekanik), 'Pilih mekanik.');
        $tglFinal = $tgl !== '' ? $tgl : (string) ($s['tgl_booking'] ?? '');
        $slotFinal = $slot > 0 ? $slot : (int) ($s['slot_id'] ?? 0);
        if ($tglFinal !== '' || $slotFinal > 0) {
            $this->wajib((bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglFinal) && $tglFinal >= date('Y-m-d'), 'Pilih tanggal booking yang belum lewat.');
            $this->wajib(in_array($slotFinal, [1,2,3,4], true), 'Pilih salah satu dari empat sesi pelayanan.');
            $tabrakan = (new ServisModel($this->db))->conflictingAssignment($id, $mekanik, $tglFinal, $slotFinal);
            $this->wajib(! $tabrakan, 'Mekanik sudah memiliki penugasan pada sesi tersebut (' . ($tabrakan['no_wo'] ?? '-') . ').');
        }
        (new ServisModel($this->db))->assign(
            $id,
            $mekanik,
            $prioritas === 'Urgent' ? 'Urgent' : 'Normal',
            $tglFinal ?: null,
            $slotFinal ?: null
        );
        $this->status($id, 'Assigned');
        $this->notif($s['pelanggan_id'], $id, 'Booking diterima', 'Kendaraan masuk antrean dan mekanik telah ditugaskan.');
        $this->notif($mekanik, $id, 'Tugas baru', "Servis {$s['no_wo']} ditugaskan kepada Anda.");
    }

    public function batalkan(int $id, string $alasan): void
    {
        $this->peran('admin', 'pelanggan');
        $boleh = $this->user['role'] === 'admin' ? ['Waiting', 'Assigned', 'Inspection', 'Estimation'] : ['Waiting'];
        $s = $this->servis($id, $boleh);
        $alasan = trim($alasan);
        $this->wajib($alasan !== '', 'Alasan wajib diisi.');
        (new ServisModel($this->db))->cancel($id, $alasan);
        $this->log($id, 'Cancelled');
        if ($this->user['role'] === 'admin') {
            $this->notif($s['pelanggan_id'], $id, 'Servis ditolak atau dibatalkan', "Alasan: $alasan");
        } else {
            $this->notifAdmin($id, 'Booking dibatalkan pelanggan', "{$s['no_wo']}: $alasan");
        }
    }

    /* ---------- diagnosis & estimasi ---------- */
    public function mulaiInspeksi(int $id): void
    {
        $this->peran('mekanik');
        $this->servis($id, ['Assigned']);
        $this->status($id, 'Inspection');
    }

    private function itemBaru(int $sid, array $x, int $tambahan): bool
    {
        $t = trim($x['temuan'] ?? '');
        $a = trim($x['tindakan'] ?? '');
        if ($t === '' && $a === '') {
            return false;
        }
        $this->wajib($t !== '' && $a !== '', 'Setiap baris harus memiliki temuan DAN tindakan.');
        $sp = (int) ($x['sparepart_id'] ?? 0) ?: null;
        $q = $sp ? (int) ($x['jumlah'] ?? 1) : 0;
        $this->wajib(! $sp || ($q >= 1 && $q <= 999), 'Jumlah sparepart harus 1 sampai 999.');
        $this->wajib(! $sp || (new SparepartModel($this->db))->findActive($sp) !== null,
            'Sparepart tidak ditemukan atau sudah dinonaktifkan.');
        $u = in_array($x['urgensi'] ?? '', Aturan::URGENSI, true) ? $x['urgensi'] : 'Disarankan';
        (new \App\Models\RekomendasiServisModel($this->db))->createRecommendation([
            'servis_id' => $sid,
            'temuan' => mb_substr($t, 0, 255),
            'tindakan' => mb_substr($a, 0, 255),
            'urgensi' => $u,
            'sparepart_id' => $sp,
            'jumlah' => $q,
            'is_tambahan' => $tambahan,
        ]);

        return true;
    }

    public function diagnosis(int $id, string $ringkas, array $baris): void
    {
        $this->peran('mekanik');
        $s = $this->servis($id, ['Inspection']);
        $this->wajib(trim($ringkas) !== '', 'Isi ringkasan diagnosis.');
        $n = 0;
        foreach ($baris as $x) {
            $n += (int) $this->itemBaru($id, $x, 0);
        }
        $this->wajib($n > 0, 'Isi minimal satu temuan beserta tindakan.');
        (new ServisModel($this->db))->setDiagnosis($id, trim($ringkas));
        $this->status($id, 'Estimation');
        $this->notifAdmin($id, 'Hasil inspeksi tersedia', "Susun estimasi untuk {$s['no_wo']}.");
        $this->notif($s['pelanggan_id'], $id, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.');
    }

    public function items(int $sid): array
    {
        return (new \App\Models\RekomendasiServisModel($this->db))->itemsForService($sid);
    }

    /** $harga[item_id] = ['jasa_id'=>, 'harga_jasa'=>, 'sparepart_id'=>, 'jumlah'=>] */
    public function kirimEstimasi(int $id, array $harga): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Estimation', 'In Progress', 'Waiting for Parts']);
        $baru = array_filter($this->items($id), fn ($r) => ! $r['dikirim_at']);
        $this->wajib((bool) $baru, 'Tidak ada item yang perlu diberi harga.');
        foreach ($baru as $r) {
            $x = $harga[$r['id']] ?? [];
            $jasaId = (int) ($x['jasa_id'] ?? 0);
            $this->wajib($jasaId > 0, 'Pilih jasa aktif dari Master Data Jasa untuk setiap item.');
            $j = (new JasaModel($this->db))->findActive($jasaId);
            $this->wajib($j !== null, 'Jasa dipilih tidak ditemukan atau sudah dinonaktifkan.');
            $hj = (float) $j['harga'];
            $sp = (int) ($x['sparepart_id'] ?? 0) ? (new SparepartModel($this->db))->findActive((int) $x['sparepart_id']) : null;
            $q = $sp ? (int) ($x['jumlah'] ?? 0) : 0;
            $this->wajib(! $sp || ($q >= 1 && $q <= 999), 'Jumlah sparepart harus 1 sampai 999.');
            (new \App\Models\RekomendasiServisModel($this->db))->sendEstimate((int) $r['id'], [
                'jasa_id' => $j['id'],
                'jasa_nama_snapshot' => $j['nama'],
                'harga_jasa' => $hj,
                'sparepart_id' => $sp['id'] ?? null,
                'sparepart_kode_snapshot' => $sp['kode'] ?? null,
                'sparepart_nama_snapshot' => $sp['nama'] ?? null,
                'jumlah' => $q,
                'harga_sparepart' => $sp ? (float) $sp['harga_jual'] : 0,
            ]);
        }
        $this->log($id, 'Estimasi dikirim, menunggu persetujuan');
        $this->notif($s['pelanggan_id'], $id, 'Estimasi biaya dikirim', 'Periksa tiap item lalu berikan persetujuan.');
    }

    /** Pelanggan memutuskan; untuk pelanggan tanpa akun, admin mencatatkan. */
    public function putuskan(int $id, array $pilihan): void
    {
        $this->peran('pelanggan', 'admin');
        $s = $this->servis($id, ['Estimation', 'In Progress', 'Waiting for Parts']);
        $this->wajib($this->user['role'] === 'pelanggan' || ! $s['pelanggan_id'], 'Pelanggan ini punya akun; persetujuan harus dari pelanggan.');
        $tunggu = array_filter($this->items($id), fn ($r) => $r['dikirim_at'] && ! $r['keputusan']);
        $this->wajib((bool) $tunggu, 'Tidak ada item yang menunggu keputusan.');
        foreach ($tunggu as $r) {
            $v = $pilihan[$r['id']] ?? '';
            $this->wajib(in_array($v, ['Setuju', 'Tidak', 'Tanya'], true), 'Pilih keputusan untuk setiap item.');
            (new \App\Models\RekomendasiServisModel($this->db))->updateDecision((int) $r['id'], $v, $this->uid());
        }
        $this->log($id, $this->user['role'] === 'admin' ? 'Persetujuan pelanggan walk-in dicatat admin' : 'Persetujuan pelanggan dikirim');
        if ($this->user['role'] === 'pelanggan') {
            $this->notifAdmin($id, 'Keputusan pelanggan masuk', "Pelanggan memutuskan item pada {$s['no_wo']}.");
        }
        $this->notif($s['mekanik_id'], $id, 'Keputusan pelanggan masuk', "Ada keputusan item pada {$s['no_wo']}.");
        if ($s['status'] === 'In Progress' && $this->kurang($id)) {
            $this->status($id, 'Waiting for Parts');
        }
    }

    public function jelaskan(int $id, int $item, string $teks): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Estimation', 'In Progress', 'Waiting for Parts']);
        $this->wajib(trim($teks) !== '', 'Isi penjelasan.');
        $recommendations = new \App\Models\RekomendasiServisModel($this->db);
        $this->wajib($recommendations->isAwaitingQuestionAnswer($item, $id), 'Item tidak menunggu penjelasan.');
        $recommendations->answerQuestion($item, trim($teks));
        $this->notif($s['pelanggan_id'], $id, 'Penjelasan dari admin', 'Baca penjelasan lalu putuskan kembali.');
    }

    /** Kebutuhan sparepart DIJUMLAHKAN per jenis sebelum dibandingkan dengan stok. */
    public function kurang(int $sid): array
    {
        return (new \App\Models\RekomendasiServisModel($this->db))->shortagesForService($sid);
    }

    public function finalisasi(int $id): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Estimation']);
        $items = $this->items($id);
        $this->wajib($items && ! array_filter($items, fn ($r) => ! in_array($r['keputusan'], ['Setuju', 'Tidak'], true)), 'Masih ada item yang belum diputuskan pelanggan.');
        (new ServisModel($this->db))->setFinalized($id);
        $this->log($id, 'Estimasi difinalisasi');
        if (! array_filter($items, fn ($r) => $r['keputusan'] === 'Setuju')) {
            $this->status($id, 'Ready for Pickup');
            $this->notif($s['pelanggan_id'], $id, 'Tidak ada pekerjaan disetujui', 'Kendaraan dapat diambil.');

            return;
        }
        if ($this->kurang($id)) {
            $this->status($id, 'Waiting for Parts');
            $this->notif($s['pelanggan_id'], $id, 'Menunggu sparepart', 'Pengerjaan menunggu ketersediaan sparepart.');
        } else {
            $this->status($id, 'In Progress');
        }
        $this->notif($s['mekanik_id'], $id, 'Estimasi final', 'Kerjakan hanya item yang disetujui pelanggan.');
    }

    /* ---------- stok ---------- */
    public function stokMasuk(int $sp, int $q): void
    {
        $this->peran('admin');
        $this->wajib($q >= 1 && $q <= 100000, 'Jumlah stok masuk minimal 1.');
        $this->wajib((new SparepartModel($this->db))->findActive($sp) !== null,
            'Sparepart tidak ditemukan atau sudah dinonaktifkan.');
        (new \App\Models\StokLogModel($this->db))->recordIn($sp, $q, $this->uid());
        // Servis yang menunggu sparepart dilanjutkan otomatis bila stok sudah cukup.
        foreach ((new ServisModel($this->db))->waitingForParts() as $s) {
            if (! $this->kurang((int) $s['id'])) {
                $this->status((int) $s['id'], 'In Progress');
                $this->notif($s['mekanik_id'], (int) $s['id'], 'Sparepart tersedia', "{$s['no_wo']} bisa dikerjakan.");
            }
        }
    }

    /* ---------- pengerjaan & QC ---------- */
    public function usulTambahan(int $id, array $x): void
    {
        $this->peran('mekanik');
        $s = $this->servis($id, ['In Progress']);
        $this->wajib($this->itemBaru($id, $x, 1), 'Isi temuan dan tindakan.');
        $this->log($id, 'Pekerjaan tambahan diusulkan');
        $this->notifAdmin($id, 'Pekerjaan tambahan diusulkan', "Beri harga item tambahan pada {$s['no_wo']}.");
    }

    public function tertahan(array $items): bool
    {
        return (bool) array_filter($items, fn ($r) => ! $r['keputusan'] || $r['keputusan'] === 'Tanya');
    }

    /** $aktual[item_id] = jumlah sparepart yang benar-benar dipakai (0..disetujui). */
    public function catatPemakaian(int $id, array $aktual): void
    {
        $this->peran('mekanik');
        $this->servis($id, ['In Progress']);
        $items = $this->items($id);
        $this->wajib(! $this->tertahan($items), 'Masih ada item menunggu harga atau persetujuan pelanggan.');
        $kerja = array_filter($items, fn ($r) => $r['keputusan'] === 'Setuju' && ! $r['sudah_dikerjakan']);
        $this->wajib((bool) $kerja, 'Tidak ada pekerjaan yang perlu dicatat.');
        $total = [];
        foreach ($kerja as $r) {
            if ($r['sparepart_id']) {
                $q = (string) ($aktual[$r['id']] ?? '');
                $this->wajib(ctype_digit($q) && (int) $q <= (int) $r['jumlah'], "Pemakaian {$r['sparepart']} harus 0 sampai {$r['jumlah']}. Lebih dari itu ajukan sebagai pekerjaan tambahan.");
                $total[$r['sparepart_id']] = ($total[$r['sparepart_id']] ?? 0) + (int) $q;
            }
        }
        foreach ($total as $sp => $q) {
            $row = (new SparepartModel($this->db))->lockStock((int) $sp);
            $this->wajib((int) $row['stok'] >= $q, "Stok {$row['nama']} tidak cukup (sisa {$row['stok']}, perlu $q). Hubungi admin.");
        }
        foreach ($kerja as $r) {
            $q = $r['sparepart_id'] ? (int) $aktual[$r['id']] : 0;
            if ($q > 0) {
                (new \App\Models\PemakaianSparepartModel($this->db))->record(
                    $id,
                    (int) $r['id'],
                    (int) $r['sparepart_id'],
                    $q,
                    $r['harga_sparepart'],
                    $this->uid()
                );
                (new \App\Models\StokLogModel($this->db))->recordOut((int) $r['sparepart_id'], $q, $id, $this->uid());
            }
            (new \App\Models\RekomendasiServisModel($this->db))->markDone((int) $r['id']);
        }
        $this->log($id, 'Pengerjaan dan pemakaian sparepart dicatat');
    }

    public function qc(int $id, array $centang, string $catatan): void
    {
        $this->peran('mekanik');
        $s = $this->servis($id, ['In Progress']);
        $items = $this->items($id);
        $this->wajib(! $this->tertahan($items), 'Masih ada item menunggu harga atau persetujuan pelanggan.');
        $this->wajib(! array_filter($items, fn ($r) => $r['keputusan'] === 'Setuju' && ! $r['sudah_dikerjakan']), 'Catat dulu pengerjaan dan pemakaian sparepart.');
        $daftar = [];
        foreach (Aturan::QC as $i => $butir) {
            $daftar[] = ['butir' => $butir, 'ok' => ! empty($centang[$i])];
        }
        $lulus = ! array_filter($daftar, fn ($d) => ! $d['ok']);
        $this->wajib($lulus || trim($catatan) !== '', 'QC belum lulus: isi catatan perbaikan.');
        (new \App\Models\QcServisModel($this->db))->recordMechanic(
            $id,
            $this->uid(),
            json_encode($daftar),
            $lulus ? 'Lulus' : 'Dikembalikan',
            trim($catatan) ?: null
        );
        if (! $lulus) {
            $this->log($id, 'QC mekanik tidak lulus, dikerjakan ulang');

            return;
        }
        (new ServisModel($this->db))->setRevisionNote($id, null);
        $this->status($id, 'Admin Review');
        $this->notifAdmin($id, 'Pekerjaan lulus QC', "Verifikasi hasil {$s['no_wo']}.");
    }

    public function verifikasi(int $id, bool $terima, string $catatan): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Admin Review']);
        $this->wajib($terima || trim($catatan) !== '', 'Isi catatan untuk mekanik.');
        (new \App\Models\QcServisModel($this->db))->recordAdmin(
            $id,
            $this->uid(),
            $terima ? 'Lulus' : 'Dikembalikan',
            trim($catatan) ?: null
        );
        if ($terima) {
            $this->status($id, 'Ready for Pickup');
            $this->notif($s['pelanggan_id'], $id, 'Kendaraan siap diambil', 'Pekerjaan sudah diverifikasi.');
            $this->notif($s['mekanik_id'], $id, 'Pekerjaan diterima', "{$s['no_wo']} diterima admin.");
        } else {
            (new ServisModel($this->db))->setRevisionNote($id, trim($catatan));
            $this->status($id, 'In Progress');
            $this->notif($s['mekanik_id'], $id, 'Pekerjaan dikembalikan', 'Catatan admin: ' . trim($catatan));
        }
    }

    /* ---------- invoice, pembayaran, serah terima ---------- */
    public function invoice(int $sid): ?array
    {
        $i = (new \App\Models\InvoiceModel($this->db))->detailsForService($sid);
        if ($i) {
            $i['item'] = (new \App\Models\InvoiceItemModel($this->db))->forInvoice((int) $i['id']);
            $i['bayar'] = (new \App\Models\PembayaranModel($this->db))->forInvoice((int) $i['id']);
            $i['sisa'] = (float) $i['total'] - (float) $i['total_dibayar'];
        }

        return $i;
    }

    public function konfigurasiPembayaran(): array
    {
        return (new KonfigurasiPembayaranModel($this->db))->getConfiguration();
    }

    public function rekeningBankAktif(): array
    {
        return (new RekeningBankModel($this->db))->activeAccounts();
    }

    public function semuaRekeningBank(): array
    {
        return (new RekeningBankModel($this->db))->allAccounts();
    }

    public function simpanKonfigurasiPembayaran(?string $qrisFile): void
    {
        $this->peran('admin');
        if ($qrisFile !== null) {
            $this->wajib((bool) preg_match('/^qris_[a-f0-9]{32}\.(jpg|png)$/', $qrisFile), 'File QRIS tidak valid.');
            (new KonfigurasiPembayaranModel($this->db))->updateQris($qrisFile);
        }
    }

    public function hapusQris(): void
    {
        $this->peran('admin');
        (new KonfigurasiPembayaranModel($this->db))->updateQris(null);
    }

    public function simpanRekeningBank(array $d): void
    {
        $this->peran('admin');
        $id = (int) ($d['id'] ?? 0);
        $bank = trim((string) ($d['nama_bank'] ?? ''));
        $rekening = preg_replace('/[\s-]/', '', (string) ($d['nomor_rekening'] ?? ''));
        $pemilik = trim((string) ($d['nama_pemilik'] ?? ''));
        $aktif = isset($d['is_active']) ? 1 : 0;
        $model = new RekeningBankModel($this->db);
        $lama = $id ? $model->findAccount($id) : null;

        $this->wajib(in_array($bank, Aturan::BANK, true), 'Pilih nama bank yang tersedia.');
        $this->wajib((bool) preg_match('/^\d{6,34}$/', $rekening), 'Nomor rekening harus berisi 6 sampai 34 angka.');
        $this->wajib($pemilik !== '' && mb_strlen($pemilik) <= 120, 'Nama pemilik rekening wajib diisi dan maksimal 120 karakter.');
        $this->wajib(! $model->duplicateExists($bank, $rekening, $id),
            'Rekening tersebut sudah terdaftar.');

        if ($id) {
            $this->wajib($lama !== null, 'Rekening bank tidak ditemukan.');
            $sudahDipakai = $model->hasPaymentHistory($id);
            $this->wajib(! $sudahDipakai || (
                $bank === $lama['nama_bank']
                && $rekening === $lama['nomor_rekening']
                && $pemilik === $lama['nama_pemilik']
            ), 'Rekening yang sudah dipakai tidak dapat diubah. Nonaktifkan dan tambahkan rekening baru.');
            $model->saveAccount($id, [
                'nama_bank' => $bank,
                'nomor_rekening' => $rekening,
                'nama_pemilik' => $pemilik,
                'is_active' => $aktif,
            ], $sudahDipakai);
        } else {
            $model->saveAccount(null, [
                'nama_bank' => $bank,
                'nomor_rekening' => $rekening,
                'nama_pemilik' => $pemilik,
                'is_active' => $aktif,
            ], false);
        }
    }

    public function hapusRekeningBank(int $id): void
    {
        $this->peran('admin');
        $model = new RekeningBankModel($this->db);
        $this->wajib($id > 0 && $model->accountExists($id), 'Rekening bank tidak ditemukan.');
        $model->removeOrDeactivate($id, $model->hasPaymentHistory($id));
    }

    private function terbitkanStruk(int $inv, array $s): void
    {
        $strukModel = new \App\Models\StrukModel($this->db);
        if ($strukModel->existsForInvoice($inv)) {
            return;
        }
        $no = $this->nomor('STRUK', 'DA');
        $strukModel->createForInvoice($inv, $no);
        $this->log((int) $s['id'], "Lunas, struk $no dibuat");
        $this->notif($s['pelanggan_id'], (int) $s['id'], 'Pembayaran lunas', "Struk $no tersedia.");
    }

    public function buatInvoice(int $id): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Ready for Pickup']);
        $invoiceModel = new \App\Models\InvoiceModel($this->db);
        $this->wajib(! $invoiceModel->existsForService($id), 'Invoice sudah dibuat.');
        $baris = [];
        foreach ($this->items($id) as $r) {
            if ($r['keputusan'] === 'Setuju') {
                $baris[] = ['Jasa', $r['tindakan'] . ' (jasa)', null, 1, (float) $r['harga_jasa']];
            }
        }
        // Sparepart ditagih sesuai pemakaian aktual.
        foreach ((new \App\Models\PemakaianSparepartModel($this->db))->forService($id) as $p) {
            $baris[] = ['Sparepart', $p['nama'] ?? 'Sparepart dihapus', $p['sparepart_id'], (int) $p['jumlah'], (float) $p['harga_satuan']];
        }
        $total = round(array_sum(array_map(fn ($b) => $b[3] * $b[4], $baris)), 2);
        $inv = $invoiceModel->createForService($id, $total, $total > 0 ? 'Unpaid' : 'Paid', $this->uid());
        foreach ($baris as $b) {
            (new \App\Models\InvoiceItemModel($this->db))->addItem($inv, $b);
        }
        $this->log($id, 'Invoice dibuat');
        if ($total > 0) {
            $this->notif($s['pelanggan_id'], $id, 'Invoice tersedia', 'Silakan pilih metode pembayaran.');
        } else {
            $this->terbitkanStruk($inv, $s);
        }
    }

    public function pilihMetode(int $id, string $m): void
    {
        $this->peran('pelanggan', 'admin');
        $s = $this->servis($id, ['Ready for Pickup']);
        $this->wajib($this->user['role'] === 'pelanggan' || $s['jenis_kedatangan'] === 'Walk-in',
            'Pemilihan metode ini hanya tersedia untuk pelanggan atau transaksi Walk-In.');
        $this->wajib(in_array($m, Aturan::METODE, true), 'Metode tidak dikenal.');
        $invoiceModel = new \App\Models\InvoiceModel($this->db);
        $i = $invoiceModel->findForUpdate($id, true);
        $this->wajib($i !== null, 'Tidak ada tagihan yang harus dibayar.');
        $paymentModel = new \App\Models\PembayaranModel($this->db);
        $this->wajib(! $paymentModel->hasPendingForInvoice((int) $i['id']), 'Metode tidak dapat diubah selama pembayaran menunggu verifikasi.');
        $konfigurasi = $this->konfigurasiPembayaran();
        $this->wajib($m !== 'QRIS' || ! empty($konfigurasi['qris_file']), 'QRIS belum dikonfigurasi bengkel. Hubungi admin.');
        $this->wajib($m !== 'Transfer Bank' || (bool) (new RekeningBankModel($this->db))->activeAccounts(), 'Rekening bank belum dikonfigurasi bengkel. Hubungi admin.');
        $invoiceModel->setPaymentMethod((int) $i['id'], $m);
    }

    public function ajukanPembayaran(int $id, string $metode, string $nominal, string $buktiFile, ?int $rekeningBankId = null): void
    {
        $this->peran('pelanggan', 'admin');
        $s = $this->servis($id, ['Ready for Pickup']);
        $this->wajib($this->user['role'] === 'pelanggan' || $s['jenis_kedatangan'] === 'Walk-in',
            'Pengajuan bukti pembayaran oleh admin hanya tersedia untuk transaksi Walk-In.');
        $invoiceModel = new \App\Models\InvoiceModel($this->db);
        $i = $invoiceModel->findForUpdate($id);
        $this->wajib($i !== null && $i['status_bayar'] !== 'Paid', 'Tidak ada tagihan yang harus dibayar.');
        $this->wajib(in_array($metode, ['QRIS', 'Transfer Bank'], true), 'Metode bukti pembayaran tidak dikenal.');
        if ($this->user['role'] === 'admin') {
            $invoiceModel->setPaymentMethod((int) $i['id'], $metode);
        } else {
            $this->wajib($i['metode_dipilih'] === $metode, 'Pilih metode pembayaran QRIS atau transfer bank terlebih dahulu.');
        }
        $this->wajib((bool) preg_match('/^bukti_[a-f0-9]{32}\.(jpg|png)$/', $buktiFile), 'File bukti pembayaran tidak valid.');
        $sisa = round((float) $i['total'] - (float) $i['total_dibayar'], 2);
        $nilai = is_numeric($nominal) ? round((float) $nominal, 2) : 0;
        $this->wajib($nilai > 0 && $nilai <= $sisa, 'Nominal pembayaran harus lebih dari 0 dan tidak melebihi sisa tagihan.');
        $paymentModel = new \App\Models\PembayaranModel($this->db);
        $this->wajib(! $paymentModel->hasPendingForInvoice((int) $i['id']), 'Masih ada pembayaran yang menunggu verifikasi.');

        $konfigurasi = $this->konfigurasiPembayaran();
        $this->wajib($metode !== 'QRIS' || ! empty($konfigurasi['qris_file']), 'QRIS belum dikonfigurasi bengkel. Hubungi admin.');
        if ($metode === 'Transfer Bank') {
            $this->wajib($rekeningBankId !== null && (new RekeningBankModel($this->db))->activeAccountExists($rekeningBankId),
                'Pilih rekening bank yang aktif.');
        } else {
            $rekeningBankId = null;
        }

        $paymentModel->createPending((int) $i['id'], $metode, $rekeningBankId, $nilai, $buktiFile);
        $this->log($id, 'Bukti pembayaran dikirim, menunggu verifikasi admin');
        $this->notifAdmin($id, 'Pembayaran menunggu verifikasi', "Bukti pembayaran {$s['no_wo']} perlu diperiksa.");
    }

    public function konfirmasiPembayaran(int $id, int $bayarId): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Ready for Pickup']);
        $i = (new \App\Models\InvoiceModel($this->db))->findForUpdate($id);
        $p = $i ? (new \App\Models\PembayaranModel($this->db))->findForUpdate($bayarId, (int) $i['id']) : null;
        $this->wajib($p !== null && $p['status_verifikasi'] === 'Menunggu Verifikasi' && ! $p['dibatalkan_at'], 'Pembayaran tidak ditemukan atau sudah diproses.');
        $this->wajib((float) $p['nominal'] <= (float) $i['total'] - (float) $i['total_dibayar'], 'Nominal pembayaran melebihi sisa tagihan.');

        (new \App\Models\PembayaranModel($this->db))->confirm($bayarId, $this->uid());
        $terbaru = $this->invoice($id);
        $this->log($id, 'Pembayaran dikonfirmasi admin');
        $this->notif($s['pelanggan_id'], $id, 'Pembayaran dikonfirmasi', 'Pembayaran Anda telah diverifikasi admin.');
        if ($terbaru && $terbaru['status_bayar'] === 'Paid') {
            $this->terbitkanStruk((int) $i['id'], $s);
        }
    }

    public function tolakPembayaran(int $id, int $bayarId, string $alasan): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Ready for Pickup']);
        $i = (new \App\Models\InvoiceModel($this->db))->findForUpdate($id);
        $p = $i ? (new \App\Models\PembayaranModel($this->db))->findForUpdate($bayarId, (int) $i['id']) : null;
        $alasan = trim($alasan);
        $this->wajib($p !== null && $p['status_verifikasi'] === 'Menunggu Verifikasi' && ! $p['dibatalkan_at'], 'Pembayaran tidak ditemukan atau sudah diproses.');
        $this->wajib($alasan !== '', 'Alasan penolakan wajib diisi.');

        $alasan = mb_substr($alasan, 0, 255);
        (new \App\Models\PembayaranModel($this->db))->reject($bayarId, $this->uid(), $alasan);
        $this->log($id, 'Bukti pembayaran ditolak admin');
        $this->notif($s['pelanggan_id'], $id, 'Bukti pembayaran ditolak', "Alasan penolakan: $alasan. Silakan kirim bukti yang benar.");
    }

    public function bayar(int $id, string $metode, string $nominal): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Ready for Pickup']);
        $i = $this->invoice($id);
        $this->wajib($i !== null && $i['sisa'] > 0, 'Tidak ada tagihan yang harus dibayar.');
        $this->wajib(! (new \App\Models\PembayaranModel($this->db))->hasPendingForInvoice((int) $i['id'], true), 'Selesaikan verifikasi pembayaran yang sedang menunggu terlebih dahulu.');
        $this->wajib(in_array($metode, Aturan::METODE, true), 'Metode tidak dikenal.');
        $this->wajib(is_numeric($nominal) && (float) $nominal > 0, 'Nominal pembayaran harus lebih dari 0.');
        $diterima = (float) $nominal;
        $nominalBayar = $metode === 'Tunai'
            ? min($diterima, (float) $i['sisa'])
            : (float) $nominal;
        $this->wajib($nominalBayar <= (float) $i['sisa'], 'Nominal pembayaran tidak boleh melebihi sisa tagihan.');
        (new \App\Models\InvoiceModel($this->db))->setPaymentMethod((int) $i['id'], $metode);
        (new \App\Models\PembayaranModel($this->db))->createConfirmed(
            (int) $i['id'],
            $metode,
            round($nominalBayar, 2),
            $this->uid()
        );
        if ((float) $i['sisa'] - $nominalBayar <= 0) {
            $this->terbitkanStruk((int) $i['id'], $s);
        } else {
            $this->log($id, 'Pembayaran sebagian dicatat');
        }
    }

    public function batalBayar(int $id, int $bayarId, string $alasan): void
    {
        $this->peran('admin');
        $this->servis($id, ['Ready for Pickup']);
        $i = $this->invoice($id);
        $this->wajib(trim($alasan) !== '', 'Alasan pembatalan wajib diisi.');
        $this->wajib($i !== null && (new \App\Models\PembayaranModel($this->db))->isConfirmedAndActive($bayarId, (int) $i['id']), 'Pembayaran terkonfirmasi tidak ditemukan.');
        (new \App\Models\PembayaranModel($this->db))->cancel($bayarId, $this->uid(), mb_substr(trim($alasan), 0, 255));
        (new \App\Models\StrukModel($this->db))->deleteForInvoice((int) $i['id']);
        $this->log($id, 'Pembayaran dibatalkan: ' . trim($alasan));
    }

    public function serahkan(int $id): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Ready for Pickup']);
        $i = $this->invoice($id);
        $this->wajib($i !== null && $i['status_bayar'] === 'Paid', 'Kendaraan hanya boleh diserahkan setelah lunas.');
        $this->wajib(! (new \App\Models\PembayaranModel($this->db))->hasPendingForInvoice((int) $i['id'], true), 'Selesaikan verifikasi pembayaran yang masih menunggu terlebih dahulu.');
        $this->status($id, 'Completed');
        $this->notif($s['pelanggan_id'], $id, 'Servis selesai', 'Kendaraan telah diserahkan. Struk ada di Riwayat.');
    }

    /* ---------- master data ---------- */
    private function ubahStatusMaster(string $tabel, int $id, bool $aktif, string $label): bool
    {
        $this->peran('admin');
        $this->wajib(in_array($tabel, ['jasa', 'sparepart', 'users'], true), 'Data master tidak valid.');
        $model = match ($tabel) {
            'jasa' => new JasaModel($this->db),
            'sparepart' => new SparepartModel($this->db),
            default => new UserModel($this->db),
        };
        $data = $id > 0 ? $model->findStatus($id) : null;
        $this->wajib($data !== null, "$label tidak ditemukan.");
        $this->wajib((int) $data['is_active'] !== (int) $aktif, $aktif ? "$label sudah aktif." : "$label sudah nonaktif.");
        if ($tabel === 'users' && ! $aktif) {
            $this->wajib($id !== $this->uid(), 'Anda tidak bisa menonaktifkan akun sendiri.');
            if ($data['role'] === 'admin' && $data['is_active']) {
                $this->wajib($model->countActiveAdminsExcept($id) > 0, 'Akun admin aktif terakhir tidak dapat dinonaktifkan.');
            }
        }
        $model->setActive($id, $aktif);

        return $aktif;
    }

    public function ubahStatusSparepart(int $id, bool $aktif): bool
    {
        return $this->ubahStatusMaster('sparepart', $id, $aktif, 'Data sparepart');
    }

    public function ubahStatusJasa(int $id, bool $aktif): bool
    {
        return $this->ubahStatusMaster('jasa', $id, $aktif, 'Data jasa');
    }

    public function ubahStatusPengguna(int $id, bool $aktif): bool
    {
        return $this->ubahStatusMaster('users', $id, $aktif, 'Data pengguna');
    }

    public function simpanSparepart(array $d): void
    {
        $this->peran('admin');
        $id = (int) ($d['id'] ?? 0);
        $model = new SparepartModel($this->db);
        $this->wajib(! $id || $model->exists($id), 'Sparepart tidak ditemukan.');
        $kode = strtoupper(trim($d['kode'] ?? ''));
        $nama = trim($d['nama'] ?? '');
        $harga = $d['harga_jual'] ?? '';
        $min = (int) ($d['stok_minimum'] ?? 0);
        $this->wajib($kode !== '' && $nama !== '' && is_numeric($harga) && $harga >= 0 && $min >= 0, 'Lengkapi kode, nama, harga, dan stok minimum.');
        $this->wajib(! $model->codeExistsExcept($kode, $id), 'Kode sparepart sudah dipakai.');
        $awal = $id ? null : max(0, (int) ($d['stok_awal'] ?? 0));
        $model->saveMaster($id ?: null, $kode, $nama, $harga, $min, $awal);
    }

    public function hapusSparepart(int $id): void
    {
        $this->peran('admin');
        $model = new SparepartModel($this->db);
        $this->wajib($id > 0 && $model->exists($id), 'Sparepart tidak ditemukan.');
        $model->deleteWithSnapshots($id);
    }

    public function simpanJasa(array $d): void
    {
        $this->peran('admin');
        $id = (int) ($d['id'] ?? 0);
        $model = new JasaModel($this->db);
        $this->wajib(! $id || $model->exists($id), 'Jasa tidak ditemukan.');
        $nama = trim($d['nama'] ?? '');
        $harga = $d['harga'] ?? '';
        $this->wajib($nama !== '' && is_numeric($harga) && $harga >= 0, 'Lengkapi nama dan harga jasa.');
        $this->wajib(! $model->nameExistsExcept($nama, $id), 'Nama jasa sudah ada.');
        $model->saveMaster($id ?: null, $nama, $harga);
    }

    public function hapusJasa(int $id): void
    {
        $this->peran('admin');
        $model = new JasaModel($this->db);
        $this->wajib($id > 0 && $model->exists($id), 'Jasa tidak ditemukan.');
        $model->deleteWithSnapshot($id);
    }

    public function tambahPengguna(array $d): void
    {
        $this->peran('admin');
        $this->wajib(in_array($d['role'] ?? '', ['admin', 'mekanik', 'pelanggan', 'owner'], true), 'Pilih role.');
        $this->daftar($d, $d['role']);
    }

    public function ubahPengguna(int $id, array $d): void
    {
        $this->peran('admin');
        $model = new UserModel($this->db);
        $this->wajib($id > 0 && $model->accountForDeletion($id) !== null, 'Pengguna tidak ditemukan.');
        $nama = trim((string) ($d['nama'] ?? ''));
        $username = strtolower(trim((string) ($d['username'] ?? '')));
        $email = strtolower(trim((string) ($d['email'] ?? '')));
        $hp = preg_replace('/[\s-]/', '', (string) ($d['no_hp'] ?? ''));
        $pw = (string) ($d['password_baru'] ?? '');
        $this->wajib($nama !== '' && mb_strlen($nama) <= 100, 'Nama wajib diisi (maksimal 100 karakter).');
        $this->wajib((bool) preg_match('/^[a-z0-9_.]{3,50}$/', $username), 'Username 3-50 karakter: huruf, angka, titik, atau garis bawah.');
        $this->wajib((bool) filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 100, 'Email tidak valid.');
        $this->wajib((bool) preg_match('/^\+?\d{9,15}$/', $hp), 'Nomor HP harus 9-15 angka.');
        $this->wajib(! $model->identityExistsExcept($username, $email, $id),
            'Username atau email sudah dipakai.');
        $this->wajib($pw === '' || strlen($pw) >= 8, 'Password baru minimal 8 karakter.');
        $model->updateAccount($id, ['nama' => $nama, 'username' => $username, 'email' => $email, 'no_hp' => $hp]);
        if ($pw !== '') {
            $model->updateAccount($id, ['password' => password_hash($pw, PASSWORD_DEFAULT)]);
        }
    }

    public function hapusPengguna(int $id): void
    {
        $this->peran('admin');
        $model = new UserModel($this->db);
        $u = $id > 0 ? $model->accountForDeletion($id) : null;
        $this->wajib($u !== null, 'Pengguna tidak ditemukan.');
        $this->wajib($id !== $this->uid(), 'Anda tidak bisa menghapus akun sendiri.');
        if ($u['role'] === 'admin' && $u['is_active']) {
            $this->wajib($model->countActiveAdminsExcept($id) > 0, 'Akun admin aktif terakhir tidak dapat dihapus.');
        }
        $model->deleteWithSnapshots($id, $u['nama']);
    }
}
