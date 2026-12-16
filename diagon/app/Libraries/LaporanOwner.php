<?php

namespace App\Libraries;

use DatePeriod;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use App\Models\InvoiceItemModel;
use App\Models\InvoiceModel;
use App\Models\PembayaranModel;
use App\Models\ServisModel;

class LaporanOwner
{
    private const WAKTU_LABEL = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function __construct(private $db)
    {
    }

    public function ambil(array $rentang): array
    {
        $awal = $rentang['awal'] . ' 00:00:00';
        $akhir = (new DateTimeImmutable($rentang['akhir']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        $parameter = [$awal, $akhir];

        $pendapatan = (new PembayaranModel($this->db))->incomeSummaryBetween($awal, $akhir);
        $booking = (new ServisModel($this->db))->bookingSummaryBetween($awal, $akhir);

        return [
            'rentang' => $rentang,
            'ringkasan' => [
                'pendapatan' => (float) ($pendapatan['total'] ?? 0),
                'transaksi' => (int) ($pendapatan['transaksi'] ?? 0),
                'booking' => (int) ($booking['booking'] ?? 0),
                'menunggu' => (int) ($booking['menunggu'] ?? 0),
                'disetujui' => (int) ($booking['disetujui'] ?? 0),
                'selesai' => (int) ($booking['selesai'] ?? 0),
                'dibatalkan' => (int) ($booking['dibatalkan'] ?? 0),
                'pelanggan' => (int) ($booking['pelanggan'] ?? 0),
                'servis' => (int) ($booking['servis'] ?? 0),
            ],
            'grafik' => $this->grafik($rentang, $parameter),
            'transaksi' => (new InvoiceModel($this->db))->transactionsBetween($awal, $akhir),
            'booking' => (new ServisModel($this->db))->onlineBookingsBetween($awal, $akhir),
            'pembayaran' => (new PembayaranModel($this->db))->reportRowsBetween($awal, $akhir),
            'jasa' => (new InvoiceItemModel($this->db))->recapBetween('Jasa', $awal, $akhir),
            'sparepart' => (new InvoiceItemModel($this->db))->recapBetween('Sparepart', $awal, $akhir),
        ];
    }

    private function grafik(array $rentang, array $parameter): array
    {
        $rentangHari = (int) (new DateTimeImmutable($rentang['awal']))->diff(new DateTimeImmutable($rentang['akhir']))->days + 1;
        if ($rentang['periode'] === 'hari') {
            $kategori = 'jam';
            $bucket = array_fill_keys(array_map(fn ($jam) => str_pad((string) $jam, 2, '0', STR_PAD_LEFT), range(0, 23)), 0.0);
        } elseif ($rentang['periode'] === 'tahun' || $rentangHari > 31) {
            $kategori = 'bulan';
            $bucket = [];
            $bulan = (new DateTimeImmutable($rentang['awal']))->modify('first day of this month');
            $akhirBulan = (new DateTimeImmutable($rentang['akhir']))->modify('first day of this month');
            foreach (new DatePeriod($bulan, new \DateInterval('P1M'), $akhirBulan->modify('+1 month')) as $tanggal) {
                $bucket[$tanggal->format('Y-m')] = 0.0;
            }
        } else {
            $kategori = 'hari';
            $bucket = [];
            $awal = new DateTimeImmutable($rentang['awal']);
            $akhir = (new DateTimeImmutable($rentang['akhir']))->modify('+1 day');
            foreach (new DatePeriod($awal, new \DateInterval('P1D'), $akhir) as $tanggal) {
                $bucket[$tanggal->format('Y-m-d')] = 0.0;
            }
        }

        $baris = (new PembayaranModel($this->db))->incomeByPeriod(
            $rentang['periode'] === 'hari' ? 'hour' : ($kategori === 'bulan' ? 'month' : 'day'),
            $parameter[0],
            $parameter[1]
        );
        foreach ($baris as $barisPeriode) {
            if (array_key_exists((string) $barisPeriode['periode'], $bucket)) {
                $bucket[(string) $barisPeriode['periode']] = (float) $barisPeriode['pendapatan'];
            }
        }

        $label = [];
        foreach (array_keys($bucket) as $key) {
            if ($kategori === 'jam') {
                $label[] = $key . ':00';
            } elseif ($kategori === 'hari') {
                $label[] = date('d/m', strtotime($key));
            } else {
                $waktu = strtotime($key . '-01');
                $label[] = self::WAKTU_LABEL[(int) date('n', $waktu) - 1] . ' ' . date('Y', $waktu);
            }
        }

        return ['label' => $label, 'nilai' => array_values($bucket)];
    }

    public function spreadsheet(array $data): Spreadsheet
    {
        $buku = new Spreadsheet();
        $periode = $data['rentang']['label'];
        $ringkasan = $buku->getActiveSheet();
        $ringkasan->setTitle('Ringkasan Laporan');
        $ringkasan->mergeCells('A1:B1');
        $ringkasan->setCellValue('A1', 'LAPORAN BENGKEL DIAGON ALLEY');
        $ringkasan->mergeCells('A2:B2');
        $ringkasan->setCellValue('A2', 'Periode: ' . $periode);
        $ringkasan->fromArray([['Indikator', 'Nilai']], null, 'A4');
        $metrik = [
            ['Total pendapatan', $data['ringkasan']['pendapatan']],
            ['Total transaksi dibayar', $data['ringkasan']['transaksi']],
            ['Total booking online', $data['ringkasan']['booking']],
            ['Booking menunggu persetujuan', $data['ringkasan']['menunggu']],
            ['Booking disetujui', $data['ringkasan']['disetujui']],
            ['Booking selesai', $data['ringkasan']['selesai']],
            ['Booking dibatalkan', $data['ringkasan']['dibatalkan']],
            ['Jumlah pelanggan', $data['ringkasan']['pelanggan']],
            ['Jumlah servis', $data['ringkasan']['servis']],
        ];
        $ringkasan->fromArray($metrik, null, 'A5');
        $this->rapikanSheet($ringkasan, 'A1:B' . (4 + count($metrik)), 'A4:B4', 'A5', ['B5' => '"Rp" #,##0']);

        $transaksi = array_map(fn ($x) => [
            (int) $x['id'], $this->tanggalExcel($x['tanggal']), $x['pelanggan'], $x['kendaraan'],
            $x['plat_nomor'], $x['mekanik'], (float) $x['total_tagihan'], (float) $x['total_dibayar'],
            $x['status_bayar'], $x['metode'],
        ], $data['transaksi']);
        $this->sheetData($buku, 'Data Transaksi', 'Data Transaksi', $periode,
            ['ID Transaksi', 'Tanggal Transaksi', 'Nama Pelanggan', 'Kendaraan', 'Plat Nomor', 'Mekanik', 'Total Tagihan', 'Total Pembayaran', 'Status Pembayaran', 'Metode Pembayaran'],
            $transaksi, ['B' => 'dd/mm/yyyy hh:mm', 'G' => '"Rp" #,##0', 'H' => '"Rp" #,##0']);

        $bookings = array_map(fn ($x) => [
            (int) $x['id'], $this->tanggalExcel($x['tanggal_booking']), $this->tanggalExcel($x['dibuat']),
            $x['pelanggan'], $x['kendaraan'], $x['plat_nomor'], $x['keluhan'],
            $x['jam'] ? substr($x['jam'], 0, 5) : '-', $x['mekanik'], $x['status'],
        ], $data['booking']);
        $this->sheetData($buku, 'Data Booking', 'Data Booking', $periode,
            ['ID Booking', 'Tanggal Booking', 'Tanggal Dibuat', 'Nama Pelanggan', 'Kendaraan', 'Plat Nomor', 'Keluhan', 'Sesi Pelayanan', 'Mekanik', 'Status Booking'],
            $bookings, ['B' => 'dd/mm/yyyy', 'C' => 'dd/mm/yyyy hh:mm']);

        $pembayaran = array_map(fn ($x) => [
            (int) $x['id'], (int) $x['invoice_id'], $this->tanggalExcel($x['dibayar_at']),
            $x['metode'], (float) $x['nominal'], $x['status'],
        ], $data['pembayaran']);
        $this->sheetData($buku, 'Data Pembayaran', 'Data Pembayaran', $periode,
            ['ID Pembayaran', 'ID Transaksi', 'Tanggal Pembayaran', 'Metode Pembayaran', 'Nominal Pembayaran', 'Status Pembayaran'],
            $pembayaran, ['C' => 'dd/mm/yyyy hh:mm', 'E' => '"Rp" #,##0']);

        $jasa = array_map(fn ($x) => [$x['nama'], (int) $x['jumlah'], (float) $x['nilai']], $data['jasa']);
        $this->sheetData($buku, 'Rekap Jasa Servis', 'Rekap Jasa Servis', $periode,
            ['Nama Jasa', 'Jumlah Penggunaan', 'Total Nilai Jasa'], $jasa, ['C' => '"Rp" #,##0']);

        $sparepart = array_map(fn ($x) => [$x['nama'], (int) $x['jumlah'], (float) $x['nilai']], $data['sparepart']);
        $this->sheetData($buku, 'Rekap Sparepart', 'Rekap Sparepart', $periode,
            ['Nama Sparepart', 'Jumlah Penggunaan', 'Total Nilai Sparepart'], $sparepart, ['C' => '"Rp" #,##0']);

        return $buku;
    }

    private function sheetData(Spreadsheet $buku, string $nama, string $judul, string $periode, array $header, array $baris, array $format): void
    {
        $sheet = $buku->createSheet();
        $sheet->setTitle($nama);
        $kolomAkhir = Coordinate::stringFromColumnIndex(count($header));
        $sheet->mergeCells("A1:$kolomAkhir" . '1');
        $sheet->setCellValue('A1', mb_strtoupper($judul, 'UTF-8'));
        $sheet->mergeCells("A2:$kolomAkhir" . '2');
        $sheet->setCellValue('A2', 'Periode: ' . $periode);
        $sheet->fromArray([$header], null, 'A4');
        if ($baris) {
            $sheet->fromArray($baris, null, 'A5');
        }
        $barisAkhir = max(4, 4 + count($baris));
        $formatKolom = [];
        foreach ($format as $kolom => $kode) {
            $formatKolom[$kolom . '5:' . $kolom . $barisAkhir] = $kode;
        }
        $this->rapikanSheet($sheet, "A1:$kolomAkhir$barisAkhir", "A4:$kolomAkhir" . '4', 'A5', $formatKolom);
        $sheet->getStyle("A5:$kolomAkhir$barisAkhir")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle("A5:$kolomAkhir$barisAkhir")->getAlignment()->setWrapText(true);
    }

    private function rapikanSheet($sheet, string $rentang, string $header, string $beku, array $format): void
    {
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('0F2A1D');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('5D6762');
        $sheet->getStyle($header)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($header)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('14684A');
        $sheet->getStyle($rentang)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CFC6AB');
        $sheet->getStyle($header)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet->getRowDimension(4)->setRowHeight(30);
        $sheet->freezePane($beku);
        $selHeader = explode(':', $header, 2)[0];
        $selAkhir = explode(':', $rentang, 2)[1];
        $sheet->setAutoFilter($selHeader . ':' . $selAkhir);
        foreach (range('A', $sheet->getHighestColumn()) as $kolom) {
            $sheet->getColumnDimension($kolom)->setAutoSize(true);
        }
        foreach ($format as $sel => $kode) {
            $sheet->getStyle($sel)->getNumberFormat()->setFormatCode($kode);
        }
    }

    private function tanggalExcel(?string $tanggal): ?float
    {
        if (! $tanggal) {
            return null;
        }

        return ExcelDate::PHPToExcel(new DateTimeImmutable($tanggal));
    }

}
