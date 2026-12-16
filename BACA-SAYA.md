# Diagon Alley Automotive Workshop

CodeIgniter 4 + MySQL/MariaDB + Bootstrap 5. Folder ini berisi kode aplikasi yang ditimpakan ke proyek CodeIgniter 4 baru.

## Instalasi (XAMPP)
1. Siapkan PHP 8.1 atau lebih baru. Di `php.ini`, aktifkan `extension=intl` dan `extension=mysqli`.
2. Pasang Composer, lalu jalankan: `composer create-project codeigniter4/appstarter diagon`
3. Salin folder `app`, `public`, dan `database` dari paket ini ke dalam folder `diagon` (timpa bila diminta).
4. Nyalakan MySQL. Di phpMyAdmin, impor berurutan:
   1. `database/1_bengkel_diagon_alley.sql` (PERINGATAN: menghapus database lama bernama sama)
   2. `database/2_tambahan.sql`
   3. `database/3_verifikasi_pembayaran.sql`
   4. `database/4_rekening_bank.sql`
   5. `database/5_master_hard_delete_snapshots.sql`
5. Salin `env.contoh` ke folder `diagon` dengan nama `.env`, sesuaikan password database.
6. Di folder `diagon` jalankan `php spark serve`, lalu buka http://localhost:8080

Bootstrap, ikon, dan font dimuat dari internet (CDN).

## Akun demo (password: diagon)
andi, siti (pelanggan) · admin · budi, dedi (mekanik) · owner

Ganti semua password demo sebelum dipakai sungguhan (menu Master Data > Pengguna).

## Yang perlu disesuaikan bengkel
Semua ada di `app/Libraries/Aturan.php`:
- Daftar checklist QC (saat ini contoh).
- Instruksi pembayaran.

Atur gambar QRIS resmi dan satu atau lebih rekening bank aktif melalui menu **Master Data > Pembayaran** sebagai admin. Bukti transfer JPG/PNG dibatasi 2 MB; bukti QRIS tetap dibatasi 5 MB. Berkas disimpan di `diagon/writable/uploads/pembayaran` dan hanya dapat dibuka oleh admin atau pemilik servis terkait.

Untuk transaksi Walk-In, admin membuka halaman detail transaksi, menekan **Pembayaran**, lalu memilih Tunai, QRIS, atau Transfer Bank. Bukti QRIS/transfer Walk-In diunggah oleh admin dan tetap berstatus Menunggu Verifikasi sampai admin memeriksa serta mengonfirmasi atau menolak pembayaran.

## Aturan yang diterapkan
- Alur: Waiting, Assigned, Inspection, Estimation, In Progress (atau Waiting for Parts), Admin Review, Ready for Pickup, Completed. Cancelled untuk ditolak atau dibatalkan.
- QC diisi mekanik, lalu diverifikasi admin.
- Persetujuan pelanggan walk-in tanpa akun dicatat admin.
- Jika semua item ditolak: tidak ada biaya inspeksi, invoice Rp0 langsung lunas.
- Kendaraan hanya bisa diserahkan setelah lunas. Pembayaran salah input bisa dibatalkan sebelum serah terima.

## Struktur
- `app/Libraries/Bengkel.php` : seluruh aturan bisnis
- `app/Controllers` : Auth, Halaman (tampilan), Aksi (perubahan data), Dasar (sesi, hak akses, CSRF)
- `app/Views` : tampilan
- `public/assets` : CSS tema, JavaScript, logo

## Status pengujian
Alur diuji dengan pengganti tiruan CodeIgniter dan SQLite, BUKAN CodeIgniter dan MySQL asli. Uji ulang di XAMPP sebelum diserahkan.
