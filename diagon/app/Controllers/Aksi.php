<?php

namespace App\Controllers;

use App\Libraries\Gagal;
use App\Models\KonfigurasiPembayaranModel;

/** Semua perubahan data (POST). Tiap aksi berjalan dalam satu transaksi. */
class Aksi extends Dasar
{
    public function servis($id, $aksi)
    {
        $id = (int) $id;
        if ($aksi === 'bukti') {
            return $this->unggahBukti($id);
        }
        $p = fn (string $k) => $this->request->getPost($k);
        $b = $this->bengkel;
        $peta = [
            'tugaskan'  => fn () => $b->tugaskan(
                $id,
                (int) $p('mekanik_id'),
                (string) $p('prioritas'),
                (string) $p('tgl_booking'),
                (int) $p('slot_id')
            ),
            'batalkan'  => fn () => $b->batalkan($id, (string) $p('alasan')),
            'inspeksi'  => fn () => $b->mulaiInspeksi($id),
            'diagnosis' => fn () => $b->diagnosis($id, (string) $p('diagnosis'), (array) $p('baris')),
            'estimasi'  => fn () => $b->kirimEstimasi($id, (array) $p('harga')),
            'putuskan'  => fn () => $b->putuskan($id, (array) $p('pilihan')),
            'jelaskan'  => fn () => $b->jelaskan($id, (int) $p('item'), (string) $p('penjelasan')),
            'final'     => fn () => $b->finalisasi($id),
            'tambahan'  => fn () => $b->usulTambahan($id, (array) $p('x')),
            'pemakaian' => fn () => $b->catatPemakaian($id, (array) $p('aktual')),
            'qc'        => fn () => $b->qc($id, (array) $p('qc'), (string) $p('catatan')),
            'verifikasi' => fn () => $b->verifikasi($id, $p('hasil') === 'terima', (string) $p('catatan')),
            'invoice'   => fn () => $b->buatInvoice($id),
            'metode'    => fn () => $b->pilihMetode($id, (string) $p('metode')),
            'bayar'     => fn () => $b->bayar($id, (string) $p('metode'), (string) $p('nominal')),
            'konfirmasibayar' => fn () => $b->konfirmasiPembayaran($id, (int) $p('bayar_id')),
            'tolakbayar' => fn () => $b->tolakPembayaran($id, (int) $p('bayar_id'), (string) $p('alasan')),
            'batalbayar' => fn () => $b->batalBayar($id, (int) $p('bayar_id'), (string) $p('alasan')),
            'serahkan'  => fn () => $b->serahkan($id),
        ];

        return $this->jalankan($peta[$aksi] ?? null, "servis/$id");
    }

    public function umum($aksi)
    {
        if ($aksi === 'konfigurasipembayaran') {
            return $this->simpanKonfigurasiPembayaran();
        }
        if ($aksi === 'hapusqris') {
            $konfigurasi = (new KonfigurasiPembayaranModel($this->db))->getConfiguration();
            $qrisFile = $konfigurasi['qris_file'] ?? null;
            $hapusFile = $qrisFile && preg_match('/^qris_[a-f0-9]{32}\.(jpg|png)$/', $qrisFile)
                ? fn () => $this->hapusFile(WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'pembayaran' . DIRECTORY_SEPARATOR . $qrisFile)
                : null;

            return $this->jalankan(
                fn () => $this->bengkel->hapusQris(),
                'master?tab=pembayaran',
                null,
                $hapusFile,
                'QRIS berhasil dihapus.'
            );
        }
        if ($aksi === 'rekeningbank') {
            return $this->jalankan(
                fn () => $this->bengkel->simpanRekeningBank((array) $this->request->getPost()),
                'master?tab=pembayaran'
            );
        }
        if ($aksi === 'hapuskendaraan') {
            $kembali = ($this->user['role'] ?? '') === 'admin' ? 'master?tab=kendaraan' : 'kendaraan';

            return $this->jalankan(
                fn () => $this->bengkel->hapusKendaraan((int) $this->request->getPost('id')),
                $kembali,
                null,
                null,
                'Kendaraan berhasil dihapus.'
            );
        }
        $p = fn (string $k) => $this->request->getPost($k);
        $d = (array) $this->request->getPost();
        $b = $this->bengkel;
        $statusAktif = function () use ($p): bool {
            $nilai = (string) $p('is_active');
            if (! in_array($nilai, ['0', '1'], true)) {
                throw new Gagal('Status aktif/nonaktif tidak valid.');
            }

            return $nilai === '1';
        };
        $kembaliKendaraan = ($this->user['role'] ?? '') === 'admin' ? 'master?tab=kendaraan' : 'kendaraan';
        $peta = [
            'booking'   => [fn () => 'servis/' . $b->booking($d), 'booking'],
            'walkin'    => [fn () => 'servis/' . $b->walkin($d), 'walkin'],
            'kendaraan' => [fn () => $b->simpanKendaraan($d), $kembaliKendaraan],
            'stokmasuk' => [fn () => $b->stokMasuk((int) $p('sparepart_id'), (int) $p('jumlah')), 'stok'],
            'sparepart' => [fn () => $b->simpanSparepart($d), 'master?tab=sparepart', empty($d['id']) ? 'Sparepart berhasil ditambahkan.' : 'Sparepart berhasil diperbarui.'],
            'jasa'      => [fn () => $b->simpanJasa($d), 'master?tab=jasa', empty($d['id']) ? 'Jasa berhasil ditambahkan.' : 'Jasa berhasil diperbarui.'],
            'pengguna'  => [fn () => $b->tambahPengguna($d), 'master?tab=pengguna', 'Pengguna berhasil ditambahkan.'],
            'ubahpengguna' => [fn () => $b->ubahPengguna((int) $p('id'), $d), 'master?tab=pengguna', 'Pengguna berhasil diperbarui.'],
            'statussparepart' => [fn () => $b->ubahStatusSparepart((int) $p('id'), $statusAktif()), 'master?tab=sparepart', fn (bool $aktif) => 'Data sparepart berhasil di' . ($aktif ? 'aktifkan.' : 'nonaktifkan.')],
            'statusjasa' => [fn () => $b->ubahStatusJasa((int) $p('id'), $statusAktif()), 'master?tab=jasa', fn (bool $aktif) => 'Data jasa berhasil di' . ($aktif ? 'aktifkan.' : 'nonaktifkan.')],
            'statuspengguna' => [fn () => $b->ubahStatusPengguna((int) $p('id'), $statusAktif()), 'master?tab=pengguna', fn (bool $aktif) => 'Data pengguna berhasil di' . ($aktif ? 'aktifkan.' : 'nonaktifkan.')],
            'hapussparepart' => [fn () => $b->hapusSparepart((int) $p('id')), 'master?tab=sparepart', 'Data sparepart berhasil dihapus.'],
            'hapusjasa' => [fn () => $b->hapusJasa((int) $p('id')), 'master?tab=jasa', 'Data jasa berhasil dihapus.'],
            'hapuspengguna' => [fn () => $b->hapusPengguna((int) $p('id')), 'master?tab=pengguna', 'Data pengguna berhasil dihapus.'],
            'hapusrekeningbank' => [fn () => $b->hapusRekeningBank((int) $p('id')), 'master?tab=pembayaran'],
        ];
        $rute = $peta[$aksi] ?? [null, '/'];
        [$fn, $kembali] = $rute;
        $pesanSukses = $rute[2] ?? 'Berhasil disimpan.';

        return $this->jalankan($fn, $kembali, null, null, $pesanSukses);
    }

    private function unggahBukti(int $id)
    {
        if ($r = $this->cek('pelanggan', 'admin')) {
            return $r;
        }
        if (! $this->tokenSah()) {
            return redirect()->to(site_url("servis/$id"))->with('galat', 'Permintaan tidak sah atau kedaluwarsa.');
        }

        $metode = (string) $this->request->getPost('metode');
        $ukuranMaksimal = $metode === 'Transfer Bank' ? 2 * 1024 * 1024 : 5 * 1024 * 1024;
        try {
            $upload = $this->simpanGambar($this->request->getFile('bukti'), 'bukti_', $ukuranMaksimal);
        } catch (Gagal $e) {
            return redirect()->to(site_url("servis/$id"))->withInput()->with('galat', $e->getMessage());
        }

        return $this->jalankan(
            fn () => $this->bengkel->ajukanPembayaran(
                $id,
                $metode,
                (string) $this->request->getPost('nominal'),
                $upload['nama'],
                is_numeric($this->request->getPost('rekening_bank_id')) && (int) $this->request->getPost('rekening_bank_id') > 0
                    ? (int) $this->request->getPost('rekening_bank_id')
                    : null
            ),
            "servis/$id",
            $upload['path'],
            null,
            'Bukti pembayaran berhasil dikirim dan sedang menunggu pemeriksaan admin.'
        );
    }

    private function simpanKonfigurasiPembayaran()
    {
        if ($r = $this->cek('admin')) {
            return $r;
        }
        if (! $this->tokenSah()) {
            return redirect()->to(site_url('master?tab=pembayaran'))->with('galat', 'Permintaan tidak sah atau kedaluwarsa.');
        }

        $upload = null;
        $file = $this->request->getFile('qris');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            try {
                $upload = $this->simpanGambar($file, 'qris_');
            } catch (Gagal $e) {
                return redirect()->to(site_url('master?tab=pembayaran'))->withInput()->with('galat', $e->getMessage());
            }
        }

        $konfigurasi = $upload ? (new KonfigurasiPembayaranModel($this->db))->getConfiguration() : [];
        $lama = $konfigurasi['qris_file'] ?? null;
        $hapusLama = null;
        if ($lama && preg_match('/^qris_[a-f0-9]{32}\.(jpg|png)$/', $lama)) {
            $hapusLama = fn () => $this->hapusFile(WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'pembayaran' . DIRECTORY_SEPARATOR . $lama);
        }

        return $this->jalankan(
            fn () => $this->bengkel->simpanKonfigurasiPembayaran($upload['nama'] ?? null),
            'master?tab=pembayaran',
            $upload['path'] ?? null,
            $hapusLama
        );
    }

    private function simpanGambar($file, string $awalan, int $ukuranMaksimal = 5 * 1024 * 1024): array
    {
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            throw new Gagal('Pilih file gambar JPG, JPEG, atau PNG yang valid.');
        }
        if ($file->hasMoved() || ! $file->isValid()) {
            throw new Gagal('Unggah gambar gagal. Pilih file yang valid.');
        }
        if ($file->getSize() > $ukuranMaksimal) {
            throw new Gagal('Ukuran gambar maksimal ' . (int) ($ukuranMaksimal / 1048576) . ' MB.');
        }

        $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$file->getMimeType()] ?? null;
        if ($ekstensi === null) {
            throw new Gagal('Tipe file harus JPG, JPEG, atau PNG.');
        }

        $direktori = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'pembayaran';
        if (! is_dir($direktori) && ! mkdir($direktori, 0750, true) && ! is_dir($direktori)) {
            throw new Gagal('Folder penyimpanan bukti pembayaran tidak dapat dibuat.');
        }
        $nama = $awalan . bin2hex(random_bytes(16)) . '.' . $ekstensi;
        $path = $direktori . DIRECTORY_SEPARATOR . $nama;
        try {
            $file->move($direktori, $nama);
        } catch (\CodeIgniter\HTTP\Exceptions\HTTPException $e) {
            log_message('error', 'Gagal menyimpan unggahan pembayaran: {error}', ['error' => $e->getMessage()]);
            $this->hapusFile($path);
            throw new Gagal('Gambar tidak dapat disimpan. Periksa izin folder penyimpanan.');
        }

        return ['nama' => $nama, 'path' => $path];
    }

    private function hapusFile(?string $path): void
    {
        if ($path && is_file($path) && ! unlink($path)) {
            log_message('warning', 'Gagal membersihkan file pembayaran: {path}', ['path' => $path]);
        }
    }

    private function jalankan(
        ?callable $fn,
        string $kembali,
        ?string $hapusJikaGagal = null,
        ?callable $setelahBerhasil = null,
        string|callable $pesanSukses = 'Berhasil disimpan.'
    )
    {
        if ($r = $this->cek()) {
            $this->hapusFile($hapusJikaGagal);

            return $r;
        }
        if (! $fn || ! $this->tokenSah()) {
            $this->hapusFile($hapusJikaGagal);

            return redirect()->to(url($kembali))->with('galat', 'Permintaan tidak sah atau kedaluwarsa.');
        }
        $this->db->transException(true)->transBegin();
        try {
            $hasil = $fn();
            $this->db->transCommit();
        } catch (Gagal $e) {
            $this->db->transRollback();
            $this->hapusFile($hapusJikaGagal);

            return redirect()->to(url($kembali))->withInput()->with('galat', $e->getMessage());
        } catch (\Throwable $e) {
            $this->db->transRollback();
            $this->hapusFile($hapusJikaGagal);
            log_message('error', (string) $e);

            return redirect()->to(url($kembali))->withInput()->with('galat', 'Terjadi kesalahan sistem. Data tidak diubah.');
        }

        if ($setelahBerhasil) {
            $setelahBerhasil();
        }

        $pesan = is_callable($pesanSukses) ? $pesanSukses($hasil) : $pesanSukses;

        return redirect()->to(url(is_string($hasil) ? $hasil : $kembali))->with('ok', $pesan);
    }
}
