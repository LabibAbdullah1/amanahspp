@extends('errors.layout')
@section('code', '404')
@section('heading', 'Halaman Tidak Ditemukan')
@section('message', 'Alamat yang Anda tuju tidak tersedia atau data yang dicari sudah dipindahkan.')
@section('actions')
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn-base btn-primary">
        Kembali ke Beranda
    </a>
@endsection
