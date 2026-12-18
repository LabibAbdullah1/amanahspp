@extends('errors.layout')
@section('code', '429')
@section('heading', 'Batas Akses Kuitansi Tercapai')
@section('message', 'Tautan kuitansi ini dibatasi maksimal 20 kali akses per menit untuk menjaga keamanan sistem. Silakan tunggu sekitar 1 menit lalu muat ulang halaman.')
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn-base btn-primary">
        Coba Muat Ulang
    </button>
@endsection
