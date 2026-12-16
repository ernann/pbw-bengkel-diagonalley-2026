<?php

namespace App\Libraries;

/** Nilai tetap yang boleh disesuaikan bengkel. */
class Aturan
{
    /** GANTI dengan daftar checklist QC resmi bengkel. */
    public const QC = [
        'Semua pekerjaan yang disetujui sudah selesai',
        'Tidak ada kebocoran oli atau cairan',
        'Rem berfungsi normal',
        'Mesin hidup dan bersuara normal',
        'Lampu dan kelistrikan berfungsi',
        'Kendaraan bersih dan tidak ada alat tertinggal',
    ];
    public const METODE = ['QRIS', 'Transfer Bank', 'Tunai'];
    public const INSTRUKSI = [
        'QRIS'          => 'Scan QRIS bengkel di kasir, lalu bayar sesuai tagihan.',
        'Transfer Bank' => 'Transfer ke rekening BCA 000-111-2222 (contoh, ganti dengan rekening asli) a.n. Diagon Alley Automotive Workshop, lalu tunjukkan bukti ke admin.',
        'Tunai'         => 'Serahkan uang tunai kepada admin.',
    ];
    public const URGENSI = ['Keselamatan', 'Disarankan', 'Bisa ditunda'];
    public const LANGKAH = ['Waiting', 'Assigned', 'Inspection', 'Estimation', 'In Progress', 'Admin Review', 'Ready for Pickup', 'Completed'];
}
