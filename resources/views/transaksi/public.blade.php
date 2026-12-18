@php
    use App\Support\FormatHelper;
    $ogTitle = "Kuitansi SPP {$transaksi->no_kuitansi} | {$transaksi->santri?->nama_lengkap}";
    $ogDescription = 'Status: LUNAS | Total: ' . FormatHelper::rupiah($transaksi->total_bayar) . " | Bulan: {$bulanListText} | Tanggal: {$transaksi->tanggal_bayar->format('d/m/Y')}";
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#064E3B">
    <link rel="icon" type="image/svg+xml" href="/icons/logo.svg">
    <title>{{ $ogTitle }} - {{ config('app.name') }}</title>

    {{-- Open Graph & WhatsApp Link Preview Meta Tags --}}
    <meta name="description" content="{{ $ogDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="AmanahSPP MDA">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:url" content="{{ request()->fullUrl() }}">
    <meta property="og:image" content="{{ $ogImageUrl }}">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDescription }}">
    <meta name="twitter:image" content="{{ $ogImageUrl }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-[100dvh] bg-[#EEF5F0] text-[#0F291E] py-8 px-4">
    <main class="max-w-2xl mx-auto">
        <div class="no-print flex items-center justify-between gap-3 mb-4">
            <span class="inline-flex items-center rounded-lg bg-[#D1FAE5] px-3 py-1.5 text-xs font-semibold text-[#064E3B]">
                Kuitansi Resmi Terverifikasi
            </span>
            <button type="button" onclick="window.print()" class="btn-base btn-primary">
                Cetak Kuitansi
            </button>
        </div>

        <article class="surface-card p-6 sm:p-8 print-only-area">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 pb-5 border-b border-[#C7DEC9]">
                <div class="flex items-center gap-3">
                    <x-ui.brand-logo size="md" />
                    <div>
                        <p class="text-xs font-semibold text-[#047857]">{{ config('app.institution') }}</p>
                        <h1 class="text-xl font-bold text-[#0F291E] mt-0.5">Kuitansi Pembayaran SPP</h1>
                    </div>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs text-[#335244]">Nomor Kuitansi</p>
                    <p class="font-mono-num text-base font-bold text-[#0F291E]">{{ $transaksi->no_kuitansi }}</p>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 py-5 border-b border-[#C7DEC9] text-sm">
                <div>
                    <dt class="text-xs text-[#335244]">Nama Santri</dt>
                    <dd class="font-semibold text-[#0F291E]">{{ $transaksi->santri?->nama_lengkap }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#335244]">NIS / Wali</dt>
                    <dd class="font-mono-num text-[#0F291E]">{{ $transaksi->santri?->nis }} · {{ $transaksi->santri?->nama_wali }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#335244]">Tanggal Pembayaran</dt>
                    <dd class="font-mono-num text-[#0F291E]">{{ $transaksi->tanggal_bayar->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#335244]">Metode & Petugas</dt>
                    <dd class="text-[#0F291E]">{{ strtoupper($transaksi->metode_bayar) }} · {{ $transaksi->pengguna?->nama_lengkap }}</dd>
                </div>
            </dl>

            <div class="py-5">
                <h2 class="text-xs font-semibold text-[#335244] mb-3">Rincian Bulan yang Dilunasi</h2>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-[#C7DEC9] text-left text-xs font-semibold text-[#064E3B] bg-[#E6F2EA]">
                            <th class="py-2 px-3">Periode Tagihan</th>
                            <th class="py-2 px-3">Kelas</th>
                            <th class="py-2 px-3 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E1EFE4]">
                        @foreach($transaksi->detailPembayaran as $detail)
                            <tr>
                                <td class="py-2.5 px-3 font-medium">
                                    {{ FormatHelper::namaBulan($detail->tagihan->bulan) }} {{ $detail->tagihan->tahun }}
                                </td>
                                <td class="py-2.5 px-3 text-[#335244]">
                                    {{ $detail->tagihan->riwayat?->kelas?->nama_kelas ?? '-' }}
                                </td>
                                <td class="py-2.5 px-3 text-right font-mono-num font-semibold">
                                    {{ FormatHelper::rupiah($detail->nominal_dibayar) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-[#064E3B]">
                            <td colspan="2" class="pt-3 px-3 font-bold text-[#0F291E]">Total Dibayar</td>
                            <td class="pt-3 px-3 text-right font-mono-num text-lg font-bold text-[#047857]">
                                {{ FormatHelper::rupiah($transaksi->total_bayar) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>

                @if($transaksi->keterangan)
                    <p class="mt-4 text-xs text-[#335244]">Catatan: {{ $transaksi->keterangan }}</p>
                @endif
            </div>

            <div class="pt-4 border-t border-[#C7DEC9] flex items-center justify-between text-xs text-[#335244]">
                <span>Status: <strong class="text-[#047857]">LUNAS</strong></span>
                <span>AmanahSPP · Waktu Indonesia Barat (WIB)</span>
            </div>
        </article>
    </main>
</body>
</html>
