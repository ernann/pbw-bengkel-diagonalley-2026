<?= panel('Selesai, ditolak, dan dibatalkan', 'bi-journal-bookmark') ?>
<?php $baris = []; foreach ($servis as $s) {
    $baris[] = ['<strong>' . esc($s['no_wo']) . '</strong>', tgl($s['created_at'], false), esc($s['merek_model'] . ' · ' . $s['plat_nomor']), lencana($s['status']),
        esc($s['status'] === 'Cancelled' ? $s['alasan_penolakan'] : $s['keluhan']),
        '<a class="btn btn-sm btn-outline-primary" href="' . site_url('servis/' . $s['id']) . '">' . ($s['status'] === 'Completed' && $user['role'] === 'pelanggan' ? 'Struk' : 'Buka') . '</a>'];
} echo tabel(['WO', 'Tanggal', 'Kendaraan', 'Status', 'Keluhan / alasan', ''], $baris); ?>
<?= tutup() ?>
