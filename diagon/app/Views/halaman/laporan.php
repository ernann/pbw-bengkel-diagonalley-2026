<?php
$excelUrl = site_url('laporan/excel') . '?' . http_build_query([
    'jenis' => $jenis,
    'periode' => $periode,
    'dari' => $dari,
    'sampai' => $sampai,
]);
$chartLabels = json_encode($grafik['label'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$chartValues = json_encode($grafik['nilai'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<form class="card da-panel mb-4 d-print-none" method="get" action="<?= site_url('laporan') ?>" id="filterLaporan">
  <div class="card-body row g-3 align-items-end">
    <div class="col-md-3">
      <label class="form-label" for="periode">Periode</label>
      <select class="form-select" id="periode" name="periode">
        <?php foreach (['hari' => 'Hari ini', 'minggu' => 'Minggu ini', 'bulan' => 'Bulan ini', 'tahun' => 'Tahun ini', 'rentang' => 'Rentang tanggal khusus'] as $k => $label): ?>
          <option value="<?= $k ?>" <?= $periode === $k ? 'selected' : '' ?>><?= esc($label) ?></option>
        <?php endforeach ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="jenis">Rincian laporan</label>
      <select class="form-select" id="jenis" name="jenis">
        <?php foreach (['pendapatan' => 'Pendapatan', 'servis' => 'Servis', 'sparepart' => 'Sparepart', 'booking' => 'Booking & pelanggan'] as $k => $label): ?>
          <option value="<?= $k ?>" <?= $jenis === $k ? 'selected' : '' ?>><?= esc($label) ?></option>
        <?php endforeach ?>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label" for="dari">Dari</label>
      <input class="form-control" type="date" id="dari" name="dari" value="<?= esc($dari) ?>" <?= $periode !== 'rentang' ? 'disabled' : '' ?> required>
    </div>
    <div class="col-md-2">
      <label class="form-label" for="sampai">Sampai</label>
      <input class="form-control" type="date" id="sampai" name="sampai" value="<?= esc($sampai) ?>" <?= $periode !== 'rentang' ? 'disabled' : '' ?> required>
    </div>
    <div class="col-12 d-flex gap-2 flex-wrap">
      <button class="btn btn-primary" type="submit"><i class="bi bi-funnel"></i> Tampilkan</button>
      <button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-file-earmark-pdf"></i> Export PDF</button>
      <a class="btn btn-outline-primary" href="<?= esc($excelUrl) ?>"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
      <span class="badge da-lencana da-perak ms-auto align-self-center">Hanya lihat</span>
    </div>
  </div>
</form>

<p class="text-secondary">Periode laporan: <?= esc($rentangLabel) ?> (<?= tgl($dari, false) ?> sampai <?= tgl($sampai, false) ?>)</p>
<?php
$angka = function (array $k) {
    echo '<div class="row g-3 mb-4">';
    foreach ($k as [$label, $nilai, $ikon]) {
        echo '<div class="col-sm-6 col-xl-3"><div class="card da-angka h-100"><div class="card-body"><i class="bi ' . $ikon . '"></i><span>' . esc($label) . '</span><b>' . esc((string) $nilai) . '</b></div></div></div>';
    }
    echo '</div>';
};
$angka([
    ['Pendapatan terkonfirmasi', rp($ringkasan['pendapatan']), 'bi-coin'],
    ['Transaksi dibayar', number_format($ringkasan['transaksi'], 0, ',', '.'), 'bi-receipt'],
    ['Booking online', number_format($ringkasan['booking'], 0, ',', '.'), 'bi-calendar-check'],
    ['Booking selesai', number_format($ringkasan['selesai'], 0, ',', '.'), 'bi-award'],
]);
?>

<?php if ($jenis === 'pendapatan'): ?>
  <?= panel('Grafik Pendapatan', 'bi-bar-chart-line', 'da-grafik-pendapatan') ?>
    <p class="text-secondary">Pendapatan hanya mencakup pembayaran terkonfirmasi yang tidak dibatalkan. Nilai dikelompokkan sesuai rentang periode terpilih.</p>
    <?php if ((float) $ringkasan['pendapatan'] === 0.0): ?>
      <div class="alert alert-light border mb-0" role="status">Belum ada pendapatan terkonfirmasi pada periode yang dipilih.</div>
    <?php endif ?>
    <?php if ((float) $ringkasan['pendapatan'] !== 0.0): ?>
    <div style="position:relative;min-height:280px;height:clamp(280px,36vw,400px)">
      <canvas id="grafikPendapatan" role="img" aria-label="Diagram batang vertikal pendapatan bengkel dalam Rupiah"></canvas>
    </div>
    <?php endif ?>
  <?= tutup() ?>
  <?= panel('Ringkasan pendapatan', 'bi-cash-stack') ?>
    <?= tabel(['Indikator', 'Nilai'], [
        ['Total pendapatan terkonfirmasi', rp($ringkasan['pendapatan'])],
        ['Transaksi dengan pembayaran terkonfirmasi', number_format($ringkasan['transaksi'], 0, ',', '.')],
        ['Booking menunggu persetujuan', number_format($ringkasan['menunggu'], 0, ',', '.')],
        ['Booking disetujui', number_format($ringkasan['disetujui'], 0, ',', '.')],
        ['Booking dibatalkan', number_format($ringkasan['dibatalkan'], 0, ',', '.')],
        ['Pelanggan unik', number_format($ringkasan['pelanggan'], 0, ',', '.')],
        ['Jumlah servis', number_format($ringkasan['servis'], 0, ',', '.')],
    ]) ?>
  <?= tutup() ?>
  <?= panel('Rincian pembayaran', 'bi-receipt') ?>
    <?= tabel(['Waktu', 'Struk', 'Pelanggan', 'Metode', 'Nominal', 'Status'], array_map(
        fn ($p) => [
            tgl($p['dibayar_at']),
            esc($p['no_struk'] ?? '-'),
            esc($p['pelanggan']),
            esc($p['metode']),
            rp($p['nominal']),
            lencana($p['dibatalkan_at'] ? 'Dibatalkan' : $p['status_verifikasi']),
        ],
        $bayar
    ), 'Belum ada pembayaran pada periode ini.') ?>
  <?= tutup() ?>
<?php elseif ($jenis === 'servis'): ?>
  <?php
  $selesai = count(array_filter($servis, fn ($s) => in_array($s['status'], ['Ready for Pickup', 'Completed'], true)));
  $batal = count(array_filter($servis, fn ($s) => $s['status'] === 'Cancelled'));
  $angka([['Servis selesai', $selesai, 'bi-award'], ['Dalam proses', count($servis) - $selesai - $batal, 'bi-tools'], ['Dibatalkan', $batal, 'bi-x-circle']]);
  ?>
  <?= panel('Kinerja mekanik', 'bi-person-gear') ?>
    <?= tabel(['Mekanik', 'Ditangani', 'Selesai', 'Rata-rata waktu'], array_map(
        fn ($nama, $k) => [esc($nama), $k['ditangani'], $k['selesai'], $k['menit'] ? round(array_sum($k['menit']) / count($k['menit'])) . ' menit' : '-'],
        array_keys($kinerja),
        $kinerja
    )) ?>
  <?= tutup() ?>
  <?= panel('Jenis pekerjaan', 'bi-wrench') ?>
    <?= tabel(['Pekerjaan', 'Jumlah'], array_map(fn ($x) => [esc($x['nama']), (int) $x['n']], $pekerjaan)) ?>
  <?= tutup() ?>
  <?= panel('Riwayat servis', 'bi-journal-text') ?>
    <?= tabel(['WO', 'Tanggal', 'Pelanggan', 'Kendaraan', 'Status', 'Total'], array_map(
        fn ($s) => [esc($s['no_wo']), tgl($s['created_at'], false), esc($s['pelanggan']), esc($s['merek_model'] . ' · ' . $s['plat_nomor']), lencana($s['status']), isset($total[$s['id']]) ? rp($total[$s['id']]) : '-'],
        $servis
    )) ?>
  <?= tutup() ?>
<?php elseif ($jenis === 'sparepart'): ?>
  <?= panel('Stok sparepart', 'bi-box-seam') ?>
    <?= tabel(['Sparepart', 'Sisa saat ini', 'Masuk (periode)', 'Keluar (periode)', 'Status'], array_map(
        fn ($x) => [esc($x['nama']), (int) $x['stok'], (int) $x['masuk'], (int) $x['keluar'], lencana($x['stok'] <= $x['stok_minimum'] ? 'Menipis' : 'Aman')],
        $stok
    )) ?>
  <?= tutup() ?>
  <?= panel('Mutasi stok', 'bi-clock-history') ?>
    <?= view('halaman/log_stok', ['log' => $log]) ?>
  <?= tutup() ?>
<?php else: ?>
  <?php
  $online = array_filter($servis, fn ($s) => $s['jenis_kedatangan'] === 'Online');
  $pelanggan = [];
  foreach ($servis as $s) {
      if ($s['status'] === 'Cancelled') {
          continue;
      }
      $kunci = $s['pelanggan_id'] ?: 'w' . $s['no_hp_walkin'] . $s['nama_walkin'];
      $pelanggan[$kunci] ??= [$s['pelanggan'], 0, 0];
      $pelanggan[$kunci][1]++;
      $pelanggan[$kunci][2] += (float) ($dibayar[$s['id']] ?? 0);
  }
  $angka([
      ['Booking online', count($online), 'bi-calendar-check'],
      ['Disetujui', count(array_filter($online, fn ($s) => ! in_array($s['status'], ['Waiting', 'Cancelled'], true))), 'bi-check2-circle'],
      ['Walk-in', count($servis) - count($online), 'bi-lightning'],
  ]);
  ?>
  <?= panel('Pelanggan', 'bi-people') ?>
    <?= tabel(['Pelanggan', 'Jumlah servis', 'Total dibayar'], array_map(
        fn ($x) => [esc($x[0]), $x[1], rp($x[2])],
        array_values($pelanggan)
    )) ?>
  <?= tutup() ?>
<?php endif ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(() => {
  const form = document.getElementById('filterLaporan');
  const periode = document.getElementById('periode');
  const tanggal = [document.getElementById('dari'), document.getElementById('sampai')];
  periode.addEventListener('change', () => {
    const rentangKhusus = periode.value === 'rentang';
    tanggal.forEach((input) => { input.disabled = !rentangKhusus; });
    if (!rentangKhusus) form.requestSubmit();
  });
  tanggal.forEach((input) => {
    input.addEventListener('change', () => {
      if (!tanggal[0].disabled && !tanggal[0].value && !tanggal[1].value) return;
      if (tanggal[0].value && tanggal[1].value) form.requestSubmit();
    });
  });
  const jenis = document.getElementById('jenis');
  jenis.addEventListener('change', () => form.requestSubmit());
  const canvas = document.getElementById('grafikPendapatan');
  if (!canvas || !window.Chart) return;
  const formatter = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
  const context = canvas.getContext('2d');
  const gradient = context.createLinearGradient(0, 0, 0, canvas.height || 400);
  gradient.addColorStop(0, '#1b7f5a');
  gradient.addColorStop(1, '#14684a');
  const chartValues = <?= $chartValues ?: '[]' ?>;
  const chart = new Chart(canvas, {
    type: 'bar',
    data: {
      labels: <?= $chartLabels ?: '[]' ?>,
      datasets: [{
        label: 'Pendapatan',
        data: chartValues,
        backgroundColor: gradient,
        hoverBackgroundColor: '#14684a',
        borderColor: '#14684a',
        borderWidth: 1,
        borderRadius: 6,
        borderSkipped: false,
        maxBarThickness: 56,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: { duration: 700, easing: 'easeOutQuart' },
      interaction: { intersect: false, mode: 'index' },
      plugins: {
        legend: { display: false },
        tooltip: {
          displayColors: false,
          callbacks: {
            title: (items) => items.length ? items[0].label : '',
            label: (context) => 'Pendapatan: ' + formatter.format(context.parsed.y || 0),
          },
        },
      },
      scales: {
        x: {
          title: { display: true, text: 'Periode', color: '#4b5b54' },
          grid: { display: false },
          ticks: { color: '#4b5b54', maxRotation: 45, minRotation: 0, autoSkip: true, maxTicksLimit: 12 },
        },
        y: {
          beginAtZero: true,
          title: { display: true, text: 'Pendapatan (Rp)', color: '#4b5b54' },
          grid: { color: 'rgba(15, 42, 29, 0.08)' },
          ticks: { color: '#4b5b54', callback: (value) => formatter.format(value) },
        },
      },
    },
  });
  canvas.addEventListener('click', (event) => {
    const points = chart.getElementsAtEventForMode(event, 'nearest', { intersect: true }, true);
    if (points.length) {
      chart.tooltip.setActiveElements(
        [{ datasetIndex: points[0].datasetIndex, index: points[0].index }],
        { x: event.offsetX, y: event.offsetY },
      );
      chart.update();
    }
  });
})();
</script>
