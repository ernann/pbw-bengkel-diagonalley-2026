<?php foreach (['ok' => ['alert-success', 'bi-stars'], 'galat' => ['alert-danger', 'bi-exclamation-triangle']] as $k => [$kelas, $ikon]): ?>
  <?php if (session()->getFlashdata($k)): ?>
    <div class="alert <?= $kelas ?> alert-dismissible fade show" role="alert">
      <i class="bi <?= $ikon ?>"></i> <?= esc(session()->getFlashdata($k)) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endif ?>
<?php endforeach ?>
