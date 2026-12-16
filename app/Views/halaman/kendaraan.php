<?= panel('Daftar kendaraan', 'bi-car-front') ?>
<?php $baris = []; foreach ($kendaraan as $k) {
    $baris[] = ['<strong>' . esc($k['plat_nomor']) . '</strong>',
        '<form method="post" action="' . site_url('aksi/kendaraan') . '" class="d-flex gap-2">' . token() . '<input type="hidden" name="id" value="' . (int) $k['id'] . '"><input class="form-control form-control-sm" name="merek" value="' . esc($k['merek_model']) . '" aria-label="Merek dan model" required><button class="btn btn-sm btn-outline-primary">Simpan</button></form>'];
} echo tabel(['Plat nomor', 'Merek dan model'], $baris); ?>
<?= tutup() ?>
<?= panel('Tambah kendaraan', 'bi-plus-circle') ?>
<form method="post" action="<?= site_url('aksi/kendaraan') ?>" class="row g-3 align-items-end">
  <?= token() ?>
  <div class="col-md-4"><label class="form-label" for="plat">Plat nomor</label><input class="form-control" id="plat" name="plat" required></div>
  <div class="col-md-5"><label class="form-label" for="merek">Merek dan model</label><input class="form-control" id="merek" name="merek" required></div>
  <div class="col-md-3"><button class="btn btn-primary w-100">Tambah</button></div>
</form>
<?= tutup() ?>
