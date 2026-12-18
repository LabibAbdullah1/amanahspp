<?php

namespace App\Http\Controllers;

use App\Models\TransaksiPembayaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $tanggal = (string) $request->query('tanggal', '');

        $transaksiList = TransaksiPembayaran::query()
            ->with(['santri', 'pengguna', 'detailPembayaran.tagihan'])
            ->when($q !== '', function ($query) use ($q): void {
                $query->where('no_kuitansi', 'like', "%{$q}%")
                    ->orWhereHas('santri', function ($sub) use ($q): void {
                        $sub->where('nis', 'like', "%{$q}%")
                            ->orWhere('nama_lengkap', 'like', "%{$q}%");
                    });
            })
            ->when($tanggal !== '', fn ($query) => $query->whereDate('tanggal_bayar', $tanggal))
            ->orderByDesc('id_transaksi')
            ->paginate(20)
            ->withQueryString();

        return view('transaksi.index', compact('transaksiList', 'q', 'tanggal'));
    }

    public function show(TransaksiPembayaran $transaksi): View
    {
        $transaksi->load([
            'santri',
            'pengguna',
            'detailPembayaran.tagihan.riwayat.kelas',
            'detailPembayaran.tagihan.riwayat.tahunAjaran',
        ]);

        return view('transaksi.show', compact('transaksi'));
    }

    public function destroy(TransaksiPembayaran $transaksi): RedirectResponse
    {
        $noKuitansi = $transaksi->no_kuitansi;

        // Menghapus dalam DB transaction; trigger trg_after_delete_detail_bayar dan trg_after_delete_transaksi
        // otomatis mengembalikan tagihan_spp ke belum_bayar dan mencatat ke log_aktivitas_spp.
        DB::transaction(function () use ($transaksi): void {
            $transaksi->detailPembayaran()->delete();
            $transaksi->delete();
        });

        return redirect()->route('transaksi.index')
            ->with('toast_success', "Kuitansi {$noKuitansi} dibatalkan dan tagihan dikembalikan ke status belum bayar.");
    }
}
