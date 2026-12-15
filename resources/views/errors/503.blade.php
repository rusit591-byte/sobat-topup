@extends('errors.layout')

{{-- Tampil saat website diperbarui (php artisan down). Halaman memuat ulang sendiri tiap 30 detik. --}}
@push('meta')
    <meta http-equiv="refresh" content="30">
@endpush

@section('code', '503')
@section('title', 'Sedang diperbarui')
@section('message', 'Website sedang diperbarui dan akan kembali dalam beberapa menit. Halaman ini akan memuat ulang sendiri.')

@section('actions')
@endsection
