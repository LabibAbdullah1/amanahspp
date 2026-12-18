@extends('layouts.app')

@section('title', 'Ringkasan')

@php
    use App\Support\FormatHelper;
    $role = auth()->user()->peran;
@endphp

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-[#0F291E]">Ringkasan SPP</h1>
            <p class="mt-1 text-sm text-[#335244]">
                Periode {{ FormatHelper::namaBulan($bulanIni) }} {{ $tahunIni }}
                @if($tahunAktif)
                    (Tahun Ajaran {{ $tahunAktif->nama_tahun }})
                @endif
            </p>
        </div>

        @if(in_array($role, ['admin', 'penerima', 'bendahara'], true))
            <a href="{{ route('pembayaran.index') }}" class="btn-base btn-accent">
                Catat Pembayaran SPP
            </a>
        @endif
    </div>

    {{-- Asymmetric Summary Grid: fokus utama pada pemasukan & tunggakan --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mb-6">
        <div class="lg:col-span-5 surface-card p-5 bg-[#064E3B] text-white border-[#064E3B]">
            <p class="text-sm font-medium text-emerald-100">Pemasukan {{ FormatHelper::namaBulan($bulanIni) }} {{ $tahunIni }}</p>
            <p class="mt-2 font-mono-num text-3xl font-bold tracking-tight">
                {{ FormatHelper::rupiah($pemasukanBulanIni) }}
            </p>
            <p class="mt-2 text-xs text-emerald-100">
                Total pembayaran tercatat pada bulan berjalan.
            </p>
        </div>

        <div class="lg:col-span-4 surface-card p-5 bg-[#F4FAF6]">
            <p class="text-sm font-medium text-[#335244]">Total Tunggakan Aktif</p>
            <p class="mt-2 font-mono-num text-2xl font-bold text-[#DC2626]">
                {{ FormatHelper::rupiah($totalTagihanBelumBayar) }}
            </p>
            <p class="mt-2 text-xs text-[#335244]">
                Dari <span class="font-mono-num font-semibold">{{ $jumlahTagihanBelumBayar }}</span> tagihan bulan berstatus belum bayar.
            </p>
        </div>

        <div class="lg:col-span-3 surface-card p-5 bg-[#E6F2EA]">
            <p class="text-sm font-medium text-[#064E3B]">Santri Aktif</p>
            <p class="mt-2 font-mono-num text-2xl font-bold text-[#0F291E]">
                {{ $totalSantriAktif }}
            </p>
            <p class="mt-2 text-xs text-[#335244]">
                Terdaftar aktif di madrasah.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Prioritas Tunggakan --}}
        <section class="lg:col-span-7 surface-card p-5">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h2 class="text-base font-bold text-[#0F291E]">Prioritas Tunggakan Santri</h2>
                <a href="{{ route('tagihan.index', ['status' => 'belum_bayar']) }}" class="text-sm font-semibold text-[#047857] hover:underline">
                    Lihat semua
                </a>
            </div>

            @if(count($santriMenunggak) === 0)
                <x-ui.empty-state
                    title="Tidak ada tunggakan aktif"
                    description="Seluruh tagihan SPP santri aktif saat ini sudah lunas."
                />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm responsive-table">
                        <thead>
                            <tr class="border-b border-[#C7DEC9] text-left text-xs font-semibold text-[#064E3B] bg-[#E6F2EA]">
                                <th class="py-2.5 px-3 rounded-tl-lg">Santri</th>
                                <th class="py-2.5 px-3">Kelas</th>
                                <th class="py-2.5 px-3">Tunggakan</th>
                                <th class="py-2.5 px-3 text-right rounded-tr-lg">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E1EFE4]">
                            @foreach($santriMenunggak as $row)
                                <tr>
                                    <td data-label="Santri" class="py-3">
                                        <span class="font-semibold text-[#2D2D2D] block">{{ $row->nama_lengkap }}</span>
                                        <span class="font-mono-num text-xs text-[#525252]">NIS {{ $row->nis }}</span>
                                    </td>
                                    <td data-label="Kelas" class="py-3 text-[#525252]">{{ $row->nama_kelas }}</td>
                                    <td data-label="Tunggakan" class="py-3">
                                        <span class="font-mono-num font-semibold text-[#DC2626] block">
                                            {{ FormatHelper::rupiah($row->total_tunggakan) }}
                                        </span>
                                        <span class="text-xs text-[#525252]">{{ $row->jumlah_bulan }} bulan</span>
                                    </td>
                                    <td data-label="Aksi" class="py-3 text-right">
                                        @if(in_array($role, ['admin', 'penerima', 'bendahara'], true))
                                            <a
                                                href="{{ route('pembayaran.index', ['santri_id' => $row->id_santri]) }}"
                                                class="inline-flex items-center min-h-[44px] px-3 rounded-lg bg-green-50 text-[#15803D] font-semibold text-xs hover:bg-green-100"
                                            >
                                                Bayar
                                            </a>
                                        @else
                                            <a
                                                href="{{ route('tagihan.index', ['q' => $row->nis]) }}"
                                                class="inline-flex items-center min-h-[44px] px-3 rounded-lg bg-[#F1EFEA] text-[#2D2D2D] font-semibold text-xs"
                                            >
                                                Rincian
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Transaksi Terbaru --}}
        <section class="lg:col-span-5 surface-card p-5">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h2 class="text-base font-bold text-[#0F291E]">Kuitansi Terbaru</h2>
                <a href="{{ route('transaksi.index') }}" class="text-sm font-semibold text-[#047857] hover:underline">
                    Riwayat
                </a>
            </div>

            @if($transaksiTerbaru->isEmpty())
                <x-ui.empty-state
                    title="Belum ada transaksi"
                    description="Pembayaran SPP yang dicatat petugas akan muncul di daftar ini."
                />
            @else
                <ul class="divide-y divide-[#F1EFEA]">
                    @foreach($transaksiTerbaru as $trx)
                        <li class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('transaksi.show', $trx->id_transaksi) }}" class="font-mono-num text-xs font-semibold text-[#15803D] hover:underline">
                                    {{ $trx->no_kuitansi }}
                                </a>
                                <p class="text-sm font-semibold text-[#2D2D2D] truncate">
                                    {{ $trx->santri?->nama_lengkap ?? '-' }}
                                </p>
                                <p class="text-xs text-[#525252]">
                                    {{ $trx->tanggal_bayar?->format('d/m/Y') }} · {{ strtoupper($trx->metode_bayar) }}
                                </p>
                            </div>
                            <span class="font-mono-num text-sm font-bold text-[#15803D] shrink-0">
                                {{ FormatHelper::rupiah($trx->total_bayar) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
