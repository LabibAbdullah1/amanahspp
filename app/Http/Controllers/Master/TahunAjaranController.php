<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TahunAjaranController extends Controller
{
    public function index(): View
    {
        $tahunAjaran = TahunAjaran::query()
            ->orderByDesc('is_aktif')
            ->orderByDesc('tanggal_mulai')
            ->get();

        return view('master.tahun-ajaran', compact('tahunAjaran'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_tahun' => ['required', 'string', 'max:20', 'unique:tahun_ajaran,nama_tahun'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'is_aktif' => ['nullable', 'boolean'],
        ], [
            'nama_tahun.required' => 'Nama tahun ajaran wajib diisi.',
            'nama_tahun.unique' => 'Tahun ajaran tersebut sudah terdaftar.',
            'tanggal_selesai.after' => 'Tanggal selesai harus lebih besar dari tanggal mulai.',
        ]);

        DB::transaction(function () use ($data, $request): void {
            $aktif = $request->boolean('is_aktif');
            if ($aktif) {
                TahunAjaran::query()->update(['is_aktif' => 0]);
            }

            TahunAjaran::create([
                'nama_tahun' => $data['nama_tahun'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'is_aktif' => $aktif ? 1 : 0,
            ]);
        });

        return back()->with('toast_success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function edit(TahunAjaran $tahunAjaran): View
    {
        return view('master.tahun-ajaran-edit', compact('tahunAjaran'));
    }

    public function update(Request $request, TahunAjaran $tahunAjaran): RedirectResponse
    {
        $data = $request->validate([
            'nama_tahun' => ['required', 'string', 'max:20', Rule::unique('tahun_ajaran', 'nama_tahun')->ignore($tahunAjaran->id_tahun_ajaran, 'id_tahun_ajaran')],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'is_aktif' => ['nullable', 'boolean'],
        ], [
            'nama_tahun.required' => 'Nama tahun ajaran wajib diisi.',
            'nama_tahun.unique' => 'Tahun ajaran tersebut sudah terdaftar.',
            'tanggal_selesai.after' => 'Tanggal selesai harus lebih besar dari tanggal mulai.',
        ]);

        DB::transaction(function () use ($data, $request, $tahunAjaran): void {
            $aktif = $request->boolean('is_aktif');
            if ($aktif) {
                TahunAjaran::query()
                    ->where('id_tahun_ajaran', '!=', $tahunAjaran->id_tahun_ajaran)
                    ->update(['is_aktif' => 0]);
            }

            $tahunAjaran->update([
                'nama_tahun' => $data['nama_tahun'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'is_aktif' => $aktif ? 1 : 0,
            ]);
        });

        return redirect()->route('tahun-ajaran.index')
            ->with('toast_success', "Tahun ajaran {$tahunAjaran->nama_tahun} berhasil diperbarui.");
    }

    public function activate(TahunAjaran $tahunAjaran): RedirectResponse
    {
        DB::transaction(function () use ($tahunAjaran): void {
            TahunAjaran::query()->update(['is_aktif' => 0]);
            $tahunAjaran->update(['is_aktif' => 1]);
        });

        return back()->with('toast_success', "Tahun ajaran {$tahunAjaran->nama_tahun} diaktifkan.");
    }

    public function destroy(TahunAjaran $tahunAjaran): RedirectResponse
    {
        if ($tahunAjaran->riwayatKelas()->exists()) {
            return back()->with(
                'toast_error',
                'Tahun ajaran tidak dapat dihapus karena sudah memiliki riwayat kelas atau tagihan santri.'
            );
        }

        $tahunAjaran->delete();

        return back()->with('toast_success', 'Tahun ajaran berhasil dihapus.');
    }
}
