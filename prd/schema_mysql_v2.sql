-- =====================================================================
--  jadwal-atip — Skema Database MySQL v2 (hasil refactoring)
--  Politeknik ATI Padang | InnoDB | utf8mb4 | MySQL 8.0.16+
--  Padanan migrasi Laravel di folder database/migrations
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---- Referensi ------------------------------------------------------
CREATE TABLE jenjang (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE, nama VARCHAR(255) NOT NULL,
  urutan SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE spesialisasi_lab (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(30) NOT NULL UNIQUE, nama VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- Inti -----------------------------------------------------------
CREATE TABLE program_studi (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE, nama VARCHAR(255) NOT NULL,
  jenjang_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_ps_jenjang FOREIGN KEY (jenjang_id) REFERENCES jenjang(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL UNIQUE,
  email_verified_at TIMESTAMP NULL, password VARCHAR(255) NOT NULL,
  role ENUM('admin','kaprodi','validator') NOT NULL DEFAULT 'kaprodi',
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE user_program_studi (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL, program_studi_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_user_prodi (user_id, program_studi_id),
  CONSTRAINT fk_ups_user  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_ups_prodi FOREIGN KEY (program_studi_id) REFERENCES program_studi(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tahun_akademik (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tahun VARCHAR(12) NOT NULL UNIQUE, is_aktif TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE semester (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tahun_akademik_id BIGINT UNSIGNED NOT NULL,
  jenis ENUM('GANJIL','GENAP','ANTARA') NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_semester (tahun_akademik_id, jenis),
  CONSTRAINT fk_sem_ta FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE blok (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  semester_id BIGINT UNSIGNED NOT NULL,
  nomor TINYINT UNSIGNED NOT NULL,                 -- bukan ENUM lagi
  tgl_mulai DATE NULL, tgl_selesai DATE NULL, is_aktif TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_blok (semester_id, nomor),
  CONSTRAINT fk_blok_sem FOREIGN KEY (semester_id) REFERENCES semester(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE gedung (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE, nama VARCHAR(255) NOT NULL,
  program_studi_id BIGINT UNSIGNED NULL, is_eksklusif TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_gd_prodi FOREIGN KEY (program_studi_id) REFERENCES program_studi(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ruangan (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(30) NOT NULL UNIQUE, gedung_id BIGINT UNSIGNED NULL,
  tipe ENUM('KELAS','LAB') NOT NULL, kapasitas INT UNSIGNED NOT NULL DEFAULT 40,
  spesialisasi_lab_id BIGINT UNSIGNED NULL,
  program_studi_id BIGINT UNSIGNED NULL, is_eksklusif TINYINT(1) NOT NULL DEFAULT 0,
  is_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_rg_gedung FOREIGN KEY (gedung_id) REFERENCES gedung(id) ON DELETE SET NULL,
  CONSTRAINT fk_rg_spes  FOREIGN KEY (spesialisasi_lab_id) REFERENCES spesialisasi_lab(id) ON DELETE SET NULL,
  CONSTRAINT fk_rg_prodi FOREIGN KEY (program_studi_id) REFERENCES program_studi(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE dosen (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nidn VARCHAR(30) NULL UNIQUE, nama VARCHAR(255) NOT NULL, gelar VARCHAR(255) NULL,
  program_studi_id BIGINT UNSIGNED NULL, beban_sks_maks INT UNSIGNED NOT NULL DEFAULT 12,
  is_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_ds_prodi FOREIGN KEY (program_studi_id) REFERENCES program_studi(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE laboran (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(255) NOT NULL, is_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE laboran_ruangan (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  laboran_id BIGINT UNSIGNED NOT NULL, ruangan_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_lab_ruang (laboran_id, ruangan_id),
  CONSTRAINT fk_lr_lab FOREIGN KEY (laboran_id) REFERENCES laboran(id) ON DELETE CASCADE,
  CONSTRAINT fk_lr_rg  FOREIGN KEY (ruangan_id) REFERENCES ruangan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE mata_kuliah (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(30) NOT NULL UNIQUE, nama VARCHAR(255) NOT NULL,
  program_studi_id BIGINT UNSIGNED NOT NULL, blok_id BIGINT UNSIGNED NOT NULL,
  semester_tingkat TINYINT UNSIGNED NOT NULL,      -- numerik, mendukung > 3
  sks TINYINT UNSIGNED NOT NULL,
  tipe ENUM('TEORI','PRAKTIKUM') NOT NULL,
  punya_komponen_praktikum TINYINT(1) NOT NULL DEFAULT 0,
  jumlah_pertemuan TINYINT UNSIGNED NOT NULL DEFAULT 1,
  butuh_lab_spesialisasi_id BIGINT UNSIGNED NULL,
  durasi_menit INT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_mk_prodi FOREIGN KEY (program_studi_id) REFERENCES program_studi(id) ON DELETE CASCADE,
  CONSTRAINT fk_mk_blok  FOREIGN KEY (blok_id) REFERENCES blok(id) ON DELETE CASCADE,
  CONSTRAINT fk_mk_spes  FOREIGN KEY (butuh_lab_spesialisasi_id) REFERENCES spesialisasi_lab(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kelas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  program_studi_id BIGINT UNSIGNED NOT NULL, blok_id BIGINT UNSIGNED NOT NULL,
  tingkat TINYINT UNSIGNED NOT NULL,               -- numerik, mendukung > 3
  paralel VARCHAR(2) NOT NULL, kode VARCHAR(10) NOT NULL,
  jumlah_mahasiswa INT UNSIGNED NOT NULL DEFAULT 30,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_kelas_kode_per_prodi_blok (program_studi_id, blok_id, kode),
  UNIQUE KEY uq_kelas_struktur (program_studi_id, blok_id, tingkat, paralel),
  CONSTRAINT fk_kls_prodi FOREIGN KEY (program_studi_id) REFERENCES program_studi(id) ON DELETE CASCADE,
  CONSTRAINT fk_kls_blok  FOREIGN KEY (blok_id) REFERENCES blok(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE matriks_kompetensi (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dosen_id BIGINT UNSIGNED NOT NULL, mata_kuliah_id BIGINT UNSIGNED NOT NULL,
  prioritas TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_komp (dosen_id, mata_kuliah_id),
  CONSTRAINT fk_mc_dosen FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE CASCADE,
  CONSTRAINT fk_mc_mk    FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE aturan_waktu (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  hari ENUM('SENIN','SELASA','RABU','KAMIS','JUMAT','SABTU','MINGGU') NOT NULL UNIQUE,
  jam_buka TIME NOT NULL DEFAULT '07:00:00', jam_tutup TIME NOT NULL DEFAULT '17:50:00',
  granularitas_menit INT UNSIGNED NOT NULL DEFAULT 10, is_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE blokir_waktu (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  hari ENUM('SENIN','SELASA','RABU','KAMIS','JUMAT','SABTU','MINGGU') NOT NULL,
  jam_mulai TIME NOT NULL, jam_selesai TIME NOT NULL, keterangan VARCHAR(255) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE aturan_durasi (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipe ENUM('TEORI','PRAKTIKUM') NOT NULL UNIQUE,
  menit_per_sks INT UNSIGNED NOT NULL, pembulatan_menit INT UNSIGNED NOT NULL DEFAULT 10,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- Ketidaktersediaan (refactor: 2 tabel ber-FK) -------------------
CREATE TABLE ketidaktersediaan_dosen (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dosen_id BIGINT UNSIGNED NOT NULL,
  hari ENUM('SENIN','SELASA','RABU','KAMIS','JUMAT','SABTU','MINGGU') NOT NULL,
  jam_mulai TIME NOT NULL, jam_selesai TIME NOT NULL, keterangan VARCHAR(255) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_ktd_dosen (dosen_id, hari),
  CONSTRAINT fk_ktd_dosen FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE ketidaktersediaan_laboran (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  laboran_id BIGINT UNSIGNED NOT NULL,
  hari ENUM('SENIN','SELASA','RABU','KAMIS','JUMAT','SABTU','MINGGU') NOT NULL,
  jam_mulai TIME NOT NULL, jam_selesai TIME NOT NULL, keterangan VARCHAR(255) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_ktl_lab (laboran_id, hari),
  CONSTRAINT fk_ktl_lab FOREIGN KEY (laboran_id) REFERENCES laboran(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- Singleton ------------------------------------------------------
CREATE TABLE pengaturan_dokumen (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lock_singleton CHAR(1) NOT NULL DEFAULT 'X' UNIQUE,
  baris_kop JSON NULL, path_logo VARCHAR(255) NULL, template_judul VARCHAR(255) NULL,
  jabatan_ttd VARCHAR(255) NULL, nama_ttd VARCHAR(255) NULL, nip_ttd VARCHAR(40) NULL,
  kota VARCHAR(255) NULL, tanggal_teks VARCHAR(255) NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT chk_pengaturan_dokumen_singleton CHECK (lock_singleton = 'X')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO pengaturan_dokumen (lock_singleton) VALUES ('X');

CREATE TABLE pengaturan_bobot (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode_constraint VARCHAR(40) NOT NULL UNIQUE, label VARCHAR(255) NULL,
  bobot INT NOT NULL DEFAULT 1, aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---- Output penjadwalan ---------------------------------------------
CREATE TABLE versi_jadwal (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  blok_id BIGINT UNSIGNED NOT NULL, program_studi_id BIGINT UNSIGNED NULL,
  nama VARCHAR(255) NULL, status ENUM('DRAFT','TERVALIDASI','TERBIT') NOT NULL DEFAULT 'DRAFT',
  generated_at TIMESTAMP NULL, dibuat_oleh BIGINT UNSIGNED NULL,
  skor_jam_kosong INT UNSIGNED NULL, catatan TEXT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT fk_vj_blok  FOREIGN KEY (blok_id) REFERENCES blok(id) ON DELETE CASCADE,
  CONSTRAINT fk_vj_prodi FOREIGN KEY (program_studi_id) REFERENCES program_studi(id) ON DELETE SET NULL,
  CONSTRAINT fk_vj_user  FOREIGN KEY (dibuat_oleh) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sesi_jadwal (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  versi_jadwal_id BIGINT UNSIGNED NOT NULL, blok_id BIGINT UNSIGNED NOT NULL,
  mata_kuliah_id BIGINT UNSIGNED NOT NULL, komponen ENUM('TEORI','PRAKTIKUM') NOT NULL DEFAULT 'TEORI',
  kelas_id BIGINT UNSIGNED NOT NULL, dosen_id BIGINT UNSIGNED NOT NULL,
  laboran_id BIGINT UNSIGNED NULL, ruangan_id BIGINT UNSIGNED NOT NULL,
  hari ENUM('SENIN','SELASA','RABU','KAMIS','JUMAT','SABTU','MINGGU') NOT NULL,
  jam_mulai TIME NOT NULL, jam_selesai TIME NOT NULL,
  pertemuan_ke TINYINT UNSIGNED NOT NULL DEFAULT 1, is_locked TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  KEY idx_sesi_dosen   (versi_jadwal_id, dosen_id, hari),
  KEY idx_sesi_ruangan (versi_jadwal_id, ruangan_id, hari),
  KEY idx_sesi_kelas   (versi_jadwal_id, kelas_id, hari),
  KEY idx_sesi_laboran (versi_jadwal_id, laboran_id, hari),
  UNIQUE KEY uq_sesi_penempatan (versi_jadwal_id, kelas_id, mata_kuliah_id, komponen, pertemuan_ke),
  CONSTRAINT fk_sj_versi FOREIGN KEY (versi_jadwal_id) REFERENCES versi_jadwal(id) ON DELETE CASCADE,
  CONSTRAINT fk_sj_blok  FOREIGN KEY (blok_id) REFERENCES blok(id) ON DELETE CASCADE,
  CONSTRAINT fk_sj_mk    FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah(id) ON DELETE CASCADE,
  CONSTRAINT fk_sj_kelas FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
  CONSTRAINT fk_sj_dosen FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sj_lab   FOREIGN KEY (laboran_id) REFERENCES laboran(id) ON DELETE SET NULL,
  CONSTRAINT fk_sj_rg    FOREIGN KEY (ruangan_id) REFERENCES ruangan(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ---- Trigger anti-bentrok (defense-in-depth) ------------------------
DELIMITER //
DROP TRIGGER IF EXISTS trg_sesi_jadwal_bi //
CREATE TRIGGER trg_sesi_jadwal_bi BEFORE INSERT ON sesi_jadwal FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM sesi_jadwal s WHERE s.versi_jadwal_id=NEW.versi_jadwal_id AND s.hari=NEW.hari
      AND s.dosen_id=NEW.dosen_id AND NEW.jam_mulai<s.jam_selesai AND NEW.jam_selesai>s.jam_mulai) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bentrok DOSEN: hari & jam beririsan'; END IF;
  IF EXISTS (SELECT 1 FROM sesi_jadwal s WHERE s.versi_jadwal_id=NEW.versi_jadwal_id AND s.hari=NEW.hari
      AND s.ruangan_id=NEW.ruangan_id AND NEW.jam_mulai<s.jam_selesai AND NEW.jam_selesai>s.jam_mulai) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bentrok RUANGAN: hari & jam beririsan'; END IF;
  IF EXISTS (SELECT 1 FROM sesi_jadwal s WHERE s.versi_jadwal_id=NEW.versi_jadwal_id AND s.hari=NEW.hari
      AND s.kelas_id=NEW.kelas_id AND NEW.jam_mulai<s.jam_selesai AND NEW.jam_selesai>s.jam_mulai) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bentrok KELAS: hari & jam beririsan'; END IF;
  IF NEW.laboran_id IS NOT NULL AND EXISTS (SELECT 1 FROM sesi_jadwal s WHERE s.versi_jadwal_id=NEW.versi_jadwal_id
      AND s.hari=NEW.hari AND s.laboran_id=NEW.laboran_id AND NEW.jam_mulai<s.jam_selesai AND NEW.jam_selesai>s.jam_mulai) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bentrok LABORAN: hari & jam beririsan'; END IF;
END //

DROP TRIGGER IF EXISTS trg_sesi_jadwal_bu //
CREATE TRIGGER trg_sesi_jadwal_bu BEFORE UPDATE ON sesi_jadwal FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM sesi_jadwal s WHERE s.versi_jadwal_id=NEW.versi_jadwal_id AND s.hari=NEW.hari
      AND s.dosen_id=NEW.dosen_id AND s.id<>NEW.id AND NEW.jam_mulai<s.jam_selesai AND NEW.jam_selesai>s.jam_mulai) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bentrok DOSEN: hari & jam beririsan'; END IF;
  IF EXISTS (SELECT 1 FROM sesi_jadwal s WHERE s.versi_jadwal_id=NEW.versi_jadwal_id AND s.hari=NEW.hari
      AND s.ruangan_id=NEW.ruangan_id AND s.id<>NEW.id AND NEW.jam_mulai<s.jam_selesai AND NEW.jam_selesai>s.jam_mulai) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bentrok RUANGAN: hari & jam beririsan'; END IF;
  IF EXISTS (SELECT 1 FROM sesi_jadwal s WHERE s.versi_jadwal_id=NEW.versi_jadwal_id AND s.hari=NEW.hari
      AND s.kelas_id=NEW.kelas_id AND s.id<>NEW.id AND NEW.jam_mulai<s.jam_selesai AND NEW.jam_selesai>s.jam_mulai) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bentrok KELAS: hari & jam beririsan'; END IF;
  IF NEW.laboran_id IS NOT NULL AND EXISTS (SELECT 1 FROM sesi_jadwal s WHERE s.versi_jadwal_id=NEW.versi_jadwal_id
      AND s.hari=NEW.hari AND s.laboran_id=NEW.laboran_id AND s.id<>NEW.id AND NEW.jam_mulai<s.jam_selesai AND NEW.jam_selesai>s.jam_mulai) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Bentrok LABORAN: hari & jam beririsan'; END IF;
END //
DELIMITER ;
-- =====================================================================
