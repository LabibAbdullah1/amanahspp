-- =====================================================================
-- 02_object.sql
-- Function, Stored Procedure, dan Trigger untuk db_spp_mda
-- Kompatibel: MySQL 8.0+ dan MariaDB 10.4+ (tanpa DEFINER)
-- =====================================================================

USE db_spp_mda;

DROP TRIGGER IF EXISTS trg_after_insert_detail_bayar;
DROP TRIGGER IF EXISTS trg_after_delete_detail_bayar;
DROP TRIGGER IF EXISTS trg_after_insert_transaksi;
DROP TRIGGER IF EXISTS trg_after_delete_transaksi;

DROP PROCEDURE IF EXISTS sp_generate_tagihan_bulanan;
DROP PROCEDURE IF EXISTS sp_bayar_spp_tunggal;
DROP PROCEDURE IF EXISTS sp_bayar_spp_rapel;
DROP PROCEDURE IF EXISTS sp_laporan_rekap_bulanan;

DROP FUNCTION IF EXISTS fn_generate_no_kuitansi;
DROP FUNCTION IF EXISTS fn_total_tunggakan_santri;

DELIMITER $$

-- ---------------------------------------------------------------------
-- 1. FUNCTION: fn_generate_no_kuitansi
-- Menghasilkan format nomor kuitansi otomatis: KWT-YYYYMM-0001
-- ---------------------------------------------------------------------
CREATE FUNCTION fn_generate_no_kuitansi(p_tanggal DATE)
RETURNS VARCHAR(30)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_prefix VARCHAR(12);
    DECLARE v_last_no INT DEFAULT 0;
    DECLARE v_new_no VARCHAR(30);

    SET v_prefix = CONCAT('KWT-', DATE_FORMAT(p_tanggal, '%Y%m'), '-');

    SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(no_kuitansi, '-', -1) AS UNSIGNED)), 0)
      INTO v_last_no
      FROM transaksi_pembayaran
     WHERE no_kuitansi LIKE CONCAT(v_prefix, '%');

    SET v_new_no = CONCAT(v_prefix, LPAD(v_last_no + 1, 4, '0'));
    RETURN v_new_no;
END$$

-- ---------------------------------------------------------------------
-- 2. FUNCTION: fn_total_tunggakan_santri
-- Menghitung total rupiah seluruh tagihan berstatus 'belum_bayar'
-- ---------------------------------------------------------------------
CREATE FUNCTION fn_total_tunggakan_santri(p_id_santri INT UNSIGNED)
RETURNS DECIMAL(12, 2)
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12, 2) DEFAULT 0.00;

    SELECT COALESCE(SUM(t.nominal_tagihan), 0.00)
      INTO v_total
      FROM tagihan_spp t
      INNER JOIN riwayat_kelas_santri r ON r.id_riwayat = t.id_riwayat
     WHERE r.id_santri = p_id_santri
       AND t.status = 'belum_bayar';

    RETURN v_total;
END$$

-- ---------------------------------------------------------------------
-- 3. TRIGGER: trg_after_insert_detail_bayar
-- Otomatis menandai tagihan_spp menjadi 'lunas' saat dibayar
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_after_insert_detail_bayar
AFTER INSERT ON detail_pembayaran_spp
FOR EACH ROW
BEGIN
    UPDATE tagihan_spp
       SET status = 'lunas'
     WHERE id_tagihan = NEW.id_tagihan;
END$$

-- ---------------------------------------------------------------------
-- 4. TRIGGER: trg_after_delete_detail_bayar
-- Otomatis mengembalikan status tagihan_spp menjadi 'belum_bayar'
-- jika detail pembayaran dibatalkan/dihapus
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_after_delete_detail_bayar
AFTER DELETE ON detail_pembayaran_spp
FOR EACH ROW
BEGIN
    UPDATE tagihan_spp
       SET status = 'belum_bayar'
     WHERE id_tagihan = OLD.id_tagihan;
END$$

-- ---------------------------------------------------------------------
-- 5. TRIGGER: trg_after_insert_transaksi
-- Mencatat transaksi uang masuk ke log_aktivitas_spp
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_after_insert_transaksi
AFTER INSERT ON transaksi_pembayaran
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas_spp (tabel_terkait, id_record, aksi, data_lama, data_baru, user_db)
    VALUES (
        'transaksi_pembayaran',
        NEW.id_transaksi,
        'INSERT',
        NULL,
        CONCAT(
            '{"no_kuitansi":"', NEW.no_kuitansi,
            '","id_santri":', NEW.id_santri,
            ',"id_pengguna":', NEW.id_pengguna,
            ',"tanggal_bayar":"', NEW.tanggal_bayar,
            '","total_bayar":', NEW.total_bayar,
            ',"metode_bayar":"', NEW.metode_bayar, '"}'
        ),
        CURRENT_USER()
    );
END$$

-- ---------------------------------------------------------------------
-- 6. TRIGGER: trg_after_delete_transaksi
-- Mencatat pembatalan/penghapusan kuitansi ke log_aktivitas_spp
-- ---------------------------------------------------------------------
CREATE TRIGGER trg_after_delete_transaksi
AFTER DELETE ON transaksi_pembayaran
FOR EACH ROW
BEGIN
    INSERT INTO log_aktivitas_spp (tabel_terkait, id_record, aksi, data_lama, data_baru, user_db)
    VALUES (
        'transaksi_pembayaran',
        OLD.id_transaksi,
        'DELETE',
        CONCAT(
            '{"no_kuitansi":"', OLD.no_kuitansi,
            '","id_santri":', OLD.id_santri,
            ',"id_pengguna":', OLD.id_pengguna,
            ',"tanggal_bayar":"', OLD.tanggal_bayar,
            '","total_bayar":', OLD.total_bayar,
            ',"metode_bayar":"', OLD.metode_bayar, '"}'
        ),
        NULL,
        CURRENT_USER()
    );
END$$

-- ---------------------------------------------------------------------
-- 7. STORED PROCEDURE: sp_generate_tagihan_bulanan
-- Membuat tagihan bulanan massal untuk seluruh santri aktif di suatu tahun ajaran
-- Aman dijalankan ulang (tidak menggandakan tagihan yang sudah ada)
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_generate_tagihan_bulanan(
    IN p_id_tahun_ajaran INT UNSIGNED,
    IN p_bulan TINYINT UNSIGNED,
    IN p_tahun SMALLINT UNSIGNED,
    IN p_hari_jatuh_tempo TINYINT UNSIGNED
)
BEGIN
    DECLARE v_tgl_jatuh_tempo DATE;
    DECLARE v_hari_valid TINYINT UNSIGNED;

    SET v_hari_valid = IF(p_hari_jatuh_tempo BETWEEN 1 AND 28, p_hari_jatuh_tempo, 10);
    SET v_tgl_jatuh_tempo = STR_TO_DATE(
        CONCAT(p_tahun, '-', LPAD(p_bulan, 2, '0'), '-', LPAD(v_hari_valid, 2, '0')),
        '%Y-%m-%d'
    );

    INSERT IGNORE INTO tagihan_spp (
        id_riwayat,
        bulan,
        tahun,
        nominal_tagihan,
        status,
        tanggal_jatuh_tempo
    )
    SELECT
        r.id_riwayat,
        p_bulan,
        p_tahun,
        k.nominal_spp,
        'belum_bayar',
        v_tgl_jatuh_tempo
    FROM riwayat_kelas_santri r
    INNER JOIN santri s ON s.id_santri = r.id_santri
    INNER JOIN kategori_tarif_spp k ON k.id_tarif = r.id_tarif
    WHERE r.id_tahun_ajaran = p_id_tahun_ajaran
      AND s.status = 'aktif';

    SELECT ROW_COUNT() AS jumlah_tagihan_dibuat;
END$$

-- ---------------------------------------------------------------------
-- 8. STORED PROCEDURE: sp_bayar_spp_tunggal
-- Melunasi 1 tagihan bulan tertentu dalam 1 transaksi (kuitansi)
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_bayar_spp_tunggal(
    IN p_id_tagihan INT UNSIGNED,
    IN p_id_pengguna INT UNSIGNED,
    IN p_tanggal_bayar DATE,
    IN p_metode_bayar VARCHAR(20),
    IN p_keterangan VARCHAR(255)
)
BEGIN
    DECLARE v_id_santri INT UNSIGNED;
    DECLARE v_nominal DECIMAL(12, 2);
    DECLARE v_status VARCHAR(20);
    DECLARE v_no_kuitansi VARCHAR(30);
    DECLARE v_id_transaksi INT UNSIGNED;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT r.id_santri, t.nominal_tagihan, t.status
      INTO v_id_santri, v_nominal, v_status
      FROM tagihan_spp t
      INNER JOIN riwayat_kelas_santri r ON r.id_riwayat = t.id_riwayat
     WHERE t.id_tagihan = p_id_tagihan
     FOR UPDATE;

    IF v_id_santri IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tagihan tidak ditemukan.';
    END IF;

    IF v_status = 'lunas' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tagihan bulan ini sudah berstatus lunas.';
    END IF;

    SET v_no_kuitansi = fn_generate_no_kuitansi(p_tanggal_bayar);

    INSERT INTO transaksi_pembayaran (
        no_kuitansi, id_santri, id_pengguna, tanggal_bayar, total_bayar, metode_bayar, keterangan
    ) VALUES (
        v_no_kuitansi, v_id_santri, p_id_pengguna, p_tanggal_bayar, v_nominal, p_metode_bayar, p_keterangan
    );

    SET v_id_transaksi = LAST_INSERT_ID();

    INSERT INTO detail_pembayaran_spp (id_transaksi, id_tagihan, nominal_dibayar)
    VALUES (v_id_transaksi, p_id_tagihan, v_nominal);

    COMMIT;

    SELECT v_id_transaksi AS id_transaksi, v_no_kuitansi AS no_kuitansi, v_nominal AS total_bayar;
END$$

-- ---------------------------------------------------------------------
-- 9. STORED PROCEDURE: sp_bayar_spp_rapel
-- Melunasi N bulan tunggakan terlama milik seorang santri dalam 1 kuitansi
-- (Cocok untuk santri yang menunggak 3 bulan tapi baru membayar 2 bulan)
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_bayar_spp_rapel(
    IN p_id_santri INT UNSIGNED,
    IN p_jumlah_bulan INT UNSIGNED,
    IN p_id_pengguna INT UNSIGNED,
    IN p_tanggal_bayar DATE,
    IN p_metode_bayar VARCHAR(20),
    IN p_keterangan VARCHAR(255)
)
BEGIN
    DECLARE v_done INT DEFAULT 0;
    DECLARE v_id_tagihan INT UNSIGNED;
    DECLARE v_nominal DECIMAL(12, 2);
    DECLARE v_total_bayar DECIMAL(12, 2) DEFAULT 0.00;
    DECLARE v_jml_tersedia INT DEFAULT 0;
    DECLARE v_no_kuitansi VARCHAR(30);
    DECLARE v_id_transaksi INT UNSIGNED;

    DECLARE cur_tagihan CURSOR FOR
        SELECT t.id_tagihan, t.nominal_tagihan
          FROM tagihan_spp t
          INNER JOIN riwayat_kelas_santri r ON r.id_riwayat = t.id_riwayat
         WHERE r.id_santri = p_id_santri
           AND t.status = 'belum_bayar'
         ORDER BY t.tahun ASC, t.bulan ASC
         LIMIT p_jumlah_bulan;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_jumlah_bulan = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Jumlah bulan yang dibayar harus lebih dari 0.';
    END IF;

    START TRANSACTION;

    -- Hitung ketersediaan tunggakan dan total yang akan dibayar
    SELECT COUNT(*), COALESCE(SUM(sub.nominal_tagihan), 0.00)
      INTO v_jml_tersedia, v_total_bayar
      FROM (
          SELECT t.nominal_tagihan
            FROM tagihan_spp t
            INNER JOIN riwayat_kelas_santri r ON r.id_riwayat = t.id_riwayat
           WHERE r.id_santri = p_id_santri
             AND t.status = 'belum_bayar'
           ORDER BY t.tahun ASC, t.bulan ASC
           LIMIT p_jumlah_bulan
      ) sub;

    IF v_jml_tersedia = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Santri tidak memiliki tunggakan SPP.';
    END IF;

    SET v_no_kuitansi = fn_generate_no_kuitansi(p_tanggal_bayar);

    INSERT INTO transaksi_pembayaran (
        no_kuitansi, id_santri, id_pengguna, tanggal_bayar, total_bayar, metode_bayar, keterangan
    ) VALUES (
        v_no_kuitansi,
        p_id_santri,
        p_id_pengguna,
        p_tanggal_bayar,
        v_total_bayar,
        p_metode_bayar,
        COALESCE(p_keterangan, CONCAT('Pembayaran rapel ', v_jml_tersedia, ' bulan'))
    );

    SET v_id_transaksi = LAST_INSERT_ID();

    OPEN cur_tagihan;
    read_loop: LOOP
        FETCH cur_tagihan INTO v_id_tagihan, v_nominal;
        IF v_done = 1 THEN
            LEAVE read_loop;
        END IF;

        INSERT INTO detail_pembayaran_spp (id_transaksi, id_tagihan, nominal_dibayar)
        VALUES (v_id_transaksi, v_id_tagihan, v_nominal);
    END LOOP;
    CLOSE cur_tagihan;

    COMMIT;

    SELECT
        v_id_transaksi AS id_transaksi,
        v_no_kuitansi AS no_kuitansi,
        v_jml_tersedia AS jumlah_bulan_dilunasi,
        v_total_bayar AS total_bayar;
END$$

-- ---------------------------------------------------------------------
-- 10. STORED PROCEDURE: sp_laporan_rekap_bulanan
-- Menampilkan ringkasan tagihan, uang masuk, dan tunggakan per kelas
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_laporan_rekap_bulanan(
    IN p_bulan TINYINT UNSIGNED,
    IN p_tahun SMALLINT UNSIGNED
)
BEGIN
    SELECT
        k.id_kelas,
        k.nama_kelas,
        COUNT(t.id_tagihan) AS total_santri_ditagih,
        SUM(CASE WHEN t.status = 'lunas' THEN 1 ELSE 0 END) AS jumlah_lunas,
        SUM(CASE WHEN t.status = 'belum_bayar' THEN 1 ELSE 0 END) AS jumlah_belum_bayar,
        COALESCE(SUM(t.nominal_tagihan), 0.00) AS total_target_rupiah,
        COALESCE(SUM(CASE WHEN t.status = 'lunas' THEN t.nominal_tagihan ELSE 0 END), 0.00) AS total_uang_masuk,
        COALESCE(SUM(CASE WHEN t.status = 'belum_bayar' THEN t.nominal_tagihan ELSE 0 END), 0.00) AS total_tunggakan
    FROM tagihan_spp t
    INNER JOIN riwayat_kelas_santri r ON r.id_riwayat = t.id_riwayat
    INNER JOIN kelas k ON k.id_kelas = r.id_kelas
    WHERE t.bulan = p_bulan
      AND t.tahun = p_tahun
    GROUP BY k.id_kelas, k.nama_kelas
    ORDER BY k.nama_kelas ASC;
END$$

DELIMITER ;