<?= panel('Jadwalkan servis', 'bi-calendar2-plus') ?>
<form method="post" action="<?= site_url('aksi/booking') ?>" class="row g-3">
  <?= token() ?>
  <div class="col-12"><label class="form-label" for="kendaraan_id">Kendaraan</label>
    <select class="form-select" name="kendaraan_id" id="kendaraan_id">
      <?php foreach ($kendaraan as $k): ?><option value="<?= (int) $k['id'] ?>" data-plat="<?= esc($k['plat_nomor'], 'attr') ?>" data-merek="<?= esc($k['merek_model'], 'attr') ?>"><?= esc($k['plat_nomor'] . ' · ' . $k['merek_model']) ?></option><?php endforeach ?>
      <option value="0" <?= empty($kendaraan) ? 'selected' : '' ?>>+ Kendaraan baru (isi di bawah)</option>
    </select></div>
  <div class="col-12 d-none" id="kendaraanOtoma" aria-live="polite">
    <div class="alert alert-success mb-0">
      <div><strong>Plat nomor:</strong> <span id="kendaraanPlat"></span></div>
      <div><strong>Merek dan model:</strong> <span id="kendaraanMerek"></span></div>
    </div>
  </div>
  <div class="col-md-6 d-none kendaraan-baru"><label class="form-label" for="plat">Plat nomor (kendaraan baru)</label><input class="form-control" id="plat" name="plat" value="<?= old('plat') ?>" placeholder="B 1234 ABC"></div>
  <div class="col-md-6 d-none kendaraan-baru"><label class="form-label" for="merek">Merek dan model (kendaraan baru)</label><input class="form-control" id="merek" name="merek" value="<?= old('merek') ?>" placeholder="Toyota Avanza"></div>
  <div class="col-md-6"><label class="form-label" for="tglBooking">Tanggal</label><input class="form-control" type="date" id="tglBooking" name="tgl" data-url="<?= site_url('booking') ?>" value="<?= esc($tgl) ?>" min="<?= date('Y-m-d') ?>" required></div>
  <div class="col-md-6"><label class="form-label" for="slotJam">Jam</label>
    <select class="form-select" id="slotJam" name="slot_id" required>
      <option value="">Pilih jam</option>
      <?php foreach ($slot as $s): $mati = $s['penuh'] || $s['lewat']; ?>
        <option value="<?= (int) $s['id'] ?>" <?= $mati ? 'disabled' : '' ?>><?= esc($s['jam']) ?><?= $s['penuh'] ? ' (penuh)' : ($s['lewat'] ? ' (lewat)' : '') ?></option>
      <?php endforeach ?>
    </select></div>
  <div class="col-12"><label class="form-label" for="keluhan">Keluhan</label><textarea class="form-control" id="keluhan" name="keluhan" rows="3" required><?= old('keluhan') ?></textarea></div>
  <div class="col-12"><button class="btn btn-primary"><i class="bi bi-send"></i> Kirim booking</button></div>
</form>
<?= tutup() ?>
