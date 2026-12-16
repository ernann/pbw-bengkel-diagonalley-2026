<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

/** Semua halaman tampilan (GET). */
class Halaman extends Dasar
{
    private const SERVIS = 'SELECT s.*, k.plat_nomor, k.merek_model, COALESCE(u.nama, s.nama_walkin) AS pelanggan, m.nama AS mekanik, sj.jam
        FROM servis s JOIN kendaraan k ON k.id=s.kendaraan_id LEFT JOIN users u ON u.id=s.pelanggan_id
        LEFT JOIN users m ON m.id=s.mekanik_id LEFT JOIN slot_jam sj ON sj.id=s.slot_id';

    private function daftarServis(string $di = '', array $p = [], string $urut = 's.id DESC'): array
    {
        return $this->bengkel->semua(self::SERVIS . ($di ? " WHERE $di" : '') . " ORDER BY $urut", $p);
    }

    private function mekanik(): array
    {
        return $this->bengkel->semua("SELECT u.id, u.nama, (SELECT COUNT(*) FROM servis s WHERE s.mekanik_id=u.id
            AND s.status IN ('Assigned','Inspection','Estimation','In Progress','Waiting for Parts')) AS aktif
            FROM users u WHERE u.role='mekanik' AND u.is_active=1 ORDER BY u.nama");
    }

    public function beranda()
    {
        if ($r = $this->cek()) {
            return $r;
        }
        $uid = $this->user['id'];
        switch ($this->user['role']) {
            case 'owner':
                return redirect()->to(site_url('laporan'));
            case 'admin':
                $semua = $this->daftarServis("s.status NOT IN ('Completed','Cancelled')", [], "(s.prioritas='Urgent') DESC, s.id");
                $kartu = [
                    ['Booking menunggu', ['Waiting'], 'bi-hourglass-split'],
                    ['Antrean & estimasi', ['Assigned', 'Inspection', 'Estimation'], 'bi-search'],
                    ['Dikerjakan', ['In Progress', 'Waiting for Parts'], 'bi-tools'],
                    ['Perlu verifikasi', ['Admin Review'], 'bi-patch-check'],
                    ['Siap diambil', ['Ready for Pickup'], 'bi-key'],
                ];
                $kartu = array_map(fn ($k) => [$k[0], count(array_filter($semua, fn ($s) => in_array($s['status'], $k[1], true))), $k[2]], $kartu);
                $tipis = $this->bengkel->semua('SELECT nama, stok FROM sparepart WHERE is_active=1 AND stok <= stok_minimum');
                $judul = 'Dashboard Admin';
                break;
            case 'mekanik':
                $milik = $this->daftarServis('s.mekanik_id=?', [$uid]);
                $semua = array_filter($milik, fn ($s) => ! in_array($s['status'], ['Completed', 'Cancelled', 'Ready for Pickup'], true));
                $hit = fn (array $st) => count(array_filter($milik, fn ($s) => in_array($s['status'], $st, true)));
                $kartu = [
                    ['Tugas aktif', $hit(['Assigned', 'Inspection', 'Estimation', 'In Progress', 'Waiting for Parts']), 'bi-tools'],
                    ['Menunggu verifikasi', $hit(['Admin Review']), 'bi-patch-check'],
                    ['Selesai diterima', $hit(['Ready for Pickup', 'Completed']), 'bi-award'],
                ];
                $judul = 'Tugas Saya';
                break;
            default:
                $milik = $this->daftarServis('s.pelanggan_id=?', [$uid]);
                $semua = array_filter($milik, fn ($s) => ! in_array($s['status'], ['Completed', 'Cancelled'], true));
                $kartu = [
                    ['Servis aktif', count($semua), 'bi-tools'],
                    ['Total booking', count($milik), 'bi-journal-text'],
                    ['Servis selesai', count(array_filter($milik, fn ($s) => $s['status'] === 'Completed')), 'bi-award'],
                ];
                $judul = 'Selamat datang, ' . $this->user['nama'];
        }

        return $this->tampil('halaman/beranda', ['judul' => $judul, 'kartu' => $kartu, 'servis' => $semua, 'tipis' => $tipis ?? null, 'halaman' => 'beranda']);
    }

    public function booking()
    {
        if ($r = $this->cek('pelanggan')) {
            return $r;
        }
        $tgl = (string) $this->request->getGet('tgl');
        $tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) && $tgl >= date('Y-m-d') ? $tgl : date('Y-m-d', strtotime('+1 day'));

        return $this->tampil('halaman/booking', [
            'judul' => 'Booking Servis', 'tgl' => $tgl, 'slot' => $this->bengkel->slot($tgl),
            'kendaraan' => $this->bengkel->semua('SELECT * FROM kendaraan WHERE user_id=? ORDER BY plat_nomor', [$this->user['id']]),
        ]);
    }

    public function kendaraan()
    {
        return $this->cek('pelanggan') ?? $this->tampil('halaman/kendaraan', [
            'judul' => 'Kendaraan Saya',
            'kendaraan' => $this->bengkel->semua('SELECT * FROM kendaraan WHERE user_id=? ORDER BY plat_nomor', [$this->user['id']]),
        ]);
    }

    public function riwayat()
    {
        return $this->cek('pelanggan', 'mekanik') ?? $this->tampil('halaman/riwayat', [
            'judul' => $this->user['role'] === 'mekanik' ? 'Riwayat Pekerjaan' : 'Riwayat & Struk',
            'servis' => $this->daftarServis(($this->user['role'] === 'mekanik' ? 's.mekanik_id' : 's.pelanggan_id') . "=? AND s.status IN ('Completed','Cancelled')", [$this->user['id']]),
        ]);
    }

    public function antrean()
    {
        if ($r = $this->cek('admin')) {
            return $r;
        }
        $q = trim((string) $this->request->getGet('q'));
        $lingkup = $this->request->getGet('lingkup') === 'semua' ? 'semua' : 'aktif';
        $di = $lingkup === 'aktif' ? "s.status NOT IN ('Completed','Cancelled')" : '1=1';
        $p = [];
        if ($q !== '') {
            $di .= " AND (s.no_wo LIKE ? OR REPLACE(k.plat_nomor,' ','') LIKE ?)";
            $p = ["%$q%", '%' . str_replace(' ', '', $q) . '%'];
        }

        return $this->tampil('halaman/antrean', ['judul' => 'Antrean Servis', 'q' => $q, 'lingkup' => $lingkup,
            'servis' => $this->daftarServis($di, $p, "(s.status IN ('Completed','Cancelled')), (s.prioritas='Urgent') DESC, s.id")]);
    }

    public function walkin()
    {
        return $this->cek('admin') ?? $this->tampil('halaman/walkin', ['judul' => 'Walk-in / Urgent', 'mekanik' => $this->mekanik()]);
    }

    public function stok()
    {
        return $this->cek('admin', 'mekanik') ?? $this->tampil('halaman/stok', [
            'judul' => 'Stok Sparepart',
            'stok' => $this->bengkel->semua('SELECT * FROM v_stok_sparepart ORDER BY kode'),
            'log' => $this->bengkel->semua('SELECT l.*, sp.nama AS sparepart, s.no_wo, u.nama AS oleh FROM stok_log l JOIN sparepart sp ON sp.id=l.sparepart_id
                LEFT JOIN servis s ON s.id=l.servis_id LEFT JOIN users u ON u.id=l.user_id ORDER BY l.created_at DESC, l.id DESC LIMIT 20'),
        ]);
    }

    public function pembayaran()
    {
        return $this->cek('admin') ?? $this->tampil('halaman/pembayaran', [
            'judul' => 'Pembayaran',
            'tagihan' => $this->daftarServis("s.status='Ready for Pickup'"),
            'invoice' => array_column($this->bengkel->semua('SELECT servis_id, total, total_dibayar, status_bayar FROM invoice'), null, 'servis_id'),
            'bayar' => $this->bengkel->semua('SELECT p.*, s.id AS servis_id, s.no_wo, k.no_struk FROM pembayaran p JOIN invoice i ON i.id=p.invoice_id
                JOIN servis s ON s.id=i.servis_id LEFT JOIN struk k ON k.invoice_id=i.id ORDER BY p.id DESC LIMIT 50'),
        ]);
    }

    public function master()
    {
        if ($r = $this->cek('admin')) {
            return $r;
        }
        $tab = $this->request->getGet('tab');
        $tab = in_array($tab, ['sparepart', 'jasa', 'pengguna'], true) ? $tab : 'sparepart';
        $sql = [
            'sparepart' => 'SELECT * FROM sparepart ORDER BY kode',
            'jasa' => 'SELECT * FROM jasa ORDER BY nama',
            'pengguna' => 'SELECT id, nama, username, email, no_hp, role, is_active FROM users ORDER BY role, nama',
        ];

        return $this->tampil('halaman/master', ['judul' => 'Master Data', 'tab' => $tab, 'data' => $this->bengkel->semua($sql[$tab])]);
    }

    public function notifikasi()
    {
        return $this->cek('admin', 'mekanik', 'pelanggan') ?? $this->tampil('halaman/notifikasi', [
            'judul' => 'Notifikasi',
            'notif' => $this->bengkel->semua('SELECT n.*, s.no_wo FROM notifikasi n LEFT JOIN servis s ON s.id=n.servis_id WHERE n.user_id=? ORDER BY n.id DESC LIMIT 60', [$this->user['id']]),
        ]);
    }

    public function buka($id)
    {
        if ($r = $this->cek()) {
            return $r;
        }
        $n = $this->bengkel->satu('SELECT * FROM notifikasi WHERE id=? AND user_id=?', [(int) $id, $this->user['id']]);
        if (! $n) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->db->query('UPDATE notifikasi SET is_read=1 WHERE id=?', [$n['id']]);

        return redirect()->to(site_url($n['servis_id'] ? 'servis/' . $n['servis_id'] : 'notifikasi'));
    }

    public function servis($id)
    {
        if ($r = $this->cek()) {
            return $r;
        }
        $s = $this->daftarServis('s.id=?', [(int) $id])[0] ?? null;
        if (! $s || ! $this->bengkel->bolehLihat($s)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->tampil('servis/detail', [
            'judul' => $s['no_wo'], 's' => $s,
            'items' => $this->bengkel->items((int) $s['id']),
            'kurang' => $this->bengkel->kurang((int) $s['id']),
            'inv' => $this->bengkel->invoice((int) $s['id']),
            'qc' => $this->bengkel->semua('SELECT q.*, u.nama FROM qc_servis q LEFT JOIN users u ON u.id=q.pemeriksa_id WHERE q.servis_id=? ORDER BY q.id', [$s['id']]),
            'log' => $this->bengkel->semua('SELECT r.*, u.nama FROM riwayat_status r LEFT JOIN users u ON u.id=r.user_id WHERE r.servis_id=? ORDER BY r.created_at, r.id', [$s['id']]),
            'mekanik' => $this->mekanik(),
            'jasa' => $this->bengkel->semua('SELECT * FROM jasa WHERE is_active=1 ORDER BY nama'),
            'sparepart' => $this->bengkel->semua('SELECT * FROM sparepart WHERE is_active=1 ORDER BY nama'),
            'halaman' => 'servis',
        ]);
    }

    public function laporan()
    {
        if ($r = $this->cek('owner')) {
            return $r;
        }
        $g = fn (string $k, array $boleh, string $def) => in_array($this->request->getGet($k), $boleh, true) ? $this->request->getGet($k) : $def;
        $jenis = $g('jenis', ['pendapatan', 'servis', 'sparepart', 'booking'], 'pendapatan');
        $kelompok = $g('kelompok', ['harian', 'mingguan', 'bulanan'], 'harian');
        $tgl = fn (string $k, string $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->getGet($k)) ? $this->request->getGet($k) : $def;
        $dari = $tgl('dari', date('Y-m-d', strtotime('-29 days')));
        $sampai = $tgl('sampai', date('Y-m-d'));
        $p = ["$dari 00:00:00", "$sampai 23:59:59"];
        $b = $this->bengkel;
        $d = ['judul' => 'Laporan Owner', 'jenis' => $jenis, 'kelompok' => $kelompok, 'dari' => $dari, 'sampai' => $sampai];

        if ($jenis === 'pendapatan') {
            $d['bayar'] = $b->semua('SELECT p.*, k.no_struk, COALESCE(u.nama, s.nama_walkin) AS pelanggan FROM pembayaran p JOIN invoice i ON i.id=p.invoice_id
                JOIN servis s ON s.id=i.servis_id LEFT JOIN users u ON u.id=s.pelanggan_id LEFT JOIN struk k ON k.invoice_id=i.id
                WHERE p.dibatalkan_at IS NULL AND p.dibayar_at BETWEEN ? AND ? ORDER BY p.dibayar_at', $p);
            $grup = [];
            foreach ($d['bayar'] as $x) {
                $t = strtotime($x['dibayar_at']);
                $k = $kelompok === 'bulanan' ? date('Y-m', $t) : ($kelompok === 'mingguan' ? date('o-\MW', $t) : date('Y-m-d', $t));
                $grup[$k] = ($grup[$k] ?? 0) + (float) $x['nominal'];
            }
            $d['grup'] = $grup;
            $d['lunas'] = (int) $b->satu('SELECT COUNT(*) AS n FROM struk WHERE terbit_at BETWEEN ? AND ?', $p)['n'];
            $d['piutang'] = $b->satu("SELECT COUNT(*) AS n, COALESCE(SUM(total-total_dibayar),0) AS jml FROM invoice WHERE status_bayar<>'Paid'");
        } elseif ($jenis === 'servis') {
            $d['servis'] = $this->daftarServis('s.created_at BETWEEN ? AND ?', $p);
            $d['total'] = array_column($b->semua('SELECT servis_id, total FROM invoice'), 'total', 'servis_id');
            $d['pekerjaan'] = $b->semua("SELECT COALESCE(j.nama, r.tindakan) AS nama, COUNT(*) AS n FROM rekomendasi_servis r JOIN servis s ON s.id=r.servis_id
                LEFT JOIN jasa j ON j.id=r.jasa_id WHERE r.keputusan='Setuju' AND s.created_at BETWEEN ? AND ? GROUP BY COALESCE(j.nama, r.tindakan) ORDER BY n DESC", $p);
            $waktu = [];
            foreach ($b->semua("SELECT r.servis_id, r.status, r.created_at FROM riwayat_status r JOIN servis s ON s.id=r.servis_id
                WHERE r.status IN ('Assigned','Ready for Pickup') AND s.created_at BETWEEN ? AND ? ORDER BY r.id", $p) as $x) {
                $waktu[$x['servis_id']][$x['status']] = strtotime($x['created_at']);
            }
            $kinerja = [];
            foreach ($d['servis'] as $s) {
                if (! $s['mekanik'] || $s['status'] === 'Cancelled') {
                    continue;
                }
                $k = &$kinerja[$s['mekanik']];
                $k ??= ['ditangani' => 0, 'selesai' => 0, 'menit' => []];
                $k['ditangani']++;
                if (in_array($s['status'], ['Ready for Pickup', 'Completed'], true)) {
                    $k['selesai']++;
                    $w = $waktu[$s['id']] ?? [];
                    if (isset($w['Assigned'], $w['Ready for Pickup'])) {
                        $k['menit'][] = ($w['Ready for Pickup'] - $w['Assigned']) / 60;
                    }
                }
                unset($k);
            }
            $d['kinerja'] = $kinerja;
        } elseif ($jenis === 'sparepart') {
            $d['stok'] = $b->semua("SELECT sp.nama, sp.stok, sp.stok_minimum,
                COALESCE(SUM(CASE WHEN l.jenis='Masuk' THEN l.jumlah END),0) AS masuk, COALESCE(SUM(CASE WHEN l.jenis='Keluar' THEN l.jumlah END),0) AS keluar
                FROM sparepart sp LEFT JOIN stok_log l ON l.sparepart_id=sp.id AND l.created_at BETWEEN ? AND ?
                GROUP BY sp.id, sp.nama, sp.stok, sp.stok_minimum ORDER BY sp.nama", $p);
            $d['log'] = $b->semua('SELECT l.*, sp.nama AS sparepart, s.no_wo, u.nama AS oleh FROM stok_log l JOIN sparepart sp ON sp.id=l.sparepart_id
                LEFT JOIN servis s ON s.id=l.servis_id LEFT JOIN users u ON u.id=l.user_id WHERE l.created_at BETWEEN ? AND ? ORDER BY l.created_at DESC', $p);
        } else {
            $d['servis'] = $this->daftarServis('s.created_at BETWEEN ? AND ?', $p);
            $d['dibayar'] = array_column($b->semua('SELECT servis_id, total_dibayar FROM invoice'), 'total_dibayar', 'servis_id');
        }

        return $this->tampil('halaman/laporan', $d);
    }
}
