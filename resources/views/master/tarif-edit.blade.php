@extends('layouts.app')

@section('title', 'Ubah Kategori Tarif')

@section('content')
    <div class="max-w-lg">
        <div class="mb-6">
            <a href="{{ route('master.kelas-tarif') }}" class="text-sm font-semibold text-[#047857] hover:underline">&larr; Kembali ke Master Kelas & Tarif</a>
            <h1 class="mt-2 text-2xl font-bold text-[#0F291E]">Ubah Kategori Tarif SPP</h1>
            <p class="mt-1 text-sm text-[#335244]">Perubahan nominal hanya berlaku untuk tagihan baru; tagihan yang sudah terbit tetap menggunakan snapshot nominal lama.</p>
        </div>

        <div class="surface-card p-6">
            <form method="POST" action="{{ route('master.tarif.update', $tarif) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="nama_tarif" class="block text-sm font-medium text-[#0F291E] mb-1.5">Nama Kategori Tarif</label>
                    <input id="nama_tarif" name="nama_tarif" type="text" required value="{{ old('nama_tarif', $tarif->nama_tarif) }}" class="field-input">
                </div>
                <div>
                    <label for="nominal_spp" class="block text-sm font-medium text-[#0F291E] mb-1.5">Nominal SPP (Rp)</label>
                    <input id="nominal_spp" name="nominal_spp" type="number" min="0" step="1000" required value="{{ old('nominal_spp', (int) $tarif->nominal_spp) }}" class="field-input font-mono-num">
                </div>
                <div>
                    <label for="keterangan" class="block text-sm font-medium text-[#0F291E] mb-1.5">Keterangan</label>
                    <input id="keterangan" name="keterangan" type="text" value="{{ old('keterangan', $tarif->keterangan) }}" class="field-input">
                </div>
                <div class="pt-2 flex justify-end gap-3">
                    <a href="{{ route('master.kelas-tarif') }}" class="btn-base btn-secondary">Batal</a>
                    <button type="submit" class="btn-base btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
