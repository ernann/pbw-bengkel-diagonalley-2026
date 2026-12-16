<form class="card da-panel mb-4 d-print-none" method="get" action="<?= site_url('laporan') ?>"><div class="card-body row g-3 align-items-end">
  <?php foreach (['jenis' => ['Jenis laporan', ['pendapatan' => 'Pendapatan', 'servis' => 'Servis', 'sparepart' => 'Sparepart', 'booking' => 'Booking & pelanggan'], $jenis], 'kelompok' => ['Pengelompokan', ['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'], $kelompok]] as $n => [$l, $o, $v]): ?>
    <div class="col-md-3"><label class="form-label" for="<?= $n ?>"><?= $l ?></label><select class="form-select" id="<?= $n ?>" name="<?= $n ?>"><?php foreach ($o as $k => $t): ?><option value="<?= $k ?>" <?= $v === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach ?></select></div>
  <?php endforeach ?>
  <div class="col-md-2"><label class="form-label" for="dari">Dari</label><input class="form-control" type="date" id="dari" name="dari" value="<?= esc($dari) ?>"></div>
  <div class="col-md-2"><label class="form-label" for="sampai">Sampai</label><input class="form-control" type="date" id="sampai" name="sampai" value="<?= esc($sampai) ?>"></div>
  <div class="col-12 d-flex gap-2 flex-wrap"><button class="btn btn-primary">Tampilkan</button><button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak / PDF</button><span class="badge da-lencana da-perak ms-auto align-self-center">Hanya lihat</span></div>
</div></form>
<p class="text-secondary">Periode <?= tgl($dari, false) ?> sampai <?= tgl($sampai, false) ?></p>
<?php
$angka = function (array $k) { echo '<div class="row g-3 mb-4">'; foreach ($k as [$l, $v, $i]) { echo '<div class="col-sm-4"><div class="card da-angka h-100"><div class="card-body"><i class="bi ' . $i . '"></i><span>' . $l . '</span><b>' . esc((string) $v) . '</b></div></div></div>'; } echo '</div>'; };
if ($jenis === 'pendapatan') {
    $angka([['Pendapatan', rp(array_sum($grup)), 'bi-coin'], ['Struk terbit', $lunas, 'bi-receipt'], ['Belum lunas (semua waktu)', $piutang['n'] . ' · ' . rp($piutang['jml']), 'bi-hourglass']]);
    $maks = max(1, ...array_values($grup ?: [0]));
    echo panel('Pendapatan ' . $kelompok, 'bi-bar-chart-line');
    echo tabel(['Periode', 'Grafik', 'Pendapatan'], array_map(fn ($k, $v) => [esc($k), '<div class="progress da-batang"><div class="progress-bar" style="width:' . round($v / $maks * 100) . '%"></div></div>', rp($v)], array_keys($grup), $grup));
    echo tutup() . panel('Rincian pembayaran', 'bi-receipt');
    echo tabel(['Waktu', 'Struk', 'Pelanggan', 'Metode', 'Nominal'], array_map(fn ($p) => [tgl($p['dibayar_at']), esc($p['no_struk'] ?? '-'), esc($p['pelanggan']), esc($p['metode']), rp($p['nominal'])], $bayar));
    echo tutup();
} elseif ($jenis === 'servis') {
    $selesai = count(array_filter($servis, fn ($s) => in_array($s['status'], ['Ready for Pickup', 'Completed'], true)));
    $batal = count(array_filter($servis, fn ($s) => $s['status'] === 'Cancelled'));
    $angka([['Servis selesai', $selesai, 'bi-award'], ['Dalam proses', count($servis) - $selesai - $batal, 'bi-tools'], ['Dibatalkan', $batal, 'bi-x-circle']]);
    echo panel('Kinerja mekanik', 'bi-person-gear') . tabel(['Mekanik', 'Ditangani', 'Selesai', 'Rata-rata waktu'], array_map(fn ($n, $k) => [esc($n), $k['ditangani'], $k['selesai'], $k['menit'] ? round(array_sum($k['menit']) / count($k['menit'])) . ' menit' : '-'], array_keys($kinerja), $kinerja)) . tutup();
    echo panel('Jenis pekerjaan', 'bi-wrench') . tabel(['Pekerjaan', 'Jumlah'], array_map(fn ($x) => [esc($x['nama']), (int) $x['n']], $pekerjaan)) . tutup();
    echo panel('Riwayat servis', 'bi-journal-text') . tabel(['WO', 'Tanggal', 'Pelanggan', 'Kendaraan', 'Status', 'Total'], array_map(fn ($s) => [esc($s['no_wo']), tgl($s['created_at'], false), esc($s['pelanggan']), esc($s['merek_model'] . ' · ' . $s['plat_nomor']), lencana($s['status']), isset($total[$s['id']]) ? rp($total[$s['id']]) : '-'], $servis)) . tutup();
} elseif ($jenis === 'sparepart') {
    echo panel('Stok sparepart', 'bi-box-seam') . tabel(['Sparepart', 'Sisa saat ini', 'Masuk (periode)', 'Keluar (periode)', 'Status'], array_map(fn ($x) => [esc($x['nama']), (int) $x['stok'], (int) $x['masuk'], (int) $x['keluar'], lencana($x['stok'] <= $x['stok_minimum'] ? 'Menipis' : 'Aman')], $stok)) . tutup();
    echo panel('Mutasi stok', 'bi-clock-history') . view('halaman/log_stok', ['log' => $log]) . tutup();
} else {
    $online = array_filter($servis, fn ($s) => $s['jenis_kedatangan'] === 'Online');
    $angka([['Booking online', count($online), 'bi-calendar-check'], ['Diterima', count(array_filter($online, fn ($s) => $s['mekanik_id'])), 'bi-check2-circle'], ['Walk-in', count($servis) - count($online), 'bi-lightning']]);
    $p = [];
    foreach ($servis as $s) { if ($s['status'] === 'Cancelled') { continue; } $k = $s['pelanggan_id'] ?: 'w' . $s['no_hp_walkin'] . $s['nama_walkin']; $p[$k] ??= [$s['pelanggan'], 0, 0]; $p[$k][1]++; $p[$k][2] += (float) ($dibayar[$s['id']] ?? 0); }
    echo panel('Pelanggan', 'bi-people') . tabel(['Pelanggan', 'Jumlah servis', 'Total dibayar'], array_map(fn ($x) => [esc($x[0]), $x[1], rp($x[2])], array_values($p))) . tutup();
}
?>
