@extends('layouts.app')

@section('title', 'Pembayaran SPP')

@php
    use App\Support\FormatHelper;
    $metodeOptions = ['tunai' => 'Tunai', 'transfer' => 'Transfer Bank', 'qris' => 'QRIS'];
@endphp

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-[#2D2D2D]">Transaksi Pembayaran SPP</h1>
        <p class="mt-1 text-sm text-[#525252]">Cari santri, lihat daftar tunggakan, lalu pilih bayar 1 bulan atau rapel beberapa bulan sekaligus.</p>
    </div>

    {{-- Pencarian Cepat Santri --}}
    <section class="surface-card p-5 mb-6">
        <form method="GET" action="{{ route('pembayaran.index') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
            <div class="flex-1">
                <label for="q" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">Cari Santri (NIS atau Nama)</label>
                <input
                    id="q"
                    name="q"
                    type="search"
                    value="{{ $q }}"
                    placeholder="Contoh: 2026001 atau Ahmad"
                    autofocus
                    class="field-input"
                >
            </div>
            <button type="submit" class="btn-base btn-primary sm:w-40">Cari Santri</button>
        </form>

        @if($q !== '' && !$santriTerpilih && $hasilCari->isNotEmpty())
            <div class="mt-4 pt-4 border-t border-[#E0E0E0]">
                <p class="text-xs font-semibold text-[#525252] mb-2">Hasil pencarian ({{ $hasilCari->count() }} santri ditemukan):</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($hasilCari as $s)
                        <a
                            href="{{ route('pembayaran.index', ['q' => $q, 'santri_id' => $s->id_santri]) }}"
                            class="flex items-center justify-between p-3 rounded-xl border border-[#D5E2D8] hover:border-[#15803D] hover:bg-green-50/40 transition-colors"
                        >
                            <div>
                                <p class="text-sm font-bold text-[#1F2922]">{{ $s->nama_lengkap }}</p>
                                <p class="font-mono-num text-xs text-[#46544A]">NIS {{ $s->nis }} · Wali: {{ $s->nama_wali }}</p>
                            </div>
                            <span class="text-xs font-semibold text-[#15803D]">Pilih</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @elseif($q !== '' && $hasilCari->isEmpty() && !$santriTerpilih)
            <div class="mt-4">
                <x-ui.empty-state title="Santri tidak ditemukan" description="Periksa kembali NIS atau ejaan nama santri yang Anda cari." />
            </div>
        @endif
    </section>

    @if($santriTerpilih)
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Info Santri & Pembayaran Rapel --}}
            <div class="lg:col-span-5 space-y-5">
                <section class="surface-card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-mono-num text-xs font-semibold text-[#15803D]">NIS {{ $santriTerpilih->nis }}</p>
                            <h2 class="text-lg font-bold text-[#2D2D2D] mt-0.5">{{ $santriTerpilih->nama_lengkap }}</h2>
                            <p class="text-sm text-[#525252]">Wali: {{ $santriTerpilih->nama_wali }}</p>
                        </div>
                        <div class="flex flex-col items-end gap-1.5">
                            <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $santriTerpilih->status === 'aktif' ? 'bg-green-100 text-green-800' : 'bg-[#F1EFEA] text-[#525252]' }}">
                                {{ ucfirst($santriTerpilih->status) }}
                            </span>
                            <a href="{{ route('santri.kartu-spp', $santriTerpilih) }}" class="text-xs font-semibold text-[#047857] hover:underline">
                                Lihat Kartu SPP 12 Bulan
                            </a>
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t border-[#E0E0E0] grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <p class="text-xs text-[#525252]">Kelas & Tarif Saat Ini</p>
                            <p class="font-semibold text-[#2D2D2D]">
                                {{ $kelasAktif?->kelas?->nama_kelas ?? '-' }}
                                @if($kelasAktif?->tarif)
                                    ({{ FormatHelper::rupiah($kelasAktif->tarif->nominal_spp) }})
                                @endif
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-[#525252]">Total Tunggakan</p>
                            <p class="font-mono-num text-lg font-bold {{ $totalTunggakan > 0 ? 'text-[#DC2626]' : 'text-[#15803D]' }}">
                                {{ FormatHelper::rupiah($totalTunggakan) }}
                            </p>
                        </div>
                    </div>
                </section>

                @if($tagihanBelumBayar->isNotEmpty())
                    <section class="surface-card p-5 border-2 border-[#15803D]/25">
                        <h3 class="text-base font-bold text-[#2D2D2D]">Bayar Rapel (Bulan Terlama Dahulu)</h3>
                        <p class="text-xs text-[#525252] mt-1 mb-4">
                            Sistem otomatis melunasi tagihan mulai dari bulan paling lama dalam satu nomor kuitansi.
                        </p>

                        <form
                            id="form-rapel"
                            method="POST"
                            action="{{ route('pembayaran.rapel') }}"
                            data-confirm-title="Konfirmasi Pembayaran Rapel"
                            data-confirm-message="Pastikan uang sudah diterima sebelum mencatat pelunasan rapel SPP."
                            data-confirm-summary="Santri: {{ $santriTerpilih->nama_lengkap }}"
                            data-confirm-variant="accent"
                            data-confirm-label="Ya, Catat Pembayaran"
                            class="space-y-4"
                        >
                            @csrf
                            <input type="hidden" name="id_santri" value="{{ $santriTerpilih->id_santri }}">

                            <div>
                                <label for="rapel_jumlah_bulan" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">
                                    Jumlah Bulan yang Dibayar (Maks {{ $tagihanBelumBayar->count() }})
                                </label>
                                <input
                                    id="rapel_jumlah_bulan"
                                    name="jumlah_bulan"
                                    type="number"
                                    min="1"
                                    max="{{ $tagihanBelumBayar->count() }}"
                                    value="{{ min(2, $tagihanBelumBayar->count()) }}"
                                    required
                                    class="field-input font-mono-num"
                                >
                                <p id="rapel-preview" class="mt-2 text-xs font-medium text-[#15803D]"></p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <x-ui.datepicker
                                    name="tanggal_bayar"
                                    id="rapel_tanggal"
                                    label="Tanggal Bayar"
                                    :value="now()->toDateString()"
                                    :required="true"
                                />
                                <x-ui.dropdown
                                    name="metode_bayar"
                                    id="rapel-metode"
                                    label="Metode Bayar"
                                    :options="$metodeOptions"
                                    selected="tunai"
                                    :required="true"
                                />
                            </div>

                            <div>
                                <label for="rapel_ket" class="block text-sm font-medium text-[#2D2D2D] mb-1.5">Catatan (Opsional)</label>
                                <input id="rapel_ket" name="keterangan" type="text" placeholder="Contoh: Titip wali kelas" class="field-input">
                            </div>

                            <button type="submit" class="btn-base btn-accent w-full">
                                Catat Pembayaran Rapel
                            </button>
                        </form>
                    </section>

                    <section class="surface-card p-5">
                        <h3 class="text-base font-bold text-[#0F291E]">Ubah Tarif Tunggakan (Belum Bayar)</h3>
                        <p class="text-xs text-[#335244] mt-1 mb-4">
                            Gunakan jika ada perubahan tarif saat santri menunggak. Hanya tagihan berstatus Belum Bayar yang diubah dan tercatat di Audit Log; histori Lunas tidak berubah.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('pembayaran.sesuaikan-tarif') }}"
                            data-confirm-title="Sesuaikan Tarif Tunggakan?"
                            data-confirm-message="Nominal seluruh tagihan yang masih Belum Bayar milik santri ini akan diperbarui ke tarif baru dan dicatat di Audit Log."
                            data-confirm-summary="Santri: {{ $santriTerpilih->nama_lengkap }} ({{ $tagihanBelumBayar->count() }} bulan belum bayar)"
                            data-confirm-variant="primary"
                            data-confirm-label="Ya, Sesuaikan Tarif"
                            class="space-y-3.5"
                        >
                            @csrf
                            <input type="hidden" name="id_santri" value="{{ $santriTerpilih->id_santri }}">

                            <x-ui.dropdown
                                name="id_tarif"
                                id="sesuaikan-tarif-dropdown"
                                label="Kategori Tarif Baru"
                                :options="$tarifList->mapWithKeys(fn ($t) => [$t->id_tarif => $t->nama_tarif . ' (' . FormatHelper::rupiah($t->nominal_spp) . ')'])->toArray()"
                                :selected="$kelasAktif?->id_tarif"
                                :required="true"
                            />

                            <div>
                                <label for="alasan_tarif" class="block text-sm font-medium text-[#0F291E] mb-1.5">Alasan Perubahan</label>
                                <input
                                    id="alasan_tarif"
                                    name="alasan"
                                    type="text"
                                    required
                                    placeholder="Contoh: Keringanan SPP / pindah kategori Subsidi"
                                    class="field-input"
                                >
                            </div>

                            <div class="pt-0.5">
                                <x-ui.checkbox
                                    name="simpan_ke_riwayat"
                                    label="Jadikan tarif tetap santri di tahun ajaran aktif"
                                    :checked="true"
                                />
                            </div>

                            <button type="submit" class="btn-base btn-secondary w-full">
                                Perbarui Tarif Tunggakan
                            </button>
                        </form>
                    </section>
                @endif
            </div>

            {{-- Daftar Tagihan Belum Bayar (Bayar Tunggal per Bulan) --}}
            <section class="lg:col-span-7 surface-card p-5">
                <h3 class="text-base font-bold text-[#2D2D2D] mb-1">Tagihan Belum Bayar ({{ $tagihanBelumBayar->count() }} Bulan)</h3>
                <p class="text-xs text-[#525252] mb-4">Pilih salah satu bulan untuk melunasi 1 bulan tertentu secara langsung.</p>

                @if($tagihanBelumBayar->isEmpty())
                    <x-ui.empty-state
                        title="Tidak ada tunggakan"
                        description="Seluruh tagihan SPP milik {{ $santriTerpilih->nama_lengkap }} sudah lunas."
                    />
                @else
                    <div class="space-y-3">
                        @foreach($tagihanBelumBayar as $t)
                            <div class="rounded-xl border border-[#E0E0E0] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <p class="font-bold text-[#2D2D2D]">
                                        {{ FormatHelper::namaBulan($t->bulan) }} {{ $t->tahun }}
                                    </p>
                                    <p class="text-xs text-[#525252]">
                                        {{ $t->riwayat?->kelas?->nama_kelas }} · Jatuh tempo {{ $t->tanggal_jatuh_tempo->format('d/m/Y') }}
                                    </p>
                                    <p class="mt-1 font-mono-num text-base font-bold text-[#2D2D2D]">
                                        {{ FormatHelper::rupiah($t->nominal_tagihan) }}
                                    </p>
                                </div>

                                <form
                                    method="POST"
                                    action="{{ route('pembayaran.tunggal') }}"
                                    data-confirm-title="Konfirmasi Pembayaran 1 Bulan"
                                    data-confirm-message="Tagihan bulan ini akan ditandai lunas dan kuitansi otomatis dibuat."
                                    data-confirm-summary="{{ $santriTerpilih->nama_lengkap }} ({{ FormatHelper::namaBulan($t->bulan) }} {{ $t->tahun }}: {{ FormatHelper::rupiah($t->nominal_tagihan) }})"
                                    data-confirm-variant="primary"
                                    data-confirm-label="Ya, Lunasi Bulan Ini"
                                    class="flex flex-wrap sm:flex-nowrap items-center gap-2"
                                >
                                    @csrf
                                    <input type="hidden" name="id_tagihan" value="{{ $t->id_tagihan }}">
                                    <input type="hidden" name="tanggal_bayar" value="{{ now()->toDateString() }}">
                                    <div class="w-full sm:w-40">
                                        <x-ui.dropdown
                                            name="metode_bayar"
                                            id="metode-{{ $t->id_tagihan }}"
                                            :options="$metodeOptions"
                                            selected="tunai"
                                        />
                                    </div>
                                    <button type="submit" class="btn-base btn-primary shrink-0">
                                        Bayar Bulan Ini
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        @if($tagihanBelumBayar->isNotEmpty())
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const bills = @json($tagihanBelumBayar->map(fn ($b) => [
                        'label' => FormatHelper::namaBulan($b->bulan) . ' ' . $b->tahun,
                        'nominal' => (float) $b->nominal_tagihan,
                    ])->values());

                    const input = document.getElementById('rapel_jumlah_bulan');
                    const preview = document.getElementById('rapel-preview');
                    const form = document.getElementById('form-rapel');

                    const formatRp = (val) => 'Rp' + Math.round(val).toLocaleString('id-ID');

                    const updatePreview = () => {
                        const count = Math.max(1, Math.min(bills.length, parseInt(input.value || '1', 10)));
                        const slice = bills.slice(0, count);
                        const total = slice.reduce((acc, item) => acc + item.nominal, 0);
                        const labels = slice.map((item) => item.label).join(', ');
                        preview.textContent = `Melunasi ${count} bulan (${labels}), total ${formatRp(total)}`;
                        if (form) {
                            form.dataset.confirmSummary = `{{ $santriTerpilih->nama_lengkap }}: ${count} bulan (${labels}) · Total ${formatRp(total)}`;
                        }
                    };

                    if (input && preview) {
                        input.addEventListener('input', updatePreview);
                        updatePreview();
                    }
                });
            </script>
        @endif
    @endif
@endsection
