<?= panel('Persediaan', 'bi-box-seam') ?>
<?php $baris = []; foreach ($stok as $x) {
    $r = [esc($x['kode']), esc($x['nama']), (int) $x['stok_awal'], (int) $x['total_masuk'], (int) $x['total_keluar'], '<strong>' . (int) $x['sisa'] . '</strong>', (int) $x['stok_minimum'], rp($x['harga_jual']), lencana($x['menipis'] ? 'Menipis' : 'Aman'), $x['is_active'] ? 'Aktif' : 'Nonaktif'];
    if ($user['role'] === 'admin') {
        $r[] = $x['is_active']
            ? '<form method="post" action="' . site_url('aksi/stokmasuk') . '" class="d-flex gap-1">' . token() . '<input type="hidden" name="sparepart_id" value="' . (int) $x['id'] . '"><input class="form-control form-control-sm da-qty" type="number" name="jumlah" min="1" value="10" aria-label="Jumlah masuk"><button class="btn btn-sm btn-outline-primary">Tambah</button></form>'
            : '<span class="text-secondary">Nonaktif</span>';
    }
    $baris[] = $r;
} $kep = ['Kode', 'Nama', 'Awal', 'Masuk', 'Keluar', 'Sisa', 'Min', 'Harga', 'Stok', 'Aktif'];
if ($user['role'] === 'admin') { $kep[] = 'Stok masuk'; }
echo tabel($kep, $baris); ?>
<?= tutup() ?>
<?= panel('Riwayat stok terakhir', 'bi-clock-history') ?>
<?= view('halaman/log_stok', ['log' => $log]) ?>
<?= tutup() ?>
