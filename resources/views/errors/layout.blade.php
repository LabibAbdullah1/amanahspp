<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#064E3B">
    <link rel="icon" type="image/svg+xml" href="/icons/logo.svg">
    <title>@yield('code', 'Error') - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-[100dvh] bg-[#F5F8F5] text-[#1F2922] flex items-center justify-center p-4">
    <main class="w-full max-w-lg surface-card p-6 sm:p-8">
        <p class="font-mono-num text-sm font-semibold text-[#15803D]">Kode Status @yield('code')</p>
        <h1 class="mt-2 text-2xl font-bold text-[#0F291E]">@yield('heading')</h1>
        <p class="mt-2 text-sm text-[#335244] leading-relaxed">@yield('message')</p>

        <div class="mt-6 flex flex-wrap gap-3">
            @yield('actions')
        </div>
    </main>
</body>
</html>
