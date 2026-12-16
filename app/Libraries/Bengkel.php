<?php

namespace App\Libraries;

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
    public function semua(string $sql, array $p = []): array
    {
        return $this->db->query($sql, $p)->getResultArray();
    }

    public function satu(string $sql, array $p = []): ?array
    {
        return $this->db->query($sql, $p)->getRowArray() ?: null;
    }

    private function jalankan(string $sql, array $p = []): void
    {
        $this->db->query($sql, $p);
    }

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
        $this->jalankan('INSERT INTO riwayat_status (servis_id, status, user_id) VALUES (?,?,?)', [$sid, mb_substr($teks, 0, 250), $this->uid()]);
    }

    private function status(int $sid, string $st): void
    {
        $this->jalankan('UPDATE servis SET status=? WHERE id=?', [$st, $sid]);
        $this->log($sid, $st);
    }

    private function notif($uid, ?int $sid, string $judul, string $pesan): void
    {
        if ($uid) {
            $this->jalankan('INSERT INTO notifikasi (user_id, servis_id, judul, pesan) VALUES (?,?,?,?)', [$uid, $sid, $judul, $pesan]);
        }
    }

    private function notifAdmin(int $sid, string $judul, string $pesan): void
    {
        foreach ($this->semua("SELECT id FROM users WHERE role='admin' AND is_active=1") as $a) {
            $this->notif($a['id'], $sid, $judul, $pesan);
        }
    }

    /** Ambil servis, kunci barisnya, dan pastikan status serta hak akses benar. */
    private function servis(int $id, array $status = []): array
    {
        $s = $this->satu('SELECT * FROM servis WHERE id=? FOR UPDATE', [$id]);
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
        $this->jalankan('INSERT INTO penomoran (jenis, tahun, terakhir) VALUES (?,?,LAST_INSERT_ID(1)) ON DUPLICATE KEY UPDATE terakhir = LAST_INSERT_ID(terakhir + 1)', [$jenis, $th]);
        $n = (int) $this->satu('SELECT LAST_INSERT_ID() AS n')['n'];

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
        $this->wajib(! $this->satu('SELECT id FROM users WHERE username=? OR email=?', [$user, $email]), 'Username atau email sudah dipakai.');
        $this->jalankan('INSERT INTO users (nama, username, email, no_hp, password, role) VALUES (?,?,?,?,?,?)', [$nama, $user, $email, $hp, password_hash($pw, PASSWORD_DEFAULT), $role]);
    }

    /* ---------- kendaraan & booking ---------- */
    private function kendaraanBaru(?int $pemilik, string $plat, string $merek): array
    {
        $plat = self::plat($plat);
        $merek = trim($merek);
        $this->wajib($plat !== '' && strlen($plat) <= 15 && $merek !== '' && mb_strlen($merek) <= 100, 'Isi plat nomor dan merek kendaraan dengan benar.');
        $k = $this->satu('SELECT * FROM kendaraan WHERE plat_nomor=?', [$plat]);
        if (! $k) {
            $this->jalankan('INSERT INTO kendaraan (user_id, plat_nomor, merek_model) VALUES (?,?,?)', [$pemilik, $plat, $merek]);

            return $this->satu('SELECT * FROM kendaraan WHERE plat_nomor=?', [$plat]);
        }
        if ($pemilik && ! $k['user_id']) {
            $this->jalankan('UPDATE kendaraan SET user_id=? WHERE id=?', [$pemilik, $k['id']]);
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

    public function ubahKendaraan(int $id, string $merek): void
    {
        $this->peran('pelanggan');
        $this->wajib(trim($merek) !== '', 'Merek dan model wajib diisi.');
        $this->jalankan('UPDATE kendaraan SET merek_model=? WHERE id=? AND user_id=?', [trim($merek), $id, $this->uid()]);
    }

    public function kapasitas(): int
    {
        return (int) $this->satu("SELECT COUNT(*) AS n FROM users WHERE role='mekanik' AND is_active=1")['n'];
    }

    /** Daftar slot pada satu tanggal beserta ketersediaannya. */
    public function slot(string $tgl): array
    {
        $kap = $this->kapasitas();

        return array_map(function ($s) use ($tgl, $kap) {
            $n = (int) $this->satu("SELECT COUNT(*) AS n FROM servis WHERE tgl_booking=? AND slot_id=? AND status<>'Cancelled'", [$tgl, $s['id']])['n'];
            $s['jam'] = substr($s['jam'], 0, 5);
            $s['penuh'] = $n >= $kap;
            $s['lewat'] = $tgl !== '' && strtotime("$tgl {$s['jam']}") <= time();

            return $s;
        }, $this->semua('SELECT id, jam FROM slot_jam WHERE is_active=1 ORDER BY jam'));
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
        $k = $kid ? $this->satu('SELECT * FROM kendaraan WHERE id=? AND user_id=?', [$kid, $this->uid()])
            : $this->kendaraanBaru($this->uid(), $d['plat'] ?? '', $d['merek'] ?? '');
        $this->wajib($k !== null, 'Kendaraan tidak ditemukan.');
        $wo = $this->nomor('WO', 'WO');
        $this->jalankan("INSERT INTO servis (no_wo, pelanggan_id, kendaraan_id, jenis_kedatangan, prioritas, keluhan, tgl_booking, slot_id) VALUES (?,?,?,'Online',?,?,?,?)",
            [$wo, $this->uid(), $k['id'], ($d['prioritas'] ?? '') === 'Urgent' ? 'Urgent' : 'Normal', $keluhan, $tgl, $slot['id']]);
        $id = (int) $this->db->insertID();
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
        $this->wajib($nama !== '' && $keluhan !== '', 'Lengkapi nama pelanggan dan keluhan.');
        $this->wajib((bool) preg_match('/^\+?\d{9,15}$/', $hp), 'Nomor HP harus 9-15 angka.');
        $k = $this->kendaraanBaru(null, $d['plat'] ?? '', $d['merek'] ?? '');
        $wo = $this->nomor('WO', 'WO');
        $this->jalankan("INSERT INTO servis (no_wo, pelanggan_id, nama_walkin, no_hp_walkin, kendaraan_id, jenis_kedatangan, prioritas, keluhan) VALUES (?,?,?,?,?,'Walk-in',?,?)",
            [$wo, $k['user_id'], $nama, $hp, $k['id'], empty($d['urgent']) ? 'Normal' : 'Urgent', $keluhan]);
        $id = (int) $this->db->insertID();
        $this->log($id, 'Waiting');
        if (! empty($d['mekanik_id'])) {
            $this->tugaskan($id, (int) $d['mekanik_id'], empty($d['urgent']) ? 'Normal' : 'Urgent');
        }

        return $id;
    }

    /* ---------- antrean ---------- */
    public function tugaskan(int $id, int $mekanik, string $prioritas): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Waiting', 'Assigned']);
        $this->wajib((bool) $this->satu("SELECT id FROM users WHERE id=? AND role='mekanik' AND is_active=1", [$mekanik]), 'Pilih mekanik.');
        $this->jalankan('UPDATE servis SET mekanik_id=?, prioritas=? WHERE id=?', [$mekanik, $prioritas === 'Urgent' ? 'Urgent' : 'Normal', $id]);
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
        $this->jalankan("UPDATE servis SET status='Cancelled', alasan_penolakan=? WHERE id=?", [$alasan, $id]);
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
        $u = in_array($x['urgensi'] ?? '', Aturan::URGENSI, true) ? $x['urgensi'] : 'Disarankan';
        $this->jalankan('INSERT INTO rekomendasi_servis (servis_id, temuan, tindakan, urgensi, sparepart_id, jumlah, is_tambahan) VALUES (?,?,?,?,?,?,?)',
            [$sid, mb_substr($t, 0, 255), mb_substr($a, 0, 255), $u, $sp, $q, $tambahan]);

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
        $this->jalankan('UPDATE servis SET diagnosis=? WHERE id=?', [trim($ringkas), $id]);
        $this->status($id, 'Estimation');
        $this->notifAdmin($id, 'Hasil inspeksi tersedia', "Susun estimasi untuk {$s['no_wo']}.");
        $this->notif($s['pelanggan_id'], $id, 'Hasil inspeksi tersedia', 'Admin sedang menyusun estimasi biaya.');
    }

    public function items(int $sid): array
    {
        return $this->semua('SELECT r.*, sp.nama AS sparepart, sp.harga_jual, sp.stok, j.nama AS jasa FROM rekomendasi_servis r
            LEFT JOIN sparepart sp ON sp.id=r.sparepart_id LEFT JOIN jasa j ON j.id=r.jasa_id WHERE r.servis_id=? ORDER BY r.id', [$sid]);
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
            $j = (int) ($x['jasa_id'] ?? 0) ? $this->satu('SELECT * FROM jasa WHERE id=? AND is_active=1', [(int) $x['jasa_id']]) : null;
            $manual = trim((string) ($x['harga_jasa'] ?? ''));
            $this->wajib($j !== null || $manual !== '', 'Pilih jasa atau isi harga jasa untuk setiap item (0 jika gratis).');
            $this->wajib($manual === '' || (is_numeric($manual) && $manual >= 0), 'Harga jasa tidak valid.');
            $hj = $manual !== '' ? (float) $manual : (float) $j['harga'];
            $sp = (int) ($x['sparepart_id'] ?? 0) ? $this->satu('SELECT * FROM sparepart WHERE id=? AND is_active=1', [(int) $x['sparepart_id']]) : null;
            $q = $sp ? (int) ($x['jumlah'] ?? 0) : 0;
            $this->wajib(! $sp || ($q >= 1 && $q <= 999), 'Jumlah sparepart harus 1 sampai 999.');
            $this->jalankan('UPDATE rekomendasi_servis SET jasa_id=?, harga_jasa=?, sparepart_id=?, jumlah=?, harga_sparepart=?, dikirim_at=CURRENT_TIMESTAMP WHERE id=?',
                [$j['id'] ?? null, $hj, $sp['id'] ?? null, $q, $sp['harga_jual'] ?? 0, $r['id']]);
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
            $this->jalankan('UPDATE rekomendasi_servis SET keputusan=?, diputuskan_at=CURRENT_TIMESTAMP, diputuskan_oleh=? WHERE id=?', [$v, $this->uid(), $r['id']]);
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
        $this->wajib((bool) $this->satu("SELECT id FROM rekomendasi_servis WHERE id=? AND servis_id=? AND keputusan='Tanya'", [$item, $id]), 'Item tidak menunggu penjelasan.');
        $this->jalankan('UPDATE rekomendasi_servis SET penjelasan_admin=?, keputusan=NULL, diputuskan_at=NULL WHERE id=?', [trim($teks), $item]);
        $this->notif($s['pelanggan_id'], $id, 'Penjelasan dari admin', 'Baca penjelasan lalu putuskan kembali.');
    }

    /** Kebutuhan sparepart DIJUMLAHKAN per jenis sebelum dibandingkan dengan stok. */
    public function kurang(int $sid): array
    {
        return $this->semua("SELECT sp.id, sp.nama, sp.stok, SUM(r.jumlah) AS butuh FROM rekomendasi_servis r
            JOIN sparepart sp ON sp.id=r.sparepart_id
            WHERE r.servis_id=? AND r.keputusan='Setuju' AND r.sudah_dikerjakan=0
            GROUP BY sp.id, sp.nama, sp.stok HAVING SUM(r.jumlah) > sp.stok", [$sid]);
    }

    public function finalisasi(int $id): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Estimation']);
        $items = $this->items($id);
        $this->wajib($items && ! array_filter($items, fn ($r) => ! in_array($r['keputusan'], ['Setuju', 'Tidak'], true)), 'Masih ada item yang belum diputuskan pelanggan.');
        $this->jalankan('UPDATE servis SET estimasi_final=1 WHERE id=?', [$id]);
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
        $this->wajib((bool) $this->satu('SELECT id FROM sparepart WHERE id=?', [$sp]), 'Sparepart tidak ditemukan.');
        $this->jalankan("INSERT INTO stok_log (sparepart_id, jenis, jumlah, user_id) VALUES (?,'Masuk',?,?)", [$sp, $q, $this->uid()]);
        // Servis yang menunggu sparepart dilanjutkan otomatis bila stok sudah cukup.
        foreach ($this->semua("SELECT id, no_wo, mekanik_id FROM servis WHERE status='Waiting for Parts' ORDER BY (prioritas='Urgent') DESC, created_at") as $s) {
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
            $row = $this->satu('SELECT nama, stok FROM sparepart WHERE id=? FOR UPDATE', [$sp]);
            $this->wajib((int) $row['stok'] >= $q, "Stok {$row['nama']} tidak cukup (sisa {$row['stok']}, perlu $q). Hubungi admin.");
        }
        foreach ($kerja as $r) {
            $q = $r['sparepart_id'] ? (int) $aktual[$r['id']] : 0;
            if ($q > 0) {
                $this->jalankan('INSERT INTO pemakaian_sparepart (servis_id, rekomendasi_id, sparepart_id, jumlah, harga_satuan, dicatat_oleh) VALUES (?,?,?,?,?,?)',
                    [$id, $r['id'], $r['sparepart_id'], $q, $r['harga_sparepart'], $this->uid()]);
                $this->jalankan("INSERT INTO stok_log (sparepart_id, jenis, jumlah, servis_id, user_id) VALUES (?,'Keluar',?,?,?)", [$r['sparepart_id'], $q, $id, $this->uid()]);
            }
            $this->jalankan('UPDATE rekomendasi_servis SET sudah_dikerjakan=1 WHERE id=?', [$r['id']]);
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
        $this->jalankan("INSERT INTO qc_servis (servis_id, pemeriksa_id, jenis, checklist, hasil, catatan) VALUES (?,?,'Mekanik',?,?,?)",
            [$id, $this->uid(), json_encode($daftar), $lulus ? 'Lulus' : 'Dikembalikan', trim($catatan) ?: null]);
        if (! $lulus) {
            $this->log($id, 'QC mekanik tidak lulus, dikerjakan ulang');

            return;
        }
        $this->jalankan('UPDATE servis SET catatan_revisi=NULL WHERE id=?', [$id]);
        $this->status($id, 'Admin Review');
        $this->notifAdmin($id, 'Pekerjaan lulus QC', "Verifikasi hasil {$s['no_wo']}.");
    }

    public function verifikasi(int $id, bool $terima, string $catatan): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Admin Review']);
        $this->wajib($terima || trim($catatan) !== '', 'Isi catatan untuk mekanik.');
        $this->jalankan("INSERT INTO qc_servis (servis_id, pemeriksa_id, jenis, hasil, catatan) VALUES (?,?,'Admin',?,?)",
            [$id, $this->uid(), $terima ? 'Lulus' : 'Dikembalikan', trim($catatan) ?: null]);
        if ($terima) {
            $this->status($id, 'Ready for Pickup');
            $this->notif($s['pelanggan_id'], $id, 'Kendaraan siap diambil', 'Pekerjaan sudah diverifikasi.');
            $this->notif($s['mekanik_id'], $id, 'Pekerjaan diterima', "{$s['no_wo']} diterima admin.");
        } else {
            $this->jalankan('UPDATE servis SET catatan_revisi=? WHERE id=?', [trim($catatan), $id]);
            $this->status($id, 'In Progress');
            $this->notif($s['mekanik_id'], $id, 'Pekerjaan dikembalikan', 'Catatan admin: ' . trim($catatan));
        }
    }

    /* ---------- invoice, pembayaran, serah terima ---------- */
    public function invoice(int $sid): ?array
    {
        $i = $this->satu('SELECT i.*, k.no_struk, k.terbit_at FROM invoice i LEFT JOIN struk k ON k.invoice_id=i.id WHERE i.servis_id=?', [$sid]);
        if ($i) {
            $i['item'] = $this->semua('SELECT * FROM invoice_item WHERE invoice_id=? ORDER BY id', [$i['id']]);
            $i['bayar'] = $this->semua('SELECT * FROM pembayaran WHERE invoice_id=? ORDER BY id', [$i['id']]);
            $i['sisa'] = (float) $i['total'] - (float) $i['total_dibayar'];
        }

        return $i;
    }

    private function terbitkanStruk(int $inv, array $s): void
    {
        if ($this->satu('SELECT id FROM struk WHERE invoice_id=?', [$inv])) {
            return;
        }
        $no = $this->nomor('STRUK', 'DA');
        $this->jalankan('INSERT INTO struk (invoice_id, no_struk) VALUES (?,?)', [$inv, $no]);
        $this->log((int) $s['id'], "Lunas, struk $no dibuat");
        $this->notif($s['pelanggan_id'], (int) $s['id'], 'Pembayaran lunas', "Struk $no tersedia.");
    }

    public function buatInvoice(int $id): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Ready for Pickup']);
        $this->wajib(! $this->satu('SELECT id FROM invoice WHERE servis_id=?', [$id]), 'Invoice sudah dibuat.');
        $baris = [];
        foreach ($this->items($id) as $r) {
            if ($r['keputusan'] === 'Setuju') {
                $baris[] = ['Jasa', $r['tindakan'] . ' (jasa)', null, 1, (float) $r['harga_jasa']];
            }
        }
        // Sparepart ditagih sesuai pemakaian aktual.
        foreach ($this->semua('SELECT p.*, sp.nama FROM pemakaian_sparepart p JOIN sparepart sp ON sp.id=p.sparepart_id WHERE p.servis_id=? ORDER BY p.id', [$id]) as $p) {
            $baris[] = ['Sparepart', $p['nama'], $p['sparepart_id'], (int) $p['jumlah'], (float) $p['harga_satuan']];
        }
        $total = array_sum(array_map(fn ($b) => $b[3] * $b[4], $baris));
        $this->jalankan('INSERT INTO invoice (servis_id, total, status_bayar, dibuat_oleh) VALUES (?,?,?,?)', [$id, $total, $total > 0 ? 'Unpaid' : 'Paid', $this->uid()]);
        $inv = (int) $this->db->insertID();
        foreach ($baris as $b) {
            $this->jalankan('INSERT INTO invoice_item (invoice_id, tipe, deskripsi, sparepart_id, jumlah, harga_satuan) VALUES (?,?,?,?,?,?)', array_merge([$inv], $b));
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
        $this->peran('pelanggan');
        $this->servis($id, ['Ready for Pickup']);
        $this->wajib(in_array($m, Aturan::METODE, true), 'Metode tidak dikenal.');
        $this->jalankan("UPDATE invoice SET metode_dipilih=? WHERE servis_id=? AND status_bayar<>'Paid'", [$m, $id]);
    }

    public function bayar(int $id, string $metode, string $nominal): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Ready for Pickup']);
        $i = $this->invoice($id);
        $this->wajib($i !== null && $i['sisa'] > 0, 'Tidak ada tagihan yang harus dibayar.');
        $this->wajib(in_array($metode, Aturan::METODE, true), 'Metode tidak dikenal.');
        $this->wajib(is_numeric($nominal) && $nominal > 0 && $nominal <= $i['sisa'], 'Nominal harus lebih dari 0 dan tidak melebihi sisa tagihan.');
        $this->jalankan('INSERT INTO pembayaran (invoice_id, metode, nominal, dikonfirmasi_oleh) VALUES (?,?,?,?)', [$i['id'], $metode, $nominal, $this->uid()]);
        if ($i['sisa'] - $nominal <= 0) {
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
        $this->wajib($i !== null && (bool) $this->satu('SELECT id FROM pembayaran WHERE id=? AND invoice_id=? AND dibatalkan_at IS NULL', [$bayarId, $i['id']]), 'Pembayaran tidak ditemukan.');
        $this->jalankan('UPDATE pembayaran SET dibatalkan_at=CURRENT_TIMESTAMP, dibatalkan_oleh=?, alasan_batal=? WHERE id=?', [$this->uid(), mb_substr(trim($alasan), 0, 255), $bayarId]);
        $this->jalankan('DELETE FROM struk WHERE invoice_id=?', [$i['id']]);
        $this->log($id, 'Pembayaran dibatalkan: ' . trim($alasan));
    }

    public function serahkan(int $id): void
    {
        $this->peran('admin');
        $s = $this->servis($id, ['Ready for Pickup']);
        $i = $this->invoice($id);
        $this->wajib($i !== null && $i['status_bayar'] === 'Paid', 'Kendaraan hanya boleh diserahkan setelah lunas.');
        $this->status($id, 'Completed');
        $this->notif($s['pelanggan_id'], $id, 'Servis selesai', 'Kendaraan telah diserahkan. Struk ada di Riwayat.');
    }

    /* ---------- master data ---------- */
    public function simpanSparepart(array $d): void
    {
        $this->peran('admin');
        $id = (int) ($d['id'] ?? 0);
        $kode = strtoupper(trim($d['kode'] ?? ''));
        $nama = trim($d['nama'] ?? '');
        $harga = $d['harga_jual'] ?? '';
        $min = (int) ($d['stok_minimum'] ?? 0);
        $this->wajib($kode !== '' && $nama !== '' && is_numeric($harga) && $harga >= 0 && $min >= 0, 'Lengkapi kode, nama, harga, dan stok minimum.');
        $this->wajib(! $this->satu('SELECT id FROM sparepart WHERE kode=? AND id<>?', [$kode, $id]), 'Kode sparepart sudah dipakai.');
        if ($id) {
            $this->jalankan('UPDATE sparepart SET kode=?, nama=?, harga_jual=?, stok_minimum=?, is_active=? WHERE id=?', [$kode, $nama, $harga, $min, empty($d['is_active']) ? 0 : 1, $id]);
        } else {
            $awal = max(0, (int) ($d['stok_awal'] ?? 0));
            $this->jalankan('INSERT INTO sparepart (kode, nama, harga_jual, stok_awal, stok, stok_minimum) VALUES (?,?,?,?,?,?)', [$kode, $nama, $harga, $awal, $awal, $min]);
        }
    }

    public function simpanJasa(array $d): void
    {
        $this->peran('admin');
        $id = (int) ($d['id'] ?? 0);
        $nama = trim($d['nama'] ?? '');
        $harga = $d['harga'] ?? '';
        $this->wajib($nama !== '' && is_numeric($harga) && $harga >= 0, 'Lengkapi nama dan harga jasa.');
        $this->wajib(! $this->satu('SELECT id FROM jasa WHERE nama=? AND id<>?', [$nama, $id]), 'Nama jasa sudah ada.');
        if ($id) {
            $this->jalankan('UPDATE jasa SET nama=?, harga=?, is_active=? WHERE id=?', [$nama, $harga, empty($d['is_active']) ? 0 : 1, $id]);
        } else {
            $this->jalankan('INSERT INTO jasa (nama, harga) VALUES (?,?)', [$nama, $harga]);
        }
    }

    public function tambahPengguna(array $d): void
    {
        $this->peran('admin');
        $this->wajib(in_array($d['role'] ?? '', ['admin', 'mekanik', 'pelanggan', 'owner'], true), 'Pilih role.');
        $this->daftar($d, $d['role']);
    }

    public function ubahPengguna(int $id, bool $aktif, string $pw): void
    {
        $this->peran('admin');
        $this->wajib($id !== $this->uid() || $aktif, 'Anda tidak bisa menonaktifkan akun sendiri.');
        $this->wajib($pw === '' || strlen($pw) >= 8, 'Password baru minimal 8 karakter.');
        $this->jalankan('UPDATE users SET is_active=? WHERE id=?', [$aktif ? 1 : 0, $id]);
        if ($pw !== '') {
            $this->jalankan('UPDATE users SET password=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
        }
    }
}
