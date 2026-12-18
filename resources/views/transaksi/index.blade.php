@extends('layouts.app')

@section('title', 'Riwayat Kuitansi')

@php use App\Support\FormatHelper; @endphp

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#2D2D2D]">Riwayat Transaksi Kuitansi</h1>
        <p class="mt-1 text-sm text-[#525252]">Lihat seluruh kuitansi pembayaran SPP yang telah diterbitkan.</p>
    </div>

    <div class="surface-card p-5 mb-5">
        <form method="GET" action="{{ route('transaksi.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-6">
                <label for="q" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">No. Kuitansi, NIS, atau Nama Santri</label>
                <input id="q" name="q" type="search" value="{{ $q }}" placeholder="Contoh: KWT-202612 atau nama santri" class="field-input">
            </div>
            <div class="sm:col-span-4">
                <x-ui.datepicker
                    name="tanggal"
                    label="Tanggal Bayar"
                    :value="$tanggal"
                    placeholder="Semua tanggal"
                    :allowClear="true"
                />
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="btn-base btn-secondary w-full">Filter</button>
            </div>
        </form>
    </div>

    <section class="surface-card p-5">
        @if($transaksiList->isEmpty())
            <x-ui.empty-state title="Belum ada transaksi kuitansi" description="Kuitansi akan muncul setelah petugas mencatat pembayaran SPP." />
        @else
            <table class="w-full text-sm responsive-table">
                <thead>
                    <tr class="border-b border-[#C7DEC9] text-left text-xs font-semibold text-[#064E3B] bg-[#E6F2EA]">
                        <th class="py-2.5 px-3 rounded-tl-lg">No. Kuitansi</th>
                        <th class="py-2.5 px-3">Santri</th>
                        <th class="py-2.5 px-3">Tanggal & Metode</th>
                        <th class="py-2.5 px-3">Petugas</th>
                        <th class="py-2.5 px-3">Total Bayar</th>
                        <th class="py-2.5 px-3 text-right rounded-tr-lg">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E1EFE4]">
                    @foreach($transaksiList as $trx)
                        <tr>
                            <td data-label="No. Kuitansi" class="py-3 font-mono-num font-semibold text-[#15803D]">
                                {{ $trx->no_kuitansi }}
                            </td>
                            <td data-label="Santri" class="py-3">
                                <span class="font-semibold block">{{ $trx->santri?->nama_lengkap }}</span>
                                <span class="font-mono-num text-xs text-[#525252]">NIS {{ $trx->santri?->nis }}</span>
                            </td>
                            <td data-label="Tanggal & Metode" class="py-3">
                                <span class="font-mono-num block">{{ $trx->tanggal_bayar->format('d/m/Y') }}</span>
                                <span class="text-xs text-[#525252]">{{ strtoupper($trx->metode_bayar) }} ({{ $trx->detailPembayaran->count() }} bulan)</span>
                            </td>
                            <td data-label="Petugas" class="py-3 text-[#525252]">{{ $trx->pengguna?->nama_lengkap }}</td>
                            <td data-label="Total Bayar" class="py-3 font-mono-num font-bold text-[#15803D]">
                                {{ FormatHelper::rupiah($trx->total_bayar) }}
                            </td>
                            <td data-label="Aksi" class="py-3 text-right">
                                <a href="{{ route('transaksi.show', $trx) }}" class="min-h-[44px] px-3 inline-flex items-center rounded-lg bg-[#F1EFEA] text-[#2D2D2D] text-xs font-semibold hover:bg-[#E0E0E0]">
                                    Lihat Kuitansi
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-4">{{ $transaksiList->links() }}</div>
        @endif
    </section>
@endsection
