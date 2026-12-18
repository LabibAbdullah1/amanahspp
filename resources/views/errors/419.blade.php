@extends('errors.layout')
@section('code', '419')
@section('heading', 'Sesi Formulir Berakhir')
@section('message', 'Halaman terlalu lama tidak digunakan sehingga token keamanan kedaluwarsa. Muat ulang halaman dan coba kirim lagi.')
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn-base btn-primary">
        Muat Ulang Halaman
    </button>
    <a href="{{ route('login') }}" class="btn-base btn-secondary">
        Masuk Ulang
    </a>
@endsection
