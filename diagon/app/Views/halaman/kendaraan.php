<?= panel('Daftar kendaraan', 'bi-car-front') ?>
<?php
$baris = [];
foreach ($kendaraan as $k) {
    $f = 'kend' . (int) $k['id'];
    echo '<form id="' . $f . '" method="post" action="' . site_url('aksi/kendaraan') . '">' . token()
        . '<input type="hidden" name="id" value="' . (int) $k['id'] . '"></form>';
    $hapus = 'hkend' . (int) $k['id'];
    $baris[] = [
        '<strong>' . esc($k['plat_nomor']) . '</strong>',
        '<div class="d-flex gap-2"><input class="form-control form-control-sm" form="' . $f . '" name="plat" value="' . esc($k['plat_nomor']) . '" aria-label="Plat nomor" required>'
            . '<input class="form-control form-control-sm" form="' . $f . '" name="merek" value="' . esc($k['merek_model']) . '" aria-label="Merek dan model" required>'
            . '<button class="btn btn-sm btn-outline-primary" type="submit" form="' . $f . '">Simpan</button></div>',
        '<form id="' . $hapus . '" method="post" action="' . site_url('aksi/hapuskendaraan') . '" onsubmit="return confirm(\'Hapus kendaraan ini?\')">'
            . token() . '<input type="hidden" name="id" value="' . (int) $k['id'] . '"></form>'
            . '<button class="btn btn-sm btn-outline-danger" type="submit" form="' . $hapus . '">Hapus</button>',
    ];
}
echo tabel(['Plat nomor', 'Edit kendaraan', 'Aksi'], $baris, 'Belum ada kendaraan.');
?>
<?= tutup() ?>
<?= panel('Tambah kendaraan', 'bi-plus-circle') ?>
<form method="post" action="<?= site_url('aksi/kendaraan') ?>" class="row g-3 align-items-end">
  <?= token() ?>
  <div class="col-md-4"><label class="form-label" for="plat">Plat nomor</label><input class="form-control" id="plat" name="plat" required></div>
  <div class="col-md-5"><label class="form-label" for="merek">Merek dan model</label><input class="form-control" id="merek" name="merek" required></div>
  <div class="col-md-3"><button class="btn btn-primary w-100">Tambah</button></div>
</form>
<?= tutup() ?>
