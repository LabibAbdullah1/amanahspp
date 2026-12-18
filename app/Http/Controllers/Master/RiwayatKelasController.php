<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\KategoriTarifSpp;
use App\Models\Kelas;
use App\Models\RiwayatKelasSantri;
use App\Models\Santri;
use App\Models\TagihanSpp;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RiwayatKelasController extends Controller
{
    public function index(Request $request): View
    {
        $tahunAktif = TahunAjaran::query()->where('is_aktif', 1)->first();
        $selectedTahun = (int) $request->query('id_tahun_ajaran', $tahunAktif?->id_tahun_ajaran ?? 0);

        $riwayatList = RiwayatKelasSantri::query()
            ->with(['santri', 'kelas', 'tahunAjaran', 'tarif'])
            ->when($selectedTahun > 0, fn ($q) => $q->where('id_tahun_ajaran', $selectedTahun))
            ->orderByDesc('id_riwayat')
            ->paginate(20)
            ->withQueryString();

        $santriList = Santri::query()->where('status', 'aktif')->orderBy('nama_lengkap')->get();
        $kelasList = Kelas::query()->orderBy('nama_kelas')->get();
        $tahunList = TahunAjaran::query()->orderByDesc('is_aktif')->orderByDesc('tanggal_mulai')->get();
        $tarifList = KategoriTarifSpp::query()->where('aktif', 1)->orderBy('nominal_spp')->get();

        return view('master.riwayat-kelas', compact(
            'riwayatList',
            'santriList',
            'kelasList',
            'tahunList',
            'tarifList',
            'selectedTahun'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_santri' => ['required', 'exists:santri,id_santri'],
            'id_kelas' => ['required', 'exists:kelas,id_kelas'],
            'id_tahun_ajaran' => ['required', 'exists:tahun_ajaran,id_tahun_ajaran'],
            'id_tarif' => ['required', 'exists:kategori_tarif_spp,id_tarif'],
        ], [
            'id_santri.required' => 'Pilih santri terlebih dahulu.',
            'id_kelas.required' => 'Pilih kelas terlebih dahulu.',
            'id_tahun_ajaran.required' => 'Pilih tahun ajaran terlebih dahulu.',
            'id_tarif.required' => 'Pilih kategori tarif SPP.',
        ]);

        RiwayatKelasSantri::updateOrCreate(
            [
                'id_santri' => $data['id_santri'],
                'id_tahun_ajaran' => $data['id_tahun_ajaran'],
            ],
            [
                'id_kelas' => $data['id_kelas'],
                'id_tarif' => $data['id_tarif'],
            ]
        );

        return back()->with('toast_success', 'Penempatan kelas dan tarif santri berhasil disimpan.');
    }

    public function edit(RiwayatKelasSantri $riwayatKelas): View
    {
        $riwayatKelas->load(['santri', 'kelas', 'tahunAjaran', 'tarif']);
        $kelasList = Kelas::query()->orderBy('nama_kelas')->get();
        $tarifList = KategoriTarifSpp::query()->where('aktif', 1)->orderBy('nominal_spp')->get();
        $jumlahBelumBayar = TagihanSpp::query()
            ->where('id_riwayat', $riwayatKelas->id_riwayat)
            ->where('status', 'belum_bayar')
            ->count();

        return view('master.riwayat-kelas-edit', compact(
            'riwayatKelas',
            'kelasList',
            'tarifList',
            'jumlahBelumBayar'
        ));
    }

    public function update(Request $request, RiwayatKelasSantri $riwayatKelas): RedirectResponse
    {
        $data = $request->validate([
            'id_kelas' => ['required', 'exists:kelas,id_kelas'],
            'id_tarif' => ['required', 'exists:kategori_tarif_spp,id_tarif'],
            'terapkan_ke_belum_bayar' => ['nullable', 'boolean'],
        ], [
            'id_kelas.required' => 'Pilih kelas terlebih dahulu.',
            'id_tarif.required' => 'Pilih kategori tarif SPP.',
        ]);

        DB::transaction(function () use ($data, $request, $riwayatKelas): void {
            $riwayatKelas->update([
                'id_kelas' => $data['id_kelas'],
                'id_tarif' => $data['id_tarif'],
            ]);

            // Hanya perbarui tagihan yang masih belum_bayar jika dicentang; tagihan lunas tidak pernah disentuh.
            if ($request->boolean('terapkan_ke_belum_bayar')) {
                $tarifBaru = KategoriTarifSpp::query()->findOrFail($data['id_tarif']);
                TagihanSpp::query()
                    ->where('id_riwayat', $riwayatKelas->id_riwayat)
                    ->where('status', 'belum_bayar')
                    ->update(['nominal_tagihan' => $tarifBaru->nominal_spp]);
            }
        });

        return redirect()->route('riwayat-kelas.index', ['id_tahun_ajaran' => $riwayatKelas->id_tahun_ajaran])
            ->with('toast_success', 'Kelas & tarif santri diperbarui. Riwayat tagihan yang sudah lunas tetap tidak berubah.');
    }

    public function destroy(RiwayatKelasSantri $riwayatKelas): RedirectResponse
    {
        $riwayatKelas->delete();

        return back()->with('toast_success', 'Penempatan kelas berhasil dihapus.');
    }

    public function promote(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'dari_tahun_ajaran' => ['required', 'integer', 'exists:tahun_ajaran,id_tahun_ajaran'],
            'ke_tahun_ajaran' => ['required', 'integer', 'exists:tahun_ajaran,id_tahun_ajaran', 'different:dari_tahun_ajaran'],
        ], [
            'ke_tahun_ajaran.different' => 'Tahun ajaran tujuan harus berbeda dengan tahun ajaran asal.',
        ]);

        $sumber = RiwayatKelasSantri::query()
            ->where('id_tahun_ajaran', $data['dari_tahun_ajaran'])
            ->whereHas('santri', fn ($q) => $q->where('status', 'aktif'))
            ->get();

        $disalin = 0;
        DB::transaction(function () use ($sumber, $data, &$disalin): void {
            foreach ($sumber as $row) {
                $created = RiwayatKelasSantri::firstOrCreate(
                    [
                        'id_santri' => $row->id_santri,
                        'id_tahun_ajaran' => $data['ke_tahun_ajaran'],
                    ],
                    [
                        'id_kelas' => $row->id_kelas,
                        'id_tarif' => $row->id_tarif,
                    ]
                );
                if ($created->wasRecentlyCreated) {
                    $disalin++;
                }
            }
        });

        return redirect()->route('riwayat-kelas.index', ['id_tahun_ajaran' => $data['ke_tahun_ajaran']])
            ->with('toast_success', "Berhasil menyalin penempatan {$disalin} santri aktif ke tahun ajaran tujuan.");
    }
}
