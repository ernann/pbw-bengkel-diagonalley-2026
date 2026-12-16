-- =====================================================================
--  DATABASE : bengkel_diagon_alley
--  Sistem   : Diagon Alley Automotive Workshop (SI Manajemen Bengkel Mobil)
--  Target   : MySQL 8 / MariaDB 10.4+ (XAMPP), CodeIgniter 4
--  Acuan    : (1) program HTML v2  (2) activity diagram 1-7
--
--  RINGKASAN
--   17 tabel, 4 view, 2 trigger.
--   Role   : admin, mekanik, pelanggan, owner (owner = read-only, hanya laporan)
--   Alur status servis (sesuai program):
--     Waiting -> Assigned -> Inspection -> Estimation -> In Progress
--     (-> Waiting for Parts bila stok kurang) -> Admin Review
--     -> Ready for Pickup -> Completed        | Cancelled (ditolak/batal)
--
--  PEMETAAN ISTILAH ACTIVITY DIAGRAM  ->  STATUS DI DATABASE
--     Pending                         -> Waiting
--     Rejected                        -> Cancelled (+ servis.alasan_penolakan)
--     Queued (diterima + mekanik)     -> Assigned
--     Inspection                      -> Inspection
--     Waiting Estimate / Approval     -> Estimation
--     In Progress                     -> In Progress
--     Waiting for Parts               -> Waiting for Parts
--     QC (checklist + hasil)          -> Admin Review, hasil di tabel qc_servis
--     Ready for Pickup                -> Ready for Pickup
--     Pembayaran Unpaid / Paid        -> invoice.status_bayar (Unpaid/Partial/Paid)
--     Completed                       -> Completed
-- =====================================================================

DROP DATABASE IF EXISTS bengkel_diagon_alley;
CREATE DATABASE bengkel_diagon_alley
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bengkel_diagon_alley;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. users  (Activity 1 Registrasi, Activity 2 Login)
--    Registrasi: nama, username, email, no HP, password -> role 'pelanggan'
--    Username/email tidak boleh sama -> UNIQUE
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL,
  email         VARCHAR(100) NULL,
  no_hp         VARCHAR(20)  NULL,
  password      VARCHAR(255) NOT NULL COMMENT 'hash password_hash() CI4, bukan teks asli',
  role          ENUM('admin','mekanik','pelanggan','owner') NOT NULL DEFAULT 'pelanggan',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. kendaraan  (Activity 3: pilih/tambah kendaraan)
--    user_id NULL = kendaraan pelanggan walk-in tanpa akun
-- ---------------------------------------------------------------------
CREATE TABLE kendaraan (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED NULL,
  pemilik_nama_snapshot VARCHAR(100) NULL,
  plat_nomor    VARCHAR(15)  NOT NULL,
  merek_model   VARCHAR(100) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kendaraan_plat (plat_nomor),
  KEY idx_kendaraan_user (user_id),
  CONSTRAINT fk_kendaraan_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. slot_jam  (booking pilih tanggal + jam; program: 08:00,10:00,13:00,15:00)
--    Slot penuh bila jumlah servis aktif pada tanggal+jam >= jumlah mekanik aktif
--    (lihat view v_slot_terpakai)
-- ---------------------------------------------------------------------
CREATE TABLE slot_jam (
  id          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  jam         TIME NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_slot_jam (jam)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. jasa  (master jasa servis, dipakai saat admin menyusun estimasi)
-- ---------------------------------------------------------------------
CREATE TABLE jasa (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama        VARCHAR(100) NOT NULL,
  harga       DECIMAL(12,2) NOT NULL DEFAULT 0,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jasa_nama (nama),
  CONSTRAINT ck_jasa_harga CHECK (harga >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. sparepart  (master + stok)
--    Rumus program: sisa = stok_awal + masuk - keluar
--    Kolom 'stok' = sisa, dijaga otomatis oleh trigger trg_stok_log_ai
-- ---------------------------------------------------------------------
CREATE TABLE sparepart (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode          VARCHAR(20)  NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  harga_jual    DECIMAL(12,2) NOT NULL DEFAULT 0,
  stok_awal     INT NOT NULL DEFAULT 0,
  stok          INT NOT NULL DEFAULT 0 COMMENT 'sisa stok, jangan diubah manual',
  stok_minimum  INT NOT NULL DEFAULT 0,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sparepart_kode (kode),
  CONSTRAINT ck_sp_harga CHECK (harga_jual >= 0),
  CONSTRAINT ck_sp_stok  CHECK (stok >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. servis  (work order: booking online, walk-in, antrean, status)
--    Activity 3, 4, 5, 6
-- ---------------------------------------------------------------------
CREATE TABLE servis (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_wo              VARCHAR(20) NOT NULL COMMENT 'format WO-2026-000001',
  pelanggan_id       INT UNSIGNED NULL COMMENT 'NULL = walk-in tanpa akun',
  pelanggan_nama_snapshot VARCHAR(100) NULL,
  nama_walkin        VARCHAR(100) NULL COMMENT 'nama pelanggan walk-in',
  kendaraan_id       INT UNSIGNED NOT NULL,
  mekanik_id         INT UNSIGNED NULL COMMENT 'diisi admin saat booking diterima',
  mekanik_nama_snapshot VARCHAR(100) NULL,
  jenis_kedatangan   ENUM('Online','Walk-in') NOT NULL DEFAULT 'Online',
  prioritas          ENUM('Normal','Urgent') NOT NULL DEFAULT 'Normal',
  keluhan            TEXT NOT NULL,
  tgl_booking        DATE NULL COMMENT 'hanya booking online',
  slot_id            TINYINT UNSIGNED NULL COMMENT 'hanya booking online',
  status             ENUM('Waiting','Assigned','Inspection','Estimation','In Progress',
                          'Waiting for Parts','Admin Review','Ready for Pickup',
                          'Completed','Cancelled') NOT NULL DEFAULT 'Waiting',
  alasan_penolakan   TEXT NULL COMMENT 'wajib bila status Cancelled',
  diagnosis          TEXT NULL COMMENT 'ringkasan diagnosis mekanik',
  estimasi_final     TINYINT(1) NOT NULL DEFAULT 0,
  catatan_revisi     TEXT NULL COMMENT 'catatan admin saat dikembalikan ke mekanik',
  created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_servis_wo (no_wo),
  KEY idx_servis_pelanggan (pelanggan_id),
  KEY idx_servis_kendaraan (kendaraan_id),
  KEY idx_servis_mekanik (mekanik_id, status),
  KEY idx_servis_status (status, prioritas, created_at),
  KEY idx_servis_slot (tgl_booking, slot_id),
  CONSTRAINT fk_servis_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_servis_kendaraan FOREIGN KEY (kendaraan_id) REFERENCES kendaraan(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_servis_mekanik   FOREIGN KEY (mekanik_id)   REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_servis_slot      FOREIGN KEY (slot_id)      REFERENCES slot_jam(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  -- Catatan: pelanggan_id atau nama_walkin harus terisi (divalidasi di aplikasi/model CI4;
  -- MySQL melarang CHECK pada kolom FK yang memakai ON DELETE SET NULL)
  CONSTRAINT ck_servis_tolak CHECK (status <> 'Cancelled' OR alasan_penolakan IS NOT NULL)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. rekomendasi_servis  (Activity 4: diagnosis, estimasi, persetujuan)
--    1 baris = 1 item temuan + tindakan + (sparepart) + harga + keputusan
--    harga_* adalah snapshot saat estimasi dikirim (harga master bisa berubah)
--    subtotal = harga_jasa + jumlah * harga_sparepart
-- ---------------------------------------------------------------------
CREATE TABLE rekomendasi_servis (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  servis_id         INT UNSIGNED NOT NULL,
  temuan            VARCHAR(255) NOT NULL,
  tindakan          VARCHAR(255) NOT NULL,
  urgensi           ENUM('Keselamatan','Disarankan','Bisa ditunda') NOT NULL DEFAULT 'Disarankan',
  sparepart_id      INT UNSIGNED NULL,
  sparepart_kode_snapshot VARCHAR(20) NULL,
  sparepart_nama_snapshot VARCHAR(100) NULL,
  jumlah            INT NOT NULL DEFAULT 1,
  jasa_id           INT UNSIGNED NULL,
  jasa_nama_snapshot VARCHAR(100) NULL,
  harga_jasa        DECIMAL(12,2) NULL COMMENT 'NULL = belum diberi harga admin',
  harga_sparepart   DECIMAL(12,2) NOT NULL DEFAULT 0,
  is_tambahan       TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = pekerjaan tambahan usulan mekanik saat pengerjaan',
  dikirim_at        TIMESTAMP NULL COMMENT 'waktu estimasi item dikirim ke pelanggan',
  keputusan         ENUM('Setuju','Tidak','Tanya') NULL COMMENT 'NULL = belum diputuskan',
  penjelasan_admin  TEXT NULL COMMENT 'jawaban admin bila pelanggan memilih Tanya',
  diputuskan_at     TIMESTAMP NULL,
  sudah_dikerjakan  TINYINT(1) NOT NULL DEFAULT 0,
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rek_servis (servis_id),
  KEY idx_rek_sparepart (sparepart_id),
  CONSTRAINT fk_rek_servis    FOREIGN KEY (servis_id)    REFERENCES servis(id)    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_rek_sparepart FOREIGN KEY (sparepart_id) REFERENCES sparepart(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_rek_jasa      FOREIGN KEY (jasa_id)      REFERENCES jasa(id)      ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_rek_jumlah CHECK (jumlah >= 0),
  CONSTRAINT ck_rek_harga  CHECK (harga_jasa IS NULL OR harga_jasa >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. pemakaian_sparepart  (Activity 5: sparepart yang benar-benar dipakai)
--    Dasar harga invoice "sparepart aktual". Stok berkurang lewat stok_log.
-- ---------------------------------------------------------------------
CREATE TABLE pemakaian_sparepart (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  servis_id       INT UNSIGNED NOT NULL,
  rekomendasi_id  INT UNSIGNED NULL,
  sparepart_id    INT UNSIGNED NULL,
  sparepart_kode_snapshot VARCHAR(20) NULL,
  sparepart_nama_snapshot VARCHAR(100) NULL,
  jumlah          INT NOT NULL,
  harga_satuan    DECIMAL(12,2) NOT NULL,
  dicatat_oleh    INT UNSIGNED NULL,
  dicatat_oleh_nama_snapshot VARCHAR(100) NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pakai_servis (servis_id),
  KEY idx_pakai_sparepart (sparepart_id),
  CONSTRAINT fk_pakai_servis    FOREIGN KEY (servis_id)      REFERENCES servis(id)             ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_pakai_rek       FOREIGN KEY (rekomendasi_id) REFERENCES rekomendasi_servis(id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_pakai_sparepart FOREIGN KEY (sparepart_id)   REFERENCES sparepart(id)          ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pakai_user      FOREIGN KEY (dicatat_oleh)   REFERENCES users(id)              ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_pakai_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. stok_log  (riwayat stok masuk/keluar; halaman Stok & Laporan Sparepart)
--    servis_id NULL = penambahan stok (pengadaan)
--    Saat INSERT, trigger memperbarui sparepart.stok
-- ---------------------------------------------------------------------
CREATE TABLE stok_log (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sparepart_id  INT UNSIGNED NULL,
  sparepart_kode_snapshot VARCHAR(20) NULL,
  sparepart_nama_snapshot VARCHAR(100) NULL,
  jenis         ENUM('Masuk','Keluar') NOT NULL,
  jumlah        INT NOT NULL,
  servis_id     INT UNSIGNED NULL,
  user_id       INT UNSIGNED NULL COMMENT 'pelaku (admin / mekanik)',
  pelaku_nama_snapshot VARCHAR(100) NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stoklog_sp (sparepart_id, created_at),
  KEY idx_stoklog_servis (servis_id),
  CONSTRAINT fk_stoklog_sp     FOREIGN KEY (sparepart_id) REFERENCES sparepart(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_stoklog_servis FOREIGN KEY (servis_id)    REFERENCES servis(id)    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_stoklog_user   FOREIGN KEY (user_id)      REFERENCES users(id)     ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_stoklog_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10. qc_servis  (Activity 5: QC / verifikasi hasil pekerjaan)
--     Di program: mekanik konfirmasi selesai -> Admin Review -> admin
--     menyetujui (Lulus -> Ready for Pickup) atau mengembalikan
--     (Dikembalikan -> In Progress + catatan).
-- ---------------------------------------------------------------------
CREATE TABLE qc_servis (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  servis_id     INT UNSIGNED NOT NULL,
  pemeriksa_id  INT UNSIGNED NULL,
  pemeriksa_nama_snapshot VARCHAR(100) NULL,
  checklist     TEXT NULL COMMENT 'opsional: butir checklist QC',
  hasil         ENUM('Lulus','Dikembalikan') NOT NULL,
  catatan       TEXT NULL COMMENT 'wajib bila Dikembalikan',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_qc_servis (servis_id),
  CONSTRAINT fk_qc_servis    FOREIGN KEY (servis_id)    REFERENCES servis(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_qc_pemeriksa FOREIGN KEY (pemeriksa_id) REFERENCES users(id)  ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_qc_catatan CHECK (hasil = 'Lulus' OR catatan IS NOT NULL)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. invoice  (Activity 6: sparepart aktual + jasa)  1 servis = 1 invoice
--     total_dibayar & status_bayar diperbarui trigger trg_pembayaran_ai
-- ---------------------------------------------------------------------
CREATE TABLE invoice (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  servis_id       INT UNSIGNED NOT NULL,
  total           DECIMAL(12,2) NOT NULL DEFAULT 0,
  total_dibayar   DECIMAL(12,2) NOT NULL DEFAULT 0,
  status_bayar    ENUM('Unpaid','Partial','Paid') NOT NULL DEFAULT 'Unpaid',
  metode_dipilih  ENUM('QRIS','Transfer Bank','Tunai') NULL COMMENT 'pilihan pelanggan sebelum admin konfirmasi',
  dibuat_oleh     INT UNSIGNED NULL,
  dibuat_oleh_nama_snapshot VARCHAR(100) NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_invoice_servis (servis_id),
  KEY idx_invoice_status (status_bayar),
  CONSTRAINT fk_invoice_servis FOREIGN KEY (servis_id)   REFERENCES servis(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_invoice_user   FOREIGN KEY (dibuat_oleh) REFERENCES users(id)  ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_invoice_total CHECK (total >= 0 AND total_dibayar >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 12. invoice_item  (baris Jasa dan Sparepart pada invoice / struk)
-- ---------------------------------------------------------------------
CREATE TABLE invoice_item (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  invoice_id    INT UNSIGNED NOT NULL,
  tipe          ENUM('Jasa','Sparepart') NOT NULL,
  deskripsi     VARCHAR(255) NOT NULL,
  sparepart_id  INT UNSIGNED NULL,
  jumlah        INT NOT NULL DEFAULT 1,
  harga_satuan  DECIMAL(12,2) NOT NULL,
  subtotal      DECIMAL(12,2) AS (jumlah * harga_satuan) STORED,
  PRIMARY KEY (id),
  KEY idx_item_invoice (invoice_id),
  CONSTRAINT fk_item_invoice   FOREIGN KEY (invoice_id)   REFERENCES invoice(id)   ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_item_sparepart FOREIGN KEY (sparepart_id) REFERENCES sparepart(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 13. pembayaran  (konfirmasi admin: QRIS / Transfer Bank / Tunai)
--     Mendukung pembayaran bertahap (Partial)
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  invoice_id      INT UNSIGNED NOT NULL,
  metode          ENUM('QRIS','Transfer Bank','Tunai') NOT NULL,
  nominal         DECIMAL(12,2) NOT NULL,
  dikonfirmasi_oleh INT UNSIGNED NULL,
  dikonfirmasi_oleh_nama_snapshot VARCHAR(100) NULL,
  dibayar_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bayar_invoice (invoice_id),
  KEY idx_bayar_waktu (dibayar_at),
  CONSTRAINT fk_bayar_invoice FOREIGN KEY (invoice_id)        REFERENCES invoice(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_bayar_user    FOREIGN KEY (dikonfirmasi_oleh) REFERENCES users(id)   ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT ck_bayar_nominal CHECK (nominal > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 14. struk  (struk digital, terbit saat invoice Paid)  format DA-2026-000001
-- ---------------------------------------------------------------------
CREATE TABLE struk (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  invoice_id  INT UNSIGNED NOT NULL,
  no_struk    VARCHAR(20) NOT NULL,
  terbit_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_struk_invoice (invoice_id),
  UNIQUE KEY uq_struk_no (no_struk),
  CONSTRAINT fk_struk_invoice FOREIGN KEY (invoice_id) REFERENCES invoice(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 15. riwayat_status  (log "Riwayat status" + dasar laporan waktu pengerjaan)
--     'status' memuat nama status ATAU keterangan aksi (mis. 'Invoice dibuat')
-- ---------------------------------------------------------------------
CREATE TABLE riwayat_status (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  servis_id   INT UNSIGNED NOT NULL,
  status      VARCHAR(255) NOT NULL,
  user_id     INT UNSIGNED NULL,
  user_nama_snapshot VARCHAR(100) NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_riwayat_servis (servis_id, created_at),
  CONSTRAINT fk_riwayat_servis FOREIGN KEY (servis_id) REFERENCES servis(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_riwayat_user   FOREIGN KEY (user_id)   REFERENCES users(id)  ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 16. notifikasi  (halaman Notifikasi + badge belum dibaca)
-- ---------------------------------------------------------------------
CREATE TABLE notifikasi (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NULL COMMENT 'penerima; NULL setelah akun dihapus',
  user_nama_snapshot VARCHAR(100) NULL,
  servis_id   INT UNSIGNED NULL,
  judul       VARCHAR(150) NOT NULL,
  pesan       TEXT NOT NULL,
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notif_user (user_id, is_read, created_at),
  CONSTRAINT fk_notif_user   FOREIGN KEY (user_id)   REFERENCES users(id)  ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_notif_servis FOREIGN KEY (servis_id) REFERENCES servis(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 17. penomoran  (generator nomor WO & struk per tahun, aman dari duplikat)
--     Pemakaian di CI4 (dalam transaksi):
--       INSERT INTO penomoran (jenis,tahun,terakhir) VALUES ('WO',2026,1)
--         ON DUPLICATE KEY UPDATE terakhir = LAST_INSERT_ID(terakhir + 1);
--       lalu SELECT LAST_INSERT_ID();  -> no_wo = CONCAT('WO-2026-', LPAD(n,6,'0'))
--     (untuk insert pertama, nomornya 1)
-- ---------------------------------------------------------------------
CREATE TABLE penomoran (
  jenis     ENUM('WO','STRUK') NOT NULL,
  tahun     SMALLINT UNSIGNED NOT NULL,
  terakhir  INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (jenis, tahun)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  TRIGGER
-- =====================================================================
DELIMITER $$

-- Stok otomatis: setiap catatan stok_log menggeser sparepart.stok
CREATE TRIGGER trg_stok_log_ai AFTER INSERT ON stok_log
FOR EACH ROW
BEGIN
  UPDATE sparepart
     SET stok = stok + IF(NEW.jenis = 'Masuk', NEW.jumlah, -NEW.jumlah)
   WHERE id = NEW.sparepart_id;
END$$

-- Status pembayaran otomatis: Unpaid / Partial / Paid
CREATE TRIGGER trg_pembayaran_ai AFTER INSERT ON pembayaran
FOR EACH ROW
BEGIN
  DECLARE v_total DECIMAL(12,2);
  DECLARE v_bayar DECIMAL(12,2);
  SELECT total INTO v_total FROM invoice WHERE id = NEW.invoice_id;
  SELECT COALESCE(SUM(nominal),0) INTO v_bayar FROM pembayaran WHERE invoice_id = NEW.invoice_id;
  UPDATE invoice
     SET total_dibayar = v_bayar,
         status_bayar  = CASE WHEN v_bayar >= v_total THEN 'Paid'
                              WHEN v_bayar > 0        THEN 'Partial'
                              ELSE 'Unpaid' END
   WHERE id = NEW.invoice_id;
END$$

DELIMITER ;

-- =====================================================================
--  VIEW  (siap pakai untuk dashboard, antrean, laporan owner)
-- =====================================================================

-- Antrean servis: urgent paling atas (Activity 3)
CREATE VIEW v_antrean AS
SELECT s.id, s.no_wo, s.status, s.prioritas, s.jenis_kedatangan,
       COALESCE(u.nama, s.nama_walkin) AS pelanggan,
       k.plat_nomor, k.merek_model, m.nama AS mekanik, s.created_at
FROM servis s
JOIN kendaraan k ON k.id = s.kendaraan_id
LEFT JOIN users u ON u.id = s.pelanggan_id
LEFT JOIN users m ON m.id = s.mekanik_id
WHERE s.status NOT IN ('Completed','Cancelled')
ORDER BY (s.prioritas = 'Urgent') DESC, s.created_at ASC;

-- Pemakaian slot booking: slot penuh bila terpakai >= jumlah mekanik aktif
CREATE VIEW v_slot_terpakai AS
SELECT s.tgl_booking AS tanggal, s.slot_id, sj.jam,
       COUNT(*) AS terpakai,
       (SELECT COUNT(*) FROM users WHERE role='mekanik' AND is_active=1) AS kapasitas
FROM servis s
JOIN slot_jam sj ON sj.id = s.slot_id
WHERE s.tgl_booking IS NOT NULL AND s.status <> 'Cancelled'
GROUP BY s.tgl_booking, s.slot_id, sj.jam;

-- Stok sparepart: stok awal, masuk, keluar, sisa, status menipis
CREATE VIEW v_stok_sparepart AS
SELECT sp.id, sp.kode, sp.nama, sp.stok_awal,
       COALESCE(SUM(CASE WHEN l.jenis='Masuk'  THEN l.jumlah END),0) AS total_masuk,
       COALESCE(SUM(CASE WHEN l.jenis='Keluar' THEN l.jumlah END),0) AS total_keluar,
       sp.stok AS sisa, sp.stok_minimum, sp.harga_jual,
       (sp.stok <= sp.stok_minimum) AS menipis
FROM sparepart sp
LEFT JOIN stok_log l ON l.sparepart_id = sp.id
GROUP BY sp.id, sp.kode, sp.nama, sp.stok_awal, sp.stok, sp.stok_minimum, sp.harga_jual;

-- Pendapatan per hari (Activity 7; ganti DATE() dengan YEARWEEK()/DATE_FORMAT bulanan bila perlu)
CREATE VIEW v_pendapatan_harian AS
SELECT DATE(p.dibayar_at) AS tanggal, COUNT(*) AS jumlah_transaksi, SUM(p.nominal) AS pendapatan
FROM pembayaran p
GROUP BY DATE(p.dibayar_at);

-- =====================================================================
--  DATA AWAL (sama dengan akun & data demo di program)
--  Password semua akun demo: diagon  (bcrypt)
-- =====================================================================
SET @pw = '$2b$12$nw5HWPO89eKqO0OdC41Zte7vCBZrPXYbVef2LHUIaNqktBa25qPwG';

INSERT INTO users (id, nama, username, email, no_hp, password, role) VALUES
 (1,'Andi Pratama',   'andi',  'andi@example.com',  '081200000001', @pw,'pelanggan'),
 (2,'Siti Rahma',     'siti',  'siti@example.com',  '081200000002', @pw,'pelanggan'),
 (3,'Admin Bengkel',  'admin', 'admin@diagon.test', '081200000003', @pw,'admin'),
 (4,'Budi Santoso',   'budi',  'budi@diagon.test',  '081200000004', @pw,'mekanik'),
 (5,'Dedi Kurniawan', 'dedi',  'dedi@diagon.test',  '081200000005', @pw,'mekanik'),
 (6,'Pemilik Bengkel','owner', 'owner@diagon.test', '081200000006', @pw,'owner');

INSERT INTO kendaraan (id, user_id, plat_nomor, merek_model) VALUES
 (1,1,'B 1234 ABC','Toyota Avanza'),
 (2,2,'B 5678 XYZ','Honda Brio'),
 (3,NULL,'D 4455 KL','Suzuki Ertiga');

INSERT INTO slot_jam (id, jam) VALUES (1,'08:00'),(2,'10:00'),(3,'13:00'),(4,'15:00');

INSERT INTO jasa (id, nama, harga) VALUES
 (1,'Servis rem',150000),(2,'Ganti oli',50000),(3,'Spooring',150000),(4,'Tune up',200000);

-- stok_awal = sisa akhir + keluar - masuk ; 'stok' diisi stok_awal lalu digeser trigger stok_log
INSERT INTO sparepart (id, kode, nama, harga_jual, stok_awal, stok, stok_minimum) VALUES
 (1,'SP-0001','Kampas rem',      350000,  7,  7, 3),
 (2,'SP-0002','Oli mesin (liter)', 62500, 24, 24, 5),
 (3,'SP-0003','Filter oli',       75000,  2,  2, 3),
 (4,'SP-0004','Busi',             25000, 20, 20, 4);

-- Waktu dasar tiap servis
SET @t1 = NOW() - INTERVAL 5 DAY;
SET @t2 = NOW() - INTERVAL 2 DAY;
SET @t3 = NOW() - INTERVAL 1 DAY;

INSERT INTO servis (id,no_wo,pelanggan_id,nama_walkin,kendaraan_id,mekanik_id,jenis_kedatangan,prioritas,
                    keluhan,status,diagnosis,estimasi_final,created_at) VALUES
 (1,'WO-2026-000001',2,NULL,2,4,'Online','Normal','Ganti oli rutin','Completed','Oli sudah waktunya diganti.',1,@t1),
 (2,'WO-2026-000002',1,NULL,1,4,'Online','Normal','Servis rem','Completed','Servis rem',1,@t2),
 (3,'WO-2026-000003',NULL,'Rudi Hartono',3,5,'Walk-in','Normal','Tune up','Completed','Tune up',1,@t3);

INSERT INTO rekomendasi_servis
 (id,servis_id,temuan,tindakan,urgensi,sparepart_id,jumlah,jasa_id,harga_jasa,harga_sparepart,
  dikirim_at,keputusan,diputuskan_at,sudah_dikerjakan) VALUES
 (1,1,'Oli sudah waktunya diganti','Ganti oli','Disarankan',2,4,2,  50000, 62500,@t1,'Setuju',@t1,1),
 (2,2,'Servis rem','Servis rem','Disarankan',1,2,1,               150000,350000,@t2,'Setuju',@t2,1),
 (3,3,'Tune up','Tune up','Disarankan',4,4,4,                     200000, 25000,@t3,'Setuju',@t3,1);

INSERT INTO pemakaian_sparepart (servis_id,rekomendasi_id,sparepart_id,jumlah,harga_satuan,dicatat_oleh,created_at) VALUES
 (1,1,2,4, 62500,4,@t1),
 (2,2,1,2,350000,4,@t2),
 (3,3,4,4, 25000,5,@t3);

-- Riwayat stok (trigger menyesuaikan sparepart.stok -> 10, 20, 2, 16)
INSERT INTO stok_log (sparepart_id,jenis,jumlah,servis_id,user_id,created_at) VALUES
 (2,'Keluar',4,1,4,@t1),
 (1,'Keluar',2,2,4,@t2),
 (4,'Keluar',4,3,5,@t3),
 (1,'Masuk', 5,NULL,3,NOW() - INTERVAL 4 DAY);

INSERT INTO qc_servis (servis_id,pemeriksa_id,hasil,catatan,created_at) VALUES
 (1,3,'Lulus',NULL,@t1 + INTERVAL 90 MINUTE),
 (2,3,'Lulus',NULL,@t2 + INTERVAL 90 MINUTE),
 (3,3,'Lulus',NULL,@t3 + INTERVAL 90 MINUTE);

INSERT INTO invoice (id,servis_id,total,metode_dipilih,dibuat_oleh,created_at) VALUES
 (1,1,300000,'Tunai',3,@t1 + INTERVAL 100 MINUTE),
 (2,2,850000,'QRIS', 3,@t2 + INTERVAL 100 MINUTE),
 (3,3,300000,'Tunai',3,@t3 + INTERVAL 100 MINUTE);

INSERT INTO invoice_item (invoice_id,tipe,deskripsi,sparepart_id,jumlah,harga_satuan) VALUES
 (1,'Jasa',     'Ganti oli (jasa)',   NULL,1, 50000),
 (1,'Sparepart','Oli mesin (liter)',  2,   4, 62500),
 (2,'Jasa',     'Servis rem (jasa)',  NULL,1,150000),
 (2,'Sparepart','Kampas rem',         1,   2,350000),
 (3,'Jasa',     'Tune up (jasa)',     NULL,1,200000),
 (3,'Sparepart','Busi',               4,   4, 25000);

-- Trigger menghitung total_dibayar & status_bayar -> Paid
INSERT INTO pembayaran (invoice_id,metode,nominal,dikonfirmasi_oleh,dibayar_at) VALUES
 (1,'Tunai',300000,3,@t1 + INTERVAL 120 MINUTE),
 (2,'QRIS', 850000,3,@t2 + INTERVAL 120 MINUTE),
 (3,'Tunai',300000,3,@t3 + INTERVAL 120 MINUTE);

INSERT INTO struk (invoice_id,no_struk,terbit_at) VALUES
 (1,'DA-2026-000001',@t1 + INTERVAL 120 MINUTE),
 (2,'DA-2026-000002',@t2 + INTERVAL 120 MINUTE),
 (3,'DA-2026-000003',@t3 + INTERVAL 120 MINUTE);

INSERT INTO penomoran (jenis,tahun,terakhir) VALUES ('WO',2026,3),('STRUK',2026,3);

INSERT INTO riwayat_status (servis_id,status,user_id,created_at) VALUES
 (1,'Waiting',2,@t1),
 (1,'Assigned',3,@t1 + INTERVAL 5 MINUTE),
 (1,'Inspection',4,@t1 + INTERVAL 15 MINUTE),
 (1,'Estimation',4,@t1 + INTERVAL 30 MINUTE),
 (1,'In Progress',3,@t1 + INTERVAL 45 MINUTE),
 (1,'Admin Review',4,@t1 + INTERVAL 80 MINUTE),
 (1,'Ready for Pickup',3,@t1 + INTERVAL 95 MINUTE),
 (1,'Completed',3,@t1 + INTERVAL 125 MINUTE),
 (2,'Waiting',1,@t2),
 (2,'Assigned',3,@t2 + INTERVAL 5 MINUTE),
 (2,'Inspection',4,@t2 + INTERVAL 15 MINUTE),
 (2,'Estimation',4,@t2 + INTERVAL 30 MINUTE),
 (2,'In Progress',3,@t2 + INTERVAL 45 MINUTE),
 (2,'Admin Review',4,@t2 + INTERVAL 80 MINUTE),
 (2,'Ready for Pickup',3,@t2 + INTERVAL 95 MINUTE),
 (2,'Completed',3,@t2 + INTERVAL 125 MINUTE),
 (3,'Waiting',3,@t3),
 (3,'Assigned',3,@t3 + INTERVAL 5 MINUTE),
 (3,'Inspection',5,@t3 + INTERVAL 15 MINUTE),
 (3,'Estimation',5,@t3 + INTERVAL 30 MINUTE),
 (3,'In Progress',3,@t3 + INTERVAL 45 MINUTE),
 (3,'Admin Review',5,@t3 + INTERVAL 80 MINUTE),
 (3,'Ready for Pickup',3,@t3 + INTERVAL 95 MINUTE),
 (3,'Completed',3,@t3 + INTERVAL 125 MINUTE);

INSERT INTO notifikasi (user_id,servis_id,judul,pesan,is_read,created_at) VALUES
 (2,1,'Pembayaran lunas','Struk DA-2026-000001 tersedia.',1,@t1 + INTERVAL 120 MINUTE),
 (1,2,'Pembayaran lunas','Struk DA-2026-000002 tersedia.',0,@t2 + INTERVAL 120 MINUTE);

-- =====================================================================
--  CONTOH QUERY (referensi untuk Model CI4)
-- =====================================================================
-- Login (Activity 2):
--   SELECT * FROM users WHERE username = ? AND is_active = 1;   -- lalu password_verify()
-- Cek slot penuh (Activity 3):
--   SELECT COALESCE((SELECT terpakai FROM v_slot_terpakai WHERE tanggal=? AND slot_id=?),0)
--          >= (SELECT COUNT(*) FROM users WHERE role='mekanik' AND is_active=1) AS penuh;
-- Total estimasi item yang disetujui (Activity 4):
--   SELECT SUM(COALESCE(harga_jasa,0) + jumlah*harga_sparepart)
--     FROM rekomendasi_servis WHERE servis_id=? AND keputusan='Setuju';
-- Sparepart kurang (-> Waiting for Parts) (Activity 5):
--   SELECT r.* FROM rekomendasi_servis r JOIN sparepart sp ON sp.id=r.sparepart_id
--    WHERE r.servis_id=? AND r.keputusan='Setuju' AND r.sudah_dikerjakan=0 AND sp.stok < r.jumlah;
-- Laporan servis per mekanik (Activity 7):
--   SELECT m.nama, COUNT(*) ditangani, SUM(s.status IN ('Ready for Pickup','Completed')) selesai
--     FROM servis s JOIN users m ON m.id=s.mekanik_id WHERE s.status<>'Cancelled' GROUP BY m.id;
