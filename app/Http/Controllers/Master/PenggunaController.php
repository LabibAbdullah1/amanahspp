<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(): View
    {
        $penggunaList = Pengguna::query()->orderBy('peran')->orderBy('nama_lengkap')->get();

        return view('master.pengguna', compact('penggunaList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'unique:pengguna,username'],
            'password' => ['required', 'string', 'min:6'],
            'peran' => ['required', Rule::in(['admin', 'penerima', 'bendahara', 'kepala'])],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah dipakai pengguna lain.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        Pengguna::create([
            'nama_lengkap' => $data['nama_lengkap'],
            'username' => $data['username'],
            'password_hash' => Hash::make($data['password']),
            'peran' => $data['peran'],
            'aktif' => 1,
        ]);

        return back()->with('toast_success', 'Akun pengguna baru berhasil dibuat.');
    }

    public function edit(Pengguna $pengguna): View
    {
        return view('master.pengguna-edit', compact('pengguna'));
    }

    public function update(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', Rule::unique('pengguna', 'username')->ignore($pengguna->id_pengguna, 'id_pengguna')],
            'password' => ['nullable', 'string', 'min:6'],
            'peran' => ['required', Rule::in(['admin', 'penerima', 'bendahara', 'kepala'])],
            'aktif' => ['nullable', 'boolean'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah dipakai pengguna lain.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
        ]);

        $isSelf = $request->user()->id_pengguna === $pengguna->id_pengguna;
        $aktif = $isSelf ? true : $request->boolean('aktif');

        $payload = [
            'nama_lengkap' => $data['nama_lengkap'],
            'username' => $data['username'],
            'peran' => $data['peran'],
            'aktif' => $aktif ? 1 : 0,
        ];

        if (! empty($data['password'])) {
            $payload['password_hash'] = Hash::make($data['password']);
        }

        $pengguna->update($payload);

        return redirect()->route('pengguna.index')
            ->with('toast_success', "Data pengguna {$pengguna->username} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, Pengguna $pengguna): RedirectResponse
    {
        if ($request->user()->id_pengguna === $pengguna->id_pengguna) {
            return back()->with('toast_error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $pengguna->update(['aktif' => ! $pengguna->aktif]);

        return back()->with('toast_success', "Status akun {$pengguna->username} diperbarui.");
    }

    public function destroy(Request $request, Pengguna $pengguna): RedirectResponse
    {
        if ($request->user()->id_pengguna === $pengguna->id_pengguna) {
            return back()->with('toast_error', 'Anda tidak dapat menghapus akun yang sedang Anda gunakan.');
        }

        $pengguna->delete();

        return redirect()->route('pengguna.index')
            ->with('toast_success', "Akun {$pengguna->username} berhasil dihapus.");
    }
}
