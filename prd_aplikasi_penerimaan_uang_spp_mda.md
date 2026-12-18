# Product Requirements Document (PRD)
## Aplikasi Pendukung Penerimaan Uang SPP MDA

### 1. Latar Belakang & Tujuan
Petugas penerima uang SPP di MDA (*Madrasah Diniyah Awaliyah*) membutuhkan aplikasi sederhana, cepat, dan akurat untuk menggantikan pencatatan manual di buku/kartu SPP. Aplikasi ini bertujuan untuk:
- Mencatat pembayaran SPP bulanan tanpa kesalahan hitung.
- Mengelola tarif SPP yang berbeda antar santri (contoh: Rp40.000, Rp50.000, Rp60.000).
- Memantau tunggakan santri dengan cepat.
- Menyediakan laporan pemasukan dan tunggakan per bulan dan per kelas.
- Menjaga transparansi melalui nomor kuitansi otomatis dan *audit log*.

### 2. Aturan Bisnis Utama (Business Rules)
1. **Sekali Bayar per Bulan:** Setiap tagihan SPP bulanan hanya memiliki dua status: `belum_bayar` dan `lunas`. Tidak ada cicilan parsial di dalam satu bulan tagihan.
2. **Boleh Menunggak & Rapel per Bulan:** Santri diperbolehkan menunggak beberapa bulan. Ketika membayar sebagian tunggakan (misalnya menunggak 3 bulan lalu membayar 2 bulan), sistem melunasi **bulan terlama** terlebih dahulu dalam satu nomor kuitansi (`sp_bayar_spp_rapel`).
3. **Tarif Berbeda Antar Santri:** Tarif diatur melalui tabel master `kategori_tarif_spp` dan ditautkan pada `riwayat_kelas_santri` per tahun ajaran. Tagihan bulanan menyimpan *snapshot* `nominal_tagihan` agar perubahan tarif di masa depan tidak mengubah histori tagihan lama.
4. **Anti Duplikasi:** Satu santri tidak boleh memiliki dua tagihan untuk bulan/tahun yang sama, dan satu tagihan tidak boleh dibayar dua kali (`UNIQUE` pada `detail_pembayaran_spp.id_tagihan`).
5. **Kompatibilitas Database:** Menggunakan MySQL 8.0+ / MariaDB 10.4+ dengan desain 3NF (`01_ddl.sql` dan `02_object.sql`).

### 3. Peran Pengguna (User Roles)
| Peran | Hak Akses Utama |
| :--- | :--- |
| **admin** | Kelola pengguna, tahun ajaran, kelas, kategori tarif, data santri, dan generate tagihan. |
| **penerima** | Cari santri, lihat tunggakan, input pembayaran SPP (tunggal/rapel), cetak/unduh kuitansi. |
| **bendahara** | Lihat laporan rekap bulanan, histori transaksi, pembatalan kuitansi (dengan log), dan ekspor laporan. |
| **kepala** | *Read-only* dashboard ringkasan, laporan keuangan, dan audit log. |

### 4. Fitur Utama (MVP)
1. **Autentikasi & Otorisasi:** Login menggunakan `username` & password ter-hash (bcrypt/argon2).
2. **Master Data:** CRUD `tahun_ajaran`, `kelas`, `kategori_tarif_spp`, `santri`, dan penempatan `riwayat_kelas_santri`.
3. **Generate Tagihan Bulanan:** Tombol/form untuk memanggil `sp_generate_tagihan_bulanan` pada awal bulan.
4. **Transaksi Pembayaran SPP:**
   - Pencarian cepat santri berdasarkan NIS atau nama.
   - Menampilkan daftar bulan `belum_bayar` beserta total tunggakan (`fn_total_tunggakan_santri`).
   - Pilihan bayar **1 bulan tertentu** (`sp_bayar_spp_tunggal`) atau **rapel N bulan terlama** (`sp_bayar_spp_rapel`).
   - Tampilan kuitansi siap cetak/share WhatsApp wali santri.
5. **Laporan & Dashboard:**
   - Rekap bulanan per kelas (`sp_laporan_rekap_bulanan`).
   - Daftar santri menunggak.
   - Riwayat transaksi kuitansi harian/bulanan.
6. **Audit Log:** Halaman read-only untuk melihat catatan dari `log_aktivitas_spp`.

### 5. Kebutuhan Non-Fungsional
- **Keamanan:** Wajib menggunakan *prepared statements* (anti SQL Injection), proteksi CSRF/XSS, dan RBAC sesuai kolom `peran`.
- **Integritas Data:** Pembayaran selalu berjalan di dalam transaksi database (`START TRANSACTION` / `COMMIT` / `ROLLBACK`).
- **Kemudahan Pakai:** Antarmuka responsif (nyaman dibuka di HP maupun laptop) karena petugas sering menerima SPP di lapangan/kelas.