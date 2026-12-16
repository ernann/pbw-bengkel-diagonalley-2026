-- Jalankan SETELAH 1_bengkel_diagon_alley.sql
USE bengkel_diagon_alley;

ALTER TABLE rekomendasi_servis
  ADD diputuskan_oleh INT UNSIGNED NULL AFTER diputuskan_at,
  ADD CONSTRAINT fk_rek_pemutus FOREIGN KEY (diputuskan_oleh) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL;

ALTER TABLE servis ADD no_hp_walkin VARCHAR(20) NULL AFTER nama_walkin;

ALTER TABLE qc_servis ADD jenis ENUM('Mekanik','Admin') NOT NULL DEFAULT 'Admin' AFTER pemeriksa_id;

ALTER TABLE pembayaran
  ADD dibatalkan_at TIMESTAMP NULL,
  ADD dibatalkan_oleh INT UNSIGNED NULL,
  ADD alasan_batal VARCHAR(255) NULL,
  ADD CONSTRAINT fk_bayar_pembatal FOREIGN KEY (dibatalkan_oleh) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL;

DROP TRIGGER IF EXISTS trg_pembayaran_ai;
DELIMITER $$
CREATE TRIGGER trg_pembayaran_ai AFTER INSERT ON pembayaran
FOR EACH ROW
BEGIN
  DECLARE v_bayar DECIMAL(12,2);
  SELECT COALESCE(SUM(nominal),0) INTO v_bayar FROM pembayaran WHERE invoice_id = NEW.invoice_id AND dibatalkan_at IS NULL;
  UPDATE invoice SET total_dibayar = v_bayar,
    status_bayar = CASE WHEN v_bayar >= total THEN 'Paid' WHEN v_bayar > 0 THEN 'Partial' ELSE 'Unpaid' END
  WHERE id = NEW.invoice_id;
END$$
CREATE TRIGGER trg_pembayaran_au AFTER UPDATE ON pembayaran
FOR EACH ROW
BEGIN
  DECLARE v_bayar DECIMAL(12,2);
  SELECT COALESCE(SUM(nominal),0) INTO v_bayar FROM pembayaran WHERE invoice_id = NEW.invoice_id AND dibatalkan_at IS NULL;
  UPDATE invoice SET total_dibayar = v_bayar,
    status_bayar = CASE WHEN v_bayar >= total THEN 'Paid' WHEN v_bayar > 0 THEN 'Partial' ELSE 'Unpaid' END
  WHERE id = NEW.invoice_id;
END$$
DELIMITER ;

CREATE OR REPLACE VIEW v_pendapatan_harian AS
SELECT DATE(dibayar_at) AS tanggal, COUNT(*) AS jumlah_transaksi, SUM(nominal) AS pendapatan
FROM pembayaran WHERE dibatalkan_at IS NULL GROUP BY DATE(dibayar_at);
