-- Jalankan satu kali setelah 2_tambahan.sql pada database bengkel_diagon_alley.
-- Perubahan ini hanya menambah kolom/tabel dan mengganti trigger perhitungan pembayaran.
USE bengkel_diagon_alley;

CREATE TABLE IF NOT EXISTS konfigurasi_pembayaran (
  id              TINYINT UNSIGNED NOT NULL,
  qris_file       VARCHAR(255) NULL,
  nama_bank       VARCHAR(80) NULL,
  nomor_rekening  VARCHAR(80) NULL,
  nama_pemilik    VARCHAR(120) NULL,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

INSERT INTO konfigurasi_pembayaran (id) VALUES (1)
ON DUPLICATE KEY UPDATE id = VALUES(id);

DROP PROCEDURE IF EXISTS diagon_tambah_kolom_verifikasi_pembayaran;
DELIMITER $$
CREATE PROCEDURE diagon_tambah_kolom_verifikasi_pembayaran()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND COLUMN_NAME = 'status_verifikasi'
  ) THEN
    ALTER TABLE pembayaran
      ADD COLUMN status_verifikasi ENUM('Menunggu Verifikasi','Dikonfirmasi','Ditolak') NOT NULL DEFAULT 'Dikonfirmasi'
      AFTER nominal;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND COLUMN_NAME = 'bukti_file'
  ) THEN
    ALTER TABLE pembayaran ADD COLUMN bukti_file VARCHAR(255) NULL AFTER status_verifikasi;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND COLUMN_NAME = 'alasan_penolakan'
  ) THEN
    ALTER TABLE pembayaran ADD COLUMN alasan_penolakan VARCHAR(255) NULL AFTER bukti_file;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND COLUMN_NAME = 'diajukan_at'
  ) THEN
    ALTER TABLE pembayaran
      ADD COLUMN diajukan_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER dibayar_at;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND COLUMN_NAME = 'diverifikasi_at'
  ) THEN
    ALTER TABLE pembayaran ADD COLUMN diverifikasi_at TIMESTAMP NULL AFTER diajukan_at;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND COLUMN_NAME = 'diverifikasi_oleh'
  ) THEN
    ALTER TABLE pembayaran ADD COLUMN diverifikasi_oleh INT UNSIGNED NULL AFTER diverifikasi_at;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND INDEX_NAME = 'idx_bayar_verifikasi'
  ) THEN
    ALTER TABLE pembayaran ADD KEY idx_bayar_verifikasi (status_verifikasi);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'pembayaran' AND CONSTRAINT_NAME = 'fk_bayar_verifikasi'
  ) THEN
    ALTER TABLE pembayaran
      ADD CONSTRAINT fk_bayar_verifikasi FOREIGN KEY (diverifikasi_oleh)
      REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL;
  END IF;
END$$
DELIMITER ;

CALL diagon_tambah_kolom_verifikasi_pembayaran();
DROP PROCEDURE diagon_tambah_kolom_verifikasi_pembayaran;

DROP TRIGGER IF EXISTS trg_pembayaran_ai;
DROP TRIGGER IF EXISTS trg_pembayaran_au;
DELIMITER $$
CREATE TRIGGER trg_pembayaran_ai AFTER INSERT ON pembayaran
FOR EACH ROW
BEGIN
  DECLARE v_bayar DECIMAL(12,2);
  SELECT COALESCE(SUM(nominal), 0) INTO v_bayar
  FROM pembayaran
  WHERE invoice_id = NEW.invoice_id
    AND status_verifikasi = 'Dikonfirmasi'
    AND dibatalkan_at IS NULL;

  UPDATE invoice
  SET total_dibayar = v_bayar,
      status_bayar = CASE
        WHEN v_bayar >= total THEN 'Paid'
        WHEN v_bayar > 0 THEN 'Partial'
        ELSE 'Unpaid'
      END
  WHERE id = NEW.invoice_id;
END$$

CREATE TRIGGER trg_pembayaran_au AFTER UPDATE ON pembayaran
FOR EACH ROW
BEGIN
  DECLARE v_bayar DECIMAL(12,2);
  SELECT COALESCE(SUM(nominal), 0) INTO v_bayar
  FROM pembayaran
  WHERE invoice_id = NEW.invoice_id
    AND status_verifikasi = 'Dikonfirmasi'
    AND dibatalkan_at IS NULL;

  UPDATE invoice
  SET total_dibayar = v_bayar,
      status_bayar = CASE
        WHEN v_bayar >= total THEN 'Paid'
        WHEN v_bayar > 0 THEN 'Partial'
        ELSE 'Unpaid'
      END
  WHERE id = NEW.invoice_id;
END$$
DELIMITER ;

CREATE OR REPLACE VIEW v_pendapatan_harian AS
SELECT DATE(dibayar_at) AS tanggal, COUNT(*) AS jumlah_transaksi, SUM(nominal) AS pendapatan
FROM pembayaran
WHERE status_verifikasi = 'Dikonfirmasi' AND dibatalkan_at IS NULL
GROUP BY DATE(dibayar_at);
