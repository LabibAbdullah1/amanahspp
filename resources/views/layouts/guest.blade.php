<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#064E3B">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/icons/logo.svg">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', 'Masuk') - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-[100dvh] bg-[#EEF5F0] text-[#0F291E] flex flex-col justify-center">
    <x-ui.toast-container />
    <main class="w-full max-w-md mx-auto px-4 py-8">
        @yield('content')
    </main>
</body>
</html>
