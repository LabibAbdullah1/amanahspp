<?php

namespace App\Http\Controllers;

use App\Models\KategoriTarifSpp;
use App\Models\LogAktivitasSpp;
use App\Models\Santri;
use App\Models\TagihanSpp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $santriId = (int) $request->query('santri_id', 0);

        $hasilCari = collect();
        if ($q !== '') {
            $hasilCari = Santri::query()
                ->where(function ($sub) use ($q): void {
                    $sub->where('nis', 'like', "%{$q}%")
                        ->orWhere('nama_lengkap', 'like', "%{$q}%");
                })
                ->orderBy('nama_lengkap')
                ->limit(10)
                ->get();

            if ($santriId === 0 && $hasilCari->count() === 1) {
                $santriId = $hasilCari->first()->id_santri;
            }
        }

        $santriTerpilih = null;
        $tagihanBelumBayar = collect();
        $totalTunggakan = 0.0;
        $kelasAktif = null;

        if ($santriId > 0) {
            $santriTerpilih = Santri::query()->find($santriId);
            if ($santriTerpilih) {
                $tagihanBelumBayar = TagihanSpp::query()
                    ->with(['riwayat.kelas', 'riwayat.tahunAjaran'])
                    ->whereHas('riwayat', fn ($sub) => $sub->where('id_santri', $santriTerpilih->id_santri))
                    ->where('status', 'belum_bayar')
                    ->orderBy('tahun')
                    ->orderBy('bulan')
                    ->get();

                $fnResult = DB::select('SELECT fn_total_tunggakan_santri(?) AS total_tunggakan', [$santriTerpilih->id_santri]);
                $totalTunggakan = (float) ($fnResult[0]->total_tunggakan ?? 0);

                $kelasAktif = $santriTerpilih->riwayatKelas()
                    ->with(['kelas', 'tarif', 'tahunAjaran'])
                    ->latest('id_riwayat')
                    ->first();
            }
        }

        $tarifList = KategoriTarifSpp::query()
            ->where('aktif', 1)
            ->orderBy('nominal_spp')
            ->get();

        return view('pembayaran.index', compact(
            'q',
            'hasilCari',
            'santriTerpilih',
            'tagihanBelumBayar',
            'totalTunggakan',
            'kelasAktif',
            'tarifList'
        ));
    }

    public function bayarTunggal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_tagihan' => ['required', 'integer', 'exists:tagihan_spp,id_tagihan'],
            'tanggal_bayar' => ['required', 'date'],
            'metode_bayar' => ['required', Rule::in(['tunai', 'transfer', 'qris'])],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        // Wajib memanggil sp_bayar_spp_tunggal agar transaksi, nomor kuitansi, dan trigger audit log terjaga
        $result = DB::select(
            'CALL sp_bayar_spp_tunggal(?, ?, ?, ?, ?)',
            [
                (int) $data['id_tagihan'],
                (int) $request->user()->id_pengguna,
                $data['tanggal_bayar'],
                $data['metode_bayar'],
                $data['keterangan'] ?? null,
            ]
        );

        $idTransaksi = (int) ($result[0]->id_transaksi ?? 0);
        $noKuitansi = $result[0]->no_kuitansi ?? '';

        return redirect()->route('transaksi.show', $idTransaksi)
            ->with('toast_success', "Pembayaran berhasil dicatat dengan kuitansi {$noKuitansi}.");
    }

    public function bayarRapel(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_santri' => ['required', 'integer', 'exists:santri,id_santri'],
            'jumlah_bulan' => ['required', 'integer', 'min:1', 'max:36'],
            'tanggal_bayar' => ['required', 'date'],
            'metode_bayar' => ['required', Rule::in(['tunai', 'transfer', 'qris'])],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        // Wajib memanggil sp_bayar_spp_rapel untuk melunasi bulan terlama terlebih dahulu
        $result = DB::select(
            'CALL sp_bayar_spp_rapel(?, ?, ?, ?, ?, ?)',
            [
                (int) $data['id_santri'],
                (int) $data['jumlah_bulan'],
                (int) $request->user()->id_pengguna,
                $data['tanggal_bayar'],
                $data['metode_bayar'],
                $data['keterangan'] ?? null,
            ]
        );

        $idTransaksi = (int) ($result[0]->id_transaksi ?? 0);
        $noKuitansi = $result[0]->no_kuitansi ?? '';
        $bulanDilunasi = (int) ($result[0]->jumlah_bulan_dilunasi ?? 0);

        return redirect()->route('transaksi.show', $idTransaksi)
            ->with('toast_success', "Pembayaran rapel {$bulanDilunasi} bulan berhasil dicatat ({$noKuitansi}).");
    }

    public function sesuaikanTarifTunggakan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_santri' => ['required', 'integer', 'exists:santri,id_santri'],
            'id_tarif' => ['required', 'integer', 'exists:kategori_tarif_spp,id_tarif'],
            'alasan' => ['required', 'string', 'max:150'],
            'simpan_ke_riwayat' => ['nullable', 'boolean'],
        ], [
            'id_tarif.required' => 'Pilih kategori tarif baru terlebih dahulu.',
            'alasan.required' => 'Alasan penyesuaian tarif wajib diisi untuk audit log.',
        ]);

        $tarifBaru = KategoriTarifSpp::query()->findOrFail($data['id_tarif']);
        $santri = Santri::query()->findOrFail($data['id_santri']);
        $petugas = $request->user();
        $jumlahDiubah = 0;

        DB::transaction(function () use ($santri, $tarifBaru, $data, $request, $petugas, &$jumlahDiubah): void {
            // Kunci hanya tagihan yang masih belum_bayar; tagihan lunas tidak pernah disentuh.
            $tagihanBelumBayar = TagihanSpp::query()
                ->whereHas('riwayat', fn ($q) => $q->where('id_santri', $santri->id_santri))
                ->where('status', 'belum_bayar')
                ->lockForUpdate()
                ->get();

            foreach ($tagihanBelumBayar as $tagihan) {
                if ((float) $tagihan->nominal_tagihan === (float) $tarifBaru->nominal_spp) {
                    continue;
                }

                $nominalLama = (float) $tagihan->nominal_tagihan;
                $tagihan->update(['nominal_tagihan' => $tarifBaru->nominal_spp]);
                $jumlahDiubah++;

                LogAktivitasSpp::create([
                    'tabel_terkait' => 'tagihan_spp',
                    'id_record' => $tagihan->id_tagihan,
                    'aksi' => 'UPDATE',
                    'data_lama' => json_encode([
                        'id_santri' => $santri->id_santri,
                        'bulan' => $tagihan->bulan,
                        'tahun' => $tagihan->tahun,
                        'nominal_tagihan' => $nominalLama,
                    ]),
                    'data_baru' => json_encode([
                        'id_santri' => $santri->id_santri,
                        'bulan' => $tagihan->bulan,
                        'tahun' => $tagihan->tahun,
                        'nominal_tagihan' => (float) $tarifBaru->nominal_spp,
                        'tarif_baru' => $tarifBaru->nama_tarif,
                        'alasan' => $data['alasan'],
                        'id_pengguna' => $petugas->id_pengguna,
                    ]),
                    'user_db' => $petugas->username,
                ]);
            }

            if ($request->boolean('simpan_ke_riwayat')) {
                $riwayatAktif = $santri->riwayatKelas()
                    ->whereHas('tahunAjaran', fn ($q) => $q->where('is_aktif', 1))
                    ->latest('id_riwayat')
                    ->first();

                if ($riwayatAktif) {
                    $riwayatAktif->update(['id_tarif' => $tarifBaru->id_tarif]);
                }
            }
        });

        $msg = $jumlahDiubah > 0
            ? "Tarif {$jumlahDiubah} tagihan belum bayar milik {$santri->nama_lengkap} disesuaikan ke {$tarifBaru->nama_tarif} dan dicatat di Audit Log."
            : 'Nominal tunggakan sudah sama dengan tarif yang dipilih.';

        return redirect()->route('pembayaran.index', ['santri_id' => $santri->id_santri])
            ->with($jumlahDiubah > 0 ? 'toast_success' : 'toast_info', $msg);
    }
}
