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
    public const BANK = ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'Permata'];
    public const INSTRUKSI = [
        'QRIS'          => 'Pindai QRIS bengkel dan bayar sesuai nominal yang tertera. Unggah bukti pembayaran untuk diverifikasi admin.',
        'Transfer Bank' => 'Transfer sesuai nominal ke rekening bengkel yang tertera. Unggah bukti transfer untuk diverifikasi admin.',
        'Tunai'         => 'Serahkan uang tunai kepada admin.',
    ];
    public const URGENSI = ['Keselamatan', 'Disarankan', 'Bisa ditunda'];
    public const LANGKAH = ['Waiting', 'Assigned', 'Inspection', 'Estimation', 'In Progress', 'Admin Review', 'Ready for Pickup', 'Completed'];
}
