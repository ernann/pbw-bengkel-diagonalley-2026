<?php

namespace App\Controllers;

use App\Libraries\Gagal;

/** Semua perubahan data (POST). Tiap aksi berjalan dalam satu transaksi. */
class Aksi extends Dasar
{
    public function servis($id, $aksi)
    {
        $id = (int) $id;
        $p = fn (string $k) => $this->request->getPost($k);
        $b = $this->bengkel;
        $peta = [
            'tugaskan'  => fn () => $b->tugaskan($id, (int) $p('mekanik_id'), (string) $p('prioritas')),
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
            'batalbayar' => fn () => $b->batalBayar($id, (int) $p('bayar_id'), (string) $p('alasan')),
            'serahkan'  => fn () => $b->serahkan($id),
        ];

        return $this->jalankan($peta[$aksi] ?? null, "servis/$id");
    }

    public function umum($aksi)
    {
        $p = fn (string $k) => $this->request->getPost($k);
        $d = (array) $this->request->getPost();
        $b = $this->bengkel;
        $peta = [
            'booking'   => [fn () => 'servis/' . $b->booking($d), 'booking'],
            'walkin'    => [fn () => 'servis/' . $b->walkin($d), 'walkin'],
            'kendaraan' => [fn () => $p('id') ? $b->ubahKendaraan((int) $p('id'), (string) $p('merek')) : $b->tambahKendaraan((string) $p('plat'), (string) $p('merek')), 'kendaraan'],
            'stokmasuk' => [fn () => $b->stokMasuk((int) $p('sparepart_id'), (int) $p('jumlah')), 'stok'],
            'sparepart' => [fn () => $b->simpanSparepart($d), 'master?tab=sparepart'],
            'jasa'      => [fn () => $b->simpanJasa($d), 'master?tab=jasa'],
            'pengguna'  => [fn () => $b->tambahPengguna($d), 'master?tab=pengguna'],
            'ubahpengguna' => [fn () => $b->ubahPengguna((int) $p('id'), (bool) $p('is_active'), (string) $p('password_baru')), 'master?tab=pengguna'],
        ];
        [$fn, $kembali] = $peta[$aksi] ?? [null, '/'];

        return $this->jalankan($fn, $kembali);
    }

    private function jalankan(?callable $fn, string $kembali)
    {
        if ($r = $this->cek()) {
            return $r;
        }
        if (! $fn || ! $this->tokenSah()) {
            return redirect()->to(url($kembali))->with('galat', 'Permintaan tidak sah atau kedaluwarsa.');
        }
        $this->db->transException(true)->transBegin();
        try {
            $hasil = $fn();
            $this->db->transCommit();
        } catch (Gagal $e) {
            $this->db->transRollback();

            return redirect()->to(url($kembali))->withInput()->with('galat', $e->getMessage());
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', (string) $e);

            return redirect()->to(url($kembali))->withInput()->with('galat', 'Terjadi kesalahan sistem. Data tidak diubah.');
        }

        return redirect()->to(url(is_string($hasil) ? $hasil : $kembali))->with('ok', 'Berhasil disimpan.');
    }
}
