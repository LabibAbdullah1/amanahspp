@extends('layouts.app')

@section('title', 'Kuitansi ' . $transaksi->no_kuitansi)

@php
    use App\Support\FormatHelper;
    use Illuminate\Support\Facades\URL;

    $waNumber = FormatHelper::formatWaNumber($transaksi->santri?->no_hp_wali);
    $bulanListText = $transaksi->detailPembayaran->map(function ($d) {
        return FormatHelper::namaBulan($d->tagihan->bulan) . ' ' . $d->tagihan->tahun;
    })->implode(', ');

    $signedPublicUrl = URL::temporarySignedRoute(
        'kuitansi.publik',
        now()->addDays(30),
        ['transaksi' => $transaksi->id_transaksi]
    );

    $institution = config('app.institution');
    $waText = rawurlencode(
        "Assalamu'alaikum Bapak/Ibu {$transaksi->santri?->nama_wali}.\n"
        . "Berikut bukti pembayaran SPP {$institution} yang telah lunas:\n"
        . "No. Kuitansi: {$transaksi->no_kuitansi}\n"
        . "Santri: {$transaksi->santri?->nama_lengkap} (NIS {$transaksi->santri?->nis})\n"
        . "Bulan: {$bulanListText}\n"
        . "Total: " . FormatHelper::rupiah($transaksi->total_bayar) . "\n"
        . "Tanggal: {$transaksi->tanggal_bayar->format('d/m/Y')}\n\n"
        . "Lihat & cetak kuitansi resmi:\n{$signedPublicUrl}\n\n"
        . "Terima kasih."
    );
@endphp

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="no-print flex flex-wrap items-center justify-between gap-3 mb-5">
            <a href="{{ route('transaksi.index') }}" class="text-sm font-semibold text-[#15803D] hover:underline">
                &larr; Kembali ke Riwayat Kuitansi
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="window.print()" class="btn-base btn-primary">
                    Cetak Kuitansi
                </button>

                <button
                    type="button"
                    onclick="navigator.clipboard?.writeText(@js($signedPublicUrl)).then(() => window.AmanahToast?.show('Tautan kuitansi disalin ke papan klip.', 'success'))"
                    class="btn-base btn-secondary"
                >
                    Salin Tautan Kuitansi
                </button>

                @if($waNumber)
                    <a
                        href="https://wa.me/{{ $waNumber }}?text={{ $waText }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn-base btn-accent"
                    >
                        Kirim ke WhatsApp Wali
                    </a>
                @endif

                @if(auth()->user()->peran === 'bendahara')
                    <form
                        method="POST"
                        action="{{ route('transaksi.destroy', $transaksi) }}"
                        data-confirm-title="Batalkan Kuitansi Pembayaran?"
                        data-confirm-message="Kuitansi akan dihapus, status tagihan bulan terkait kembali menjadi Belum Bayar, dan pembatalan dicatat di Audit Log."
                        data-confirm-summary="Kuitansi {{ $transaksi->no_kuitansi }} ({{ FormatHelper::rupiah($transaksi->total_bayar) }})"
                        data-confirm-variant="danger"
                        data-confirm-label="Ya, Batalkan Kuitansi"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-base btn-danger">
                            Batalkan Kuitansi
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Area Cetak Kuitansi --}}
        <article class="surface-card p-6 sm:p-8 print-only-area">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 pb-5 border-b border-[#E0E0E0]">
                <div>
                    <p class="text-xs font-semibold text-[#15803D]">{{ config('app.institution') }}</p>
                    <h1 class="text-xl font-bold text-[#2D2D2D] mt-0.5">Kuitansi Pembayaran SPP</h1>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs text-[#525252]">Nomor Kuitansi</p>
                    <p class="font-mono-num text-base font-bold text-[#2D2D2D]">{{ $transaksi->no_kuitansi }}</p>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 py-5 border-b border-[#E0E0E0] text-sm">
                <div>
                    <dt class="text-xs text-[#525252]">Nama Santri</dt>
                    <dd class="font-semibold text-[#2D2D2D]">{{ $transaksi->santri?->nama_lengkap }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#525252]">NIS / Wali</dt>
                    <dd class="font-mono-num text-[#2D2D2D]">{{ $transaksi->santri?->nis }} · {{ $transaksi->santri?->nama_wali }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#525252]">Tanggal Pembayaran</dt>
                    <dd class="font-mono-num text-[#2D2D2D]">{{ $transaksi->tanggal_bayar->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#525252]">Metode & Petugas</dt>
                    <dd class="text-[#2D2D2D]">{{ strtoupper($transaksi->metode_bayar) }} · {{ $transaksi->pengguna?->nama_lengkap }}</dd>
                </div>
            </dl>

            <div class="py-5">
                <h2 class="text-xs font-semibold text-[#525252] mb-3">Rincian Bulan yang Dilunasi</h2>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-[#E0E0E0] text-left text-xs font-semibold text-[#525252]">
                            <th class="pb-2">Periode Tagihan</th>
                            <th class="pb-2">Kelas</th>
                            <th class="pb-2 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F1EFEA]">
                        @foreach($transaksi->detailPembayaran as $detail)
                            <tr>
                                <td class="py-2.5 font-medium">
                                    {{ FormatHelper::namaBulan($detail->tagihan->bulan) }} {{ $detail->tagihan->tahun }}
                                </td>
                                <td class="py-2.5 text-[#525252]">
                                    {{ $detail->tagihan->riwayat?->kelas?->nama_kelas ?? '-' }}
                                </td>
                                <td class="py-2.5 text-right font-mono-num font-semibold">
                                    {{ FormatHelper::rupiah($detail->nominal_dibayar) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-[#2D2D2D]">
                            <td colspan="2" class="pt-3 font-bold text-[#2D2D2D]">Total Dibayar</td>
                            <td class="pt-3 text-right font-mono-num text-lg font-bold text-[#15803D]">
                                {{ FormatHelper::rupiah($transaksi->total_bayar) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>

                @if($transaksi->keterangan)
                    <p class="mt-4 text-xs text-[#525252]">Catatan: {{ $transaksi->keterangan }}</p>
                @endif
            </div>

            <div class="pt-4 border-t border-[#E0E0E0] flex items-center justify-between text-xs text-[#525252]">
                <span>Status: <strong class="text-[#15803D]">LUNAS</strong></span>
                <span>Dicetak melalui AmanahSPP</span>
            </div>
        </article>
    </div>
@endsection
