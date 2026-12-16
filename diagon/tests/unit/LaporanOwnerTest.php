<?php

use App\Libraries\LaporanOwner;
use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * @internal
 */
final class LaporanOwnerTest extends CIUnitTestCase
{
    public function testDatabaseReportProducesReadableWorkbookWithoutCountingInvoicesTwice(): void
    {
        $db = \Config\Database::connect('default');
        $rentang = [
            'periode' => 'rentang',
            'awal' => '2000-01-01',
            'akhir' => date('Y-m-d'),
            'label' => 'Pengujian',
        ];
        $laporan = new LaporanOwner($db);
        $data = $laporan->ambil($rentang);
        $expected = $db->query(
            "SELECT COALESCE(SUM(nominal),0) AS total, COUNT(DISTINCT invoice_id) AS transaksi
            FROM pembayaran
            WHERE status_verifikasi='Dikonfirmasi' AND dibatalkan_at IS NULL
                AND dibayar_at>=? AND dibayar_at<?",
            [$rentang['awal'] . ' 00:00:00', (new DateTimeImmutable($rentang['akhir']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00']
        )->getRowArray();

        $this->assertSame((float) $expected['total'], $data['ringkasan']['pendapatan']);
        $this->assertSame((int) $expected['transaksi'], $data['ringkasan']['transaksi']);
        $this->assertEquals($data['ringkasan']['pendapatan'], array_sum($data['grafik']['nilai']));

        $hariIni = new DateTimeImmutable('today');
        $senin = $hariIni->modify('monday this week');
        $periodeUji = [
            ['hari', $hariIni, $hariIni, 24],
            ['minggu', $senin, $senin->modify('sunday this week'), 7],
            ['bulan', $hariIni->modify('first day of this month'), $hariIni->modify('last day of this month'), (int) $hariIni->format('t')],
            ['tahun', $hariIni->setDate((int) $hariIni->format('Y'), 1, 1), $hariIni->setDate((int) $hariIni->format('Y'), 12, 31), 12],
            ['rentang', $hariIni->modify('-13 days'), $hariIni, 14],
        ];
        foreach ($periodeUji as [$jenis, $awal, $akhir, $jumlahTitik]) {
            $dataPeriode = $laporan->ambil([
                'periode' => $jenis,
                'awal' => $awal->format('Y-m-d'),
                'akhir' => $akhir->format('Y-m-d'),
                'label' => $jenis,
            ]);
            $this->assertCount($jumlahTitik, $dataPeriode['grafik']['label']);
            $this->assertEquals($dataPeriode['ringkasan']['pendapatan'], array_sum($dataPeriode['grafik']['nilai']));
        }

        $file = WRITEPATH . 'laporan-owner-' . bin2hex(random_bytes(6)) . '.xlsx';
        $buku = $laporan->spreadsheet($data);
        try {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($buku))->save($file);
            $dibaca = IOFactory::load($file);
            $this->assertSame([
                'Ringkasan Laporan',
                'Data Transaksi',
                'Data Booking',
                'Data Pembayaran',
                'Rekap Jasa Servis',
                'Rekap Sparepart',
            ], $dibaca->getSheetNames());
            $this->assertSame('Total pendapatan', $dibaca->getSheet(0)->getCell('A5')->getValue());
            $this->assertSame('ID Transaksi', $dibaca->getSheet(1)->getCell('A4')->getValue());
            $this->assertSame('ID Booking', $dibaca->getSheet(2)->getCell('A4')->getValue());
            $this->assertSame('ID Pembayaran', $dibaca->getSheet(3)->getCell('A4')->getValue());
            $this->assertSame('"Rp" #,##0', $dibaca->getSheet(0)->getStyle('B5')->getNumberFormat()->getFormatCode());
            $this->assertSame('A5', $dibaca->getSheet(1)->getFreezePane());
            $this->assertSame('A4:J' . max(4, 4 + count($data['transaksi'])), $dibaca->getSheet(1)->getAutoFilter()->getRange());
        } finally {
            $buku->disconnectWorksheets();
            if (isset($dibaca)) {
                $dibaca->disconnectWorksheets();
            }
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}
