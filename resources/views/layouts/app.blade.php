@php
    use App\Support\FormatHelper;
    $user = auth()->user();
    $role = $user?->peran ?? '';

    $navGroups = [
        [
            'group' => 'Utama',
            'items' => [
                ['label' => 'Ringkasan', 'route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'home', 'roles' => ['admin', 'penerima', 'bendahara', 'kepala']],
            ],
        ],
        [
            'group' => 'Transaksi SPP',
            'items' => [
                ['label' => 'Bayar SPP', 'route' => 'pembayaran.index', 'match' => 'pembayaran.*', 'icon' => 'cash', 'roles' => ['penerima', 'bendahara', 'admin']],
                ['label' => 'Daftar Tagihan', 'route' => 'tagihan.index', 'match' => 'tagihan.*', 'icon' => 'document', 'roles' => ['admin', 'penerima', 'bendahara', 'kepala']],
                ['label' => 'Riwayat Kuitansi', 'route' => 'transaksi.index', 'match' => 'transaksi.*', 'icon' => 'receipt', 'roles' => ['penerima', 'bendahara', 'kepala', 'admin']],
            ],
        ],
        [
            'group' => 'Laporan & Audit',
            'items' => [
                ['label' => 'Rekap Bulanan', 'route' => 'laporan.rekap', 'match' => 'laporan.*', 'icon' => 'chart', 'roles' => ['bendahara', 'kepala', 'admin']],
                ['label' => 'Audit Log', 'route' => 'audit.index', 'match' => 'audit.*', 'icon' => 'shield', 'roles' => ['bendahara', 'kepala', 'admin']],
            ],
        ],
        [
            'group' => 'Master Data',
            'items' => [
                ['label' => 'Data Santri', 'route' => 'santri.index', 'match' => 'santri.*', 'icon' => 'users', 'roles' => ['admin']],
                ['label' => 'Kelas & Tarif Santri', 'route' => 'riwayat-kelas.index', 'match' => 'riwayat-kelas.*', 'icon' => 'layers', 'roles' => ['admin']],
                ['label' => 'Master Kelas & Tarif', 'route' => 'master.kelas-tarif', 'match' => 'master.*', 'icon' => 'tag', 'roles' => ['admin']],
                ['label' => 'Tahun Ajaran', 'route' => 'tahun-ajaran.index', 'match' => 'tahun-ajaran.*', 'icon' => 'calendar', 'roles' => ['admin']],
                ['label' => 'Pengguna', 'route' => 'pengguna.index', 'match' => 'pengguna.*', 'icon' => 'user', 'roles' => ['admin']],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="auth-session" content="1">
    <meta name="theme-color" content="#064E3B">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/icons/logo.svg">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', 'Dashboard') - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-[100dvh] bg-[#EEF5F0] text-[#0F291E]">
    <x-ui.toast-container />
    <x-ui.confirm-modal />

    <div class="flex min-h-[100dvh]">
        {{-- Desktop Sidebar: sticky penuh tinggi viewport agar area logout selalu fixed di bawah --}}
        <aside
            id="desktop-sidebar"
            aria-label="Navigasi utama"
            class="no-print hidden lg:sticky lg:top-0 lg:h-[100dvh] lg:flex lg:flex-col w-64 shrink-0 bg-[#064E3B] text-white border-r border-emerald-950/20 transition-all duration-200"
        >
            <div class="shrink-0 flex items-center justify-between gap-2 px-3 h-16 border-b border-white/15">
                <a id="sidebar-brand-block" href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0 pl-1">
                    <x-ui.brand-logo size="sm" />
                    <span data-sidebar-label class="font-bold tracking-tight text-base truncate">{{ config('app.name') }}</span>
                </a>
                <button
                    type="button"
                    id="sidebar-collapse-btn"
                    aria-expanded="true"
                    aria-label="Ciutkan bilah samping"
                    title="Ciutkan bilah samping"
                    class="min-h-[44px] min-w-[44px] shrink-0 inline-flex items-center justify-center rounded-lg text-green-100 hover:bg-white/10 hover:text-white"
                >
                    <svg id="sidebar-collapse-icon" class="w-5 h-5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto sidebar-scroll px-3 py-4 space-y-5">
                @foreach($navGroups as $group)
                    @php
                        $visibleItems = array_filter($group['items'], fn ($item) => in_array($role, $item['roles'], true));
                    @endphp
                    @if(count($visibleItems) > 0)
                        <div>
                            <p data-sidebar-label class="px-3 mb-1.5 text-xs font-semibold text-emerald-200">
                                {{ $group['group'] }}
                            </p>
                            <ul class="space-y-1">
                                @foreach($visibleItems as $item)
                                    @php $active = request()->routeIs($item['match']); @endphp
                                    <li>
                                        <a
                                            href="{{ route($item['route']) }}"
                                            data-sidebar-link
                                            title="{{ $item['label'] }}"
                                            aria-label="{{ $item['label'] }}"
                                            @if($active) aria-current="page" @endif
                                            class="relative flex items-center gap-3 min-h-[44px] px-3 py-2 rounded-lg text-sm transition-colors {{ $active ? 'bg-[#047857] text-white font-semibold ring-1 ring-emerald-300/35' : 'text-emerald-50 hover:bg-white/10 hover:text-white' }}"
                                        >
                                            @include('layouts.partials.nav-icon', ['icon' => $item['icon']])
                                            <span data-sidebar-label class="truncate">{{ $item['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </nav>

            {{-- Fixed Logout Footer di bagian bawah sidebar --}}
            <div class="shrink-0 p-3 border-t border-white/15 bg-[#04392C]">
                <div data-sidebar-label class="px-2 pb-2 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-white truncate">{{ $user?->nama_lengkap }}</p>
                        <p class="text-xs text-emerald-200">{{ FormatHelper::labelPeran($role) }}</p>
                    </div>
                    <a href="{{ route('profil.sandi') }}" title="Ubah Kata Sandi" class="text-xs font-semibold text-emerald-200 hover:text-white underline shrink-0">Sandi</a>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        data-sidebar-link
                        title="Keluar"
                        aria-label="Keluar dari sistem"
                        class="w-full min-h-[44px] px-3 py-2 rounded-lg text-sm font-medium text-green-50 bg-white/5 hover:bg-red-600/80 hover:text-white flex items-center gap-3 transition-colors"
                    >
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                        <span data-sidebar-label>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Mobile Drawer Backdrop & Panel --}}
        <div id="mobile-nav-backdrop" class="hidden fixed inset-0 z-[200] bg-black/50 lg:hidden no-print"></div>
        <aside
            id="mobile-nav-drawer"
            aria-label="Menu navigasi seluler"
            class="fixed inset-y-0 left-0 z-[250] h-[100dvh] w-72 bg-[#064E3B] text-white transform -translate-x-full transition-transform duration-200 lg:hidden flex flex-col no-print"
        >
            <div class="shrink-0 flex items-center justify-between px-4 h-16 border-b border-white/15">
                <div class="flex items-center gap-2.5">
                    <x-ui.brand-logo size="sm" />
                    <span class="font-bold text-base truncate">{{ config('app.name') }}</span>
                </div>
                <button
                    type="button"
                    id="mobile-nav-close"
                    aria-label="Tutup menu"
                    class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg text-green-100 hover:bg-white/10"
                >
                    <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto sidebar-scroll px-3 py-4 space-y-5">
                @foreach($navGroups as $group)
                    @php
                        $visibleItems = array_filter($group['items'], fn ($item) => in_array($role, $item['roles'], true));
                    @endphp
                    @if(count($visibleItems) > 0)
                        <div>
                            <p class="px-3 mb-1.5 text-xs font-semibold text-emerald-200">{{ $group['group'] }}</p>
                            <ul class="space-y-1">
                                @foreach($visibleItems as $item)
                                    @php $active = request()->routeIs($item['match']); @endphp
                                    <li>
                                        <a
                                            href="{{ route($item['route']) }}"
                                            @if($active) aria-current="page" @endif
                                            class="flex items-center gap-3 min-h-[44px] px-3 py-2 rounded-lg text-sm {{ $active ? 'bg-[#047857] text-white font-semibold ring-1 ring-emerald-300/35' : 'text-emerald-50 hover:bg-white/10' }}"
                                        >
                                            @include('layouts.partials.nav-icon', ['icon' => $item['icon']])
                                            <span>{{ $item['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </nav>

            {{-- Fixed Logout Footer pada drawer mobile --}}
            <div class="shrink-0 p-3 border-t border-white/15 bg-[#04392C]">
                <div class="flex items-center justify-between gap-2 px-2 pb-2">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate">{{ $user?->nama_lengkap }}</p>
                        <p class="text-xs text-emerald-200">{{ FormatHelper::labelPeran($role) }}</p>
                    </div>
                    <a href="{{ route('profil.sandi') }}" class="text-xs font-semibold text-emerald-200 hover:text-white underline shrink-0">Ubah Sandi</a>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full min-h-[44px] px-3 py-2 rounded-lg text-sm font-medium bg-white/10 hover:bg-red-600/80 text-white flex items-center gap-3">
                        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                        </svg>
                        <span>Keluar dari Sistem</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="no-print sticky top-0 z-[100] bg-[#F4FAF6]/95 border-b border-[#C7DEC9] px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        id="mobile-nav-open"
                        aria-expanded="false"
                        aria-controls="mobile-nav-drawer"
                        class="lg:hidden min-h-[44px] px-3 rounded-lg border border-[#B8CBBF] bg-white text-sm font-semibold text-[#1F2922] inline-flex items-center gap-2"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <span>Menu</span>
                    </button>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <x-ui.brand-logo size="sm" />
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-[#0F291E] leading-tight truncate">{{ config('app.name') }}</p>
                            <p class="text-xs font-medium text-[#335244] truncate hidden sm:block">{{ config('app.institution') }}</p>
                        </div>
                    </a>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline-flex items-center rounded-lg bg-[#D1FAE5] px-3 py-1.5 text-xs font-semibold text-[#064E3B]">
                        {{ FormatHelper::labelPeran($role) }}
                    </span>
                    <span class="text-xs sm:text-sm font-medium text-[#0F291E] truncate max-w-[100px] sm:max-w-[180px]">
                        {{ $user?->nama_lengkap }}
                    </span>
                </div>
            </header>

            <main class="flex-1 w-full max-w-[1280px] mx-auto px-4 sm:px-6 py-6 pb-[calc(5.5rem+env(safe-area-inset-bottom))] lg:pb-8">
                @if($errors->any())
                    <x-ui.alert type="error" title="Periksa kembali isian formulir" class="mb-5">
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-ui.alert>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Mobile Bottom Navigation --}}
    <nav aria-label="Navigasi cepat seluler" class="no-print lg:hidden fixed bottom-0 inset-x-0 z-[100] bg-white border-t border-[#D5E2D8] px-2 pt-1.5 pb-[max(0.375rem,env(safe-area-inset-bottom))] flex items-center justify-around">
        <a
            href="{{ route('dashboard') }}"
            class="min-h-[44px] px-3 py-1 rounded-lg flex flex-col items-center justify-center text-xs font-semibold {{ request()->routeIs('dashboard') ? 'text-[#15803D] bg-green-50' : 'text-[#46544A]' }}"
        >
            <span>Ringkasan</span>
        </a>

        @if(in_array($role, ['admin', 'penerima', 'bendahara'], true))
            <a
                href="{{ route('pembayaran.index') }}"
                class="min-h-[44px] px-3 py-1 rounded-lg flex flex-col items-center justify-center text-xs font-semibold {{ request()->routeIs('pembayaran.*') ? 'text-[#15803D] bg-green-50' : 'text-[#46544A]' }}"
            >
                <span>Bayar SPP</span>
            </a>
        @endif

        <a
            href="{{ route('transaksi.index') }}"
            class="min-h-[44px] px-3 py-1 rounded-lg flex flex-col items-center justify-center text-xs font-semibold {{ request()->routeIs('transaksi.*') ? 'text-[#15803D] bg-green-50' : 'text-[#46544A]' }}"
        >
            <span>Kuitansi</span>
        </a>

        @if(in_array($role, ['bendahara', 'kepala', 'admin'], true))
            <a
                href="{{ route('laporan.rekap') }}"
                class="min-h-[44px] px-3 py-1 rounded-lg flex flex-col items-center justify-center text-xs font-semibold {{ request()->routeIs('laporan.*') ? 'text-[#15803D] bg-green-50' : 'text-[#46544A]' }}"
            >
                <span>Laporan</span>
            </a>
        @endif
    </nav>
</body>
</html>
