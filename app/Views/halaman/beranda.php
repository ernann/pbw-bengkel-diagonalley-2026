<div class="row g-3 mb-4">
  <?php foreach ($kartu as [$label, $nilai, $ikon]): ?>
    <div class="col-6 col-md-4 col-xl"><div class="card da-angka h-100"><div class="card-body"><i class="bi <?= $ikon ?>"></i><span><?= esc($label) ?></span><b><?= esc($nilai) ?></b></div></div></div>
  <?php endforeach ?>
</div>
<?= panel($user['role'] === 'admin' ? 'Servis berjalan' : ($user['role'] === 'mekanik' ? 'Tugas berjalan' : 'Servis aktif'), 'bi-tools') ?>
  <?= tabelServis($servis) ?>
<?= tutup() ?>
<?php if ($tipis !== null): ?>
  <?= panel('Stok menipis', 'bi-exclamation-diamond') ?>
    <?php foreach ($tipis as $t): ?><span class="badge da-lencana da-merah me-1"><?= esc($t['nama']) ?>: <?= (int) $t['stok'] ?></span><?php endforeach ?>
    <?= $tipis ? '' : '<p class="da-kosong">Semua stok aman.</p>' ?>
  <?= tutup() ?>
<?php endif ?>
