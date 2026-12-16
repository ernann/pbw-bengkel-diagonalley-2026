<?= panel('Kendaraan siap diambil', 'bi-hourglass-split') ?>
<?php $baris = []; foreach ($tagihan as $s) { $i = $invoice[$s['id']] ?? null;
    $baris[] = [esc($s['no_wo']), esc($s['pelanggan']), esc($s['plat_nomor']), $i ? rp($i['total'] - $i['total_dibayar']) : '-', $i ? lencana($i['status_bayar']) : 'Invoice belum dibuat', '<a class="btn btn-sm btn-primary" href="' . site_url('servis/' . $s['id']) . '">Proses</a>'];
} echo tabel(['WO', 'Pelanggan', 'Plat', 'Sisa tagihan', 'Status', ''], $baris, 'Tidak ada tagihan yang menunggu.'); ?>
<?= tutup() ?>
<?= panel('Riwayat pembayaran', 'bi-coin') ?>
<?= tabel(['Waktu', 'WO', 'Metode', 'Nominal', 'Struk'], array_map(fn ($p) => [tgl($p['dibayar_at']), '<a href="' . site_url('servis/' . $p['servis_id']) . '">' . esc($p['no_wo']) . '</a>', esc($p['metode']), rp($p['nominal']), $p['dibatalkan_at'] ? lencana('Cancelled') . ' ' . esc($p['alasan_batal']) : esc($p['no_struk'] ?? '-')], $bayar)) ?>
<?= tutup() ?>
