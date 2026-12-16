-- Jalankan satu kali setelah 3_verifikasi_pembayaran.sql pada database bengkel_diagon_alley.
-- Menambahkan rekening tujuan bank tanpa menghapus konfigurasi atau riwayat pembayaran lama.
USE bengkel_diagon_alley;

CREATE TABLE IF NOT EXISTS rekening_bank (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_bank       VARCHAR(80) NOT NULL,
  nomor_rekening  VARCHAR(80) NOT NULL,
  nama_pemilik    VARCHAR(120) NOT NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rekening_bank (nama_bank, nomor_rekening),
  KEY idx_rekening_bank_active (is_active)
) ENGINE=InnoDB;

-- Pindahkan rekening lama dari pengaturan tunggal, bila sudah diisi admin.
INSERT INTO rekening_bank (nama_bank, nomor_rekening, nama_pemilik)
SELECT k.nama_bank, k.nomor_rekening, k.nama_pemilik
FROM konfigurasi_pembayaran k
WHERE k.id = 1
  AND k.nama_bank IS NOT NULL AND k.nama_bank <> ''
  AND k.nomor_rekening IS NOT NULL AND k.nomor_rekening <> ''
  AND k.nama_pemilik IS NOT NULL AND k.nama_pemilik <> ''
  AND NOT EXISTS (
    SELECT 1 FROM rekening_bank r
    WHERE r.nama_bank = k.nama_bank AND r.nomor_rekening = k.nomor_rekening
  );

DROP PROCEDURE IF EXISTS diagon_tambah_rekening_bank;
DELIMITER $$
CREATE PROCEDURE diagon_tambah_rekening_bank()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND COLUMN_NAME = 'rekening_bank_id'
  ) THEN
    ALTER TABLE pembayaran ADD COLUMN rekening_bank_id INT UNSIGNED NULL AFTER metode;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND INDEX_NAME = 'idx_pembayaran_rekening_bank'
  ) THEN
    ALTER TABLE pembayaran ADD KEY idx_pembayaran_rekening_bank (rekening_bank_id);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND CONSTRAINT_NAME = 'fk_pembayaran_rekening_bank'
  ) THEN
    ALTER TABLE pembayaran
      ADD CONSTRAINT fk_pembayaran_rekening_bank FOREIGN KEY (rekening_bank_id)
      REFERENCES rekening_bank(id) ON UPDATE CASCADE ON DELETE SET NULL;
  END IF;
END$$
DELIMITER ;

CALL diagon_tambah_rekening_bank();
DROP PROCEDURE diagon_tambah_rekening_bank;
