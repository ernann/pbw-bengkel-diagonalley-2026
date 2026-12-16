<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use App\Libraries\Gagal;
use App\Libraries\LaporanOwner;
use App\Models\InvoiceModel;
use App\Models\JasaModel;
use App\Models\KonfigurasiPembayaranModel;
use App\Models\KendaraanModel;
use App\Models\NotificationModel;
use App\Models\PembayaranModel;
use App\Models\QcServisModel;
use App\Models\RekomendasiServisModel;
use App\Models\RekeningBankModel;
use App\Models\RiwayatStatusModel;
use App\Models\ServisModel;
use App\Models\SparepartModel;
use App\Models\StokLogModel;
use App\Models\UserModel;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Semua halaman tampilan (GET). */
class Halaman extends Dasar
{
    private function mekanik(): array
    {
        return (new UserModel($this->db))->mechanicsWithActiveWorkload();
    }

    public function beranda()
    {
        if ($r = $this->cek()) {
            return $r;
        }
        if ($this->user['role'] === 'owner') {
            return redirect()->to(site_url('laporan'));
        }
        $uid = $this->user['id'];
        $bookingMasuk = [];
        $tglJadwal = (string) $this->request->getGet('tgl');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglJadwal)) {
            $tglJadwal = date('Y-m-d');
        }
        $tanggalJadwal = \DateTimeImmutable::createFromFormat('!Y-m-d', $tglJadwal);
        if (! $tanggalJadwal || $tanggalJadwal->format('Y-m-d') !== $tglJadwal) {
            $tglJadwal = date('Y-m-d');
        }
        $servisModel = new ServisModel($this->db);
        switch ($this->user['role']) {
            case 'admin':
                $semua = $servisModel->activeForAdmin();
                $bookingMasuk = $servisModel->waitingForAdmin();
                $kartu = [
                    ['Booking menunggu', ['Waiting'], 'bi-hourglass-split'],
                    ['Antrean & estimasi', ['Assigned', 'Inspection', 'Estimation'], 'bi-search'],
                    ['Dikerjakan', ['In Progress', 'Waiting for Parts'], 'bi-tools'],
                    ['Perlu verifikasi', ['Admin Review'], 'bi-patch-check'],
                    ['Siap diambil', ['Ready for Pickup'], 'bi-key'],
                ];
                $kartu = array_map(fn ($k) => [$k[0], count(array_filter($semua, fn ($s) => in_array($s['status'], $k[1], true))), $k[2]], $kartu);
                array_unshift($kartu, ['Booking masuk', count($bookingMasuk), 'bi-calendar2-plus']);
                $tipis = (new SparepartModel($this->db))->lowStockActive();
                $judul = 'Dashboard Admin';
                break;
            case 'mekanik':
                $milik = $servisModel->forMechanic((int) $uid);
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
                $milik = $servisModel->forCustomer((int) $uid);
                $semua = array_filter($milik, fn ($s) => ! in_array($s['status'], ['Completed', 'Cancelled'], true));
                $kartu = [
                    ['Servis aktif', count($semua), 'bi-tools'],
                    ['Total booking', count($milik), 'bi-journal-text'],
                    ['Servis selesai', count(array_filter($milik, fn ($s) => $s['status'] === 'Completed')), 'bi-award'],
                ];
                $judul = 'Selamat datang, ' . $this->user['nama'];
        }

        $jadwal = $this->user['role'] === 'admin'
            ? $this->bengkel->jadwalMekanik($tglJadwal)
            : [];

        return $this->tampil('halaman/beranda', [
            'judul' => $judul,
            'kartu' => $kartu,
            'servis' => $semua,
            'tipis' => $tipis ?? null,
            'bookingMasuk' => $bookingMasuk,
            'jadwal' => $jadwal,
            'tglJadwal' => $tglJadwal,
            'halaman' => 'beranda',
        ]);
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
            'kendaraan' => (new KendaraanModel($this->db))->forUser((int) $this->user['id']),
        ]);
    }

    public function kendaraan()
    {
        return $this->cek('pelanggan') ?? $this->tampil('halaman/kendaraan', [
            'judul' => 'Kendaraan Saya',
            'kendaraan' => (new KendaraanModel($this->db))->forUser((int) $this->user['id']),
        ]);
    }

    public function riwayat()
    {
        return $this->cek('pelanggan', 'mekanik') ?? $this->tampil('halaman/riwayat', [
            'judul' => $this->user['role'] === 'mekanik' ? 'Riwayat Pekerjaan' : 'Riwayat & Struk',
            'servis' => (new ServisModel($this->db))->historyFor($this->user['role'], (int) $this->user['id']),
        ]);
    }

    public function antrean()
    {
        if ($r = $this->cek('admin')) {
            return $r;
        }
        $q = trim((string) $this->request->getGet('q'));
        $lingkup = $this->request->getGet('lingkup') === 'semua' ? 'semua' : 'aktif';
        return $this->tampil('halaman/antrean', ['judul' => 'Antrean Servis', 'q' => $q, 'lingkup' => $lingkup,
            'servis' => (new ServisModel($this->db))->queue($lingkup === 'aktif', $q)]);
    }

    public function walkin()
    {
        return $this->cek('admin') ?? $this->tampil('halaman/walkin', ['judul' => 'Walk-in / Urgent', 'mekanik' => $this->mekanik()]);
    }

    public function jadwalMekanikJson()
    {
        if ($r = $this->cek('admin', 'owner')) {
            return $r;
        }
        $tgl = (string) $this->request->getGet('tgl');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            $tgl = date('Y-m-d');
        }
        $tanggal = \DateTimeImmutable::createFromFormat('!Y-m-d', $tgl);
        if (! $tanggal || $tanggal->format('Y-m-d') !== $tgl) {
            $tgl = date('Y-m-d');
        }

        return $this->response->setJSON([
            'tanggal' => $tgl,
            'jadwal' => $this->bengkel->jadwalMekanik($tgl),
        ]);
    }


    public function stok()
    {
        return $this->cek('admin', 'mekanik') ?? $this->tampil('halaman/stok', [
            'judul' => 'Stok Sparepart',
            'stok' => (new SparepartModel($this->db))->stockSummary(),
            'log' => (new StokLogModel($this->db))->latestWithNames(),
        ]);
    }

    public function pembayaran()
    {
        if ($r = $this->cek('admin')) {
            return $r;
        }
        $invoices = (new InvoiceModel($this->db))->totalsByService();

        return $this->tampil('halaman/pembayaran', [
            'judul' => 'Pembayaran',
            'tagihan' => (new ServisModel($this->db))->readyForPickup(),
            'invoice' => array_column($invoices, null, 'servis_id'),
            'konfigurasiPembayaran' => (new KonfigurasiPembayaranModel($this->db))->getConfiguration(),
            'rekeningBank' => (new RekeningBankModel($this->db))->activeAccounts(),
            'menunggu' => (new PembayaranModel($this->db))->pendingForAdmin(),
            'bayar' => (new PembayaranModel($this->db))->recentWithReceipt(),
        ]);
    }

    public function master()
    {
        if ($r = $this->cek('admin', 'owner')) {
            return $r;
        }
        $tab = $this->request->getGet('tab');
        $tab = in_array($tab, ['kendaraan', 'sparepart', 'jasa', 'pengguna', 'pembayaran'], true) ? $tab : 'sparepart';
        $data = match ($tab) {
            'kendaraan' => (new KendaraanModel($this->db))->allWithOwner(),
            'sparepart' => (new SparepartModel($this->db))->allForMaster(),
            'jasa' => (new JasaModel($this->db))->allByName(),
            'pengguna' => (new UserModel($this->db))->allForMaster(),
            default => [],
        };

        return $this->tampil('halaman/master', [
            'judul' => 'Master Data',
            'tab' => $tab,
            'data' => $data,
            'pelanggan' => ($this->user['role'] === 'admin' && $tab === 'kendaraan')
                ? (new UserModel($this->db))->customersForMaster()
                : [],
            'konfigurasiPembayaran' => (new KonfigurasiPembayaranModel($this->db))->getConfiguration(),
            'rekeningBank' => (new RekeningBankModel($this->db))->allAccounts(),
        ]);
    }

    public function notifikasi()
    {
        return $this->cek('admin', 'mekanik', 'pelanggan') ?? $this->tampil('halaman/notifikasi', [
            'judul' => 'Notifikasi',
            'notif' => (new NotificationModel($this->db))->allForUserWithService((int) $this->user['id']),
        ]);
    }

    public function buka($id)
    {
        if ($r = $this->cek()) {
            return $r;
        }
        $n = $this->notifications->findForUser((int) $id, (int) $this->user['id']);
        if (! $n) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->notifications->markAsReadForUser((int) $n['id'], (int) $this->user['id']);

        return redirect()->to(site_url($n['servis_id'] ? 'servis/' . $n['servis_id'] : 'notifikasi'));
    }

    public function servis($id)
    {
        if ($r = $this->cek()) {
            return $r;
        }
        $s = (new ServisModel($this->db))->findDetailed((int) $id);
        if (! $s || ! $this->bengkel->bolehLihat($s)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->tampil('servis/detail', [
            'judul' => $s['no_wo'], 's' => $s,
            'items' => $this->bengkel->items((int) $s['id']),
            'kurang' => $this->bengkel->kurang((int) $s['id']),
            'inv' => $this->bengkel->invoice((int) $s['id']),
            'konfigurasiPembayaran' => (new KonfigurasiPembayaranModel($this->db))->getConfiguration(),
            'rekeningBank' => (new RekeningBankModel($this->db))->activeAccounts(),
            'qc' => (new QcServisModel($this->db))->forService((int) $s['id']),
            'log' => (new RiwayatStatusModel($this->db))->forService((int) $s['id']),
            'mekanik' => $this->mekanik(),
            'jasa' => (new JasaModel($this->db))->activeByName(),
            'sparepart' => (new SparepartModel($this->db))->activeCatalog(),
            'halaman' => 'servis',
        ]);
    }

    public function qris()
    {
        if ($r = $this->cek('admin', 'pelanggan', 'owner')) {
            return $r;
        }

        $konfigurasi = (new KonfigurasiPembayaranModel($this->db))->getConfiguration();

        return $this->gambarPembayaran($konfigurasi['qris_file'] ?? null, 'qris');
    }

    public function bukti($id)
    {
        if ($r = $this->cek('admin', 'pelanggan')) {
            return $r;
        }
        $customerId = $this->user['role'] === 'pelanggan' ? (int) $this->user['id'] : null;
        $p = (new PembayaranModel($this->db))->fileForServicePayment((int) $id, $customerId);
        if (! $p || ! $p['bukti_file']) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->gambarPembayaran($p['bukti_file'], 'bukti');
    }

    private function gambarPembayaran(?string $nama, string $jenis)
    {
        $pola = $jenis === 'qris' ? '/^qris_[a-f0-9]{32}\.(jpg|png)$/' : '/^bukti_[a-f0-9]{32}\.(jpg|png)$/';
        if (! $nama || ! preg_match($pola, $nama)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'pembayaran' . DIRECTORY_SEPARATOR . $nama;
        if (! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $konten = file_get_contents($path);
        if ($konten === false) {
            throw new \RuntimeException('File pembayaran tidak dapat dibaca.');
        }

        return $this->response
            ->setHeader('Content-Type', str_ends_with($nama, '.png') ? 'image/png' : 'image/jpeg')
            ->setHeader('Content-Disposition', 'inline; filename="' . $nama . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody($konten);
    }

    public function laporan()
    {
        if ($r = $this->cek('owner')) {
            return $r;
        }
        try {
            $rentang = $this->rentangLaporan();
        } catch (Gagal $e) {
            return redirect()->to(site_url('laporan'))->withInput()->with('galat', $e->getMessage());
        }
        $jenis = in_array($this->request->getGet('jenis'), ['pendapatan', 'servis', 'sparepart', 'booking'], true)
            ? $this->request->getGet('jenis')
            : 'pendapatan';
        $kelompok = match ($rentang['periode']) {
            'hari' => 'harian',
            'tahun' => 'bulanan',
            default => 'harian',
        };
        $p = [$rentang['awal'] . ' 00:00:00', (new \DateTimeImmutable($rentang['akhir']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00'];
        $dataLaporan = (new LaporanOwner($this->db))->ambil($rentang);
        $d = [
            'judul' => 'Laporan Owner',
            'jenis' => $jenis,
            'kelompok' => $kelompok,
            'periode' => $rentang['periode'],
            'dari' => $rentang['awal'],
            'sampai' => $rentang['akhir'],
            'rentangLabel' => $rentang['label'],
            'ringkasan' => $dataLaporan['ringkasan'],
            'grafik' => $dataLaporan['grafik'],
            'transaksiExcel' => $dataLaporan['transaksi'],
            'bookingExcel' => $dataLaporan['booking'],
            'pembayaranExcel' => $dataLaporan['pembayaran'],
            'jasaExcel' => $dataLaporan['jasa'],
            'sparepartExcel' => $dataLaporan['sparepart'],
        ];

        if ($jenis === 'pendapatan') {
            $d['bayar'] = (new PembayaranModel($this->db))->paymentDetailsBetween($p[0], $p[1]);
            $d['piutang'] = (new InvoiceModel($this->db))->unpaidSummary();
        } elseif ($jenis === 'servis') {
            $d['servis'] = (new ServisModel($this->db))->createdBetween($p[0], $p[1]);
            $d['total'] = array_column((new InvoiceModel($this->db))->totalsByServiceForReport(), 'total', 'servis_id');
            $d['pekerjaan'] = (new RekomendasiServisModel($this->db))->acceptedWorkBetween($p[0], $p[1]);
            $waktu = [];
            foreach ((new RiwayatStatusModel($this->db))->serviceTimestampsBetween($p[0], $p[1]) as $x) {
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
            $d['stok'] = (new StokLogModel($this->db))->stockSummaryBetween($p[0], $p[1]);
            $d['log'] = (new StokLogModel($this->db))->betweenWithNames($p[0], $p[1]);
        } else {
            $d['servis'] = (new ServisModel($this->db))->createdBetween($p[0], $p[1]);
            $d['dibayar'] = array_column((new InvoiceModel($this->db))->paidByService(), 'total_dibayar', 'servis_id');
        }

        return $this->tampil('halaman/laporan', $d);
    }

    public function exportExcel()
    {
        if ($r = $this->cek('owner')) {
            return $r;
        }
        try {
            $rentang = $this->rentangLaporan();
        } catch (Gagal $e) {
            return redirect()->to(site_url('laporan'))->withInput()->with('galat', $e->getMessage());
        }

        $laporan = new LaporanOwner($this->db);
        $buku = $laporan->spreadsheet($laporan->ambil($rentang));
        $nama = $this->namaFileLaporan($rentang);
        $penulis = new Xlsx($buku);
        ob_start();
        try {
            $penulis->save('php://output');
            $isi = ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            log_message('error', 'Gagal membuat XLSX laporan owner: {error}', ['error' => $e->getMessage()]);

            return redirect()->to(site_url('laporan'))->with('galat', 'File Excel gagal dibuat. Silakan coba kembali.');
        } finally {
            $buku->disconnectWorksheets();
        }

        return $this->response->download($nama, $isi, true);
    }

    private function rentangLaporan(): array
    {
        $periode = $this->request->getGet('periode');
        if (! in_array($periode, ['hari', 'minggu', 'bulan', 'tahun', 'rentang'], true)) {
            $periode = 'bulan';
        }

        $hariIni = new \DateTimeImmutable(date('Y-m-d'));
        if ($periode === 'hari') {
            $awal = $akhir = $hariIni;
        } elseif ($periode === 'minggu') {
            $awal = $hariIni->modify('monday this week');
            $akhir = $awal->modify('sunday this week');
        } elseif ($periode === 'tahun') {
            $awal = $hariIni->setDate((int) $hariIni->format('Y'), 1, 1);
            $akhir = $hariIni->setDate((int) $hariIni->format('Y'), 12, 31);
        } elseif ($periode === 'rentang') {
            $awalInput = (string) $this->request->getGet('dari');
            $akhirInput = (string) $this->request->getGet('sampai');
            $awal = \DateTimeImmutable::createFromFormat('!Y-m-d', $awalInput);
            $akhir = \DateTimeImmutable::createFromFormat('!Y-m-d', $akhirInput);
            if (! $awal || $awal->format('Y-m-d') !== $awalInput || ! $akhir || $akhir->format('Y-m-d') !== $akhirInput) {
                throw new Gagal('Pilih tanggal awal dan akhir yang valid.');
            }
            if ($awal > $akhir) {
                throw new Gagal('Tanggal awal tidak boleh melewati tanggal akhir.');
            }
        } else {
            $awal = $hariIni->modify('first day of this month');
            $akhir = $hariIni->modify('last day of this month');
        }

        $namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $label = match ($periode) {
            'hari' => $hariIni->format('d') . ' ' . $namaBulan[(int) $hariIni->format('n') - 1] . ' ' . $hariIni->format('Y'),
            'minggu' => $awal->format('d/m/Y') . ' - ' . $akhir->format('d/m/Y'),
            'bulan' => $namaBulan[(int) $hariIni->format('n') - 1] . ' ' . $hariIni->format('Y'),
            'tahun' => $hariIni->format('Y'),
            default => $awal->format('d/m/Y') . ' - ' . $akhir->format('d/m/Y'),
        };

        return ['periode' => $periode, 'awal' => $awal->format('Y-m-d'), 'akhir' => $akhir->format('Y-m-d'), 'label' => $label];
    }

    private function namaFileLaporan(array $rentang): string
    {
        $namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        if ($rentang['periode'] === 'tahun') {
            $nama = 'Laporan_Bengkel_' . $rentang['label'];
        } elseif ($rentang['periode'] === 'bulan') {
            $waktu = strtotime($rentang['awal']);
            $nama = 'Laporan_Bengkel_' . $namaBulan[(int) date('n', $waktu) - 1] . '_' . date('Y', $waktu);
        } else {
            $nama = 'Laporan_Bengkel_' . $rentang['awal'] . '_sampai_' . $rentang['akhir'];
        }

        return $nama . '.xlsx';
    }
}
