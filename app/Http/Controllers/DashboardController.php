<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\TagihanSpp;
use App\Models\TahunAjaran;
use App\Models\TransaksiPembayaran;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = now();
        $bulanIni = (int) $now->month;
        $tahunIni = (int) $now->year;

        $tahunAktif = TahunAjaran::query()->where('is_aktif', 1)->first();
        $totalSantriAktif = Santri::query()->where('status', 'aktif')->count();

        $pemasukanBulanIni = (float) TransaksiPembayaran::query()
            ->whereMonth('tanggal_bayar', $bulanIni)
            ->whereYear('tanggal_bayar', $tahunIni)
            ->sum('total_bayar');

        $totalTagihanBelumBayar = (float) TagihanSpp::query()
            ->where('status', 'belum_bayar')
            ->sum('nominal_tagihan');

        $jumlahTagihanBelumBayar = TagihanSpp::query()
            ->where('status', 'belum_bayar')
            ->count();

        // Daftar santri dengan tunggakan terbanyak untuk ditindaklanjuti petugas
        $santriMenunggak = DB::select(
            "SELECT
                s.id_santri,
                s.nis,
                s.nama_lengkap,
                k.nama_kelas,
                COUNT(t.id_tagihan) AS jumlah_bulan,
                COALESCE(SUM(t.nominal_tagihan), 0) AS total_tunggakan
            FROM tagihan_spp t
            INNER JOIN riwayat_kelas_santri r ON r.id_riwayat = t.id_riwayat
            INNER JOIN santri s ON s.id_santri = r.id_santri
            INNER JOIN kelas k ON k.id_kelas = r.id_kelas
            WHERE t.status = 'belum_bayar'
              AND s.status = 'aktif'
            GROUP BY s.id_santri, s.nis, s.nama_lengkap, k.nama_kelas
            ORDER BY total_tunggakan DESC, jumlah_bulan DESC
            LIMIT 6"
        );

        $transaksiTerbaru = TransaksiPembayaran::query()
            ->with(['santri', 'pengguna'])
            ->orderByDesc('id_transaksi')
            ->limit(5)
            ->get();

        return view('dashboard.index', compact(
            'tahunAktif',
            'totalSantriAktif',
            'pemasukanBulanIni',
            'totalTagihanBelumBayar',
            'jumlahTagihanBelumBayar',
            'santriMenunggak',
            'transaksiTerbaru',
            'bulanIni',
            'tahunIni'
        ));
    }
}
