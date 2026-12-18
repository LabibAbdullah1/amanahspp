-- =====================================================================
-- 01_ddl.sql
-- Skema Database Aplikasi Penerimaan Uang SPP MDA (Standar 3NF)
-- Kompatibel: MySQL 8.0+ dan MariaDB 10.4+
-- Aturan Bisnis:
--   - Sekali bayar per bulan (tidak ada cicilan parsial per bulan)
--   - Boleh menunggak & bayar rapel multi-bulan dalam 1 kuitansi
--   - Tarif berbeda antar santri (mis. 40rb, 50rb, 60rb) via master tarif
-- =====================================================================

CREATE DATABASE IF NOT EXISTS db_spp_mda
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE db_spp_mda;

-- Pastikan urutan pembuatan aman terhadap foreign key
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS log_aktivitas_spp;
DROP TABLE IF EXISTS detail_pembayaran_spp;
DROP TABLE IF EXISTS transaksi_pembayaran;
DROP TABLE IF EXISTS tagihan_spp;
DROP TABLE IF EXISTS riwayat_kelas_santri;
DROP TABLE IF EXISTS santri;
DROP TABLE IF EXISTS kategori_tarif_spp;
DROP TABLE IF EXISTS kelas;
DROP TABLE IF EXISTS tahun_ajaran;
DROP TABLE IF EXISTS pengguna;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Master Pengguna (Petugas / Admin / Bendahara / Kepala MDA)
CREATE TABLE pengguna (
    id_pengguna INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    peran ENUM('admin', 'penerima', 'bendahara', 'kepala') NOT NULL DEFAULT 'penerima',
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_pengguna_username UNIQUE (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Master Tahun Ajaran
CREATE TABLE tahun_ajaran (
    id_tahun_ajaran INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_tahun VARCHAR(20) NOT NULL, -- contoh: 2026/2027
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    is_aktif TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_tahun_ajaran_nama UNIQUE (nama_tahun),
    CONSTRAINT chk_tahun_ajaran_tanggal CHECK (tanggal_selesai > tanggal_mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Master Kelas
CREATE TABLE kelas (
    id_kelas INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_kelas VARCHAR(50) NOT NULL, -- contoh: Kelas 1, Kelas 2, dst.
    keterangan VARCHAR(150) NULL,
    CONSTRAINT uq_kelas_nama UNIQUE (nama_kelas)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Master Kategori Tarif SPP (Normalisasi 3NF untuk tarif 40k, 50k, 60k, dll.)
CREATE TABLE kategori_tarif_spp (
    id_tarif INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_tarif VARCHAR(50) NOT NULL, -- contoh: Subsidi, Reguler, Mandiri
    nominal_spp DECIMAL(12, 2) NOT NULL,
    keterangan VARCHAR(150) NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_kategori_tarif_nama UNIQUE (nama_tarif),
    CONSTRAINT chk_tarif_nominal_nonneg CHECK (nominal_spp >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Master Santri
CREATE TABLE santri (
    id_santri INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nis VARCHAR(30) NOT NULL,
    nama_lengkap VARCHAR(120) NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    nama_wali VARCHAR(120) NOT NULL,
    no_hp_wali VARCHAR(25) NULL,
    status ENUM('aktif', 'lulus', 'keluar') NOT NULL DEFAULT 'aktif',
    tanggal_masuk DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_santri_nis UNIQUE (nis),
    INDEX idx_santri_status (status),
    INDEX idx_santri_nama (nama_lengkap)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Relasi Riwayat Kelas & Tarif Santri per Tahun Ajaran
-- Memisahkan kelas & tarif dari master santri agar histori tahun lalu tetap akurat (3NF)
CREATE TABLE riwayat_kelas_santri (
    id_riwayat INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_santri INT UNSIGNED NOT NULL,
    id_kelas INT UNSIGNED NOT NULL,
    id_tahun_ajaran INT UNSIGNED NOT NULL,
    id_tarif INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_riwayat_santri_tahun UNIQUE (id_santri, id_tahun_ajaran),
    CONSTRAINT fk_riwayat_santri FOREIGN KEY (id_santri)
        REFERENCES santri (id_santri) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_riwayat_kelas FOREIGN KEY (id_kelas)
        REFERENCES kelas (id_kelas) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_riwayat_tahun_ajaran FOREIGN KEY (id_tahun_ajaran)
        REFERENCES tahun_ajaran (id_tahun_ajaran) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_riwayat_tarif FOREIGN KEY (id_tarif)
        REFERENCES kategori_tarif_spp (id_tarif) ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_riwayat_tahun_kelas (id_tahun_ajaran, id_kelas)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Tagihan SPP Bulanan
-- Sekali bayar per bulan (tidak ada cicilan di dalam 1 bulan)
-- nominal_tagihan disimpan sebagai snapshot agar aman jika tarif master berubah
CREATE TABLE tagihan_spp (
    id_tagihan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_riwayat INT UNSIGNED NOT NULL,
    bulan TINYINT UNSIGNED NOT NULL, -- 1..12
    tahun SMALLINT UNSIGNED NOT NULL, -- contoh: 2026
    nominal_tagihan DECIMAL(12, 2) NOT NULL,
    status ENUM('belum_bayar', 'lunas') NOT NULL DEFAULT 'belum_bayar',
    tanggal_jatuh_tempo DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_tagihan_riwayat_periode UNIQUE (id_riwayat, bulan, tahun),
    CONSTRAINT fk_tagihan_riwayat FOREIGN KEY (id_riwayat)
        REFERENCES riwayat_kelas_santri (id_riwayat) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_tagihan_bulan CHECK (bulan BETWEEN 1 AND 12),
    CONSTRAINT chk_tagihan_nominal CHECK (nominal_tagihan >= 0),
    INDEX idx_tagihan_status_periode (status, tahun, bulan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Header Transaksi Pembayaran (Kuitansi)
CREATE TABLE transaksi_pembayaran (
    id_transaksi INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    no_kuitansi VARCHAR(30) NOT NULL,
    id_santri INT UNSIGNED NOT NULL,
    id_pengguna INT UNSIGNED NOT NULL,
    tanggal_bayar DATE NOT NULL,
    total_bayar DECIMAL(12, 2) NOT NULL,
    metode_bayar ENUM('tunai', 'transfer', 'qris') NOT NULL DEFAULT 'tunai',
    keterangan VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_transaksi_kuitansi UNIQUE (no_kuitansi),
    CONSTRAINT fk_transaksi_santri FOREIGN KEY (id_santri)
        REFERENCES santri (id_santri) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_transaksi_pengguna FOREIGN KEY (id_pengguna)
        REFERENCES pengguna (id_pengguna) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_transaksi_total CHECK (total_bayar >= 0),
    INDEX idx_transaksi_tanggal (tanggal_bayar),
    INDEX idx_transaksi_santri (id_santri)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel Detail Pembayaran SPP
-- Memungkinkan 1 kuitansi melunasi banyak bulan (rapel tunggakan)
-- UNIQUE(id_tagihan) menjamin 1 bulan tagihan tidak mungkin dibayar 2 kali
CREATE TABLE detail_pembayaran_spp (
    id_detail INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_transaksi INT UNSIGNED NOT NULL,
    id_tagihan INT UNSIGNED NOT NULL,
    nominal_dibayar DECIMAL(12, 2) NOT NULL,
    CONSTRAINT uq_detail_tagihan UNIQUE (id_tagihan),
    CONSTRAINT fk_detail_transaksi FOREIGN KEY (id_transaksi)
        REFERENCES transaksi_pembayaran (id_transaksi) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_tagihan FOREIGN KEY (id_tagihan)
        REFERENCES tagihan_spp (id_tagihan) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_detail_nominal CHECK (nominal_dibayar >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabel Audit Log Aktivitas SPP
-- Menggunakan LONGTEXT (bukan JSON) agar kompatibel penuh di MySQL & MariaDB berbagai versi
CREATE TABLE log_aktivitas_spp (
    id_log BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tabel_terkait VARCHAR(64) NOT NULL,
    id_record INT UNSIGNED NOT NULL,
    aksi ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    data_lama LONGTEXT NULL,
    data_baru LONGTEXT NULL,
    waktu_log TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    user_db VARCHAR(100) NULL,
    INDEX idx_log_tabel_record (tabel_terkait, id_record),
    INDEX idx_log_waktu (waktu_log)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;