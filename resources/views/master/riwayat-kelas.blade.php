@extends('layouts.app')

@section('title', 'Riwayat Kelas & Tarif')

@php use App\Support\FormatHelper; @endphp

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#2D2D2D]">Penempatan Kelas & Tarif Santri</h1>
        <p class="mt-1 text-sm text-[#525252]">Tautkan santri ke kelas dan kategori tarif SPP pada setiap tahun ajaran.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-4 surface-card p-5 h-fit">
            <h2 class="text-base font-bold text-[#2D2D2D] mb-4">Atur Penempatan Santri</h2>
            <form method="POST" action="{{ route('riwayat-kelas.store') }}" class="space-y-4">
                @csrf
                <x-ui.dropdown
                    name="id_santri"
                    label="Pilih Santri"
                    :options="$santriList->mapWithKeys(fn ($s) => [$s->id_santri => $s->nis . ' - ' . $s->nama_lengkap])->toArray()"
                    :searchable="true"
                    placeholder="Cari atau pilih santri"
                    :required="true"
                />

                <x-ui.dropdown
                    name="id_tahun_ajaran"
                    label="Tahun Ajaran"
                    :options="$tahunList->pluck('nama_tahun', 'id_tahun_ajaran')->toArray()"
                    :selected="$selectedTahun"
                    :required="true"
                />

                <x-ui.dropdown
                    name="id_kelas"
                    label="Kelas"
                    :options="$kelasList->pluck('nama_kelas', 'id_kelas')->toArray()"
                    placeholder="Pilih kelas"
                    :required="true"
                />

                <x-ui.dropdown
                    name="id_tarif"
                    label="Kategori Tarif SPP"
                    :options="$tarifList->mapWithKeys(fn ($t) => [$t->id_tarif => $t->nama_tarif . ' (' . FormatHelper::rupiah($t->nominal_spp) . ')'])->toArray()"
                    placeholder="Pilih tarif SPP"
                    :required="true"
                />

                <button type="submit" class="btn-base btn-primary w-full">Simpan Penempatan</button>
            </form>

            @if($tahunList->count() >= 2)
                <div class="mt-6 pt-5 border-t border-[#C7DEC9]">
                    <h3 class="text-sm font-bold text-[#0F291E] mb-1">Salin Penempatan Massal</h3>
                    <p class="text-xs text-[#335244] mb-3">Salin santri aktif dari tahun ajaran lama ke tahun ajaran baru.</p>
                    <form
                        method="POST"
                        action="{{ route('riwayat-kelas.promote') }}"
                        data-confirm-title="Salin Penempatan Santri Massal?"
                        data-confirm-message="Santri aktif dari tahun ajaran asal yang belum ditempatkan di tahun ajaran tujuan akan disalin beserta kelas dan tarifnya."
                        data-confirm-variant="primary"
                        data-confirm-label="Ya, Salin Massal"
                        class="space-y-3"
                    >
                        @csrf
                        <x-ui.dropdown
                            name="dari_tahun_ajaran"
                            label="Dari Tahun Ajaran"
                            :options="$tahunList->pluck('nama_tahun', 'id_tahun_ajaran')->toArray()"
                            :required="true"
                        />
                        <x-ui.dropdown
                            name="ke_tahun_ajaran"
                            label="Ke Tahun Ajaran"
                            :options="$tahunList->pluck('nama_tahun', 'id_tahun_ajaran')->toArray()"
                            :required="true"
                        />
                        <button type="submit" class="btn-base btn-secondary w-full">Salin Penempatan</button>
                    </form>
                </div>
            @endif
        </section>

        <section class="lg:col-span-8 surface-card p-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <h2 class="text-base font-bold text-[#2D2D2D]">Daftar Penempatan</h2>
                <form method="GET" action="{{ route('riwayat-kelas.index') }}" class="w-full sm:w-56">
                    <x-ui.dropdown
                        name="id_tahun_ajaran"
                        :options="['0' => 'Semua Tahun Ajaran'] + $tahunList->pluck('nama_tahun', 'id_tahun_ajaran')->toArray()"
                        :selected="$selectedTahun"
                        :autoSubmit="true"
                    />
                </form>
            </div>

            @if($riwayatList->isEmpty())
                <x-ui.empty-state title="Belum ada penempatan kelas" description="Gunakan formulir di samping untuk menempatkan santri ke kelas dan tarif." />
            @else
                <table class="w-full text-sm responsive-table">
                    <thead>
                        <tr class="border-b border-[#C7DEC9] text-left text-xs font-semibold text-[#064E3B] bg-[#E6F2EA]">
                            <th class="py-2.5 px-3 rounded-tl-lg">Santri</th>
                            <th class="py-2.5 px-3">Kelas</th>
                            <th class="py-2.5 px-3">Tarif SPP</th>
                            <th class="py-2.5 px-3">Tahun Ajaran</th>
                            <th class="py-2.5 px-3 text-right rounded-tr-lg">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E1EFE4]">
                        @foreach($riwayatList as $item)
                            <tr>
                                <td data-label="Santri" class="py-3">
                                    <span class="font-semibold block">{{ $item->santri?->nama_lengkap }}</span>
                                    <span class="font-mono-num text-xs text-[#525252]">NIS {{ $item->santri?->nis }}</span>
                                </td>
                                <td data-label="Kelas" class="py-3">{{ $item->kelas?->nama_kelas }}</td>
                                <td data-label="Tarif SPP" class="py-3 font-mono-num font-semibold">
                                    {{ $item->tarif?->nama_tarif }} ({{ FormatHelper::rupiah($item->tarif?->nominal_spp) }})
                                </td>
                                <td data-label="Tahun Ajaran" class="py-3">{{ $item->tahunAjaran?->nama_tahun }}</td>
                                <td data-label="Aksi" class="py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('riwayat-kelas.edit', $item) }}" class="min-h-[44px] px-3 inline-flex items-center rounded-lg bg-[#E6F2EA] text-[#064E3B] text-xs font-semibold hover:bg-[#D1FAE5]">
                                            Ubah
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('riwayat-kelas.destroy', $item) }}"
                                            data-confirm-title="Hapus Penempatan Kelas"
                                            data-confirm-message="Penempatan yang sudah memiliki tagihan bulanan tidak dapat dihapus."
                                            data-confirm-summary="{{ $item->santri?->nama_lengkap }} - {{ $item->kelas?->nama_kelas }}"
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
                <div class="mt-4">{{ $riwayatList->links() }}</div>
            @endif
        </section>
    </div>
@endsection
