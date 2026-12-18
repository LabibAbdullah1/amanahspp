<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\TagihanSpp;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TagihanController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $bulan = (int) $request->query('bulan', 0);
        $tahun = (int) $request->query('tahun', 0);
        $idKelas = (int) $request->query('id_kelas', 0);

        $tagihanList = TagihanSpp::query()
            ->with(['riwayat.santri', 'riwayat.kelas', 'riwayat.tahunAjaran'])
            ->when($q !== '', function ($query) use ($q): void {
                $query->whereHas('riwayat.santri', function ($sub) use ($q): void {
                    $sub->where('nis', 'like', "%{$q}%")
                        ->orWhere('nama_lengkap', 'like', "%{$q}%");
                });
            })
            ->when(in_array($status, ['belum_bayar', 'lunas'], true), fn ($query) => $query->where('status', $status))
            ->when($bulan >= 1 && $bulan <= 12, fn ($query) => $query->where('bulan', $bulan))
            ->when($tahun > 0, fn ($query) => $query->where('tahun', $tahun))
            ->when($idKelas > 0, function ($query) use ($idKelas): void {
                $query->whereHas('riwayat', fn ($sub) => $sub->where('id_kelas', $idKelas));
            })
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->orderBy('status')
            ->paginate(20)
            ->withQueryString();

        $kelasList = Kelas::query()->orderBy('nama_kelas')->get();
        $tahunAjaranList = TahunAjaran::query()->orderByDesc('is_aktif')->orderByDesc('tanggal_mulai')->get();

        return view('tagihan.index', compact(
            'tagihanList',
            'kelasList',
            'tahunAjaranList',
            'q',
            'status',
            'bulan',
            'tahun',
            'idKelas'
        ));
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_tahun_ajaran' => ['required', 'integer', 'exists:tahun_ajaran,id_tahun_ajaran'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'hari_jatuh_tempo' => ['required', 'integer', 'between:1,28'],
        ]);

        // Wajib memanggil sp_generate_tagihan_bulanan sesuai aturan bisnis PRD & Master Prompt
        $result = DB::select(
            'CALL sp_generate_tagihan_bulanan(?, ?, ?, ?)',
            [
                (int) $data['id_tahun_ajaran'],
                (int) $data['bulan'],
                (int) $data['tahun'],
                (int) $data['hari_jatuh_tempo'],
            ]
        );

        $jumlah = (int) ($result[0]->jumlah_tagihan_dibuat ?? 0);

        if ($jumlah === 0) {
            return redirect()->route('tagihan.index', ['bulan' => $data['bulan'], 'tahun' => $data['tahun']])
                ->with('toast_info', 'Tidak ada tagihan baru dibuat. Semua santri aktif sudah memiliki tagihan pada bulan ini atau belum ditempatkan di tahun ajaran terpilih.');
        }

        return redirect()->route('tagihan.index', ['bulan' => $data['bulan'], 'tahun' => $data['tahun']])
            ->with('toast_success', "Generate tagihan selesai: {$jumlah} tagihan baru dibuat.");
    }
}
