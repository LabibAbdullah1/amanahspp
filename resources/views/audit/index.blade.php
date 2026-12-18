@extends('layouts.app')

@section('title', 'Audit Log')

@php use App\Support\FormatHelper; @endphp

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#0F291E]">Audit Log Aktivitas SPP</h1>
        <p class="mt-1 text-sm text-[#335244]">Catatan otomatis (read-only) dari trigger database atas transaksi pembayaran dan pembatalan kuitansi.</p>
    </div>

    <div class="surface-card p-5 mb-5">
        <form method="GET" action="{{ route('audit.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <x-ui.dropdown
                    name="aksi"
                    label="Jenis Aksi"
                    :options="['' => 'Semua Aksi', 'INSERT' => 'INSERT (Pembayaran Masuk)', 'UPDATE' => 'UPDATE (Perubahan)', 'DELETE' => 'DELETE (Pembatalan Kuitansi)']"
                    :selected="$aksi"
                    :autoSubmit="true"
                />
            </div>
            <div class="sm:col-span-5">
                <label for="tabel" class="block text-sm font-medium text-[#0F291E] mb-1.5">Tabel Terkait</label>
                <input id="tabel" name="tabel" type="text" value="{{ $tabel }}" placeholder="transaksi_pembayaran" class="field-input font-mono-num">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="btn-base btn-secondary w-full">Filter</button>
            </div>
        </form>
    </div>

    <section class="surface-card p-5">
        @if($logs->isEmpty())
            <x-ui.empty-state title="Belum ada catatan log" description="Aktivitas transaksi pembayaran atau pembatalan kuitansi akan tercatat otomatis di sini." />
        @else
            <table class="w-full text-sm responsive-table">
                <thead>
                    <tr class="border-b border-[#C7DEC9] text-left text-xs font-semibold text-[#064E3B] bg-[#E6F2EA]">
                        <th class="py-2.5 px-3 rounded-tl-lg">Waktu</th>
                        <th class="py-2.5 px-3">Aksi</th>
                        <th class="py-2.5 px-3">Keterangan Aktivitas</th>
                        <th class="py-2.5 px-3 text-right rounded-tr-lg">Nominal & Metode</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E1EFE4]">
                    @foreach($logs as $log)
                        @php
                            $payload = $log->aksi === 'DELETE' ? ($log->parsed_lama ?? []) : ($log->parsed_baru ?: ($log->parsed_lama ?? []));
                            $santri = isset($payload['id_santri']) ? $santriMap->get((int) $payload['id_santri']) : null;
                            $petugas = isset($payload['id_pengguna']) ? $penggunaMap->get((int) $payload['id_pengguna']) : null;
                        @endphp
                        <tr>
                            <td data-label="Waktu" class="py-3 px-3 font-mono-num text-xs text-[#335244] whitespace-nowrap">
                                {{ $log->waktu_log?->format('d/m/Y H:i:s') }}
                            </td>
                            <td data-label="Aksi" class="py-3 px-3">
                                <span class="inline-flex rounded-md px-2.5 py-1 font-mono-num text-xs font-semibold {{ $log->aksi === 'DELETE' ? 'bg-red-100 text-red-800' : 'bg-[#D1FAE5] text-[#064E3B]' }}">
                                    {{ $log->aksi === 'DELETE' ? 'BATAL (DELETE)' : ($log->aksi === 'INSERT' ? 'MASUK (INSERT)' : $log->aksi) }}
                                </span>
                                <span class="block mt-1 font-mono-num text-[11px] text-[#527062]">
                                    {{ $log->tabel_terkait }} #{{ $log->id_record }}
                                </span>
                            </td>
                            <td data-label="Keterangan" class="py-3 px-3">
                                @if(!empty($payload))
                                    <p class="font-mono-num text-xs font-semibold text-[#047857]">
                                        {{ $payload['no_kuitansi'] ?? (isset($payload['bulan'], $payload['tahun']) ? FormatHelper::namaBulan((int) $payload['bulan']) . ' ' . $payload['tahun'] : '-') }}
                                    </p>
                                    <p class="text-sm font-semibold text-[#0F291E]">
                                        {{ $santri ? "{$santri->nama_lengkap} (NIS {$santri->nis})" : 'Santri #' . ($payload['id_santri'] ?? '-') }}
                                    </p>
                                    <p class="text-xs text-[#335244]">
                                        Petugas: {{ $petugas?->nama_lengkap ?? ('Pengguna #' . ($payload['id_pengguna'] ?? '-')) }}
                                        @if(!empty($payload['tanggal_bayar']))
                                            · Tgl Bayar {{ \Carbon\Carbon::parse($payload['tanggal_bayar'])->format('d/m/Y') }}
                                        @elseif(!empty($payload['alasan']))
                                            · {{ $payload['alasan'] }}
                                        @endif
                                    </p>
                                @else
                                    <p class="font-mono-num text-xs text-[#335244] break-all">
                                        {{ $log->data_baru ?: ($log->data_lama ?: '-') }}
                                    </p>
                                @endif
                            </td>
                            <td data-label="Nominal & Metode" class="py-3 px-3 text-right">
                                @if(isset($payload['total_bayar']))
                                    <span class="font-mono-num font-bold {{ $log->aksi === 'DELETE' ? 'text-[#DC2626]' : 'text-[#047857]' }} block">
                                        {{ FormatHelper::rupiah($payload['total_bayar']) }}
                                    </span>
                                    <span class="text-xs font-medium text-[#335244]">
                                        {{ strtoupper($payload['metode_bayar'] ?? '-') }}
                                    </span>
                                @elseif(isset($payload['nominal_tagihan']))
                                    <span class="font-mono-num font-bold text-[#0F291E] block">
                                        {{ FormatHelper::rupiah($payload['nominal_tagihan']) }}
                                    </span>
                                    <span class="text-xs font-medium text-[#335244]">
                                        {{ $payload['tarif_baru'] ?? 'Penyesuaian' }}
                                    </span>
                                @else
                                    <span class="text-xs text-[#527062]">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-4">{{ $logs->links() }}</div>
        @endif
    </section>
@endsection
