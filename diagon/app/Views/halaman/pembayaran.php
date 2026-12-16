<?= panel('Kendaraan siap diambil', 'bi-hourglass-split') ?>
<?php
$baris = [];
foreach ($tagihan as $s) {
    $i = $invoice[$s['id']] ?? null;
    $sisa = $i ? (float) $i['total'] - (float) $i['total_dibayar'] : 0;
    $detail = $i && $sisa > 0
        ? '<button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#infoPembayaran' . (int) $s['id'] . '">QRIS / rekening</button>'
        : '';
    $detail .= '<a class="btn btn-sm btn-primary" href="' . site_url('servis/' . $s['id']) . '">Proses</a>';
    $baris[] = [esc($s['no_wo']), esc($s['pelanggan']), esc($s['plat_nomor']), $i ? rp($sisa) : '-', $i ? lencana($i['status_bayar']) : 'Invoice belum dibuat', $detail];
}
echo tabel(['WO', 'Pelanggan', 'Plat', 'Sisa tagihan', 'Status', ''], $baris, 'Tidak ada tagihan yang menunggu.');
?>
<?= tutup() ?>
<?php foreach ($tagihan as $s): $i = $invoice[$s['id']] ?? null; if (! $i || (float) $i['total'] <= (float) $i['total_dibayar']) { continue; } ?>
  <div class="modal fade" id="infoPembayaran<?= (int) $s['id'] ?>" tabindex="-1" aria-labelledby="infoPembayaranJudul<?= (int) $s['id'] ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content da-modal">
      <div class="modal-header"><h2 class="modal-title fs-5" id="infoPembayaranJudul<?= (int) $s['id'] ?>">Metode pembayaran · <?= rp((float) $i['total'] - (float) $i['total_dibayar']) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">
        <h3 class="h6">QRIS</h3>
        <?php if (! empty($konfigurasiPembayaran['qris_file'])): ?>
          <img src="<?= site_url('pembayaran/qris') ?>" alt="Kode QRIS bengkel" class="img-fluid d-block mx-auto mb-3" style="max-width: 320px">
        <?php else: ?>
          <p class="text-secondary">QRIS belum diatur. Atur di Master Data → Pembayaran.</p>
        <?php endif ?>
        <hr>
        <h3 class="h6">Transfer bank</h3>
        <?php if ($rekeningBank): ?>
          <?php foreach ($rekeningBank as $r): ?>
            <p class="mb-1"><?= esc($r['nama_bank']) ?> · <?= esc($r['nomor_rekening']) ?> · <?= esc($r['nama_pemilik']) ?></p>
          <?php endforeach ?>
        <?php else: ?>
          <p class="text-secondary mb-0">Rekening bank belum diatur di Master Data → Pembayaran.</p>
        <?php endif ?>
      </div>
    </div></div>
  </div>
<?php endforeach ?>
<?= panel('Menunggu verifikasi pembayaran', 'bi-hourglass-split') ?>
<?= tabel(['Diajukan', 'WO', 'Pelanggan', 'Metode', 'Nominal', ''], array_map(fn ($p) => [
    tgl($p['diajukan_at']),
    esc($p['no_wo']),
    esc($p['pelanggan']),
    esc($p['metode']),
    rp($p['nominal']),
    '<a class="btn btn-sm btn-primary" href="' . site_url('servis/' . $p['servis_id']) . '">Periksa bukti</a>',
], $menunggu), 'Tidak ada pembayaran yang menunggu verifikasi.') ?>
<?= tutup() ?>
<?= panel('Riwayat pembayaran', 'bi-coin') ?>
<?= tabel(['Waktu', 'WO', 'Metode', 'Nominal', 'Status', 'Struk / catatan'], array_map(fn ($p) => [
    tgl($p['dibayar_at']),
    '<a href="' . site_url('servis/' . $p['servis_id']) . '">' . esc($p['no_wo']) . '</a>',
    esc($p['metode']),
    rp($p['nominal']),
    lencana($p['status_verifikasi']),
    $p['dibatalkan_at'] ? lencana('Cancelled') . ' ' . esc($p['alasan_batal']) : esc($p['alasan_penolakan'] ?? $p['no_struk'] ?? '-'),
], $bayar)) ?>
<?= tutup() ?>
