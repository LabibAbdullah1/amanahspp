@extends('layouts.app')

@section('title', 'Tahun Ajaran')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#2D2D2D]">Tahun Ajaran</h1>
        <p class="mt-1 text-sm text-[#525252]">Kelola periode tahun ajaran dan tentukan tahun ajaran yang sedang aktif.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-4 surface-card p-5 h-fit">
            <h2 class="text-base font-bold text-[#2D2D2D] mb-4">Tambah Tahun Ajaran</h2>
            <form method="POST" action="{{ route('tahun-ajaran.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="nama_tahun" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">Nama Tahun Ajaran</label>
                    <input id="nama_tahun" name="nama_tahun" type="text" required value="{{ old('nama_tahun') }}" placeholder="Contoh: 2027/2028" class="field-input">
                </div>
                <x-ui.datepicker name="tanggal_mulai" label="Tanggal Mulai" :required="true" />
                <x-ui.datepicker name="tanggal_selesai" label="Tanggal Selesai" :required="true" />
                <div class="pt-1">
                    <x-ui.checkbox name="is_aktif" label="Jadikan tahun ajaran aktif" />
                </div>
                <button type="submit" class="btn-base btn-primary w-full">Simpan Tahun Ajaran</button>
            </form>
        </section>

        <section class="lg:col-span-8 surface-card p-5">
            <h2 class="text-base font-bold text-[#2D2D2D] mb-4">Daftar Tahun Ajaran</h2>
            @if($tahunAjaran->isEmpty())
                <x-ui.empty-state title="Belum ada tahun ajaran" description="Tambahkan tahun ajaran pertama melalui formulir di samping." />
            @else
                <table class="w-full text-sm responsive-table">
                    <thead>
                        <tr class="border-b border-[#C7DEC9] text-left text-xs font-semibold text-[#064E3B] bg-[#E6F2EA]">
                            <th class="py-2.5 px-3 rounded-tl-lg">Tahun Ajaran</th>
                            <th class="py-2.5 px-3">Periode</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3 text-right rounded-tr-lg">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E1EFE4]">
                        @foreach($tahunAjaran as $ta)
                            <tr>
                                <td data-label="Tahun Ajaran" class="py-3 font-semibold">{{ $ta->nama_tahun }}</td>
                                <td data-label="Periode" class="py-3 font-mono-num text-xs text-[#525252]">
                                    {{ $ta->tanggal_mulai->format('d/m/Y') }} - {{ $ta->tanggal_selesai->format('d/m/Y') }}
                                </td>
                                <td data-label="Status" class="py-3">
                                    @if($ta->is_aktif)
                                        <span class="inline-flex rounded-md bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">Aktif</span>
                                    @else
                                        <span class="inline-flex rounded-md bg-[#F1EFEA] px-2.5 py-1 text-xs font-semibold text-[#525252]">Nonaktif</span>
                                    @endif
                                </td>
                                <td data-label="Aksi" class="py-3 text-right">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('tahun-ajaran.edit', $ta) }}" class="min-h-[44px] px-3 inline-flex items-center rounded-lg bg-[#E6F2EA] text-[#064E3B] text-xs font-semibold hover:bg-[#D1FAE5]">
                                            Ubah
                                        </a>
                                        @if(!$ta->is_aktif)
                                            <form method="POST" action="{{ route('tahun-ajaran.activate', $ta) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="min-h-[44px] px-3 rounded-lg bg-green-50 text-[#15803D] text-xs font-semibold hover:bg-green-100">
                                                    Aktifkan
                                                </button>
                                            </form>
                                        @endif
                                        <form
                                            method="POST"
                                            action="{{ route('tahun-ajaran.destroy', $ta) }}"
                                            data-confirm-title="Hapus Tahun Ajaran"
                                            data-confirm-message="Tahun ajaran yang belum memiliki riwayat kelas akan dihapus permanen."
                                            data-confirm-summary="Tahun Ajaran: {{ $ta->nama_tahun }}"
                                            data-confirm-variant="danger"
                                            data-confirm-label="Ya, Hapus"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="min-h-[44px] px-3 rounded-lg bg-red-50 text-[#DC2626] text-xs font-semibold hover:bg-red-100">
                                                Hapus
                                            </button>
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
