@extends('errors.layout')

@section('code', '419')
@section('title', 'Halaman sudah kedaluwarsa')
@section('message', 'Halaman ini terlalu lama dibiarkan terbuka. Muat ulang halamannya, lalu coba lagi.')

@section('actions')
    <a href="{{ url()->previous() }}" class="btn-sobat">Kembali dan coba lagi</a>
    <a href="{{ url('/') }}" class="link text-sm">Ke beranda</a>
@endsection
