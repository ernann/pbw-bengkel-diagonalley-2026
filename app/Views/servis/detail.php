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
      <p class="text-secondary">Pilih jasa dan sparepart. Harga jasa dikosongkan berarti memakai harga master.</p>
      <?= $aksi('estimasi') ?>
      <?php foreach ($baru as $r): $n = 'harga[' . (int) $r['id'] . ']'; ?>
        <fieldset class="da-baris row g-2"><legend><?= esc($r['tindakan']) ?> <small>(<?= esc($r['temuan']) ?>)</small></legend>
          <div class="col-md-4"><label class="form-label">Jasa</label><select class="form-select" name="<?= $n ?>[jasa_id]"><option value="">Pilih jasa</option><?php foreach ($jasa as $j): ?><option value="<?= (int) $j['id'] ?>"><?= esc($j['nama']) ?> · <?= rp($j['harga']) ?></option><?php endforeach ?></select></div>
          <div class="col-md-2"><label class="form-label">Harga jasa manual</label><input class="form-control" type="number" min="0" name="<?= $n ?>[harga_jasa]"></div>
          <div class="col-md-4"><label class="form-label">Sparepart</label><select class="form-select" name="<?= $n ?>[sparepart_id]"><option value="0">Tanpa sparepart</option><?= opsi($sparepart, $r['sparepart_id']) ?></select></div>
          <div class="col-md-2"><label class="form-label">Jumlah</label><input class="form-control" type="number" min="1" name="<?= $n ?>[jumlah]" value="<?= max(1, (int) $r['jumlah']) ?>"></div>
        </fieldset>
      <?php endforeach ?>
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
          <?= $inv['metode_dipilih'] ? '<p>Pelanggan memilih: <strong>' . esc($inv['metode_dipilih']) . '</strong></p>' : '' ?>
          <?= $aksi('bayar') ?><div class="row g-3 align-items-end" >
            <div class="col-md-4"><label class="form-label" for="metode">Metode</label><select class="form-select" id="metode" name="metode"><?php foreach (\App\Libraries\Aturan::METODE as $m): ?><option <?= $inv['metode_dipilih'] === $m ? 'selected' : '' ?>><?= $m ?></option><?php endforeach ?></select></div>
            <div class="col-md-4"><label class="form-label" for="nominal">Nominal diterima</label><input class="form-control" type="number" id="nominal" name="nominal" min="1" max="<?= (float) $inv['sisa'] ?>" value="<?= (float) $inv['sisa'] ?>"></div>
            <div class="col-md-4"><button class="btn btn-primary" data-konfirmasi="Dana sudah dicek dan diterima?">Konfirmasi pembayaran</button></div>
          </div></form>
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
    <p><?= esc($s['pelanggan']) ?> · <?= esc($s['merek_model'] . ' · ' . $s['plat_nomor']) ?> · <?= esc($s['no_wo']) ?><?= $inv['terbit_at'] ? ' · ' . tgl($inv['terbit_at']) : '' ?></p>
    <?= tabel(['Uraian', 'Jumlah', 'Harga', 'Subtotal'], array_map(fn ($b) => [esc($b['deskripsi']), (int) $b['jumlah'], rp($b['harga_satuan']), rp($b['subtotal'])], $inv['item']), 'Tidak ada biaya.') ?>
    <p class="text-end mt-3 mb-0">Total <strong><?= rp($inv['total']) ?></strong><br>Dibayar <?= rp($inv['total_dibayar']) ?> <?= lencana($inv['status_bayar']) ?><br>
      <?= esc(implode(', ', array_unique(array_column(array_filter($inv['bayar'], fn ($p) => ! $p['dibatalkan_at']), 'metode')))) ?></p>
    <?php if ($inv['no_struk']): ?><button type="button" class="btn btn-outline-primary d-print-none" onclick="window.print()"><i class="bi bi-printer"></i> Cetak struk</button><?php endif ?>
  <?= tutup() ?>
  <?php if ($role === 'pelanggan' && $st === 'Ready for Pickup' && $inv['sisa'] > 0): ?>
    <div class="d-print-none">
    <?= panel('Pilih metode pembayaran', 'bi-wallet2') ?>
      <p>Sisa tagihan <strong><?= rp($inv['sisa']) ?></strong>. Pembayaran dikonfirmasi admin.</p>
      <?= $aksi('metode') ?><?php foreach (\App\Libraries\Aturan::METODE as $m): ?><button class="btn <?= $inv['metode_dipilih'] === $m ? 'btn-primary' : 'btn-outline-primary' ?> me-1 mb-1" name="metode" value="<?= $m ?>"><?= $m ?></button><?php endforeach ?></form>
      <?= $inv['metode_dipilih'] ? '<div class="alert alert-success mt-2 mb-0">' . esc(\App\Libraries\Aturan::INSTRUKSI[$inv['metode_dipilih']]) . '</div>' : '' ?>
    <?= tutup() ?>
    </div>
  <?php endif ?>
<?php endif ?>

<div class="d-print-none">
<?= panel('Riwayat status', 'bi-clock-history') ?>
<?= tabel(['Waktu', 'Status / aksi', 'Oleh'], array_map(fn ($l) => [tgl($l['created_at']), esc($l['status']), esc($l['nama'] ?? '-')], $log)) ?>
<?= tutup() ?>
</div>
