@extends('layouts.app')

@section('title', $santri->exists ? 'Ubah Data Santri' : 'Tambah Santri')

@section('content')
    <div class="max-w-2xl">
        <div class="mb-6">
            <a href="{{ route('santri.index') }}" class="text-sm font-semibold text-[#15803D] hover:underline">&larr; Kembali ke Data Santri</a>
            <h1 class="mt-2 text-2xl font-bold text-[#2D2D2D]">
                {{ $santri->exists ? 'Ubah Data Santri' : 'Tambah Santri Baru' }}
            </h1>
        </div>

        <div class="surface-card p-6">
            <form method="POST" action="{{ $santri->exists ? route('santri.update', $santri) : route('santri.store') }}" class="space-y-4">
                @csrf
                @if($santri->exists)
                    @method('PUT')
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nis" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">NIS</label>
                        <input id="nis" name="nis" type="text" required value="{{ old('nis', $santri->nis) }}" placeholder="2026009" class="field-input font-mono-num">
                    </div>

                    <div>
                        <x-ui.dropdown
                            name="jenis_kelamin"
                            label="Jenis Kelamin"
                            :options="['L' => 'Laki-laki', 'P' => 'Perempuan']"
                            :selected="old('jenis_kelamin', $santri->jenis_kelamin)"
                            :required="true"
                        />
                    </div>
                </div>

                <div>
                    <label for="nama_lengkap" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">Nama Lengkap Santri</label>
                    <input id="nama_lengkap" name="nama_lengkap" type="text" required value="{{ old('nama_lengkap', $santri->nama_lengkap) }}" placeholder="Nama lengkap sesuai akta" class="field-input">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nama_wali" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">Nama Wali Santri</label>
                        <input id="nama_wali" name="nama_wali" type="text" required value="{{ old('nama_wali', $santri->nama_wali) }}" placeholder="Nama ayah / ibu / wali" class="field-input">
                    </div>

                    <div>
                        <label for="no_hp_wali" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">No. WhatsApp / HP Wali</label>
                        <input id="no_hp_wali" name="no_hp_wali" type="text" value="{{ old('no_hp_wali', $santri->no_hp_wali) }}" placeholder="081234567890" class="field-input font-mono-num">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-ui.dropdown
                            name="status"
                            label="Status"
                            :options="['aktif' => 'Aktif', 'lulus' => 'Lulus', 'keluar' => 'Keluar']"
                            :selected="old('status', $santri->status)"
                            :required="true"
                        />
                    </div>

                    <x-ui.datepicker
                        name="tanggal_masuk"
                        label="Tanggal Masuk"
                        :value="$santri->tanggal_masuk?->toDateString()"
                        :required="true"
                    />
                </div>

                <div class="pt-3 flex flex-col-reverse sm:flex-row gap-3 justify-end">
                    <a href="{{ route('santri.index') }}" class="btn-base btn-secondary">Batal</a>
                    <button type="submit" class="btn-base btn-primary">
                        {{ $santri->exists ? 'Simpan Perubahan' : 'Simpan Santri' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
