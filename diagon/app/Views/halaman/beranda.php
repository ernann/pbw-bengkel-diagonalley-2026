<div class="row g-3 mb-4">
  <?php foreach ($kartu as [$label, $nilai, $ikon]): ?>
    <div class="col-6 col-md-4 col-xl"><div class="card da-angka h-100"><div class="card-body"><i class="bi <?= $ikon ?>"></i><span><?= esc($label) ?></span><b><?= esc($nilai) ?></b></div></div></div>
  <?php endforeach ?>
</div>

<?php if ($user['role'] === 'admin' && $bookingMasuk): ?>
<?= panel('Booking Masuk', 'bi-calendar2-check') ?>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead><tr><th>ID Booking</th><th>Pelanggan</th><th>Kendaraan</th><th>Tanggal</th><th>Keluhan</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($bookingMasuk as $b): ?>
        <tr>
          <td><strong><?= esc($b['no_wo']) ?></strong></td>
          <td><?= esc($b['pelanggan']) ?></td>
          <td><?= esc($b['merek_model']) ?><br><small class="text-secondary"><?= esc($b['plat_nomor']) ?></small></td>
          <td><?= tgl($b['tgl_booking'] ?: $b['created_at'], false) ?></td>
          <td><?= esc($b['keluhan']) ?></td>
          <td><?= lencana($b['status']) ?></td>
          <td><button type="button" class="btn btn-sm btn-primary" data-buka-booking
            data-id="<?= (int) $b['id'] ?>" data-no-wo="<?= esc($b['no_wo'], 'attr') ?>"
            data-pelanggan="<?= esc($b['pelanggan'], 'attr') ?>" data-kendaraan="<?= esc($b['merek_model'], 'attr') ?>"
            data-plat="<?= esc($b['plat_nomor'], 'attr') ?>" data-keluhan="<?= esc($b['keluhan'], 'attr') ?>"
            data-tanggal="<?= esc($b['tgl_booking'] ?: date('Y-m-d'), 'attr') ?>" data-slot="<?= (int) $b['slot_id'] ?>"
            data-status="<?= esc($b['status'], 'attr') ?>">Buka</button></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
<?= tutup() ?>
<?php elseif ($user['role'] === 'admin'): ?>
<?= panel('Booking Masuk', 'bi-calendar2-check') ?>
  <p class="da-kosong mb-0">Tidak ada booking menunggu persetujuan.</p>
<?= tutup() ?>
<?php endif ?>

<?php if ($user['role'] === 'admin'): ?>
<div class="mb-4" id="dashboardJadwalMekanik">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
      <h2 class="h5 mb-1"><i class="bi bi-calendar2-week"></i> Jadwal dan Ketersediaan Mekanik</h2>
      <p class="text-secondary mb-0">Pantau jadwal pelayanan dan ketersediaan seluruh mekanik berdasarkan tanggal dan sesi pekerjaan.</p>
    </div>
    <div>
      <label class="form-label" for="tglJadwalDashboard">Tanggal</label>
      <input class="form-control" type="date" id="tglJadwalDashboard" value="<?= esc($tglJadwal) ?>">
    </div>
  </div>
  <div class="d-flex flex-wrap gap-3 mb-3 da-keterangan-status">
    <span><i class="da-dot da-dot-tersedia"></i>Tersedia</span>
    <span><i class="da-dot da-dot-terjadwal"></i>Tidak Tersedia</span>
    <span><i class="da-dot da-dot-servis"></i>Sedang Servis</span>
  </div>
  <?php
  $ringkasanJadwal = ['Tersedia' => 0, 'Terjadwal' => 0, 'Sedang Servis' => 0];
  foreach ($jadwal as $m) {
      $statusMekanik = array_column($m['sesi'], 'status');
      foreach ($ringkasanJadwal as $status => $jumlah) {
          if (in_array($status, $statusMekanik, true)) {
              $ringkasanJadwal[$status]++;
          }
      }
  }
  ?>
  <div class="row g-3 mb-3" id="ringkasanJadwalMekanik">
    <div class="col-md-4"><div class="card da-ringkasan-status da-status-card-tersedia h-100"><div class="card-body d-flex align-items-center gap-3"><i class="bi bi-check-circle-fill"></i><div><span>Tersedia</span><b data-ringkasan-status="Tersedia"><?= (int) $ringkasanJadwal['Tersedia'] ?></b></div></div></div></div>
    <div class="col-md-4"><div class="card da-ringkasan-status da-status-card-terjadwal h-100"><div class="card-body d-flex align-items-center gap-3"><i class="bi bi-calendar-check-fill"></i><div><span>Tidak Tersedia</span><b data-ringkasan-status="Terjadwal"><?= (int) $ringkasanJadwal['Terjadwal'] ?></b></div></div></div></div>
    <div class="col-md-4"><div class="card da-ringkasan-status da-status-card-servis h-100"><div class="card-body d-flex align-items-center gap-3"><i class="bi bi-wrench-adjustable-circle-fill"></i><div><span>Sedang Servis</span><b data-ringkasan-status="Sedang Servis"><?= (int) $ringkasanJadwal['Sedang Servis'] ?></b></div></div></div></div>
  </div>
  <div id="daftarJadwalMekanik" class="row g-3">
    <?php foreach ($jadwal as $m): ?>
      <div class="col-12">
        <article class="card da-panel da-kartu-jadwal">
          <div class="card-header d-flex align-items-center gap-2"><i class="bi bi-person-workspace"></i><h3 class="h5 mb-0"><?= esc($m['nama']) ?></h3></div>
          <div class="card-body"><div class="row g-2">
            <?php foreach ($m['sesi'] as $ses): ?>
              <?php
              $kelas = $ses['status'] === 'Tersedia' ? 'tersedia' : ($ses['status'] === 'Terjadwal' ? 'terjadwal' : 'servis');
              $labelStatus = $ses['status'] === 'Terjadwal' ? 'Tidak Tersedia' : $ses['status'];
              ?>
              <div class="col-6 col-xl-3">
                <div class="da-sesi da-sesi-<?= esc($kelas) ?>">
                  <span class="da-sesi-jam"><?= esc($ses['mulai']) ?>–<?= esc($ses['selesai']) ?></span>
                  <strong><?= esc($labelStatus) ?></strong>
                  <?php if ($ses['detail']): ?>
                    <span class="da-sesi-pelanggan"><?= esc($ses['detail']['pelanggan']) ?></span>
                    <small><?= esc($ses['detail']['kendaraan']) ?></small>
                  <?php else: ?>
                    <span class="da-sesi-pelanggan">Belum ada penugasan</span>
                  <?php endif ?>
                </div>
              </div>
            <?php endforeach ?>
          </div></div>
        </article>
      </div>
    <?php endforeach ?>
  </div>
</div>
<?php endif ?>

<?php if ($user['role'] === 'admin'): ?>
<div class="modal fade" id="detailBookingMasuk" tabindex="-1" aria-labelledby="detailBookingJudul" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable da-booking-modal">
    <div class="modal-content da-modal">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="detailBookingJudul"><i class="bi bi-calendar2-check"></i> Detail Booking Masuk</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form id="formSetujuiBooking" method="post" action="">
        <?= token() ?>
        <div class="modal-body da-booking-modal-body">
          <section class="da-modal-section">
            <h3 class="h6"><i class="bi bi-person-vcard"></i> Informasi Pelanggan dan Kendaraan</h3>
            <div class="row g-3">
              <div class="col-sm-6 col-lg-4"><div class="da-info-card"><small>ID Booking</small><strong id="detailNoBooking">-</strong></div></div>
              <div class="col-sm-6 col-lg-4"><div class="da-info-card"><small>Nama pelanggan</small><strong id="detailPelanggan">-</strong></div></div>
              <div class="col-sm-6 col-lg-4"><div class="da-info-card"><small>Status</small><strong id="detailStatus">-</strong></div></div>
              <div class="col-sm-6 col-lg-4"><div class="da-info-card"><small>Kendaraan</small><strong id="detailKendaraan">-</strong></div></div>
              <div class="col-sm-6 col-lg-4"><div class="da-info-card"><small>Plat nomor</small><strong id="detailPlat">-</strong></div></div>
            </div>
          </section>
          <section class="da-modal-section">
            <h3 class="h6"><i class="bi bi-chat-square-text"></i> Keluhan</h3>
            <div class="da-keluhan-card" id="detailKeluhan">-</div>
          </section>
          <section class="da-modal-section">
            <h3 class="h6"><i class="bi bi-calendar2-week"></i> Penentuan Tanggal dan Sesi</h3>
            <div class="row g-3 align-items-end mb-3">
              <div class="col-md-5"><label class="form-label" for="jadwalTanggalBooking">Tanggal booking</label><input class="form-control" type="date" id="jadwalTanggalBooking" name="tgl_booking" required></div>
            </div>
            <div class="row g-2" id="jadwalSesiBookingCards">
              <?php foreach ([1 => ['08.00','10.00','2 jam'], 2 => ['10.00','13.00','3 jam'], 3 => ['13.00','15.00','2 jam'], 4 => ['15.00','17.00','2 jam']] as $id => [$mulai,$selesai,$durasi]): ?>
                <div class="col-6 col-lg-3">
                  <button type="button" class="da-sesi-pilih" data-sesi="<?= $id ?>">
                    <span>Sesi <?= $id ?></span><strong><?= $mulai ?>–<?= $selesai ?></strong><small><?= $durasi ?></small>
                  </button>
                </div>
              <?php endforeach ?>
            </div>
            <input type="hidden" id="jadwalSesiBooking" name="slot_id" value="1">
          </section>
          <section class="da-modal-section">
            <h3 class="h6"><i class="bi bi-person-workspace"></i> Pemilihan Mekanik</h3>
            <div class="row g-2" id="daftarMekanikBooking"></div>
            <input type="hidden" id="jadwalMekanikBooking" name="mekanik_id" value="">
            <div class="alert alert-light border mt-3 mb-0 d-none" id="pesanMekanikBooking" role="status"></div>
          </section>
          <input type="hidden" id="prioritasBooking" name="prioritas" value="Normal">
          <section class="da-modal-section da-ringkasan-booking">
            <h3 class="h6"><i class="bi bi-clipboard2-check"></i> Ringkasan Penugasan</h3>
            <div class="row g-2">
              <div class="col-sm-6 col-lg-3"><div class="da-ringkasan-item"><small>Tanggal</small><strong id="ringkasanTanggal">-</strong></div></div>
              <div class="col-sm-6 col-lg-3"><div class="da-ringkasan-item"><small>Sesi</small><strong id="ringkasanSesi">Sesi 1 · 08.00–10.00</strong></div></div>
              <div class="col-sm-6 col-lg-3"><div class="da-ringkasan-item"><small>Mekanik</small><strong id="ringkasanMekanik">Belum dipilih</strong></div></div>
              <div class="col-sm-6 col-lg-3"><div class="da-ringkasan-item"><small>Kendaraan</small><strong id="ringkasanKendaraan">-</strong></div></div>
            </div>
          </section>
        </div>
        <div class="modal-footer da-booking-modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
          <button type="submit" class="btn btn-primary" id="tombolSetujuiBooking" disabled>Setujui Booking</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif ?>

<script>window.daDashboardBaseUrl = <?= json_encode(rtrim(site_url(), '/') . '/') ?>;</script>

<?= panel($user['role'] === 'admin' ? 'Servis berjalan' : ($user['role'] === 'mekanik' ? 'Tugas berjalan' : 'Servis aktif'), 'bi-tools') ?>
  <?= tabelServis($servis) ?>
<?= tutup() ?>
<?php if ($tipis !== null): ?>
  <?= panel('Stok menipis', 'bi-exclamation-diamond') ?>
    <?php foreach ($tipis as $t): ?><span class="badge da-lencana da-merah me-1"><?= esc($t['nama']) ?>: <?= (int) $t['stok'] ?></span><?php endforeach ?>
    <?= $tipis ? '' : '<p class="da-kosong">Semua stok aman.</p>' ?>
  <?= tutup() ?>
<?php endif ?>
