<!doctype html>
<html lang="id">
<head><?= view('layout/kepala', ['judul' => 'Masuk']) ?></head>
<body class="da-gerbang">
<div class="da-bintang"></div>
<main class="container">
  <div class="card da-pintu mx-auto">
    <div class="row g-0">
      <div class="col-lg-6 da-etalase">
        <div class="da-logo da-logo-login"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Diagon Alley Automotive Workshop"></div>
        <p>Perawatan kendaraan dengan ketelitian seorang ahli ramuan.</p>
        <?= view('auth/jalan') ?>
      </div>
      <div class="col-lg-6 da-form-masuk">
        <p class="da-ornamen">✦ ☾ ✦</p>
        <h1>Masuk ke Bengkel</h1>
        <p class="text-secondary">Booking, antrean, dan riwayat servis Anda.</p>
        <?= view('layout/pesan') ?>
        <form method="post" action="<?= site_url('login') ?>">
          <?= token() ?>
          <label class="form-label" for="username">Username</label>
          <div class="input-group mb-3"><span class="input-group-text"><i class="bi bi-person"></i></span><input class="form-control" id="username" name="username" value="<?= old('username') ?>" required autocomplete="username"></div>
          <label class="form-label" for="password">Password</label>
          <div class="input-group mb-4"><span class="input-group-text"><i class="bi bi-key"></i></span><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password"></div>
          <button class="btn btn-primary btn-lg w-100"><i class="bi bi-door-open"></i> Masuk</button>
        </form>
        <p class="mt-4 mb-0 text-center">Pelanggan baru? <a href="<?= site_url('daftar') ?>">Daftar akun</a></p>
      </div>
    </div>
  </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
