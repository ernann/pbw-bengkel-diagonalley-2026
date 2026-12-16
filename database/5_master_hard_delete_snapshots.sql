-- Jalankan satu kali setelah 4_rekening_bank.sql pada bengkel_diagon_alley.
-- Menambahkan snapshot audit dan mengizinkan FK sparepart menjadi NULL saat master dihapus.
USE bengkel_diagon_alley;

DROP PROCEDURE IF EXISTS diagon_master_hard_delete_snapshots;
DELIMITER $$
CREATE PROCEDURE diagon_master_hard_delete_snapshots()
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kendaraan' AND COLUMN_NAME='pemilik_nama_snapshot') THEN
    ALTER TABLE kendaraan ADD COLUMN pemilik_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='servis' AND COLUMN_NAME='pelanggan_nama_snapshot') THEN
    ALTER TABLE servis ADD COLUMN pelanggan_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='servis' AND COLUMN_NAME='mekanik_nama_snapshot') THEN
    ALTER TABLE servis ADD COLUMN mekanik_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='rekomendasi_servis' AND COLUMN_NAME='sparepart_kode_snapshot') THEN
    ALTER TABLE rekomendasi_servis ADD COLUMN sparepart_kode_snapshot VARCHAR(20) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='rekomendasi_servis' AND COLUMN_NAME='sparepart_nama_snapshot') THEN
    ALTER TABLE rekomendasi_servis ADD COLUMN sparepart_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='rekomendasi_servis' AND COLUMN_NAME='jasa_nama_snapshot') THEN
    ALTER TABLE rekomendasi_servis ADD COLUMN jasa_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='rekomendasi_servis' AND COLUMN_NAME='diputuskan_oleh_nama_snapshot') THEN
    ALTER TABLE rekomendasi_servis ADD COLUMN diputuskan_oleh_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pemakaian_sparepart' AND COLUMN_NAME='sparepart_kode_snapshot') THEN
    ALTER TABLE pemakaian_sparepart ADD COLUMN sparepart_kode_snapshot VARCHAR(20) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pemakaian_sparepart' AND COLUMN_NAME='sparepart_nama_snapshot') THEN
    ALTER TABLE pemakaian_sparepart ADD COLUMN sparepart_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pemakaian_sparepart' AND COLUMN_NAME='dicatat_oleh_nama_snapshot') THEN
    ALTER TABLE pemakaian_sparepart ADD COLUMN dicatat_oleh_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stok_log' AND COLUMN_NAME='sparepart_kode_snapshot') THEN
    ALTER TABLE stok_log ADD COLUMN sparepart_kode_snapshot VARCHAR(20) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stok_log' AND COLUMN_NAME='sparepart_nama_snapshot') THEN
    ALTER TABLE stok_log ADD COLUMN sparepart_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stok_log' AND COLUMN_NAME='pelaku_nama_snapshot') THEN
    ALTER TABLE stok_log ADD COLUMN pelaku_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='qc_servis' AND COLUMN_NAME='pemeriksa_nama_snapshot') THEN
    ALTER TABLE qc_servis ADD COLUMN pemeriksa_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='invoice' AND COLUMN_NAME='dibuat_oleh_nama_snapshot') THEN
    ALTER TABLE invoice ADD COLUMN dibuat_oleh_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pembayaran' AND COLUMN_NAME='dikonfirmasi_oleh_nama_snapshot') THEN
    ALTER TABLE pembayaran ADD COLUMN dikonfirmasi_oleh_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pembayaran' AND COLUMN_NAME='diverifikasi_oleh_nama_snapshot') THEN
    ALTER TABLE pembayaran ADD COLUMN diverifikasi_oleh_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pembayaran' AND COLUMN_NAME='dibatalkan_oleh_nama_snapshot') THEN
    ALTER TABLE pembayaran ADD COLUMN dibatalkan_oleh_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='riwayat_status' AND COLUMN_NAME='user_nama_snapshot') THEN
    ALTER TABLE riwayat_status ADD COLUMN user_nama_snapshot VARCHAR(100) NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='notifikasi' AND COLUMN_NAME='user_nama_snapshot') THEN
    ALTER TABLE notifikasi ADD COLUMN user_nama_snapshot VARCHAR(100) NULL;
  END IF;

  IF EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pemakaian_sparepart' AND COLUMN_NAME='sparepart_id' AND IS_NULLABLE='NO') THEN
    ALTER TABLE pemakaian_sparepart MODIFY sparepart_id INT UNSIGNED NULL;
  END IF;
  IF EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='stok_log' AND COLUMN_NAME='sparepart_id' AND IS_NULLABLE='NO') THEN
    ALTER TABLE stok_log MODIFY sparepart_id INT UNSIGNED NULL;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='notifikasi' AND CONSTRAINT_NAME='fk_notif_user' AND DELETE_RULE='SET NULL'
  ) THEN
    IF EXISTS (
      SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='notifikasi' AND CONSTRAINT_NAME='fk_notif_user'
    ) THEN
      ALTER TABLE notifikasi DROP FOREIGN KEY fk_notif_user;
    END IF;
    ALTER TABLE notifikasi MODIFY user_id INT UNSIGNED NULL COMMENT 'penerima; NULL setelah akun dihapus';
    ALTER TABLE notifikasi
      ADD CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL;
  END IF;
END$$
DELIMITER ;

CALL diagon_master_hard_delete_snapshots();
DROP PROCEDURE diagon_master_hard_delete_snapshots;
