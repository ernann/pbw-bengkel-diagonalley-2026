<?= panel('Pelanggan datang langsung atau kendaraan mogok', 'bi-lightning-charge') ?>
<form method="post" action="<?= site_url('aksi/walkin') ?>" class="row g-3">
  <?= token() ?>
  <div class="col-md-6"><label class="form-label" for="nama">Nama pelanggan</label><input class="form-control" id="nama" name="nama" value="<?= old('nama') ?>" required></div>
  <div class="col-md-6"><label class="form-label" for="no_hp">Nomor HP</label><input class="form-control" type="tel" id="no_hp" name="no_hp" value="<?= old('no_hp') ?>" required></div>
  <div class="col-md-6"><label class="form-label" for="plat">Plat nomor</label><input class="form-control" id="plat" name="plat" value="<?= old('plat') ?>" required></div>
  <div class="col-md-6"><label class="form-label" for="merek">Merek dan model</label><input class="form-control" id="merek" name="merek" value="<?= old('merek') ?>" required></div>
  <div class="col-md-6"><label class="form-label" for="tgl_walkin">Tanggal pelayanan</label><input class="form-control" type="date" id="tgl_walkin" name="tgl" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required></div>
  <div class="col-md-6"><label class="form-label" for="slot_walkin">Sesi pelayanan</label><select class="form-select" id="slot_walkin" name="slot_id" required><?php foreach ([1 => '08.00–10.00', 2 => '10.00–13.00', 3 => '13.00–15.00', 4 => '15.00–17.00'] as $id => $jam): ?><option value="<?= $id ?>"><?= 'Sesi ' . $id . ' · ' . $jam ?></option><?php endforeach ?></select></div>
  <div class="col-12"><label class="form-label" for="keluhan">Keluhan</label><textarea class="form-control" id="keluhan" name="keluhan" rows="3" required><?= old('keluhan') ?></textarea></div>
  <div class="col-md-6"><label class="form-label" for="mekanik_id">Langsung tugaskan mekanik</label><select class="form-select" id="mekanik_id" name="mekanik_id"><option value="">Nanti saja</option><?php foreach ($mekanik as $m): ?><option value="<?= (int) $m['id'] ?>"><?= esc($m['nama']) ?> (<?= (int) $m['aktif'] ?> tugas aktif)</option><?php endforeach ?></select></div>
  <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="urgent" name="urgent" value="1"><label class="form-check-label" for="urgent">Tandai urgent / kendaraan mogok</label></div></div>
  <div class="col-12"><button class="btn btn-primary">Catat dan masukkan ke antrean</button></div>
</form>
<?= tutup() ?>
