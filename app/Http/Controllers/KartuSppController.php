<?php

namespace App\Http\Controllers;

use App\Models\Santri;
use App\Models\TagihanSpp;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KartuSppController extends Controller
{
    public function show(Request $request, Santri $santri): View
    {
        $tahun = (int) $request->query('tahun', now()->year);

        $tagihan = TagihanSpp::query()
            ->with(['riwayat.kelas', 'riwayat.tahunAjaran', 'detailPembayaran.transaksi'])
            ->whereHas('riwayat', fn ($q) => $q->where('id_santri', $santri->id_santri))
            ->where('tahun', $tahun)
            ->get()
            ->keyBy('bulan');

        $riwayatTerbaru = $santri->riwayatKelas()
            ->with(['kelas', 'tarif', 'tahunAjaran'])
            ->latest('id_riwayat')
            ->first();

        return view('santri.kartu-spp', compact('santri', 'tahun', 'tagihan', 'riwayatTerbaru'));
    }
}
