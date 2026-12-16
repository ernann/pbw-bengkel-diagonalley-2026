<ul class="nav nav-tabs mb-3">
  <?php foreach (['sparepart' => 'Sparepart', 'jasa' => 'Jasa', 'pengguna' => 'Pengguna'] as $k => $l): ?>
    <li class="nav-item"><a class="nav-link <?= $tab === $k ? 'active' : '' ?>" href="<?= url("master?tab=$k") ?>"><?= $l ?></a></li>
  <?php endforeach ?>
</ul>
<?php
$in = fn (string $f, string $n, $v, string $label, string $t = 'text') => '<input class="form-control form-control-sm" form="' . $f . '" type="' . $t . '" name="' . $n . '" value="' . esc((string) $v) . '" aria-label="' . $label . '" placeholder="' . $label . '"' . ($t === 'number' ? ' min="0"' : '') . '>';
$form = fn (string $id, string $aksi, int $data = 0) => '<form id="' . $id . '" method="post" action="' . site_url("aksi/$aksi") . '">' . token() . ($data ? '<input type="hidden" name="id" value="' . $data . '">' : '') . '</form>';
$aktif = fn (string $f, $v) => '<input class="form-check-input" form="' . $f . '" type="checkbox" name="is_active" value="1" aria-label="Aktif"' . ($v ? ' checked' : '') . '>';
$simpan = fn (string $f, string $l = 'Simpan') => '<button class="btn btn-sm btn-outline-primary" form="' . $f . '">' . $l . '</button>';
$baris = [];
if ($tab === 'sparepart') {
    foreach ($data as $d) { $f = 'sp' . $d['id']; echo $form($f, 'sparepart', (int) $d['id']);
        $baris[] = [$in($f, 'kode', $d['kode'], 'Kode'), $in($f, 'nama', $d['nama'], 'Nama'), $in($f, 'harga_jual', (float) $d['harga_jual'], 'Harga', 'number'), $in($f, 'stok_minimum', $d['stok_minimum'], 'Minimum', 'number'), (int) $d['stok'], $aktif($f, $d['is_active']), $simpan($f)]; }
    echo $form('spb', 'sparepart');
    echo panel('Master sparepart', 'bi-box-seam') . tabel(['Kode', 'Nama', 'Harga jual', 'Minimum', 'Stok', 'Aktif', ''], $baris) . tutup();
    echo panel('Sparepart baru', 'bi-plus-circle') . '<div class="row g-2">';
    foreach ([['kode', 'Kode', 'text'], ['nama', 'Nama', 'text'], ['harga_jual', 'Harga jual', 'number'], ['stok_awal', 'Stok awal', 'number'], ['stok_minimum', 'Stok minimum', 'number']] as [$n, $l, $t]) { echo '<div class="col-md">' . $in('spb', $n, '', $l, $t) . '</div>'; }
    echo '<div class="col-md-auto">' . $simpan('spb', 'Tambah') . '</div></div>' . tutup();
} elseif ($tab === 'jasa') {
    foreach ($data as $d) { $f = 'js' . $d['id']; echo $form($f, 'jasa', (int) $d['id']);
        $baris[] = [$in($f, 'nama', $d['nama'], 'Nama'), $in($f, 'harga', (float) $d['harga'], 'Harga', 'number'), $aktif($f, $d['is_active']), $simpan($f)]; }
    echo $form('jsb', 'jasa');
    echo panel('Master jasa', 'bi-wrench-adjustable') . tabel(['Nama jasa', 'Harga', 'Aktif', ''], $baris) . tutup();
    echo panel('Jasa baru', 'bi-plus-circle') . '<div class="row g-2"><div class="col-md">' . $in('jsb', 'nama', '', 'Nama jasa') . '</div><div class="col-md">' . $in('jsb', 'harga', '', 'Harga', 'number') . '</div><div class="col-md-auto">' . $simpan('jsb', 'Tambah') . '</div></div>' . tutup();
} else {
    foreach ($data as $d) { $f = 'u' . $d['id']; echo $form($f, 'ubahpengguna', (int) $d['id']);
        $baris[] = [esc($d['nama']), esc($d['username']), esc($d['email']), esc($d['no_hp']), esc($d['role']), $aktif($f, $d['is_active']), $in($f, 'password_baru', '', 'Password baru (opsional)', 'password'), $simpan($f)]; }
    echo panel('Akun pengguna', 'bi-people') . tabel(['Nama', 'Username', 'Email', 'No. HP', 'Role', 'Aktif', 'Reset password', ''], $baris) . tutup();
    echo $form('ub', 'pengguna') . panel('Akun baru', 'bi-person-plus') . '<div class="row g-2">';
    foreach ([['nama', 'Nama', 'text'], ['username', 'Username', 'text'], ['email', 'Email', 'email'], ['no_hp', 'No. HP', 'tel'], ['password', 'Password', 'password']] as [$n, $l, $t]) { echo '<div class="col-md-4">' . $in('ub', $n, '', $l, $t) . '</div>'; }
    echo '<div class="col-md-4"><select class="form-select form-select-sm" form="ub" name="role" aria-label="Role"><option value="mekanik">Mekanik</option><option value="admin">Admin</option><option value="owner">Owner</option><option value="pelanggan">Pelanggan</option></select></div><div class="col-12">' . $simpan('ub', 'Tambah akun') . '</div></div>' . tutup();
}
?>
