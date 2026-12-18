@extends('layouts.app')

@section('title', 'Data Santri')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-[#2D2D2D]">Data Santri</h1>
            <p class="mt-1 text-sm text-[#525252]">Kelola biodata santri, kontak wali, dan status keaktifan.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('riwayat-kelas.index') }}" class="btn-base btn-secondary">Atur Kelas & Tarif Santri</a>
            <a href="{{ route('santri.create') }}" class="btn-base btn-primary">Tambah Santri</a>
        </div>
    </div>

    <div class="surface-card p-5 mb-5">
        <form method="GET" action="{{ route('santri.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-6">
                <label for="q" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">Cari NIS, Nama, atau Wali</label>
                <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Ketik NIS atau nama santri..." class="field-input">
            </div>
            <div class="sm:col-span-4">
                <x-ui.dropdown
                    name="status"
                    label="Status Santri"
                    :options="['' => 'Semua Status', 'aktif' => 'Aktif', 'lulus' => 'Lulus', 'keluar' => 'Keluar']"
                    :selected="$status"
                    :autoSubmit="true"
                />
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <button type="submit" class="btn-base btn-secondary w-full">Cari</button>
            </div>
        </form>
    </div>

    <section class="surface-card p-5">
        @if($santriList->isEmpty())
            <x-ui.empty-state
                title="Tidak ada data santri"
                description="Belum ada santri yang cocok dengan pencarian, atau data santri belum ditambahkan."
                :actionHref="route('santri.create')"
                actionLabel="Tambah Santri Baru"
            />
        @else
            <table class="w-full text-sm responsive-table">
                <thead>
                    <tr class="border-b border-[#C7DEC9] text-left text-xs font-semibold text-[#064E3B] bg-[#E6F2EA]">
                        <th class="py-2.5 px-3 rounded-tl-lg">NIS</th>
                        <th class="py-2.5 px-3">Nama Santri</th>
                        <th class="py-2.5 px-3">Wali & Kontak</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3 text-right rounded-tr-lg">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E1EFE4]">
                    @foreach($santriList as $santri)
                        <tr>
                            <td data-label="NIS" class="py-3 font-mono-num font-semibold">{{ $santri->nis }}</td>
                            <td data-label="Nama Santri" class="py-3">
                                <span class="font-semibold text-[#2D2D2D] block">{{ $santri->nama_lengkap }}</span>
                                <span class="text-xs text-[#525252]">{{ $santri->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
                            </td>
                            <td data-label="Wali & Kontak" class="py-3">
                                <span class="block text-[#2D2D2D]">{{ $santri->nama_wali }}</span>
                                <span class="font-mono-num text-xs text-[#525252]">{{ $santri->no_hp_wali ?: '-' }}</span>
                            </td>
                            <td data-label="Status" class="py-3">
                                <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $santri->status === 'aktif' ? 'bg-green-100 text-green-800' : 'bg-[#F1EFEA] text-[#525252]' }}">
                                    {{ ucfirst($santri->status) }}
                                </span>
                            </td>
                            <td data-label="Aksi" class="py-3 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <a href="{{ route('santri.kartu-spp', $santri) }}" class="min-h-[44px] px-3 inline-flex items-center rounded-lg bg-[#F4FAF6] border border-[#C7DEC9] text-[#0F291E] text-xs font-semibold">
                                        Kartu SPP
                                    </a>
                                    <a href="{{ route('santri.edit', $santri) }}" class="min-h-[44px] px-3 inline-flex items-center rounded-lg bg-[#E6F2EA] text-[#064E3B] text-xs font-semibold hover:bg-[#D1FAE5]">
                                        Ubah
                                    </a>
                                    @if($santri->status === 'aktif')
                                        <form
                                            method="POST"
                                            action="{{ route('santri.keluar', $santri) }}"
                                            data-confirm-title="Tandai Santri Keluar?"
                                            data-confirm-message="Status santri akan diubah menjadi Keluar. Tagihan bulan baru tidak akan dibuat lagi, namun histori kuitansi lama tetap aman."
                                            data-confirm-summary="{{ $santri->nama_lengkap }} (NIS {{ $santri->nis }})"
                                            data-confirm-variant="accent"
                                            data-confirm-label="Ya, Tandai Keluar"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="min-h-[44px] px-3 rounded-lg bg-[#FEF3C7] text-[#92400E] text-xs font-semibold hover:bg-amber-200">
                                                Tandai Keluar
                                            </button>
                                        </form>
                                    @endif
                                    <form
                                        method="POST"
                                        action="{{ route('santri.destroy', $santri) }}"
                                        data-confirm-title="Hapus Data Santri"
                                        data-confirm-message="Hanya santri yang belum memiliki riwayat kelas atau pembayaran yang dapat dihapus permanen. Untuk santri yang sudah keluar, gunakan Tandai Keluar."
                                        data-confirm-summary="{{ $santri->nama_lengkap }} (NIS {{ $santri->nis }})"
                                        data-confirm-variant="danger"
                                        data-confirm-label="Ya, Hapus"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="min-h-[44px] px-3 rounded-lg bg-red-50 text-[#DC2626] text-xs font-semibold">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-4">
                {{ $santriList->links() }}
            </div>
        @endif
    </section>
@endsection
