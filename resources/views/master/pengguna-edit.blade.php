@extends('layouts.app')

@section('title', 'Ubah Pengguna')

@section('content')
    <div class="max-w-xl">
        <div class="mb-6">
            <a href="{{ route('pengguna.index') }}" class="text-sm font-semibold text-[#047857] hover:underline">&larr; Kembali ke Manajemen Pengguna</a>
            <h1 class="mt-2 text-2xl font-bold text-[#0F291E]">Ubah Data Pengguna</h1>
        </div>

        <div class="surface-card p-6">
            <form method="POST" action="{{ route('pengguna.update', $pengguna) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="nama_lengkap" class="block text-sm font-medium text-[#0F291E] mb-1.5">Nama Lengkap</label>
                    <input id="nama_lengkap" name="nama_lengkap" type="text" required value="{{ old('nama_lengkap', $pengguna->nama_lengkap) }}" class="field-input">
                </div>

                <div>
                    <label for="username" class="block text-sm font-medium text-[#0F291E] mb-1.5">Username</label>
                    <input id="username" name="username" type="text" required value="{{ old('username', $pengguna->username) }}" class="field-input font-mono-num">
                </div>

                <x-ui.dropdown
                    name="peran"
                    label="Peran"
                    :options="['penerima' => 'Petugas Penerima', 'bendahara' => 'Bendahara', 'kepala' => 'Kepala MDA', 'admin' => 'Administrator']"
                    :selected="old('peran', $pengguna->peran)"
                    :required="true"
                />

                <div>
                    <label for="password" class="block text-sm font-medium text-[#0F291E] mb-1.5">Kata Sandi Baru (Opsional)</label>
                    <input id="password" name="password" type="password" minlength="6" placeholder="Kosongkan jika tidak ingin mengganti sandi" class="field-input">
                </div>

                @if(auth()->id() !== $pengguna->id_pengguna)
                    <div class="pt-1">
                        <x-ui.checkbox name="aktif" label="Akun aktif (dapat masuk ke sistem)" :checked="$pengguna->aktif" />
                    </div>
                @else
                    <input type="hidden" name="aktif" value="1">
                @endif

                <div class="pt-3 flex flex-col-reverse sm:flex-row gap-3 justify-end">
                    <a href="{{ route('pengguna.index') }}" class="btn-base btn-secondary">Batal</a>
                    <button type="submit" class="btn-base btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
