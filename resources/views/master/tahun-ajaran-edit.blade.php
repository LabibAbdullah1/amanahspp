@extends('layouts.app')

@section('title', 'Ubah Tahun Ajaran')

@section('content')
    <div class="max-w-xl">
        <div class="mb-6">
            <a href="{{ route('tahun-ajaran.index') }}" class="text-sm font-semibold text-[#047857] hover:underline">&larr; Kembali ke Tahun Ajaran</a>
            <h1 class="mt-2 text-2xl font-bold text-[#0F291E]">Ubah Tahun Ajaran</h1>
        </div>

        <div class="surface-card p-6">
            <form method="POST" action="{{ route('tahun-ajaran.update', $tahunAjaran) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="nama_tahun" class="block text-sm font-medium text-[#0F291E] mb-1.5">Nama Tahun Ajaran</label>
                    <input id="nama_tahun" name="nama_tahun" type="text" required value="{{ old('nama_tahun', $tahunAjaran->nama_tahun) }}" class="field-input">
                </div>

                <x-ui.datepicker
                    name="tanggal_mulai"
                    label="Tanggal Mulai"
                    :value="$tahunAjaran->tanggal_mulai?->toDateString()"
                    :required="true"
                />

                <x-ui.datepicker
                    name="tanggal_selesai"
                    label="Tanggal Selesai"
                    :value="$tahunAjaran->tanggal_selesai?->toDateString()"
                    :required="true"
                />

                <div class="pt-1">
                    <x-ui.checkbox name="is_aktif" label="Jadikan tahun ajaran aktif" :checked="$tahunAjaran->is_aktif" />
                </div>

                <div class="pt-3 flex flex-col-reverse sm:flex-row gap-3 justify-end">
                    <a href="{{ route('tahun-ajaran.index') }}" class="btn-base btn-secondary">Batal</a>
                    <button type="submit" class="btn-base btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
