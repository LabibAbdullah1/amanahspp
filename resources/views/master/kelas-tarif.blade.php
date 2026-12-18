@extends('layouts.app')

@section('title', 'Kelas & Tarif SPP')

@php use App\Support\FormatHelper; @endphp

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#2D2D2D]">Kelas & Kategori Tarif SPP</h1>
        <p class="mt-1 text-sm text-[#525252]">Atur daftar kelas MDA dan kategori nominal tarif SPP bulanan.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Bagian Kelas --}}
        <section class="surface-card p-5 space-y-5">
            <div>
                <h2 class="text-base font-bold text-[#2D2D2D]">Master Kelas</h2>
                <p class="text-xs text-[#525252]">Contoh: Kelas 1, Kelas 2, Kelas 3.</p>
            </div>

            <form method="POST" action="{{ route('master.kelas.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-5">
                    <label for="nama_kelas" class="block text-sm font-medium text-[#2D2D2D] mb-1">Nama Kelas</label>
                    <input id="nama_kelas" name="nama_kelas" type="text" required placeholder="Kelas 5" class="field-input">
                </div>
                <div class="sm:col-span-4">
                    <label for="ket_kelas" class="block text-sm font-medium text-[#2D2D2D] mb-1">Keterangan</label>
                    <input id="ket_kelas" name="keterangan" type="text" placeholder="Opsional" class="field-input">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="btn-base btn-primary w-full">Tambah</button>
                </div>
            </form>

            @if($kelasList->isEmpty())
                <x-ui.empty-state title="Belum ada kelas" description="Tambahkan kelas menggunakan formulir di atas." />
            @else
                <table class="w-full text-sm responsive-table">
                    <thead>
                        <tr class="border-b border-[#E0E0E0] text-left text-xs font-semibold text-[#525252]">
                            <th class="pb-2">Kelas</th>
                            <th class="pb-2">Keterangan</th>
                            <th class="pb-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1EFEA]">
                        @foreach($kelasList as $kelas)
                            <tr>
                                <td data-label="Kelas" class="py-2.5 font-semibold">{{ $kelas->nama_kelas }}</td>
                                <td data-label="Keterangan" class="py-2.5 text-[#525252]">{{ $kelas->keterangan ?: '-' }}</td>
                                <td data-label="Aksi" class="py-2.5 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('master.kelas.edit', $kelas) }}" class="min-h-[44px] px-3 inline-flex items-center rounded-lg bg-[#E6F2EA] text-[#064E3B] text-xs font-semibold">Ubah</a>
                                        <form
                                            method="POST"
                                            action="{{ route('master.kelas.destroy', $kelas) }}"
                                            data-confirm-title="Hapus Kelas"
                                            data-confirm-message="Kelas yang sudah dipakai riwayat santri tidak dapat dihapus."
                                            data-confirm-summary="Kelas: {{ $kelas->nama_kelas }}"
                                            data-confirm-variant="danger"
                                            data-confirm-label="Ya, Hapus"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="min-h-[44px] px-3 rounded-lg bg-red-50 text-[#DC2626] text-xs font-semibold hover:bg-red-100">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        {{-- Bagian Kategori Tarif --}}
        <section class="surface-card p-5 space-y-5">
            <div>
                <h2 class="text-base font-bold text-[#2D2D2D]">Kategori Tarif SPP</h2>
                <p class="text-xs text-[#525252]">Tarif berbeda per santri (misalnya Rp40.000, Rp50.000, Rp60.000).</p>
            </div>

            <form method="POST" action="{{ route('master.tarif.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-5">
                    <label for="nama_tarif" class="block text-sm font-medium text-[#2D2D2D] mb-1">Nama Tarif</label>
                    <input id="nama_tarif" name="nama_tarif" type="text" required placeholder="Subsidi" class="field-input">
                </div>
                <div class="sm:col-span-4">
                    <label for="nominal_spp" class="block text-sm font-medium text-[#2D2D2D] mb-1">Nominal (Rp)</label>
                    <input id="nominal_spp" name="nominal_spp" type="number" min="0" step="1000" required placeholder="40000" class="field-input font-mono-num">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="btn-base btn-primary w-full">Tambah</button>
                </div>
            </form>

            @if($tarifList->isEmpty())
                <x-ui.empty-state title="Belum ada tarif SPP" description="Tambahkan kategori tarif SPP melalui formulir di atas." />
            @else
                <table class="w-full text-sm responsive-table">
                    <thead>
                        <tr class="border-b border-[#E0E0E0] text-left text-xs font-semibold text-[#525252]">
                            <th class="pb-2">Kategori</th>
                            <th class="pb-2">Nominal</th>
                            <th class="pb-2">Status</th>
                            <th class="pb-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1EFEA]">
                        @foreach($tarifList as $tarif)
                            <tr>
                                <td data-label="Kategori" class="py-2.5 font-semibold">{{ $tarif->nama_tarif }}</td>
                                <td data-label="Nominal" class="py-2.5 font-mono-num font-semibold">{{ FormatHelper::rupiah($tarif->nominal_spp) }}</td>
                                <td data-label="Status" class="py-2.5">
                                    <span class="inline-flex rounded-md px-2 py-0.5 text-xs font-semibold {{ $tarif->aktif ? 'bg-green-100 text-green-800' : 'bg-[#F1EFEA] text-[#525252]' }}">
                                        {{ $tarif->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td data-label="Aksi" class="py-2.5 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('master.tarif.edit', $tarif) }}" class="min-h-[44px] px-2.5 inline-flex items-center rounded-lg bg-[#E6F2EA] text-[#064E3B] text-xs font-semibold">Ubah</a>
                                        <form method="POST" action="{{ route('master.tarif.toggle', $tarif) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="min-h-[44px] px-2.5 rounded-lg bg-[#F1EFEA] text-[#2D2D2D] text-xs font-semibold">
                                                {{ $tarif->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <form
                                            method="POST"
                                            action="{{ route('master.tarif.destroy', $tarif) }}"
                                            data-confirm-title="Hapus Tarif SPP"
                                            data-confirm-message="Tarif yang sudah terhubung ke riwayat santri tidak dapat dihapus."
                                            data-confirm-summary="{{ $tarif->nama_tarif }} ({{ FormatHelper::rupiah($tarif->nominal_spp) }})"
                                            data-confirm-variant="danger"
                                            data-confirm-label="Ya, Hapus"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="min-h-[44px] px-2.5 rounded-lg bg-red-50 text-[#DC2626] text-xs font-semibold">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
@endsection
