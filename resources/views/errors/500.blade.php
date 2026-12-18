@extends('errors.layout')
@section('code', '500')
@section('heading', 'Terjadi Gangguan Sistem')
@section('message', 'Permintaan Anda belum dapat diproses karena kendala pada server. Silakan coba beberapa saat lagi atau hubungi administrator.')
@section('actions')
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn-base btn-primary">
        Kembali ke Beranda
    </a>
@endsection
