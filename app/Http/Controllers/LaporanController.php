<?php

namespace App\Http\Controllers;

use App\Support\FormatHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function rekapBulanan(Request $request): View
    {
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);

        $rekapKelas = DB::select('CALL sp_laporan_rekap_bulanan(?, ?)', [$bulan, $tahun]);

        $ringkasan = [
            'total_ditagih' => collect($rekapKelas)->sum('total_santri_ditagih'),
            'jumlah_lunas' => collect($rekapKelas)->sum('jumlah_lunas'),
            'jumlah_belum_bayar' => collect($rekapKelas)->sum('jumlah_belum_bayar'),
            'total_target' => collect($rekapKelas)->sum('total_target_rupiah'),
            'total_masuk' => collect($rekapKelas)->sum('total_uang_masuk'),
            'total_tunggakan' => collect($rekapKelas)->sum('total_tunggakan'),
        ];

        $santriMenunggak = DB::select(
            "SELECT
                s.nis,
                s.nama_lengkap,
                s.nama_wali,
                s.no_hp_wali,
                k.nama_kelas,
                COUNT(t.id_tagihan) AS jumlah_bulan,
                COALESCE(SUM(t.nominal_tagihan), 0) AS total_tunggakan
            FROM tagihan_spp t
            INNER JOIN riwayat_kelas_santri r ON r.id_riwayat = t.id_riwayat
            INNER JOIN santri s ON s.id_santri = r.id_santri
            INNER JOIN kelas k ON k.id_kelas = r.id_kelas
            WHERE t.status = 'belum_bayar'
              AND s.status = 'aktif'
            GROUP BY s.id_santri, s.nis, s.nama_lengkap, s.nama_wali, s.no_hp_wali, k.nama_kelas
            ORDER BY k.nama_kelas ASC, total_tunggakan DESC"
        );

        return view('laporan.rekap', compact(
            'bulan',
            'tahun',
            'rekapKelas',
            'ringkasan',
            'santriMenunggak'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $rekapKelas = DB::select('CALL sp_laporan_rekap_bulanan(?, ?)', [$bulan, $tahun]);

        $namaBulan = FormatHelper::namaBulan($bulan);
        $filename = "rekap-spp-{$namaBulan}-{$tahun}.csv";

        return response()->streamDownload(function () use ($rekapKelas, $namaBulan, $tahun): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca karakter dengan benar
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ["Rekap SPP MDA - {$namaBulan} {$tahun}"]);
            fputcsv($out, [
                'Kelas',
                'Total Santri Ditagih',
                'Lunas',
                'Belum Bayar',
                'Total Target (Rp)',
                'Total Uang Masuk (Rp)',
                'Total Tunggakan (Rp)',
            ]);

            foreach ($rekapKelas as $row) {
                fputcsv($out, [
                    $row->nama_kelas,
                    $row->total_santri_ditagih,
                    $row->jumlah_lunas,
                    $row->jumlah_belum_bayar,
                    (int) $row->total_target_rupiah,
                    (int) $row->total_uang_masuk,
                    (int) $row->total_tunggakan,
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportTunggakanCsv(): StreamedResponse
    {
        $santriMenunggak = DB::select(
            "SELECT
                s.nis,
                s.nama_lengkap,
                s.nama_wali,
                s.no_hp_wali,
                k.nama_kelas,
                COUNT(t.id_tagihan) AS jumlah_bulan,
                COALESCE(SUM(t.nominal_tagihan), 0) AS total_tunggakan
            FROM tagihan_spp t
            INNER JOIN riwayat_kelas_santri r ON r.id_riwayat = t.id_riwayat
            INNER JOIN santri s ON s.id_santri = r.id_santri
            INNER JOIN kelas k ON k.id_kelas = r.id_kelas
            WHERE t.status = 'belum_bayar'
              AND s.status = 'aktif'
            GROUP BY s.id_santri, s.nis, s.nama_lengkap, s.nama_wali, s.no_hp_wali, k.nama_kelas
            ORDER BY k.nama_kelas ASC, total_tunggakan DESC"
        );

        $filename = 'daftar-tunggakan-spp-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($santriMenunggak): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NIS', 'Nama Santri', 'Kelas', 'Nama Wali', 'No HP Wali', 'Jumlah Bulan', 'Total Tunggakan (Rp)']);

            foreach ($santriMenunggak as $s) {
                fputcsv($out, [
                    $s->nis,
                    $s->nama_lengkap,
                    $s->nama_kelas,
                    $s->nama_wali,
                    $s->no_hp_wali ?: '-',
                    $s->jumlah_bulan,
                    (int) $s->total_tunggakan,
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
