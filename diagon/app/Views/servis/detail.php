<?php
$role = $user['role'];
$st = $s['status'];
$aksi = fn (string $a) => '<form method="post" action="' . site_url("servis/{$s['id']}/$a") . '">' . token();
$posisi = array_search($st === 'Waiting for Parts' ? 'In Progress' : $st, \App\Libraries\Aturan::LANGKAH, true);
$baru = array_filter($items, fn ($r) => ! $r['dikirim_at']);
$tunggu = array_filter($items, fn ($r) => $r['dikirim_at'] && ! $r['keputusan']);
$belumKerja = array_filter($items, fn ($r) => $r['keputusan'] === 'Setuju' && ! $r['sudah_dikerjakan']);
$tertahan = (bool) array_filter($items, fn ($r) => ! $r['keputusan'] || $r['keputusan'] === 'Tanya');
$bolehPutus = in_array($st, ['Estimation', 'In Progress', 'Waiting for Parts'], true) && ($role === 'pelanggan' || ($role === 'admin' && ! $s['pelanggan_id']));
$subtotal = fn ($r) => (float) $r['harga_jasa'] + (int) $r['jumlah'] * (float) $r['harga_sparepart'];
?>
<p class="d-print-none"><?= lencana($st) ?> <?= $s['prioritas'] === 'Urgent' ? lencana('Urgent') : '' ?>
  <span class="text-secondary ms-2"><?= esc("{$s['merek_model']} · {$s['plat_nomor']} · {$s['pelanggan']} · {$s['jenis_kedatangan']}") ?><?= $s['tgl_booking'] ? ' · Jadwal ' . tgl($s['tgl_booking'], false) . ' ' . esc(substr($s['jam'], 0, 5)) : '' ?><?= $s['no_hp_walkin'] && $role === 'admin' ? ' · HP ' . esc($s['no_hp_walkin']) : '' ?></span></p>

<?php if ($st === 'Cancelled'): ?>
  <div class="alert alert-danger"><strong>Ditolak / dibatalkan.</strong> Alasan: <?= esc($s['alasan_penolakan']) ?></div>
<?php else: ?>
  <ol class="da-langkah d-print-none">
    <?php foreach (\App\Libraries\Aturan::LANGKAH as $i => $l): ?><li class="<?= $i < $posisi || $st === 'Completed' ? 'lewat' : ($i === $posisi ? 'kini' : '') ?>"><?= $l ?></li><?php endforeach ?>
  </ol>
<?php endif ?>

<div class="d-print-none">
<?= panel('Keluhan dan diagnosis', 'bi-chat-square-text') ?>
  <p class="mb-1"><?= esc($s['keluhan']) ?></p>
  <p class="text-secondary mb-1">Mekanik: <?= esc($s['mekanik'] ?? 'belum ditugaskan') ?></p>
  <?= $s['diagnosis'] ? '<p class="mb-0"><strong>Diagnosis:</strong> ' . esc($s['diagnosis']) . '</p>' : '' ?>
<?= tutup() ?>

<?php /* ---------- rekomendasi & persetujuan ---------- */
$tampil = $role === 'pelanggan' ? array_filter($items, fn ($r) => $r['dikirim_at']) : $items;
if ($tampil):
    $baris = [];
    foreach ($tampil as $r) {
        $kerja = ($r['is_tambahan'] ? '<span class="badge da-lencana da-emas">Tambahan</span> ' : '') . '<strong>' . esc($r['tindakan']) . '</strong><div class="small text-secondary">Temuan: ' . esc($r['temuan']) . ($r['sparepart'] ? ' · ' . esc($r['sparepart']) . ' ×' . (int) $r['jumlah'] : '') . ($r['penjelasan_admin'] ? '<br>Penjelasan admin: ' . esc($r['penjelasan_admin']) : '') . '</div>';
        $biaya = $r['dikirim_at'] ? rp($subtotal($r)) . '<div class="small text-secondary">jasa ' . rp($r['harga_jasa']) . '</div>' : '<span class="text-secondary">menunggu harga</span>';
        if ($bolehPutus && $r['dikirim_at'] && ! $r['keputusan']) {
            $k = '<div' . ($r['urgensi'] === 'Keselamatan' ? ' data-keselamatan' : '') . '>';
            foreach (['Setuju' => 'Setuju', 'Tidak' => 'Tidak setuju', 'Tanya' => 'Minta penjelasan'] as $v => $l) {
                $id = "p{$r['id']}$v";
                $k .= "<div class=\"form-check\"><input class=\"form-check-input\" form=\"putus\" type=\"radio\" name=\"pilihan[{$r['id']}]\" id=\"$id\" value=\"$v\" required><label class=\"form-check-label\" for=\"$id\">$l</label></div>";
            }
            $k .= '<div class="da-peringatan text-danger small d-none">Item ini menyangkut keselamatan kendaraan.</div></div>';
        } else {
            $k = $r['keputusan'] ? lencana($r['keputusan']) : '<span class="text-secondary">belum diputuskan</span>';
            if ($role === 'admin' && $r['keputusan'] === 'Tanya') {
                $k .= $aksi('jelaskan') . '<input type="hidden" name="item" value="' . (int) $r['id'] . '"><textarea class="form-control form-control-sm my-1" name="penjelasan" aria-label="Penjelasan" required></textarea><button class="btn btn-sm btn-outline-primary">Kirim penjelasan</button></form>';
            }
        }
        $baris[] = [$kerja, lencana($r['urgensi']), $biaya, $k];
    }
    echo panel('Rekomendasi dan estimasi biaya', 'bi-clipboard2-check');
    echo tabel(['Pekerjaan', 'Urgensi', 'Biaya', 'Keputusan'], $baris);
    echo '<p class="text-end mt-3 mb-0"><strong>Total disetujui: ' . rp(array_sum(array_map($subtotal, array_filter($items, fn ($r) => $r['keputusan'] === 'Setuju')))) . '</strong></p>';
    if ($bolehPutus && $tunggu) {
        echo '<form id="putus" method="post" action="' . site_url("servis/{$s['id']}/putuskan") . '" data-konfirmasi="Kirim keputusan ini? Keputusan tidak dapat diubah.">' . token() . '<button class="btn btn-primary">' . ($role === 'admin' ? 'Catat persetujuan pelanggan walk-in' : 'Kirim persetujuan') . '</button></form>';
    }
    echo tutup();
endif;

/* ---------- aksi admin ---------- */
if ($role === 'admin'):
    if (in_array($st, ['Waiting', 'Assigned'], true)): ?>
      <?= panel($st === 'Waiting' ? 'Periksa booking' : 'Ubah penugasan', 'bi-person-check') ?>
      <?= $aksi('tugaskan') ?><div class="row g-3 align-items-end">
        <div class="col-md-5"><label class="form-label" for="mekanik_id">Mekanik</label><select class="form-select" id="mekanik_id" name="mekanik_id"><?php foreach ($mekanik as $m): ?><option value="<?= (int) $m['id'] ?>" <?= (int) $s['mekanik_id'] === (int) $m['id'] ? 'selected' : '' ?>><?= esc($m['nama']) ?> (<?= (int) $m['aktif'] ?> tugas aktif)</option><?php endforeach ?></select></div>
        <div class="col-md-3"><label class="form-label" for="prioritas">Prioritas</label><select class="form-select" id="prioritas" name="prioritas"><option>Normal</option><option <?= $s['prioritas'] === 'Urgent' ? 'selected' : '' ?>>Urgent</option></select></div>
        <div class="col-md-4"><button class="btn btn-primary"><?= $st === 'Waiting' ? 'Terima dan masuk antrean' : 'Simpan' ?></button></div>
      </div></form>
      <?= tutup() ?>
    <?php endif;
    if ($baru && in_array($st, ['Estimation', 'In Progress', 'Waiting for Parts'], true)): ?>
      <?= panel('Susun estimasi', 'bi-calculator') ?>
      <p class="text-secondary">Gunakan jasa dan sparepart aktif dari Master Data. Harga diperbarui otomatis dan disimpan sebagai snapshot pada estimasi ini.</p>
      <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="border rounded-3 p-3 h-100"><small class="text-secondary d-block">Pelanggan</small><strong><?= esc($s['pelanggan']) ?></strong></div></div>
        <div class="col-md-4"><div class="border rounded-3 p-3 h-100"><small class="text-secondary d-block">Mekanik</small><strong><?= esc($s['mekanik'] ?? 'belum ditugaskan') ?></strong></div></div>
        <div class="col-md-4"><div class="border rounded-3 p-3 h-100"><small class="text-secondary d-block">Kendaraan</small><strong><?= esc($s['merek_model'] . ' · ' . $s['plat_nomor']) ?></strong></div></div>
      </div>
      <?= $aksi('estimasi') ?>
      <?php foreach ($baru as $r): $n = 'harga[' . (int) $r['id'] . ']'; ?>
        <fieldset class="da-baris row g-3 align-items-end" data-estimasi-item>
          <legend><?= esc($r['tindakan']) ?> <small>(<?= esc($r['temuan']) ?>)</small></legend>
          <div class="col-md-4">
            <label class="form-label" for="jasa<?= (int) $r['id'] ?>">Jasa</label>
            <select class="form-select" id="jasa<?= (int) $r['id'] ?>" name="<?= $n ?>[jasa_id]" data-estimasi-jasa required>
              <option value="">Pilih jasa aktif</option>
              <?php foreach ($jasa as $j): ?>
                <option value="<?= (int) $j['id'] ?>" data-harga="<?= esc((string) $j['harga']) ?>" <?= (int) $r['jasa_id'] === (int) $j['id'] ? 'selected' : '' ?>><?= esc($j['nama']) ?></option>
              <?php endforeach ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Harga jasa</label>
            <input class="form-control" type="text" value="<?= rp((float) ($r['jasa_id'] ? $r['harga_jasa'] : 0)) ?>" data-estimasi-harga-jasa readonly>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="sparepart<?= (int) $r['id'] ?>">Sparepart</label>
            <select class="form-select" id="sparepart<?= (int) $r['id'] ?>" name="<?= $n ?>[sparepart_id]" data-estimasi-sparepart>
              <option value="0" data-harga="0">Tanpa sparepart</option>
              <?php foreach ($sparepart as $sp): ?>
                <option value="<?= (int) $sp['id'] ?>" data-harga="<?= esc((string) $sp['harga_jual']) ?>" <?= (int) $r['sparepart_id'] === (int) $sp['id'] ? 'selected' : '' ?>><?= esc($sp['nama']) ?></option>
              <?php endforeach ?>
            </select>
          </div>
          <div class="col-md-1">
            <label class="form-label">Jumlah</label>
            <input class="form-control" type="number" min="1" max="999" name="<?= $n ?>[jumlah]" value="<?= max(1, (int) $r['jumlah']) ?>" data-estimasi-jumlah>
          </div>
          <div class="col-md-2">
            <label class="form-label">Subtotal</label>
            <input class="form-control" type="text" value="Rp0" data-estimasi-subtotal readonly>
          </div>
        </fieldset>
      <?php endforeach ?>
      <div class="card da-panel mt-3"><div class="card-body">
        <div class="d-flex justify-content-between border-bottom pb-2 mb-2"><span>Subtotal Jasa</span><strong data-estimasi-subtotal-jasa>Rp0</strong></div>
        <div class="d-flex justify-content-between border-bottom pb-2 mb-2"><span>Subtotal Sparepart</span><strong data-estimasi-subtotal-sparepart>Rp0</strong></div>
        <div class="d-flex justify-content-between fs-5"><span><strong>Total Estimasi</strong></span><strong class="text-success" data-estimasi-total>Rp0</strong></div>
      </div></div>
      <button class="btn btn-primary">Kirim estimasi</button></form>
      <?= tutup() ?>
    <?php endif;
    if ($st === 'Estimation' && $items && ! $tertahan): ?>
      <?= panel('Finalisasi estimasi', 'bi-check2-square') ?>
      <p>Semua item sudah diputuskan. Hanya item yang disetujui yang dikerjakan.</p>
      <?= $aksi('final') ?><button class="btn btn-primary">Finalisasi estimasi</button></form>
      <?= tutup() ?>
    <?php endif;
    if ($kurang && in_array($st, ['Waiting for Parts', 'In Progress'], true)): ?>
      <?= panel('Sparepart kurang', 'bi-exclamation-diamond') ?>
      <?= tabel(['Sparepart', 'Butuh', 'Stok'], array_map(fn ($k) => [esc($k['nama']), (int) $k['butuh'], (int) $k['stok']], $kurang)) ?>
      <a class="btn btn-primary mt-3" href="<?= site_url('stok') ?>">Input stok masuk</a>
      <?= tutup() ?>
    <?php endif;
    if ($st === 'Admin Review'): ?>
      <?= panel('Verifikasi hasil pekerjaan', 'bi-patch-check') ?>
      <?= $aksi('verifikasi') ?>
        <label class="form-label" for="catatan">Catatan (wajib bila dikembalikan)</label><input class="form-control mb-3" id="catatan" name="catatan">
        <button class="btn btn-primary" name="hasil" value="terima">Setujui, siap diambil</button>
        <button class="btn btn-outline-danger" name="hasil" value="kembali">Kembalikan ke mekanik</button>
      </form>
      <?= tutup() ?>
    <?php endif;
    if ($st === 'Ready for Pickup'): ?>
      <?= panel($inv ? 'Pembayaran dan serah terima' : 'Invoice', 'bi-coin') ?>
      <?php if (! $inv): ?>
        <?= $aksi('invoice') ?><button class="btn btn-primary">Buat invoice dari data aktual</button></form>
      <?php else: ?>
        <?php if ($inv['sisa'] > 0): ?>
          <button type="button" class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalPembayaranAdmin"><i class="bi bi-wallet2"></i> Pembayaran</button>
          <?= $inv['metode_dipilih'] ? '<p>Pelanggan memilih: <strong>' . esc($inv['metode_dipilih']) . '</strong></p>' : '' ?>
        <?php else: ?>
          <?= $aksi('serahkan') ?><button class="btn btn-primary" data-konfirmasi="Serahkan kendaraan dan selesaikan servis?"><i class="bi bi-key"></i> Serahkan kendaraan</button></form>
        <?php endif ?>
        <?php foreach ($inv['bayar'] as $p): if ($p['dibatalkan_at']) { continue; } ?>
          <?= $aksi('batalbayar') ?><input type="hidden" name="bayar_id" value="<?= (int) $p['id'] ?>"><div class="input-group input-group-sm mt-3"><span class="input-group-text"><?= esc($p['metode']) ?> <?= rp($p['nominal']) ?></span><input class="form-control" name="alasan" placeholder="Alasan bila salah input" aria-label="Alasan pembatalan" required><button class="btn btn-outline-danger" data-konfirmasi="Batalkan pembayaran ini?">Batalkan</button></div></form>
        <?php endforeach ?>
      <?php endif ?>
      <?= tutup() ?>
    <?php endif;
endif;

/* ---------- batal ---------- */
if (($role === 'admin' && in_array($st, ['Waiting', 'Assigned', 'Inspection', 'Estimation'], true)) || ($role === 'pelanggan' && $st === 'Waiting')): ?>
  <?= panel($role === 'admin' ? 'Tolak atau batalkan' : 'Batalkan booking', 'bi-x-circle') ?>
  <?= $aksi('batalkan') ?><div class="input-group"><input class="form-control" name="alasan" placeholder="Alasan (wajib)" aria-label="Alasan" required><button class="btn btn-outline-danger" data-konfirmasi="Yakin membatalkan servis ini?">Batalkan servis</button></div></form>
  <?= tutup() ?>
<?php endif;

/* ---------- aksi mekanik ---------- */
if ($role === 'mekanik'):
    $isian = function (string $n) use ($sparepart) {
        $urg = '';
        foreach (\App\Libraries\Aturan::URGENSI as $u) { $urg .= '<option' . ($u === 'Disarankan' ? ' selected' : '') . ">$u</option>"; }
        return '<fieldset class="da-baris row g-2"><div class="col-md-6"><label class="form-label">Temuan</label><input class="form-control" name="' . $n . '[temuan]"></div><div class="col-md-6"><label class="form-label">Tindakan disarankan</label><input class="form-control" name="' . $n . '[tindakan]"></div><div class="col-md-4"><label class="form-label">Urgensi</label><select class="form-select" name="' . $n . '[urgensi]">' . $urg . '</select></div><div class="col-md-5"><label class="form-label">Sparepart</label><select class="form-select" name="' . $n . '[sparepart_id]"><option value="0">Tanpa sparepart</option>' . opsi($sparepart) . '</select></div><div class="col-md-3"><label class="form-label">Jumlah</label><input class="form-control" type="number" min="1" value="1" name="' . $n . '[jumlah]"></div></fieldset>';
    };
    if ($st === 'Assigned'): ?>
      <?= panel('Inspeksi', 'bi-search') ?><?= $aksi('inspeksi') ?><button class="btn btn-primary">Mulai inspeksi</button></form><?= tutup() ?>
    <?php elseif ($st === 'Inspection'): ?>
      <?= panel('Hasil inspeksi', 'bi-search') ?>
      <?= $aksi('diagnosis') ?>
        <label class="form-label" for="diagnosis">Ringkasan diagnosis</label><textarea class="form-control mb-3" id="diagnosis" name="diagnosis" rows="2" required></textarea>
        <div id="barisDiagnosis"><?= $isian('baris[0]') ?></div>
        <button type="button" class="btn btn-outline-primary" id="tambahBaris"><i class="bi bi-plus"></i> Tambah baris</button>
        <button class="btn btn-primary">Kirim hasil ke admin</button>
      </form>
      <?= tutup() ?>
    <?php elseif ($st === 'In Progress'): ?>
      <?= $s['catatan_revisi'] ? '<div class="alert alert-danger">Dikembalikan admin: ' . esc($s['catatan_revisi']) . '</div>' : '' ?>
      <?php if ($tertahan): ?><div class="alert alert-warning">Ada item menunggu harga atau persetujuan pelanggan.</div>
      <?php elseif ($belumKerja): ?>
        <?= panel('1. Kerjakan dan catat sparepart terpakai', 'bi-tools') ?>
        <?= $aksi('pemakaian') ?>
          <?= tabel(['Pekerjaan', 'Sparepart', 'Dipakai'], array_map(fn ($r) => [esc($r['tindakan']), $r['sparepart'] ? esc($r['sparepart']) . ' (disetujui ' . (int) $r['jumlah'] . ')' : '-', $r['sparepart'] ? '<input class="form-control form-control-sm da-qty" type="number" min="0" max="' . (int) $r['jumlah'] . '" name="aktual[' . (int) $r['id'] . ']" value="' . (int) $r['jumlah'] . '" aria-label="Jumlah dipakai">' : '-'], $belumKerja)) ?>
          <button class="btn btn-primary mt-3" data-konfirmasi="Simpan pemakaian? Stok akan berkurang.">Pekerjaan selesai, simpan pemakaian</button>
        </form>
        <?= tutup() ?>
      <?php else: ?>
        <?= panel('2. Checklist Quality Control', 'bi-clipboard2-check') ?>
        <?= $aksi('qc') ?>
          <?php foreach (\App\Libraries\Aturan::QC as $i => $butir): ?><div class="form-check mb-1"><input class="form-check-input" type="checkbox" id="qc<?= $i ?>" name="qc[<?= $i ?>]" value="1"><label class="form-check-label" for="qc<?= $i ?>"><?= esc($butir) ?></label></div><?php endforeach ?>
          <label class="form-label mt-3" for="catatanQc">Catatan (wajib bila ada yang belum lulus)</label><input class="form-control mb-3" id="catatanQc" name="catatan">
          <button class="btn btn-primary">Simpan hasil QC</button>
        </form>
        <?= tutup() ?>
      <?php endif ?>
      <?= panel('Usulkan pekerjaan tambahan', 'bi-plus-circle') ?><?= $aksi('tambahan') ?><?= $isian('x') ?><button class="btn btn-outline-primary">Kirim ke admin</button></form><?= tutup() ?>
    <?php endif;
endif;

/* ---------- hasil QC ---------- */
if ($qc && $role !== 'pelanggan') {
    echo panel('Catatan QC', 'bi-shield-check') . tabel(['Waktu', 'Jenis', 'Pemeriksa', 'Hasil', 'Catatan'], array_map(fn ($q) => [tgl($q['created_at']), esc($q['jenis']), esc($q['nama'] ?? '-'), lencana($q['hasil']), esc($q['catatan'] ?? '-')], $qc)) . tutup();
}
?>
</div>

<?php if ($inv): /* ---------- invoice / struk ---------- */ ?>
  <?= panel($inv['no_struk'] ? 'Struk ' . $inv['no_struk'] : 'Invoice', 'bi-receipt', 'da-struk') ?>
    <div class="d-none d-print-block text-center"><div class="da-logo da-logo-struk"><img src="<?= base_url('assets/img/logo.png') ?>" alt="Diagon Alley Automotive Workshop"></div></div>
    <p><?= esc($s['pelanggan']) ?> · <?= esc($s['merek_model'] . ' · ' . $s['plat_nomor']) ?> · <?= esc($s['no_wo']) ?> · Invoice #<?= (int) $inv['id'] ?><?= $inv['terbit_at'] ? ' · ' . tgl($inv['terbit_at']) : '' ?></p>
    <?= tabel(['Uraian', 'Jumlah', 'Harga', 'Subtotal'], array_map(fn ($b) => [esc($b['deskripsi']), (int) $b['jumlah'], rp($b['harga_satuan']), rp($b['subtotal'])], $inv['item']), 'Tidak ada biaya.') ?>
    <p class="text-end mt-3 mb-0">Total <strong><?= rp($inv['total']) ?></strong><br>Dibayar <?= rp($inv['total_dibayar']) ?> · Sisa <strong><?= rp($inv['sisa']) ?></strong> <?= lencana($inv['status_bayar']) ?><br>
      <?= esc(implode(', ', array_unique(array_column(array_filter($inv['bayar'], fn ($p) => ! $p['dibatalkan_at'] && $p['status_verifikasi'] === 'Dikonfirmasi'), 'metode')))) ?></p>
    <?php
    $barisPembayaran = [];
    foreach ($inv['bayar'] as $p) {
        $statusWaktu = $p['status_verifikasi'] === 'Menunggu Verifikasi' ? $p['diajukan_at'] : $p['dibayar_at'];
        $bukti = $p['bukti_file'] && in_array($role, ['admin', 'pelanggan'], true)
            ? '<a class="btn btn-sm btn-outline-primary" href="' . site_url('pembayaran/bukti/' . $p['id']) . '" target="_blank" rel="noopener">Lihat bukti</a>'
            : '-';
        $tindakan = '-';
        if ($role === 'admin' && $p['status_verifikasi'] === 'Menunggu Verifikasi' && ! $p['dibatalkan_at']) {
            $tindakan = '<div class="d-flex flex-wrap gap-2">'
                . $aksi('konfirmasibayar') . '<input type="hidden" name="bayar_id" value="' . (int) $p['id'] . '"><button class="btn btn-sm btn-primary" data-konfirmasi="Konfirmasi pembayaran ini?">Konfirmasi</button></form>'
                . $aksi('tolakbayar') . '<input type="hidden" name="bayar_id" value="' . (int) $p['id'] . '"><input class="form-control form-control-sm" name="alasan" placeholder="Alasan penolakan" aria-label="Alasan penolakan" required><button class="btn btn-sm btn-outline-danger">Tolak</button></form>'
                . '</div>';
        } elseif ($p['status_verifikasi'] === 'Ditolak' && $p['alasan_penolakan']) {
            $tindakan = esc($p['alasan_penolakan']);
        } elseif ($p['dibatalkan_at']) {
            $tindakan = esc($p['alasan_batal'] ?? 'Dibatalkan');
        }
        $barisPembayaran[] = [
            tgl($statusWaktu),
            esc($p['metode']) . ($p['rekening_nama_bank'] ? '<div class="small text-secondary">' . esc($p['rekening_nama_bank']) . ' · ' . esc($p['rekening_nomor']) . '</div>' : ''),
            rp($p['nominal']),
            lencana($p['status_verifikasi']),
            $bukti,
            $tindakan,
        ];
    }
    ?>
    <div class="d-print-none mt-4">
      <h3 class="h6">Riwayat pembayaran dan verifikasi</h3>
      <?= tabel(['Waktu', 'Metode', 'Nominal', 'Status', 'Bukti', 'Catatan / tindakan'], $barisPembayaran, 'Belum ada pembayaran.') ?>
    </div>
    <?php if ($inv['no_struk']): ?><button type="button" class="btn btn-outline-primary d-print-none" onclick="window.print()"><i class="bi bi-printer"></i> Cetak struk</button><?php endif ?>
  <?= tutup() ?>
  <?php if ($role === 'pelanggan' && $st === 'Ready for Pickup' && $inv['sisa'] > 0): ?>
    <div class="d-print-none">
    <?= panel('Pilih metode pembayaran', 'bi-wallet2') ?>
      <p>Sisa tagihan <strong><?= rp($inv['sisa']) ?></strong>.</p>
      <div class="alert alert-info" role="status">Pembayaran dinyatakan lunas setelah Admin memverifikasi dan mengonfirmasi pembayaran.</div>
      <?php $menungguVerifikasi = array_filter($inv['bayar'], fn ($p) => $p['status_verifikasi'] === 'Menunggu Verifikasi' && ! $p['dibatalkan_at']); ?>
      <?php if ($menungguVerifikasi): ?>
        <div class="alert alert-warning mb-0">Bukti pembayaran sedang menunggu verifikasi. Anda dapat mengirim bukti baru setelah admin menolak pengajuan ini.</div>
      <?php else: ?>
        <?php
        $deskripsiMetode = [
            'Tunai' => 'Pembayaran dilakukan langsung di kasir bengkel sesuai nominal total tagihan yang tertera.',
            'Transfer Bank' => 'Silakan transfer sesuai nominal tagihan ke rekening bank yang tersedia. Setelah itu, unggah bukti pembayaran untuk diverifikasi Admin.',
            'QRIS' => 'Silakan scan QRIS yang ditampilkan di halaman ini sesuai nominal tagihan. Setelah berhasil, unggah bukti pembayaran untuk diverifikasi Admin.',
        ];
        $tampilanMetode = [
            'QRIS' => ['kelas' => 'qris', 'ikon' => 'bi-qr-code', 'ringkas' => 'Scan kode QR'],
            'Transfer Bank' => ['kelas' => 'transfer', 'ikon' => 'bi-bank', 'ringkas' => 'Rekening bank'],
            'Tunai' => ['kelas' => 'tunai', 'ikon' => 'bi-cash-coin', 'ringkas' => 'Bayar di kasir'],
        ];
        ?>
        <div class="row g-3" data-pilih-metode>
          <?php foreach (['QRIS', 'Transfer Bank', 'Tunai'] as $m):
              $siap = $m === 'Tunai'
                  || ($m === 'QRIS' && ! empty($konfigurasiPembayaran['qris_file']))
                  || ($m === 'Transfer Bank' && ! empty($rekeningBank));
              $tampilan = $tampilanMetode[$m];
              $terpilih = $inv['metode_dipilih'] === $m;
          ?>
            <div class="col-md-6 col-xl-4">
              <?php if ($siap): ?><?= $aksi('metode') ?><?php endif ?>
              <button type="<?= $siap ? 'submit' : 'button' ?>"
                class="da-metode-card da-metode-card-<?= esc($tampilan['kelas']) ?> <?= $terpilih ? 'is-selected' : '' ?>"
                <?= $siap ? 'name="metode" value="' . esc($m, 'attr') . '"' : 'disabled aria-disabled="true"' ?>
                aria-pressed="<?= $terpilih ? 'true' : 'false' ?>">
                <span class="da-metode-card-heading">
                  <span class="da-metode-card-icon" aria-hidden="true"><i class="bi <?= esc($tampilan['ikon']) ?>"></i></span>
                  <span class="da-metode-card-name">
                    <strong><?= esc($m) ?></strong>
                    <small><?= esc($tampilan['ringkas']) ?></small>
                  </span>
                  <?php if ($terpilih): ?><span class="da-metode-selected"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Dipilih</span><?php endif ?>
                </span>
                <?php if (! $siap): ?><span class="da-metode-unavailable"><i class="bi bi-lock-fill" aria-hidden="true"></i> <?= esc($m) ?> belum dikonfigurasi</span><?php endif ?>
                <span class="da-metode-description"><?= esc($deskripsiMetode[$m]) ?></span>
                <span class="da-metode-nominal"><span>Total tagihan</span><strong><?= rp($inv['sisa']) ?></strong></span>
              </button>
              <?php if ($siap): ?></form><?php endif ?>
            </div>
          <?php endforeach ?>
        </div>
        <?php
        $metodeDipilih = $inv['metode_dipilih'];
        $rekeningAwal = $rekeningBank[0] ?? null;
        ?>
        <?php if (in_array($metodeDipilih, ['Tunai', 'Transfer Bank', 'QRIS'], true)): ?>
          <?php if ($metodeDipilih === 'Transfer Bank' && empty($rekeningBank)): ?>
            <div class="alert alert-warning mt-3 mb-0">Belum ada rekening bank aktif. Hubungi admin bengkel.</div>
          <?php elseif ($metodeDipilih === 'QRIS' && empty($konfigurasiPembayaran['qris_file'])): ?>
            <div class="alert alert-warning mt-3 mb-0">QRIS bengkel belum tersedia. Hubungi admin untuk mengatur QRIS pembayaran.</div>
          <?php else: ?>
            <div class="modal fade d-print-none" id="modalPembayaranPelanggan" data-metode="<?= esc($metodeDipilih, 'attr') ?>" tabindex="-1" aria-labelledby="modalPembayaranPelangganJudul" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered"><div class="modal-content da-modal">
                <div class="modal-header">
                  <h2 class="modal-title fs-5" id="modalPembayaranPelangganJudul">Pembayaran <?= esc($metodeDipilih) ?></h2>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                  <p class="mb-1">Nominal total tagihan</p>
                  <p class="h4 text-primary mb-3"><?= rp($inv['sisa']) ?></p>
                  <p><?= esc($deskripsiMetode[$metodeDipilih]) ?></p>
                  <?php if ($metodeDipilih === 'Tunai'): ?>
                    <div class="alert alert-info mb-0">Pembayaran dilakukan langsung di kasir bengkel dan akan divalidasi oleh Admin.</div>
                  <?php else: ?>
                    <form id="formBuktiPembayaran" method="post" action="<?= site_url('servis/' . $s['id'] . '/bukti') ?>" enctype="multipart/form-data" data-bukti-form>
                      <?= token() ?>
                      <input type="hidden" name="metode" value="<?= esc($metodeDipilih) ?>">
                      <input type="hidden" name="nominal" value="<?= number_format((float) $inv['sisa'], 2, '.', '') ?>">
                      <?php if ($metodeDipilih === 'QRIS'): ?>
                        <img src="<?= site_url('pembayaran/qris') ?>" alt="Kode QRIS bengkel" class="img-fluid d-block mx-auto mb-3 bg-white border rounded-3 p-2" style="max-width: 320px">
                      <?php else: ?>
                        <?php if (count($rekeningBank) === 1): ?>
                          <input type="hidden" name="rekening_bank_id" value="<?= (int) $rekeningAwal['id'] ?>">
                        <?php else: ?>
                          <label class="form-label" for="rekeningBankPilihan">Pilih rekening tujuan</label>
                          <select class="form-select mb-3" id="rekeningBankPilihan" name="rekening_bank_id" data-rekening-bank required>
                            <?php foreach ($rekeningBank as $r): ?>
                              <option value="<?= (int) $r['id'] ?>" data-bank="<?= esc($r['nama_bank']) ?>" data-nomor="<?= esc($r['nomor_rekening']) ?>" data-pemilik="<?= esc($r['nama_pemilik']) ?>"><?= esc($r['nama_bank']) ?> · <?= esc($r['nomor_rekening']) ?></option>
                            <?php endforeach ?>
                          </select>
                        <?php endif ?>
                        <div class="border rounded-3 p-3 mb-3" data-rekening-info>
                          <p class="mb-2">Bank: <strong data-rekening-bank><?= esc($rekeningAwal['nama_bank']) ?></strong></p>
                          <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                            <span>Nomor rekening: <strong data-rekening-nomor><?= esc($rekeningAwal['nomor_rekening']) ?></strong></span>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-salin-rekening="<?= esc($rekeningAwal['nomor_rekening']) ?>" data-salin-notifikasi="statusSalinRekening">Salin Nomor Rekening</button>
                          </div>
                          <p class="mb-0">Nama pemilik: <strong data-rekening-pemilik><?= esc($rekeningAwal['nama_pemilik']) ?></strong></p>
                          <span id="statusSalinRekening" class="small text-success" role="status" aria-live="polite"></span>
                        </div>
                      <?php endif ?>
                      <div class="mb-3">
                        <label class="form-label" for="fileBukti">Bukti pembayaran (JPG/JPEG/PNG, maksimal <?= $metodeDipilih === 'Transfer Bank' ? '2' : '5' ?> MB)</label>
                        <input class="form-control" type="file" id="fileBukti" name="bukti" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-max-bytes="<?= $metodeDipilih === 'Transfer Bank' ? 2097152 : 5242880 ?>" data-bukti-upload required>
                        <div class="form-text" data-bukti-nama aria-live="polite"></div>
                        <img class="img-thumbnail mt-2 d-none" data-bukti-preview alt="Preview bukti pembayaran" style="max-width: 220px; max-height: 220px">
                      </div>
                      <div class="alert alert-info">Pembayaran belum lunas sampai bukti diverifikasi dan dikonfirmasi Admin.</div>
                      <button class="btn btn-primary">Kirim Bukti Pembayaran</button>
                    </form>
                  <?php endif ?>
                </div>
              </div></div>
            </div>
          <?php endif ?>
        <?php endif ?>
      <?php endif ?>
      <script>
        (function () {
          const kunciModalPembayaran = 'da-pelanggan-modal-pembayaran';
          document.addEventListener('submit', function (event) {
            if (!event.target.closest('[data-pilih-metode]')) return;
            const tombolMetode = event.submitter || document.activeElement;
            if (!tombolMetode || tombolMetode.name !== 'metode') return;
            sessionStorage.setItem(kunciModalPembayaran, [
              window.location.pathname,
              tombolMetode.value,
              Date.now()
            ].join('|'));
          });

          document.addEventListener('DOMContentLoaded', function () {
            const penanda = sessionStorage.getItem(kunciModalPembayaran);
            sessionStorage.removeItem(kunciModalPembayaran);
            const modal = document.getElementById('modalPembayaranPelanggan');
            if (!modal) return;
            document.body.appendChild(modal);
            if (!penanda) return;
            const [path, metode, waktu] = penanda.split('|');
            const umur = Date.now() - Number(waktu);
            if (path !== window.location.pathname
                || metode !== modal.dataset.metode
                || !Number.isFinite(umur)
                || umur < 0
                || umur > 30000) return;
            bootstrap.Modal.getOrCreateInstance(modal).show();
          });
        })();
      </script>
    <?= tutup() ?>
    </div>
  <?php endif ?>
  <?php if ($role === 'admin' && $st === 'Ready for Pickup' && $inv['sisa'] > 0): ?>
    <div class="modal fade" id="modalPembayaranAdmin" tabindex="-1" aria-labelledby="modalPembayaranAdminJudul" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered"><div class="modal-content da-modal">
        <div class="modal-header"><h2 class="modal-title fs-5" id="modalPembayaranAdminJudul">Pembayaran</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">
          <p class="mb-1">Sisa tagihan</p><p class="h4 text-primary mb-3"><?= rp($inv['sisa']) ?></p>
          <div class="mb-3">
            <label class="form-label" for="metodePembayaranAdmin">Pilih metode</label>
            <select class="form-select" id="metodePembayaranAdmin" data-metode-pembayaran-admin>
              <?php foreach (\App\Libraries\Aturan::METODE as $m): ?>
                <option value="<?= esc($m) ?>" <?= $inv['metode_dipilih'] === $m ? 'selected' : '' ?>><?= esc($m) ?></option>
              <?php endforeach ?>
            </select>
          </div>

          <div data-bagian-tunai-admin class="<?= $inv['metode_dipilih'] === 'Tunai' || ! $inv['metode_dipilih'] ? '' : 'd-none' ?>">
            <?= $aksi('bayar') ?>
              <input type="hidden" name="metode" value="Tunai">
              <div class="mb-3">
                <label class="form-label" for="uangDiterima">Uang diterima</label>
                <div class="input-group">
                  <span class="input-group-text" aria-hidden="true">Rp</span>
                  <input class="form-control" type="text" id="uangDiterima" inputmode="numeric" autocomplete="off" value="<?= number_format((float) $inv['sisa'], 0, ',', '.') ?>" data-uang-diterima data-minimum="<?= number_format((float) $inv['sisa'], 2, '.', '') ?>" aria-describedby="uangDiterimaPetunjuk" required>
                </div>
                <input type="hidden" name="nominal" value="<?= number_format((float) $inv['sisa'], 2, '.', '') ?>" data-nominal-tunai>
                <div class="form-text" id="uangDiterimaPetunjuk">Masukkan angka saja. Nominal ditampilkan dalam format Rupiah.</div>
              </div>
              <p>Kembalian: <strong data-kembalian-tunai><?= rp(0) ?></strong></p>
              <button class="btn btn-primary" data-konfirmasi="Dana tunai sudah diterima dan dicatat sebagai pembayaran?">Konfirmasi Pembayaran Tunai</button>
            </form>
          </div>

          <div data-bagian-qris-admin class="<?= $inv['metode_dipilih'] === 'QRIS' ? '' : 'd-none' ?>">
            <?php if (! empty($konfigurasiPembayaran['qris_file'])): ?>
              <p>Nominal: <strong><?= rp($inv['sisa']) ?></strong></p>
              <img src="<?= site_url('pembayaran/qris') ?>" alt="Kode QRIS bengkel" class="img-fluid d-block mx-auto mb-3" style="max-width: 320px">
              <form method="post" action="<?= site_url('servis/' . $s['id'] . '/bukti') ?>" enctype="multipart/form-data" data-bukti-form>
                <?= token() ?><input type="hidden" name="metode" value="QRIS"><input type="hidden" name="nominal" value="<?= number_format((float) $inv['sisa'], 2, '.', '') ?>">
                <div class="mb-3"><label class="form-label" for="buktiQrisAdmin">Bukti QRIS (JPG/JPEG/PNG, maksimal 5 MB)</label><input class="form-control" type="file" id="buktiQrisAdmin" name="bukti" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-max-bytes="5242880" data-bukti-upload required><div class="form-text" data-bukti-nama></div><img class="img-thumbnail mt-2 d-none" data-bukti-preview alt="Preview bukti QRIS" style="max-width:220px;max-height:220px"></div>
                <button class="btn btn-primary">Unggah dan Kirim Bukti</button>
              </form>
            <?php else: ?>
              <p class="text-warning mb-0">QRIS belum dikonfigurasi di Master Data > Pembayaran.</p>
            <?php endif ?>
          </div>

          <div data-bagian-bank-admin class="<?= $inv['metode_dipilih'] === 'Transfer Bank' ? '' : 'd-none' ?>">
            <?php if ($rekeningBank): ?>
              <?php $rekeningAwal = $rekeningBank[0]; ?>
              <p>Nominal: <strong><?= rp($inv['sisa']) ?></strong></p>
              <?php if (count($rekeningBank) > 1): ?>
                <label class="form-label" for="rekeningBankAdmin">Pilih rekening tujuan</label>
                <select class="form-select mb-3" id="rekeningBankAdmin" data-rekening-bank>
                  <?php foreach ($rekeningBank as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" data-bank="<?= esc($r['nama_bank']) ?>" data-nomor="<?= esc($r['nomor_rekening']) ?>" data-pemilik="<?= esc($r['nama_pemilik']) ?>"><?= esc($r['nama_bank']) ?> · <?= esc($r['nomor_rekening']) ?></option>
                  <?php endforeach ?>
                </select>
              <?php endif ?>
              <div class="border rounded-3 p-3 mb-3" data-rekening-info>
                <p class="mb-2"><strong data-rekening-bank><?= esc($rekeningAwal['nama_bank']) ?></strong></p>
                <div class="d-flex flex-wrap gap-2 align-items-center mb-2"><span>Nomor rekening: <strong data-rekening-nomor><?= esc($rekeningAwal['nomor_rekening']) ?></strong></span><button type="button" class="btn btn-sm btn-outline-primary" data-salin-rekening="<?= esc($rekeningAwal['nomor_rekening']) ?>" data-salin-notifikasi="statusSalinRekeningAdmin">Salin Nomor Rekening</button></div>
                <p class="mb-0">Nama pemilik: <strong data-rekening-pemilik><?= esc($rekeningAwal['nama_pemilik']) ?></strong></p><span id="statusSalinRekeningAdmin" class="small text-success" role="status" aria-live="polite"></span>
              </div>
              <form method="post" action="<?= site_url('servis/' . $s['id'] . '/bukti') ?>" enctype="multipart/form-data" data-bukti-form>
                <?= token() ?><input type="hidden" name="metode" value="Transfer Bank"><input type="hidden" name="nominal" value="<?= number_format((float) $inv['sisa'], 2, '.', '') ?>">
                <?php if (count($rekeningBank) === 1): ?>
                  <input type="hidden" name="rekening_bank_id" value="<?= (int) $rekeningAwal['id'] ?>" data-rekening-id-admin>
                <?php else: ?>
                  <input type="hidden" name="rekening_bank_id" value="<?= (int) $rekeningAwal['id'] ?>" data-rekening-id-admin>
                <?php endif ?>
                <div class="mb-3"><label class="form-label" for="buktiBankAdmin">Bukti transfer (JPG/JPEG/PNG, maksimal 2 MB)</label><input class="form-control" type="file" id="buktiBankAdmin" name="bukti" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-max-bytes="2097152" data-bukti-upload required><div class="form-text" data-bukti-nama></div><img class="img-thumbnail mt-2 d-none" data-bukti-preview alt="Preview bukti transfer" style="max-width:220px;max-height:220px"></div>
                <button class="btn btn-primary">Unggah dan Kirim Bukti</button>
              </form>
            <?php else: ?>
              <p class="text-warning mb-0">Rekening bank aktif belum dikonfigurasi.</p>
            <?php endif ?>
          </div>
        </div>
      </div></div>
    </div>
  <?php endif ?>
<?php endif ?>

<div class="d-print-none">
<?= panel('Riwayat status', 'bi-clock-history') ?>
<?= tabel(['Waktu', 'Status / aksi', 'Oleh'], array_map(fn ($l) => [tgl($l['created_at']), esc($l['status']), esc($l['nama'] ?? '-')], $log)) ?>
<?= tutup() ?>
</div>
