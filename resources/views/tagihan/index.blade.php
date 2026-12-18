@extends('layouts.app')

@section('title', 'Daftar Tagihan SPP')

@php
    use App\Support\FormatHelper;
    $isAdmin = auth()->user()->peran === 'admin';
    $bulanOptions = ['0' => 'Semua Bulan'] + FormatHelper::daftarBulan();
@endphp

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#2D2D2D]">Daftar Tagihan SPP</h1>
        <p class="mt-1 text-sm text-[#525252]">Pantau status tagihan bulanan santri dan buat tagihan baru setiap awal bulan.</p>
    </div>

    @if($isAdmin)
        <section class="surface-card p-5 mb-6">
            <h2 class="text-base font-bold text-[#2D2D2D]">Buat Tagihan Bulanan Massal</h2>
            <p class="text-xs text-[#525252] mt-0.5 mb-4">
                Membuat tagihan untuk seluruh santri aktif pada tahun ajaran terpilih. Santri yang sudah memiliki tagihan pada bulan tersebut tidak akan digandakan.
            </p>

            <form
                method="POST"
                action="{{ route('tagihan.generate') }}"
                data-confirm-title="Buat Tagihan Bulanan?"
                data-confirm-message="Sistem akan membuat tagihan SPP untuk semua santri aktif yang belum memiliki tagihan pada bulan dan tahun terpilih."
                data-confirm-variant="primary"
                data-confirm-label="Buat Tagihan"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end"
            >
                @csrf
                <x-ui.dropdown
                    name="id_tahun_ajaran"
                    label="Tahun Ajaran"
                    :options="$tahunAjaranList->pluck('nama_tahun', 'id_tahun_ajaran')->toArray()"
                    :selected="$tahunAjaranList->firstWhere('is_aktif', 1)?->id_tahun_ajaran"
                    :required="true"
                />

                <x-ui.dropdown
                    name="bulan"
                    label="Bulan"
                    :options="FormatHelper::daftarBulan()"
                    :selected="(int) now()->month"
                    :required="true"
                />

                <div>
                    <label for="gen_tahun" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">Tahun</label>
                    <input id="gen_tahun" name="tahun" type="number" min="2020" max="2100" required value="{{ now()->year }}" class="field-input font-mono-num">
                </div>

                <div>
                    <label for="hari_jatuh_tempo" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">Tanggal Jatuh Tempo</label>
                    <input id="hari_jatuh_tempo" name="hari_jatuh_tempo" type="number" min="1" max="28" required value="10" class="field-input font-mono-num">
                </div>

                <button type="submit" class="btn-base btn-primary w-full">Buat Tagihan Bulan Ini</button>
            </form>
        </section>
    @endif

    <div class="surface-card p-5 mb-5">
        <form method="GET" action="{{ route('tagihan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-4">
                <label for="q" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">Cari NIS atau Nama Santri</label>
                <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Ketik NIS atau nama..." class="field-input">
            </div>
            <div class="lg:col-span-2">
                <x-ui.dropdown
                    name="id_kelas"
                    label="Kelas"
                    :options="['0' => 'Semua Kelas'] + $kelasList->pluck('nama_kelas', 'id_kelas')->toArray()"
                    :selected="$idKelas"
                />
            </div>
            <div class="lg:col-span-2">
                <x-ui.dropdown
                    name="bulan"
                    label="Bulan"
                    :options="$bulanOptions"
                    :selected="$bulan"
                />
            </div>
            <div class="lg:col-span-2">
                <x-ui.dropdown
                    name="status"
                    label="Status"
                    :options="['' => 'Semua Status', 'belum_bayar' => 'Belum Bayar', 'lunas' => 'Lunas']"
                    :selected="$status"
                />
            </div>
            <div class="lg:col-span-2">
                <button type="submit" class="btn-base btn-secondary w-full">Terapkan Filter</button>
            </div>
        </form>
    </div>

    <section class="surface-card p-5">
        @if($tagihanList->isEmpty())
            <x-ui.empty-state
                title="Tidak ada tagihan ditemukan"
                description="Belum ada tagihan pada filter yang dipilih."
            />
        @else
            <table class="w-full text-sm responsive-table">
                <thead>
                    <tr class="border-b border-[#C7DEC9] text-left text-xs font-semibold text-[#064E3B] bg-[#E6F2EA]">
                        <th class="py-2.5 px-3 rounded-tl-lg">Santri</th>
                        <th class="py-2.5 px-3">Kelas</th>
                        <th class="py-2.5 px-3">Periode</th>
                        <th class="py-2.5 px-3">Nominal</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3 text-right rounded-tr-lg">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E1EFE4]">
                    @foreach($tagihanList as $tagihan)
                        @php $santri = $tagihan->riwayat?->santri; @endphp
                        <tr>
                            <td data-label="Santri" class="py-3">
                                <span class="font-semibold block">{{ $santri?->nama_lengkap }}</span>
                                <span class="font-mono-num text-xs text-[#525252]">NIS {{ $santri?->nis }}</span>
                            </td>
                            <td data-label="Kelas" class="py-3">{{ $tagihan->riwayat?->kelas?->nama_kelas }}</td>
                            <td data-label="Periode" class="py-3">
                                <span class="font-medium block">{{ FormatHelper::namaBulan($tagihan->bulan) }} {{ $tagihan->tahun }}</span>
                                <span class="font-mono-num text-xs text-[#525252]">Jatuh tempo {{ $tagihan->tanggal_jatuh_tempo->format('d/m/Y') }}</span>
                            </td>
                            <td data-label="Nominal" class="py-3 font-mono-num font-semibold">{{ FormatHelper::rupiah($tagihan->nominal_tagihan) }}</td>
                            <td data-label="Status" class="py-3">
                                @if($tagihan->status === 'lunas')
                                    <span class="inline-flex rounded-md bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">Lunas</span>
                                @else
                                    <span class="inline-flex rounded-md bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-800">Belum Bayar</span>
                                @endif
                            </td>
                            <td data-label="Aksi" class="py-3 text-right">
                                @if($tagihan->status === 'belum_bayar' && in_array(auth()->user()->peran, ['admin', 'penerima', 'bendahara'], true))
                                    <a
                                        href="{{ route('pembayaran.index', ['santri_id' => $santri?->id_santri]) }}"
                                        class="inline-flex items-center min-h-[44px] px-3 rounded-lg bg-green-50 text-[#15803D] text-xs font-semibold hover:bg-green-100"
                                    >
                                        Proses Bayar
                                    </a>
                                @else
                                    <span class="text-xs text-[#6E6E6E]">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-4">
                {{ $tagihanList->links() }}
            </div>
        @endif
    </section>
@endsection
