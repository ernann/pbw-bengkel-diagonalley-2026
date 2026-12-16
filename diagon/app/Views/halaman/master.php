<ul class="nav nav-tabs mb-3">
  <?php foreach (['kendaraan' => 'Kendaraan', 'sparepart' => 'Sparepart', 'jasa' => 'Jasa', 'pengguna' => 'Pengguna', 'pembayaran' => 'Pembayaran'] as $k => $l): ?>
    <li class="nav-item"><a class="nav-link <?= $tab === $k ? 'active' : '' ?>" href="<?= url("master?tab=$k") ?>"><?= $l ?></a></li>
  <?php endforeach ?>
</ul>
<?php
$readOnly = $user['role'] === 'owner';
$pelanggan ??= [];
$in = fn (string $f, string $n, $v, string $label, string $t = 'text') => '<input class="form-control form-control-sm" form="' . $f . '" type="' . $t . '" name="' . $n . '" value="' . esc((string) $v) . '" aria-label="' . $label . '" placeholder="' . $label . '"' . ($t === 'number' ? ' min="0"' : '') . '>';
$form = fn (string $id, string $aksi, int $data = 0) => '<form id="' . $id . '" method="post" action="' . site_url("aksi/$aksi") . '">' . token() . ($data ? '<input type="hidden" name="id" value="' . $data . '">' : '') . '</form>';
$formHapus = fn (string $id, string $aksi, int $data, string $pesan = 'Hapus data ini secara permanen?') => '<form id="' . $id . '" method="post" action="' . site_url("aksi/$aksi") . '" onsubmit="return confirm(&quot;' . esc($pesan, 'attr') . '&quot;)">' . token() . '<input type="hidden" name="id" value="' . $data . '"></form>';
$tombolHapus = fn (string $f) => '<button class="btn btn-sm btn-outline-danger" type="submit" form="' . $f . '">Hapus</button>';
$aktif = fn (string $f, $v) => '<input class="form-check-input" form="' . $f . '" type="checkbox" name="is_active" value="1" aria-label="Aktif"' . ($v ? ' checked' : '') . '>';
$statusAksi = fn (string $aksi, int $id, bool $aktif) => '<form method="post" action="' . site_url("aksi/$aksi") . '" class="d-inline">' . token()
    . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="is_active" value="' . ($aktif ? '0' : '1') . '">'
    . '<button class="btn btn-sm ' . ($aktif ? 'btn-outline-warning' : 'btn-outline-success') . '">' . ($aktif ? 'Nonaktifkan' : 'Aktifkan') . '</button></form>';
$simpan = fn (string $f, string $l = 'Simpan') => '<button class="btn btn-sm btn-outline-primary" form="' . $f . '">' . $l . '</button>';
$pilihPemilik = function (string $f, $dipilih = null) use ($pelanggan) {
    $html = '<select class="form-select form-select-sm" form="' . $f . '" name="user_id" aria-label="Pemilik pelanggan"><option value=""' . (empty($dipilih) ? ' selected' : '') . '>Tanpa akun</option>';
    foreach ($pelanggan as $p) {
        $html .= '<option value="' . (int) $p['id'] . '"' . ((int) $dipilih === (int) $p['id'] ? ' selected' : '') . '>' . esc($p['nama']) . '</option>';
    }

    return $html . '</select>';
};
$baris = [];
if ($tab === 'pembayaran') {
    $konfigurasiPembayaran ??= [];
    $rekeningBank ??= [];
    ?>
    <?= panel('Konfigurasi pembayaran', 'bi-wallet2') ?>
    <?php if (! $readOnly): ?>
      <p class="text-secondary">Unggah gambar QRIS resmi. Informasi rekening transfer dikelola terpisah di bawah ini.</p>
      <form method="post" action="<?= site_url('aksi/konfigurasipembayaran') ?>" enctype="multipart/form-data" class="row g-3">
        <?= token() ?>
        <div class="col-md-6"><label class="form-label" for="qris">Gambar QRIS resmi (JPG/PNG, maksimal 5 MB)</label><input class="form-control" type="file" id="qris" name="qris" accept=".jpg,.jpeg,.png,image/jpeg,image/png"></div>
        <div class="col-12"><button class="btn btn-primary">Simpan konfigurasi pembayaran</button></div>
      </form>
    <?php endif ?>
    <?php if (! empty($konfigurasiPembayaran['qris_file'])): ?>
      <div class="mt-3"><span class="form-label d-block">QRIS aktif</span><img src="<?= site_url('pembayaran/qris') ?>" alt="QRIS bengkel yang sedang aktif" class="img-thumbnail" style="max-width: 220px; max-height: 220px"></div>
    <?php elseif ($readOnly): ?>
      <p class="text-secondary">QRIS belum dikonfigurasi.</p>
    <?php endif ?>
    <?php if (! $readOnly && ! empty($konfigurasiPembayaran['qris_file'])): ?>
      <form method="post" action="<?= site_url('aksi/hapusqris') ?>" class="mt-3" onsubmit="return confirm('Hapus permanen QRIS aktif?')"><?= token() ?><button class="btn btn-outline-danger">Hapus QRIS</button></form>
    <?php endif ?>
    <?= tutup() ?>
    <?php
    $pilihanBank = function (string $f, string $pilih = '') {
        $html = '<select class="form-select form-select-sm" form="' . $f . '" name="nama_bank" aria-label="Nama bank" required>';
        if ($pilih !== '' && ! in_array($pilih, \App\Libraries\Aturan::BANK, true)) {
            $html .= '<option value="' . esc($pilih) . '" selected disabled>' . esc($pilih) . ' (pilih bank yang didukung)</option>';
        }
        foreach (\App\Libraries\Aturan::BANK as $bank) {
            $html .= '<option value="' . esc($bank) . '"' . ($bank === $pilih ? ' selected' : '') . '>' . esc($bank) . '</option>';
        }
        return $html . '</select>';
    };
    foreach ($rekeningBank as $r) {
        if ($readOnly) {
            $baris[] = [esc($r['nama_bank']), esc($r['nomor_rekening']), esc($r['nama_pemilik']), $r['is_active'] ? 'Aktif' : 'Nonaktif'];
        } else {
            $f = 'rek' . $r['id'];
            $fh = 'hrek' . $r['id'];
            echo $form($f, 'rekeningbank', (int) $r['id']);
            echo $formHapus($fh, 'hapusrekeningbank', (int) $r['id'], 'Hapus rekening? Jika sudah digunakan, rekening akan dinonaktifkan agar riwayat pembayaran tetap tertaut.');
            $baris[] = [
                $pilihanBank($f, $r['nama_bank']),
                $in($f, 'nomor_rekening', $r['nomor_rekening'], 'Nomor rekening'),
                $in($f, 'nama_pemilik', $r['nama_pemilik'], 'Nama pemilik'),
                $aktif($f, $r['is_active']),
                $simpan($f) . ' ' . $tombolHapus($fh),
            ];
        }
    }
    $kolom = ['Bank', 'Nomor rekening', 'Nama pemilik', 'Aktif'];
    if (! $readOnly) {
        $kolom[] = 'Aksi';
    }
    echo panel('Rekening transfer bank', 'bi-bank')
        . ($readOnly ? '<p class="text-secondary">Informasi rekening tersinkron langsung dari data pembayaran.</p>' : '<p class="text-secondary">Rekening yang sudah dipakai transaksi akan dinonaktifkan agar riwayat pembayaran tetap tertaut.</p>')
        . tabel($kolom, $baris, 'Belum ada rekening transfer.') . tutup();
    if (! $readOnly) {
        echo $form('rekb', 'rekeningbank') . panel('Tambah rekening bank', 'bi-plus-circle') . '<div class="row g-2 align-items-end">';
        echo '<div class="col-md-2">' . $pilihanBank('rekb') . '</div>';
        echo '<div class="col-md-3">' . $in('rekb', 'nomor_rekening', '', 'Nomor rekening') . '</div>';
        echo '<div class="col-md-3">' . $in('rekb', 'nama_pemilik', '', 'Nama pemilik') . '</div>';
        echo '<div class="col-md-2">' . $aktif('rekb', true) . ' <span>Aktif</span></div>';
        echo '<div class="col-md-2">' . $simpan('rekb', 'Tambah rekening') . '</div></div>' . tutup();
    }
} elseif ($tab === 'kendaraan') {
    foreach ($data as $d) {
        if ($readOnly) {
            $baris[] = [esc($d['plat_nomor']), esc($d['merek_model']), esc($d['nama_pelanggan'] ?? 'Tanpa akun')];
        } else {
            $f = 'kend' . (int) $d['id'];
            $fh = 'hkend' . (int) $d['id'];
            echo $form($f, 'kendaraan', (int) $d['id']);
            echo $formHapus($fh, 'hapuskendaraan', (int) $d['id'], 'Kendaraan dengan riwayat servis tidak dapat dihapus. Lanjutkan?');
            $baris[] = [
                $in($f, 'plat', $d['plat_nomor'], 'Plat nomor'),
                $in($f, 'merek', $d['merek_model'], 'Merek dan model'),
                $pilihPemilik($f, $d['user_id']),
                $simpan($f) . ' ' . $tombolHapus($fh),
            ];
        }
    }
    $kolom = ['Plat nomor', 'Merek dan model', 'Pemilik'];
    if (! $readOnly) {
        $kolom[] = 'Aksi';
    }
    echo panel('Data kendaraan', 'bi-car-front')
        . ($readOnly ? '<p class="text-secondary">Data kendaraan dibaca langsung dari database bersama.</p>' : '<p class="text-secondary">Kendaraan yang sudah memiliki riwayat servis tidak dapat dihapus agar data transaksi tetap utuh.</p>')
        . tabel($kolom, $baris, 'Belum ada kendaraan.') . tutup();
    if (! $readOnly) {
        echo $form('kendb', 'kendaraan');
        echo panel('Tambah kendaraan', 'bi-plus-circle') . '<div class="row g-2 align-items-end">';
        echo '<div class="col-md-3">' . $in('kendb', 'plat', '', 'Plat nomor') . '</div>';
        echo '<div class="col-md-4">' . $in('kendb', 'merek', '', 'Merek dan model') . '</div>';
        echo '<div class="col-md-3">' . $pilihPemilik('kendb') . '</div>';
        echo '<div class="col-md-2">' . $simpan('kendb', 'Tambah kendaraan') . '</div></div>' . tutup();
    }
} elseif ($tab === 'sparepart') {
    foreach ($data as $d) {
        if ($readOnly) {
            $baris[] = [esc($d['kode']), esc($d['nama']), rp($d['harga_jual']), (int) $d['stok_minimum'], (int) $d['stok'], $d['is_active'] ? 'Aktif' : 'Nonaktif'];
        } else {
            $f = 'sp' . $d['id'];
            $fh = 'hsp' . $d['id'];
            echo $form($f, 'sparepart', (int) $d['id']);
            echo $formHapus($fh, 'hapussparepart', (int) $d['id'], 'Hapus sparepart secara permanen? Snapshot nama dan kode pada riwayat transaksi akan tetap disimpan.');
            $baris[] = [
                $in($f, 'kode', $d['kode'], 'Kode'),
                $in($f, 'nama', $d['nama'], 'Nama'),
                $in($f, 'harga_jual', (float) $d['harga_jual'], 'Harga', 'number'),
                $in($f, 'stok_minimum', $d['stok_minimum'], 'Minimum', 'number'),
                (int) $d['stok'],
                $d['is_active'] ? 'Aktif' : 'Nonaktif',
                $statusAksi('statussparepart', (int) $d['id'], (bool) $d['is_active']),
                $simpan($f) . ' ' . $tombolHapus($fh),
            ];
        }
    }
    $kolom = ['Kode', 'Nama', 'Harga jual', 'Minimum', 'Stok', 'Status'];
    if (! $readOnly) {
        $kolom[] = 'Ubah status';
        $kolom[] = 'Aksi';
    }
    echo panel('Master sparepart', 'bi-box-seam')
        . ($readOnly ? '<p class="text-secondary">Data sparepart dibaca langsung dari database bersama.</p>' : '<p class="text-secondary">Nonaktifkan untuk mengeluarkan sparepart dari pilihan transaksi. Hapus akan menghapus data master, dengan snapshot riwayat tetap tersimpan.</p>')
        . tabel($kolom, $baris) . tutup();
    if (! $readOnly) {
        echo $form('spb', 'sparepart');
        echo panel('Sparepart baru', 'bi-plus-circle') . '<div class="row g-2">';
        foreach ([['kode', 'Kode', 'text'], ['nama', 'Nama', 'text'], ['harga_jual', 'Harga jual', 'number'], ['stok_awal', 'Stok awal', 'number'], ['stok_minimum', 'Stok minimum', 'number']] as [$n, $l, $t]) { echo '<div class="col-md">' . $in('spb', $n, '', $l, $t) . '</div>'; }
        echo '<div class="col-md-auto">' . $simpan('spb', 'Tambah') . '</div></div>' . tutup();
    }
} elseif ($tab === 'jasa') {
    foreach ($data as $d) {
        if ($readOnly) {
            $baris[] = [esc($d['nama']), rp($d['harga']), $d['is_active'] ? 'Aktif' : 'Nonaktif'];
        } else {
            $f = 'js' . $d['id'];
            $fh = 'hjs' . $d['id'];
            echo $form($f, 'jasa', (int) $d['id']);
            echo $formHapus($fh, 'hapusjasa', (int) $d['id'], 'Hapus jasa secara permanen? Snapshot jasa pada riwayat servis akan tetap disimpan.');
            $baris[] = [
                $in($f, 'nama', $d['nama'], 'Nama'),
                $in($f, 'harga', (float) $d['harga'], 'Harga', 'number'),
                $d['is_active'] ? 'Aktif' : 'Nonaktif',
                $statusAksi('statusjasa', (int) $d['id'], (bool) $d['is_active']),
                $simpan($f) . ' ' . $tombolHapus($fh),
            ];
        }
    }
    $kolom = ['Nama jasa', 'Harga', 'Status'];
    if (! $readOnly) {
        $kolom[] = 'Ubah status';
        $kolom[] = 'Aksi';
    }
    echo panel('Master jasa', 'bi-wrench-adjustable')
        . ($readOnly ? '<p class="text-secondary">Data jasa dibaca langsung dari database bersama.</p>' : '<p class="text-secondary">Nonaktifkan untuk mengeluarkan jasa dari pilihan transaksi. Hapus akan menghapus data master, dengan snapshot riwayat tetap tersimpan.</p>')
        . tabel($kolom, $baris) . tutup();
    if (! $readOnly) {
        echo $form('jsb', 'jasa');
        echo panel('Jasa baru', 'bi-plus-circle') . '<div class="row g-2"><div class="col-md">' . $in('jsb', 'nama', '', 'Nama jasa') . '</div><div class="col-md">' . $in('jsb', 'harga', '', 'Harga', 'number') . '</div><div class="col-md-auto">' . $simpan('jsb', 'Tambah') . '</div></div>' . tutup();
    }
} else {
    foreach ($data as $d) {
        if ($readOnly) {
            $baris[] = [esc($d['nama']), esc($d['username']), esc($d['email']), esc($d['no_hp']), esc($d['role']), $d['is_active'] ? 'Aktif' : 'Nonaktif'];
        } else {
            $f = 'u' . $d['id'];
            $fh = 'hu' . $d['id'];
            echo $form($f, 'ubahpengguna', (int) $d['id']);
            echo $formHapus($fh, 'hapuspengguna', (int) $d['id'], 'Hapus pengguna secara permanen? Identitas pada riwayat transaksi akan tetap disimpan.');
            $baris[] = [
                $in($f, 'nama', $d['nama'], 'Nama'),
                $in($f, 'username', $d['username'], 'Username'),
                $in($f, 'email', $d['email'], 'Email', 'email'),
                $in($f, 'no_hp', $d['no_hp'], 'No. HP', 'tel'),
                esc($d['role']),
                $d['is_active'] ? 'Aktif' : 'Nonaktif',
                $statusAksi('statuspengguna', (int) $d['id'], (bool) $d['is_active']),
                $in($f, 'password_baru', '', 'Password baru (opsional)', 'password'),
                $simpan($f) . ' ' . $tombolHapus($fh),
            ];
        }
    }
    $kolom = ['Nama', 'Username', 'Email', 'No. HP', 'Role', 'Status'];
    if (! $readOnly) {
        $kolom[] = 'Ubah status';
        $kolom[] = 'Reset password';
        $kolom[] = 'Aksi';
    }
    echo panel('Akun pengguna', 'bi-people')
        . ($readOnly ? '<p class="text-secondary">Data akun dibaca langsung dari database bersama.</p>' : '<p class="text-secondary">Profil dan password dapat diubah tanpa mengubah status aktif. Nonaktifkan akun untuk menolak login. Hapus permanen mempertahankan snapshot identitas pada riwayat. Akun admin aktif terakhir dan akun yang sedang digunakan tetap dilindungi.</p>')
        . tabel($kolom, $baris) . tutup();
    if (! $readOnly) {
        echo $form('ub', 'pengguna') . panel('Akun baru', 'bi-person-plus') . '<div class="row g-2">';
        foreach ([['nama', 'Nama', 'text'], ['username', 'Username', 'text'], ['email', 'Email', 'email'], ['no_hp', 'No. HP', 'tel'], ['password', 'Password', 'password']] as [$n, $l, $t]) { echo '<div class="col-md-4">' . $in('ub', $n, '', $l, $t) . '</div>'; }
        echo '<div class="col-md-4"><select class="form-select form-select-sm" form="ub" name="role" aria-label="Role"><option value="mekanik">Mekanik</option><option value="admin">Admin</option><option value="owner">Owner</option><option value="pelanggan">Pelanggan</option></select></div><div class="col-12">' . $simpan('ub', 'Tambah akun') . '</div></div>' . tutup();
    }
}
?>
