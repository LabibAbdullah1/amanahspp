<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\KategoriTarifSpp;
use App\Models\Kelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelasTarifController extends Controller
{
    public function index(): View
    {
        $kelasList = Kelas::query()->orderBy('nama_kelas')->get();
        $tarifList = KategoriTarifSpp::query()->orderBy('nominal_spp')->get();

        return view('master.kelas-tarif', compact('kelasList', 'tarifList'));
    }

    public function storeKelas(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_kelas' => ['required', 'string', 'max:50', 'unique:kelas,nama_kelas'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ], [
            'nama_kelas.required' => 'Nama kelas wajib diisi.',
            'nama_kelas.unique' => 'Nama kelas sudah ada.',
        ]);

        Kelas::create($data);

        return back()->with('toast_success', 'Data kelas berhasil ditambahkan.');
    }

    public function editKelas(Kelas $kelas): View
    {
        return view('master.kelas-edit', compact('kelas'));
    }

    public function updateKelas(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'nama_kelas' => ['required', 'string', 'max:50', Rule::unique('kelas', 'nama_kelas')->ignore($kelas->id_kelas, 'id_kelas')],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ], [
            'nama_kelas.required' => 'Nama kelas wajib diisi.',
            'nama_kelas.unique' => 'Nama kelas sudah ada.',
        ]);

        $kelas->update($data);

        return redirect()->route('master.kelas-tarif')
            ->with('toast_success', "Data kelas {$kelas->nama_kelas} diperbarui.");
    }

    public function destroyKelas(Kelas $kelas): RedirectResponse
    {
        $kelas->delete();

        return back()->with('toast_success', 'Data kelas berhasil dihapus.');
    }

    public function storeTarif(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_tarif' => ['required', 'string', 'max:50', 'unique:kategori_tarif_spp,nama_tarif'],
            'nominal_spp' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ], [
            'nama_tarif.required' => 'Nama kategori tarif wajib diisi.',
            'nama_tarif.unique' => 'Kategori tarif sudah terdaftar.',
            'nominal_spp.required' => 'Nominal SPP wajib diisi.',
            'nominal_spp.min' => 'Nominal SPP tidak boleh negatif.',
        ]);

        KategoriTarifSpp::create([
            'nama_tarif' => $data['nama_tarif'],
            'nominal_spp' => $data['nominal_spp'],
            'keterangan' => $data['keterangan'] ?? null,
            'aktif' => 1,
        ]);

        return back()->with('toast_success', 'Kategori tarif SPP berhasil ditambahkan.');
    }

    public function editTarif(KategoriTarifSpp $tarif): View
    {
        return view('master.tarif-edit', compact('tarif'));
    }

    public function updateTarif(Request $request, KategoriTarifSpp $tarif): RedirectResponse
    {
        $data = $request->validate([
            'nama_tarif' => ['required', 'string', 'max:50', Rule::unique('kategori_tarif_spp', 'nama_tarif')->ignore($tarif->id_tarif, 'id_tarif')],
            'nominal_spp' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ], [
            'nama_tarif.required' => 'Nama kategori tarif wajib diisi.',
            'nama_tarif.unique' => 'Kategori tarif sudah terdaftar.',
            'nominal_spp.required' => 'Nominal SPP wajib diisi.',
        ]);

        $tarif->update($data);

        return redirect()->route('master.kelas-tarif')
            ->with('toast_success', "Kategori tarif {$tarif->nama_tarif} diperbarui.");
    }

    public function toggleTarif(KategoriTarifSpp $tarif): RedirectResponse
    {
        $tarif->update(['aktif' => ! $tarif->aktif]);

        return back()->with('toast_success', 'Status tarif SPP diperbarui.');
    }

    public function destroyTarif(KategoriTarifSpp $tarif): RedirectResponse
    {
        $tarif->delete();

        return back()->with('toast_success', 'Kategori tarif SPP berhasil dihapus.');
    }
}
