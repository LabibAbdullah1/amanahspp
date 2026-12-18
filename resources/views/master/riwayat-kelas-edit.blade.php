@extends('layouts.app')

@section('title', 'Ubah Kelas & Tarif Santri')

@php use App\Support\FormatHelper; @endphp

@section('content')
    <div class="max-w-xl">
        <div class="mb-6">
            <a href="{{ route('riwayat-kelas.index', ['id_tahun_ajaran' => $riwayatKelas->id_tahun_ajaran]) }}" class="text-sm font-semibold text-[#047857] hover:underline">
                &larr; Kembali ke Kelas & Tarif Santri
            </a>
            <h1 class="mt-2 text-2xl font-bold text-[#0F291E]">Ubah Kelas & Tarif SPP Santri</h1>
            <p class="mt-1 text-sm text-[#335244]">
                Perubahan tarif berlaku untuk tagihan bulan baru. Riwayat tagihan yang sudah lunas tidak akan berubah.
            </p>
        </div>

        <div class="surface-card p-6">
            <div class="mb-5 rounded-xl bg-[#EEF5F0] border border-[#C7DEC9] p-4">
                <p class="font-mono-num text-xs font-semibold text-[#047857]">NIS {{ $riwayatKelas->santri?->nis }}</p>
                <p class="text-base font-bold text-[#0F291E]">{{ $riwayatKelas->santri?->nama_lengkap }}</p>
                <p class="text-xs text-[#335244] mt-0.5">Tahun Ajaran {{ $riwayatKelas->tahunAjaran?->nama_tahun }}</p>
            </div>

            <form method="POST" action="{{ route('riwayat-kelas.update', $riwayatKelas) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-ui.dropdown
                    name="id_kelas"
                    label="Kelas"
                    :options="$kelasList->pluck('nama_kelas', 'id_kelas')->toArray()"
                    :selected="old('id_kelas', $riwayatKelas->id_kelas)"
                    :required="true"
                />

                <x-ui.dropdown
                    name="id_tarif"
                    label="Kategori Tarif SPP"
                    :options="$tarifList->mapWithKeys(fn ($t) => [$t->id_tarif => $t->nama_tarif . ' (' . FormatHelper::rupiah($t->nominal_spp) . ')'])->toArray()"
                    :selected="old('id_tarif', $riwayatKelas->id_tarif)"
                    :required="true"
                />

                @if($jumlahBelumBayar > 0)
                    <div class="rounded-xl border border-[#C7DEC9] bg-[#F4FAF6] p-3.5">
                        <x-ui.checkbox
                            name="terapkan_ke_belum_bayar"
                            label="Terapkan tarif baru ke {{ $jumlahBelumBayar }} tagihan yang masih Belum Bayar"
                            description="Tagihan yang sudah lunas tetap menggunakan nominal lama."
                        />
                    </div>
                @endif

                <div class="pt-3 flex flex-col-reverse sm:flex-row gap-3 justify-end">
                    <a href="{{ route('riwayat-kelas.index', ['id_tahun_ajaran' => $riwayatKelas->id_tahun_ajaran]) }}" class="btn-base btn-secondary">Batal</a>
                    <button type="submit" class="btn-base btn-primary">Simpan Perubahan Tarif</button>
                </div>
            </form>
        </div>
    </div>
@endsection
