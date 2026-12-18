<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Santri;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SantriController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $santriList = Santri::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('nis', 'like', "%{$search}%")
                        ->orWhere('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nama_wali', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['aktif', 'lulus', 'keluar'], true), function ($query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('master.santri.index', compact('santriList', 'search', 'status'));
    }

    public function create(): View
    {
        return view('master.santri.form', ['santri' => new Santri(['status' => 'aktif', 'jenis_kelamin' => 'L', 'tanggal_masuk' => now()->toDateString()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateSantri($request);
        Santri::create($data);

        return redirect()->route('santri.index')
            ->with('toast_success', 'Data santri baru berhasil disimpan.');
    }

    public function edit(Santri $santri): View
    {
        return view('master.santri.form', compact('santri'));
    }

    public function update(Request $request, Santri $santri): RedirectResponse
    {
        $data = $this->validateSantri($request, $santri->id_santri);
        $santri->update($data);

        return redirect()->route('santri.index')
            ->with('toast_success', "Data santri {$santri->nama_lengkap} diperbarui.");
    }

    public function markKeluar(Santri $santri): RedirectResponse
    {
        $santri->update(['status' => 'keluar']);

        return redirect()->route('santri.index')
            ->with('toast_success', "Santri {$santri->nama_lengkap} ditandai Keluar. Tagihan bulan baru tidak akan dibuat lagi, namun histori lama tetap terjaga.");
    }

    public function destroy(Santri $santri): RedirectResponse
    {
        if ($santri->riwayatKelas()->exists() || $santri->transaksiPembayaran()->exists()) {
            return back()->with(
                'toast_error',
                'Santri tidak dapat dihapus karena sudah memiliki riwayat kelas atau pembayaran. Gunakan tombol "Tandai Keluar" jika santri sudah berhenti agar histori keuangan tetap aman.'
            );
        }

        $santri->delete();

        return redirect()->route('santri.index')
            ->with('toast_success', 'Data santri berhasil dihapus.');
    }

    private function validateSantri(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nis' => ['required', 'string', 'max:30', Rule::unique('santri', 'nis')->ignore($ignoreId, 'id_santri')],
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'nama_wali' => ['required', 'string', 'max:120'],
            'no_hp_wali' => ['nullable', 'string', 'max:25'],
            'status' => ['required', Rule::in(['aktif', 'lulus', 'keluar'])],
            'tanggal_masuk' => ['required', 'date'],
        ], [
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS sudah terdaftar pada santri lain.',
            'nama_lengkap.required' => 'Nama lengkap santri wajib diisi.',
            'nama_wali.required' => 'Nama wali santri wajib diisi.',
        ]);
    }
}
