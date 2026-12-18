@extends('layouts.app')

@section('title', 'Ubah Kata Sandi')

@php use App\Support\FormatHelper; @endphp

@section('content')
    <div class="max-w-lg">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-[#0F291E]">Ubah Kata Sandi</h1>
            <p class="mt-1 text-sm text-[#335244]">
                Akun: <strong>{{ auth()->user()->nama_lengkap }}</strong> ({{ FormatHelper::labelPeran(auth()->user()->peran) }})
            </p>
        </div>

        <div class="surface-card p-6">
            <form method="POST" action="{{ route('profil.sandi.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-[#0F291E] mb-1.5">Kata Sandi Saat Ini</label>
                    <input id="current_password" name="current_password" type="password" required class="field-input">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-[#0F291E] mb-1.5">Kata Sandi Baru</label>
                    <input id="password" name="password" type="password" required minlength="6" placeholder="Minimal 6 karakter" class="field-input">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-[#0F291E] mb-1.5">Ulangi Kata Sandi Baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" class="field-input">
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="btn-base btn-primary">Simpan Kata Sandi Baru</button>
                </div>
            </form>
        </div>
    </div>
@endsection
