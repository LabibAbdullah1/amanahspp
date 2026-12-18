-- =====================================================================
-- 03_seed_sql.sql
-- Data awal (seed) untuk Aplikasi Penerimaan Uang SPP MDA (db_spp_mda)
-- Password seluruh akun demo: password123
-- =====================================================================

USE db_spp_mda;

-- 1. Pengguna (4 peran: admin, penerima, bendahara, kepala)
INSERT INTO pengguna (nama_lengkap, username, password_hash, peran, aktif)
VALUES
    ('Administrator MDA', 'admin', '$2y$12$yebwTf2us7iYkkOr/3RkeeHhl2t7vkQIWGPObG5rVd6k7KomRlMTS', 'admin', 1),
    ('Ustadz Ahmad Fauzi', 'penerima', '$2y$12$yebwTf2us7iYkkOr/3RkeeHhl2t7vkQIWGPObG5rVd6k7KomRlMTS', 'penerima', 1),
    ('Ibu Siti Aminah', 'bendahara', '$2y$12$yebwTf2us7iYkkOr/3RkeeHhl2t7vkQIWGPObG5rVd6k7KomRlMTS', 'bendahara', 1),
    ('K.H. Muhammad Ridwan', 'kepala', '$2y$12$yebwTf2us7iYkkOr/3RkeeHhl2t7vkQIWGPObG5rVd6k7KomRlMTS', 'kepala', 1)
ON DUPLICATE KEY UPDATE
    nama_lengkap = VALUES(nama_lengkap),
    peran = VALUES(peran),
    aktif = VALUES(aktif);

-- 2. Tahun Ajaran
INSERT INTO tahun_ajaran (nama_tahun, tanggal_mulai, tanggal_selesai, is_aktif)
VALUES
    ('2026/2027', '2026-07-01', '2027-06-30', 1)
ON DUPLICATE KEY UPDATE
    is_aktif = VALUES(is_aktif);

-- 3. Kelas
INSERT INTO kelas (nama_kelas, keterangan)
VALUES
    ('Kelas 1', 'Tingkat Awaliyah 1'),
    ('Kelas 2', 'Tingkat Awaliyah 2'),
    ('Kelas 3', 'Tingkat Awaliyah 3'),
    ('Kelas 4', 'Tingkat Awaliyah 4')
ON DUPLICATE KEY UPDATE
    keterangan = VALUES(keterangan);

-- 4. Kategori Tarif SPP (40k, 50k, 60k)
INSERT INTO kategori_tarif_spp (nama_tarif, nominal_spp, keterangan, aktif)
VALUES
    ('Subsidi', 40000.00, 'Tarif keringanan bagi santri kurang mampu', 1),
    ('Reguler', 50000.00, 'Tarif standar bulanan MDA', 1),
    ('Mandiri', 60000.00, 'Tarif dukungan pengembangan madrasah', 1)
ON DUPLICATE KEY UPDATE
    nominal_spp = VALUES(nominal_spp),
    aktif = VALUES(aktif);

-- 5. Santri
INSERT INTO santri (nis, nama_lengkap, jenis_kelamin, nama_wali, no_hp_wali, status, tanggal_masuk)
VALUES
    ('2026001', 'Muhammad Rizky Pratama', 'L', 'Bpk. Hendra Pratama', '081234567801', 'aktif', '2026-07-10'),
    ('2026002', 'Aisyah Nurul Hidayah', 'P', 'Ibu Fatimah Zahra', '081234567802', 'aktif', '2026-07-10'),
    ('2026003', 'Zaidan Al-Faruq', 'L', 'Bpk. Rahman Hakim', '081234567803', 'aktif', '2026-07-11'),
    ('2026004', 'Khadijah Azzahra', 'P', 'Bpk. Yusuf Mansur', '081234567804', 'aktif', '2026-07-11'),
    ('2026005', 'Fajar Ramadhan', 'L', 'Ibu Dewi Lestari', '081234567805', 'aktif', '2026-07-12'),
    ('2026006', 'Nabila Putri Salsabila', 'P', 'Bpk. Agus Salim', '081234567806', 'aktif', '2026-07-12'),
    ('2026007', 'Hasanudin Al-Banna', 'L', 'Bpk. Ismail Marzuki', '081234567807', 'aktif', '2026-07-13'),
    ('2026008', 'Siti Maryam Khairunnisa', 'P', 'Ibu Aminah Kusuma', '081234567808', 'aktif', '2026-07-13')
ON DUPLICATE KEY UPDATE
    nama_lengkap = VALUES(nama_lengkap),
    status = VALUES(status);

-- 6. Penempatan Riwayat Kelas Santri untuk Tahun Ajaran 2026/2027
INSERT IGNORE INTO riwayat_kelas_santri (id_santri, id_kelas, id_tahun_ajaran, id_tarif)
SELECT s.id_santri, k.id_kelas, ta.id_tahun_ajaran, t.id_tarif
FROM santri s
JOIN tahun_ajaran ta ON ta.nama_tahun = '2026/2027'
JOIN kelas k ON k.nama_kelas = CASE
    WHEN s.nis IN ('2026001', '2026002') THEN 'Kelas 1'
    WHEN s.nis IN ('2026003', '2026004') THEN 'Kelas 2'
    WHEN s.nis IN ('2026005', '2026006') THEN 'Kelas 3'
    ELSE 'Kelas 4'
END
JOIN kategori_tarif_spp t ON t.nama_tarif = CASE
    WHEN s.nis IN ('2026001', '2026005') THEN 'Subsidi'
    WHEN s.nis IN ('2026002', '2026003', '2026006', '2026007') THEN 'Reguler'
    ELSE 'Mandiri'
END;

-- 7. Generate tagihan awal bulan Oktober, November, Desember 2026 melalui stored procedure
SET @ta_id := (SELECT id_tahun_ajaran FROM tahun_ajaran WHERE nama_tahun = '2026/2027' LIMIT 1);
CALL sp_generate_tagihan_bulanan(@ta_id, 10, 2026, 10);
CALL sp_generate_tagihan_bulanan(@ta_id, 11, 2026, 10);
CALL sp_generate_tagihan_bulanan(@ta_id, 12, 2026, 10);
