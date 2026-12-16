<?= panel('Urgent didahulukan', 'bi-list-ol') ?>
<form class="row g-2 mb-3" method="get" action="<?= site_url('antrean') ?>">
  <div class="col-md-5"><input class="form-control" name="q" value="<?= esc($q) ?>" placeholder="Cari plat atau nomor WO" aria-label="Cari"></div>
  <div class="col-md-3"><select class="form-select" name="lingkup" aria-label="Lingkup"><option value="aktif">Servis aktif</option><option value="semua" <?= $lingkup === 'semua' ? 'selected' : '' ?>>Semua servis</option></select></div>
  <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search"></i> Cari</button></div>
</form>
<?= tabelServis($servis, true) ?>
<?= tutup() ?>
