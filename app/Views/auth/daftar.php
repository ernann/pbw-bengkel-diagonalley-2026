<!doctype html>
<html lang="id">
<head><?= view('layout/kepala', ['judul' => 'Daftar']) ?></head>
<body class="da-gerbang">
<div class="da-bintang"></div>
<main class="container">
  <div class="card da-pintu mx-auto da-sempit">
    <div class="da-form-masuk">
      <div class="da-logo da-logo-daftar"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Diagon Alley Automotive Workshop"></div>
      <h1 class="text-center">Daftar Pelanggan</h1>
      <?= view('layout/pesan') ?>
      <form method="post" action="<?= site_url('daftar') ?>">
        <?= token() ?>
        <?php foreach ([['nama', 'Nama lengkap', 'text'], ['username', 'Username', 'text'], ['email', 'Email', 'email'], ['no_hp', 'Nomor HP', 'tel']] as [$n, $l, $t]): ?>
          <label class="form-label" for="<?= $n ?>"><?= $l ?></label>
          <input class="form-control mb-3" type="<?= $t ?>" id="<?= $n ?>" name="<?= $n ?>" value="<?= old($n) ?>" required>
        <?php endforeach ?>
        <label class="form-label" for="password">Password (minimal 8 karakter)</label>
        <input class="form-control mb-4" type="password" id="password" name="password" minlength="8" required autocomplete="new-password">
        <button class="btn btn-primary btn-lg w-100"><i class="bi bi-feather"></i> Daftar</button>
      </form>
      <p class="mt-3 mb-0 text-center">Sudah punya akun? <a href="<?= site_url('login') ?>">Masuk</a></p>
    </div>
  </div>
</main>
</body>
</html>
