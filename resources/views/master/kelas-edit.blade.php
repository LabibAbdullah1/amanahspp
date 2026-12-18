@extends('layouts.app')

@section('title', 'Ubah Kelas')

@section('content')
    <div class="max-w-lg">
        <div class="mb-6">
            <a href="{{ route('master.kelas-tarif') }}" class="text-sm font-semibold text-[#047857] hover:underline">&larr; Kembali ke Master Kelas & Tarif</a>
            <h1 class="mt-2 text-2xl font-bold text-[#0F291E]">Ubah Data Kelas</h1>
        </div>

        <div class="surface-card p-6">
            <form method="POST" action="{{ route('master.kelas.update', $kelas) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="nama_kelas" class="block text-sm font-medium text-[#0F291E] mb-1.5">Nama Kelas</label>
                    <input id="nama_kelas" name="nama_kelas" type="text" required value="{{ old('nama_kelas', $kelas->nama_kelas) }}" class="field-input">
                </div>
                <div>
                    <label for="keterangan" class="block text-sm font-medium text-[#0F291E] mb-1.5">Keterangan</label>
                    <input id="keterangan" name="keterangan" type="text" value="{{ old('keterangan', $kelas->keterangan) }}" class="field-input">
                </div>
                <div class="pt-2 flex justify-end gap-3">
                    <a href="{{ route('master.kelas-tarif') }}" class="btn-base btn-secondary">Batal</a>
                    <button type="submit" class="btn-base btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
