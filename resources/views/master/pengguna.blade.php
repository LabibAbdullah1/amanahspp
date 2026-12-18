@extends('layouts.app')

@section('title', 'Pengguna')

@php use App\Support\FormatHelper; @endphp

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#0F291E]">Manajemen Pengguna</h1>
        <p class="mt-1 text-sm text-[#335244]">Kelola akun petugas penerima, bendahara, administrator, dan kepala madrasah.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-4 surface-card p-5 h-fit">
            <h2 class="text-base font-bold text-[#0F291E] mb-4">Tambah Pengguna</h2>
            <form method="POST" action="{{ route('pengguna.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="nama_lengkap" class="block text-sm font-medium text-[#0F291E] mb-1.5">Nama Lengkap</label>
                    <input id="nama_lengkap" name="nama_lengkap" type="text" required value="{{ old('nama_lengkap') }}" placeholder="Nama petugas" class="field-input">
                </div>
                <div>
                    <label for="username" class="block text-sm font-medium text-[#0F291E] mb-1.5">Username</label>
                    <input id="username" name="username" type="text" required value="{{ old('username') }}" placeholder="username_petugas" class="field-input">
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-[#0F291E] mb-1.5">Kata Sandi Awal</label>
                    <input id="password" name="password" type="password" required minlength="6" placeholder="Minimal 6 karakter" class="field-input">
                </div>
                <x-ui.dropdown
                    name="peran"
                    label="Peran"
                    :options="['penerima' => 'Petugas Penerima', 'bendahara' => 'Bendahara', 'kepala' => 'Kepala MDA', 'admin' => 'Administrator']"
                    :selected="old('peran', 'penerima')"
                    :required="true"
                />
                <button type="submit" class="btn-base btn-primary w-full">Buat Akun</button>
            </form>
        </section>

        <section class="lg:col-span-8 surface-card p-5">
            <h2 class="text-base font-bold text-[#0F291E] mb-4">Daftar Akun ({{ $penggunaList->count() }})</h2>
            <table class="w-full text-sm responsive-table">
                <thead>
                    <tr class="border-b border-[#C7DEC9] text-left text-xs font-semibold text-[#064E3B] bg-[#E6F2EA]">
                        <th class="py-2.5 px-3 rounded-tl-lg">Nama</th>
                        <th class="py-2.5 px-3">Username</th>
                        <th class="py-2.5 px-3">Peran</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3 text-right rounded-tr-lg">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E1EFE4]">
                    @foreach($penggunaList as $akun)
                        <tr>
                            <td data-label="Nama" class="py-3 px-3 font-semibold">{{ $akun->nama_lengkap }}</td>
                            <td data-label="Username" class="py-3 px-3 font-mono-num text-xs">{{ $akun->username }}</td>
                            <td data-label="Peran" class="py-3 px-3">{{ FormatHelper::labelPeran($akun->peran) }}</td>
                            <td data-label="Status" class="py-3 px-3">
                                <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $akun->aktif ? 'bg-[#D1FAE5] text-[#064E3B]' : 'bg-red-100 text-red-800' }}">
                                    {{ $akun->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td data-label="Aksi" class="py-3 px-3 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <a href="{{ route('pengguna.edit', $akun) }}" class="min-h-[44px] px-3 inline-flex items-center rounded-lg bg-[#E6F2EA] text-[#064E3B] text-xs font-semibold hover:bg-[#D1FAE5]">
                                        Ubah
                                    </a>
                                    @if(auth()->id() !== $akun->id_pengguna)
                                        <form method="POST" action="{{ route('pengguna.toggle', $akun) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="min-h-[44px] px-3 rounded-lg bg-[#F4FAF6] border border-[#C7DEC9] text-[#0F291E] text-xs font-semibold">
                                                {{ $akun->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form
                                            method="POST"
                                            action="{{ route('pengguna.destroy', $akun) }}"
                                            data-confirm-title="Hapus Akun Pengguna"
                                            data-confirm-message="Akun yang sudah pernah mencatat transaksi pembayaran tidak dapat dihapus (gunakan Nonaktifkan)."
                                            data-confirm-summary="{{ $akun->nama_lengkap }} ({{ $akun->username }})"
                                            data-confirm-variant="danger"
                                            data-confirm-label="Ya, Hapus"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="min-h-[44px] px-3 rounded-lg bg-red-50 text-[#DC2626] text-xs font-semibold hover:bg-red-100">
                                                Hapus
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-[#527062] px-1">Akun Anda</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>
@endsection
