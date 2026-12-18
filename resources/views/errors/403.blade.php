@extends('errors.layout')
@section('code', '403')
@section('heading', 'Akses Ditolak')
@section('message', $exception->getMessage() ?: 'Peran akun Anda tidak memiliki izin untuk membuka halaman atau melakukan tindakan ini.')
@section('actions')
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn-base btn-primary">
        Kembali ke Beranda
    </a>
@endsection
