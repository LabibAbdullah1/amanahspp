@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="surface-card p-6 sm:p-8">
        <div class="flex items-center gap-3 mb-6">
            <x-ui.brand-logo size="lg" />
            <div>
                <h1 class="text-xl font-bold text-[#0F291E]">{{ config('app.name') }}</h1>
                <p class="text-sm text-[#335244]">Pencatatan SPP {{ config('app.institution') }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf

            <div>
                <label for="username" class="block text-sm font-medium text-[#0F291E] mb-1.5">
                    Username
                </label>
                <input
                    id="username"
                    name="username"
                    type="text"
                    value="{{ old('username') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="Masukkan username petugas"
                    aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
                    class="field-input"
                >
                @error('username')
                    <p class="mt-1.5 text-xs font-medium text-[#DC2626]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[#0F291E] mb-1.5">
                    Kata Sandi
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    class="field-input"
                >
                @error('password')
                    <p class="mt-1.5 text-xs font-medium text-[#DC2626]" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-1">
                <x-ui.checkbox name="remember" label="Ingat sesi saya di perangkat ini" />
            </div>

            <button type="submit" class="btn-base btn-primary w-full mt-2">
                Masuk ke Aplikasi
            </button>
        </form>
    </div>
@endsection
