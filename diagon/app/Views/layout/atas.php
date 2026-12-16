<?php
$menu = [
    'pelanggan' => [['beranda', '/', 'Beranda', 'bi-house-door'], ['halaman/booking', 'booking', 'Booking Baru', 'bi-calendar2-plus'], ['halaman/kendaraan', 'kendaraan', 'Kendaraan Saya', 'bi-car-front'], ['halaman/riwayat', 'riwayat', 'Riwayat & Struk', 'bi-journal-bookmark']],
    'admin' => [['beranda', '/', 'Dashboard', 'bi-speedometer2'], ['halaman/antrean', 'antrean', 'Antrean Servis', 'bi-list-ol'], ['halaman/walkin', 'walkin', 'Walk-in / Urgent', 'bi-lightning-charge'], ['halaman/stok', 'stok', 'Sparepart', 'bi-box-seam'], ['halaman/pembayaran', 'pembayaran', 'Pembayaran', 'bi-coin'], ['halaman/master', 'master', 'Master Data', 'bi-gear-wide-connected']],
    'mekanik' => [['beranda', '/', 'Tugas Saya', 'bi-tools'], ['halaman/riwayat', 'riwayat', 'Riwayat Pekerjaan', 'bi-journal-bookmark'], ['halaman/stok', 'stok', 'Stok Sparepart', 'bi-box-seam']],
    'owner' => [['halaman/laporan', 'laporan', 'Laporan', 'bi-bar-chart-line'], ['halaman/master', 'master', 'Master Data', 'bi-gear-wide-connected']],
][$user['role']];
if ($user['role'] !== 'owner') {
    $menu[] = ['halaman/notifikasi', 'notifikasi', 'Notifikasi', 'bi-bell'];
}
?>
<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
<?= view('layout/kepala', ['judul' => $judul]) ?>
</head>
<body class="da-app">
<div class="d-lg-flex">
  <aside class="offcanvas-lg offcanvas-start da-sidebar" tabindex="-1" id="menu" aria-label="Menu utama">
    <div class="da-sidebar-isi">
      <button type="button" class="btn-close btn-close-white d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#menu" aria-label="Tutup menu"></button>
      <a href="<?= site_url('/') ?>" class="da-logo da-logo-sidebar"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Diagon Alley Automotive Workshop"></a>
      <div class="da-garis"><span>✦</span></div>
      <nav class="nav nav-pills flex-column gap-1">
        <?php foreach ($menu as [$kunci, $ke, $label, $ikon]): ?>
          <a class="nav-link <?= $halaman === $kunci ? 'active' : '' ?>" href="<?= site_url($ke) ?>">
            <i class="bi <?= $ikon ?>"></i> <span><?= $label ?></span>
            <?php if ($ke === 'notifikasi' && $belumDibaca): ?><span class="badge da-lencana da-merah ms-auto"><?= $belumDibaca ?></span><?php endif ?>
          </a>
        <?php endforeach ?>
      </nav>
      <p class="da-moto">☾ Bengkel di gang yang tak pernah tidur ☽</p>
    </div>
  </aside>
  <div class="flex-grow-1 min-w-0">
    <nav class="navbar da-navbar sticky-top">
      <div class="container-fluid flex-nowrap gap-2">
        <button class="btn btn-outline-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-label="Buka menu"><i class="bi bi-list"></i></button>
        <a class="da-logo da-logo-nav d-lg-none" href="<?= site_url('/') ?>"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Beranda"></a>
        <span class="navbar-brand d-none d-sm-block me-auto"><?= esc($judul) ?></span>
        <div class="d-flex align-items-center gap-2 ms-auto">
          <div class="text-end small lh-sm da-akun"><strong><?= esc($user['nama']) ?></strong><br><span><?= ucfirst($user['role']) ?></span></div>
          <form method="post" action="<?= site_url('keluar') ?>"><?= token() ?><button class="btn btn-sm btn-outline-light"><i class="bi bi-box-arrow-right"></i> Keluar</button></form>
        </div>
      </div>
    </nav>
    <main class="container-fluid p-3 p-lg-4">
      <h1 class="da-judul"><?= esc($judul) ?></h1>
      <?= view('layout/pesan') ?>
