@extends('layouts.app')

@section('title', 'Rekap Bulanan SPP')

@php use App\Support\FormatHelper; @endphp

@section('content')
    <div class="no-print flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-[#2D2D2D]">Laporan Rekap Bulanan SPP</h1>
            <p class="mt-1 text-sm text-[#525252]">Ringkasan target tagihan, pemasukan, dan tunggakan per kelas.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('laporan.export', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn-base btn-secondary">
                Ekspor CSV
            </a>
            <button type="button" onclick="window.print()" class="btn-base btn-primary">
                Cetak Laporan
            </button>
        </div>
    </div>

    <div class="no-print surface-card p-5 mb-6">
        <form method="GET" action="{{ route('laporan.rekap') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <x-ui.dropdown
                    name="bulan"
                    label="Bulan"
                    :options="FormatHelper::daftarBulan()"
                    :selected="$bulan"
                />
            </div>
            <div class="sm:col-span-4">
                <label for="tahun" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">Tahun</label>
                <input id="tahun" name="tahun" type="number" min="2020" max="2100" value="{{ $tahun }}" class="field-input font-mono-num">
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="btn-base btn-secondary w-full">Tampilkan</button>
            </div>
        </form>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="surface-card p-5">
            <p class="text-xs font-medium text-[#525252]">Target Tagihan ({{ FormatHelper::namaBulan($bulan) }} {{ $tahun }})</p>
            <p class="mt-1 font-mono-num text-xl font-bold text-[#2D2D2D]">{{ FormatHelper::rupiah($ringkasan['total_target']) }}</p>
        </div>
        <div class="surface-card p-5">
            <p class="text-xs font-medium text-[#525252]">Uang Masuk</p>
            <p class="mt-1 font-mono-num text-xl font-bold text-[#15803D]">{{ FormatHelper::rupiah($ringkasan['total_masuk']) }}</p>
        </div>
        <div class="surface-card p-5">
            <p class="text-xs font-medium text-[#525252]">Belum Terbayar</p>
            <p class="mt-1 font-mono-num text-xl font-bold text-[#DC2626]">{{ FormatHelper::rupiah($ringkasan['total_tunggakan']) }}</p>
        </div>
    </div>

    <section class="surface-card p-5 mb-6">
        <h2 class="text-base font-bold text-[#0F291E] mb-4">Rekap Per Kelas ({{ FormatHelper::namaBulan($bulan) }} {{ $tahun }})</h2>
        @if(count($rekapKelas) === 0)
            <x-ui.empty-state title="Belum ada data tagihan pada periode ini" description="Tagihan bulan tersebut belum dibuat oleh administrator." />
        @else
            <table class="w-full text-sm responsive-table">
                <thead>
                    <tr class="border-b border-[#C7DEC9] text-left text-xs font-semibold text-[#064E3B] bg-[#E6F2EA]">
                        <th class="py-2.5 px-3 rounded-tl-lg">Kelas</th>
                        <th class="py-2.5 px-3">Ditagih</th>
                        <th class="py-2.5 px-3">Lunas</th>
                        <th class="py-2.5 px-3">Belum Bayar</th>
                        <th class="py-2.5 px-3">Target</th>
                        <th class="py-2.5 px-3">Uang Masuk</th>
                        <th class="py-2.5 px-3 text-right rounded-tr-lg">Tunggakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E1EFE4]">
                    @foreach($rekapKelas as $row)
                        <tr>
                            <td data-label="Kelas" class="py-3 font-semibold">{{ $row->nama_kelas }}</td>
                            <td data-label="Ditagih" class="py-3 font-mono-num">{{ $row->total_santri_ditagih }}</td>
                            <td data-label="Lunas" class="py-3 font-mono-num text-[#15803D] font-semibold">{{ $row->jumlah_lunas }}</td>
                            <td data-label="Belum Bayar" class="py-3 font-mono-num text-[#DC2626] font-semibold">{{ $row->jumlah_belum_bayar }}</td>
                            <td data-label="Target" class="py-3 font-mono-num">{{ FormatHelper::rupiah($row->total_target_rupiah) }}</td>
                            <td data-label="Uang Masuk" class="py-3 font-mono-num font-semibold text-[#15803D]">{{ FormatHelper::rupiah($row->total_uang_masuk) }}</td>
                            <td data-label="Tunggakan" class="py-3 text-right font-mono-num font-semibold text-[#DC2626]">{{ FormatHelper::rupiah($row->total_tunggakan) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="surface-card p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <h2 class="text-base font-bold text-[#0F291E]">Daftar Santri Menunggak (Semua Periode)</h2>
            @if(count($santriMenunggak) > 0)
                <a href="{{ route('laporan.tunggakan.export') }}" class="no-print btn-base btn-secondary text-xs">
                    Ekspor CSV Tunggakan
                </a>
            @endif
        </div>
        @if(count($santriMenunggak) === 0)
            <x-ui.empty-state title="Tidak ada santri menunggak" description="Seluruh santri aktif tidak memiliki tunggakan." />
        @else
            <table class="w-full text-sm responsive-table">
                <thead>
                    <tr class="border-b border-[#C7DEC9] text-left text-xs font-semibold text-[#064E3B] bg-[#E6F2EA]">
                        <th class="py-2.5 px-3 rounded-tl-lg">Santri</th>
                        <th class="py-2.5 px-3">Kelas</th>
                        <th class="py-2.5 px-3">Wali & Kontak</th>
                        <th class="py-2.5 px-3">Jml Bulan</th>
                        <th class="py-2.5 px-3 text-right">Total Tunggakan</th>
                        <th class="py-2.5 px-3 text-right no-print rounded-tr-lg">Pengingat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E1EFE4]">
                    @foreach($santriMenunggak as $s)
                        @php
                            $waPhone = FormatHelper::formatWaNumber($s->no_hp_wali);
                            $waReminder = rawurlencode(
                                "Assalamu'alaikum Bapak/Ibu {$s->nama_wali}.\n"
                                . 'Mengingatkan tagihan SPP ' . config('app.institution') . " untuk ananda {$s->nama_lengkap} (NIS {$s->nis}) "
                                . "sebanyak {$s->jumlah_bulan} bulan dengan total " . FormatHelper::rupiah($s->total_tunggakan) . ".\n"
                                . 'Terima kasih atas perhatiannya.'
                            );
                        @endphp
                        <tr>
                            <td data-label="Santri" class="py-3">
                                <span class="font-semibold block">{{ $s->nama_lengkap }}</span>
                                <span class="font-mono-num text-xs text-[#525252]">NIS {{ $s->nis }}</span>
                            </td>
                            <td data-label="Kelas" class="py-3">{{ $s->nama_kelas }}</td>
                            <td data-label="Wali & Kontak" class="py-3">
                                <span class="block">{{ $s->nama_wali }}</span>
                                <span class="font-mono-num text-xs text-[#525252]">{{ $s->no_hp_wali ?: '-' }}</span>
                            </td>
                            <td data-label="Jml Bulan" class="py-3 font-mono-num">{{ $s->jumlah_bulan }} bln</td>
                            <td data-label="Total Tunggakan" class="py-3 text-right font-mono-num font-bold text-[#DC2626]">
                                {{ FormatHelper::rupiah($s->total_tunggakan) }}
                            </td>
                            <td data-label="Pengingat" class="py-3 text-right no-print">
                                @if($waPhone)
                                    <a
                                        href="https://wa.me/{{ $waPhone }}?text={{ $waReminder }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="min-h-[44px] px-3 inline-flex items-center rounded-lg bg-[#D1FAE5] text-[#064E3B] text-xs font-semibold hover:bg-[#A7F3D0]"
                                    >
                                        Kirim WA
                                    </a>
                                @else
                                    <span class="text-xs text-[#527062]">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
