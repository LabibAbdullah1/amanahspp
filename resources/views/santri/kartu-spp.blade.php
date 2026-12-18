@extends('layouts.app')

@section('title', 'Kartu SPP ' . $santri->nama_lengkap)

@php use App\Support\FormatHelper; @endphp

@section('content')
    <div class="no-print flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="flex items-center gap-3">
            <a href="{{ url()->previous() }}" class="text-sm font-semibold text-[#047857] hover:underline">&larr; Kembali</a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('santri.kartu-spp', $santri) }}" class="flex items-center gap-2">
                <label for="tahun_kartu" class="text-sm font-medium text-[#0F291E]">Tahun:</label>
                <input id="tahun_kartu" name="tahun" type="number" min="2020" max="2100" value="{{ $tahun }}" class="field-input w-24 font-mono-num">
                <button type="submit" class="btn-base btn-secondary">Tampilkan</button>
            </form>
            <button type="button" onclick="window.print()" class="btn-base btn-primary">Cetak Kartu SPP</button>
        </div>
    </div>

    <article class="surface-card p-6 print-only-area">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 pb-4 border-b border-[#C7DEC9]">
            <div>
                <p class="text-xs font-semibold text-[#047857]">{{ config('app.institution') }}</p>
                <h1 class="text-xl font-bold text-[#0F291E]">Kartu Pembayaran SPP Tahun {{ $tahun }}</h1>
            </div>
            <div class="sm:text-right text-sm">
                <p class="font-bold text-[#0F291E]">{{ $santri->nama_lengkap }}</p>
                <p class="font-mono-num text-xs text-[#335244]">
                    NIS {{ $santri->nis }} · {{ $riwayatTerbaru?->kelas?->nama_kelas ?? '-' }}
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mt-5">
            @foreach(FormatHelper::daftarBulan() as $num => $namaBulan)
                @php
                    $bill = $tagihan->get($num);
                    $trx = $bill?->detailPembayaran?->transaksi;
                @endphp
                <div class="rounded-xl border p-4 {{ $bill?->status === 'lunas' ? 'border-[#047857]/40 bg-[#F4FAF6]' : ($bill ? 'border-red-200 bg-red-50/40' : 'border-[#C7DEC9] bg-white') }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-sm text-[#0F291E]">{{ $namaBulan }} {{ $tahun }}</span>
                        @if($bill?->status === 'lunas')
                            <span class="inline-flex rounded-md bg-[#D1FAE5] px-2 py-0.5 text-xs font-semibold text-[#064E3B]">Lunas</span>
                        @elseif($bill)
                            <span class="inline-flex rounded-md bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">Belum Bayar</span>
                        @else
                            <span class="inline-flex rounded-md bg-[#E1EFE4] px-2 py-0.5 text-xs font-semibold text-[#527062]">Belum Ditagih</span>
                        @endif
                    </div>

                    @if($bill)
                        <p class="mt-2 font-mono-num text-base font-bold text-[#0F291E]">
                            {{ FormatHelper::rupiah($bill->nominal_tagihan) }}
                        </p>
                        @if($trx)
                            <a href="{{ route('transaksi.show', $trx) }}" class="no-print mt-1 inline-block font-mono-num text-xs font-semibold text-[#047857] hover:underline">
                                {{ $trx->no_kuitansi }} ({{ $trx->tanggal_bayar->format('d/m/Y') }})
                            </a>
                        @elseif(in_array(auth()->user()->peran, ['admin', 'penerima', 'bendahara'], true))
                            <a href="{{ route('pembayaran.index', ['santri_id' => $santri->id_santri]) }}" class="no-print mt-1 inline-block text-xs font-semibold text-[#047857] hover:underline">
                                Catat Pembayaran &rarr;
                            </a>
                        @endif
                    @else
                        <p class="mt-2 text-xs text-[#527062]">Tagihan belum dibuat untuk bulan ini.</p>
                    @endif
                </div>
            @endforeach
        </div>
    </article>
@endsection
