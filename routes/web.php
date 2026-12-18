<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KartuSppController;
use App\Http\Controllers\KuitansiPublikController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\Master\KelasTarifController;
use App\Http\Controllers\Master\PenggunaController;
use App\Http\Controllers\Master\RiwayatKelasController;
use App\Http\Controllers\Master\SantriController;
use App\Http\Controllers\Master\TahunAjaranController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\TagihanController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

// Tautan kuitansi publik bertanda tangan digital (signed URL) dengan batas 20 akses/menit per kuitansi
Route::middleware(['signed', 'throttle:kuitansi-publik'])->group(function (): void {
    Route::get('/kuitansi-publik/{transaksi}', [KuitansiPublikController::class, 'show'])
        ->name('kuitansi.publik');
    Route::get('/kuitansi-publik/{transaksi}/preview.png', [KuitansiPublikController::class, 'previewImage'])
        ->name('kuitansi.publik.image');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'prevent-back'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil/sandi', [ProfilController::class, 'editPassword'])->name('profil.sandi');
    Route::put('/profil/sandi', [ProfilController::class, 'updatePassword'])->name('profil.sandi.update');
    Route::get('/santri/{santri}/kartu-spp', [KartuSppController::class, 'show'])->name('santri.kartu-spp');

    // Daftar tagihan dapat dilihat semua peran, tetapi generate tagihan hanya admin
    Route::get('/tagihan', [TagihanController::class, 'index'])->name('tagihan.index');
    Route::post('/tagihan/generate', [TagihanController::class, 'generate'])
        ->middleware('role:admin')
        ->name('tagihan.generate');

    // Transaksi pembayaran (penerima, bendahara, admin)
    Route::middleware('role:penerima,bendahara,admin')->group(function (): void {
        Route::get('/pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::post('/pembayaran/tunggal', [PembayaranController::class, 'bayarTunggal'])->name('pembayaran.tunggal');
        Route::post('/pembayaran/rapel', [PembayaranController::class, 'bayarRapel'])->name('pembayaran.rapel');
        Route::post('/pembayaran/sesuaikan-tarif', [PembayaranController::class, 'sesuaikanTarifTunggakan'])->name('pembayaran.sesuaikan-tarif');
    });

    // Riwayat kuitansi & cetak (semua peran); pembatalan kuitansi khusus bendahara
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::get('/transaksi/{transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
    Route::delete('/transaksi/{transaksi}', [TransaksiController::class, 'destroy'])
        ->middleware('role:bendahara')
        ->name('transaksi.destroy');

    // Laporan & Audit Log (bendahara, kepala, admin)
    Route::middleware('role:bendahara,kepala,admin')->group(function (): void {
        Route::get('/laporan/rekap', [LaporanController::class, 'rekapBulanan'])->name('laporan.rekap');
        Route::get('/laporan/rekap/export', [LaporanController::class, 'exportCsv'])->name('laporan.export');
        Route::get('/laporan/tunggakan/export', [LaporanController::class, 'exportTunggakanCsv'])->name('laporan.tunggakan.export');
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    });

    // Master Data (khusus admin)
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/tahun-ajaran', [TahunAjaranController::class, 'index'])->name('tahun-ajaran.index');
        Route::post('/tahun-ajaran', [TahunAjaranController::class, 'store'])->name('tahun-ajaran.store');
        Route::get('/tahun-ajaran/{tahunAjaran}/edit', [TahunAjaranController::class, 'edit'])->name('tahun-ajaran.edit');
        Route::put('/tahun-ajaran/{tahunAjaran}', [TahunAjaranController::class, 'update'])->name('tahun-ajaran.update');
        Route::patch('/tahun-ajaran/{tahunAjaran}/activate', [TahunAjaranController::class, 'activate'])->name('tahun-ajaran.activate');
        Route::delete('/tahun-ajaran/{tahunAjaran}', [TahunAjaranController::class, 'destroy'])->name('tahun-ajaran.destroy');

        Route::get('/master/kelas-tarif', [KelasTarifController::class, 'index'])->name('master.kelas-tarif');
        Route::post('/master/kelas', [KelasTarifController::class, 'storeKelas'])->name('master.kelas.store');
        Route::get('/master/kelas/{kelas}/edit', [KelasTarifController::class, 'editKelas'])->name('master.kelas.edit');
        Route::put('/master/kelas/{kelas}', [KelasTarifController::class, 'updateKelas'])->name('master.kelas.update');
        Route::delete('/master/kelas/{kelas}', [KelasTarifController::class, 'destroyKelas'])->name('master.kelas.destroy');
        Route::post('/master/tarif', [KelasTarifController::class, 'storeTarif'])->name('master.tarif.store');
        Route::get('/master/tarif/{tarif}/edit', [KelasTarifController::class, 'editTarif'])->name('master.tarif.edit');
        Route::put('/master/tarif/{tarif}', [KelasTarifController::class, 'updateTarif'])->name('master.tarif.update');
        Route::patch('/master/tarif/{tarif}/toggle', [KelasTarifController::class, 'toggleTarif'])->name('master.tarif.toggle');
        Route::delete('/master/tarif/{tarif}', [KelasTarifController::class, 'destroyTarif'])->name('master.tarif.destroy');

        Route::resource('santri', SantriController::class)->except(['show']);
        Route::patch('/santri/{santri}/keluar', [SantriController::class, 'markKeluar'])->name('santri.keluar');

        Route::get('/riwayat-kelas', [RiwayatKelasController::class, 'index'])->name('riwayat-kelas.index');
        Route::post('/riwayat-kelas', [RiwayatKelasController::class, 'store'])->name('riwayat-kelas.store');
        Route::post('/riwayat-kelas/promote', [RiwayatKelasController::class, 'promote'])->name('riwayat-kelas.promote');
        Route::get('/riwayat-kelas/{riwayatKelas}/edit', [RiwayatKelasController::class, 'edit'])->name('riwayat-kelas.edit');
        Route::put('/riwayat-kelas/{riwayatKelas}', [RiwayatKelasController::class, 'update'])->name('riwayat-kelas.update');
        Route::delete('/riwayat-kelas/{riwayatKelas}', [RiwayatKelasController::class, 'destroy'])->name('riwayat-kelas.destroy');

        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::get('/pengguna/{pengguna}/edit', [PenggunaController::class, 'edit'])->name('pengguna.edit');
        Route::put('/pengguna/{pengguna}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::patch('/pengguna/{pengguna}/toggle', [PenggunaController::class, 'toggleActive'])->name('pengguna.toggle');
        Route::delete('/pengguna/{pengguna}', [PenggunaController::class, 'destroy'])->name('pengguna.destroy');
    });
});
