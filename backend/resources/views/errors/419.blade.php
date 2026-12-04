@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Telah Kedaluwarsa')

@section('icon')
    <svg class="w-8 h-8 text-warn-text" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
    </svg>
@endsection

@section('heading', 'Sesi Telah Kedaluwarsa')
@section('description', 'Halaman ini telah terbuka terlalu lama sehingga token keamanan atau sesi Anda telah berakhir. Silakan muat ulang halaman atau masuk kembali.')

@section('actions')
    <x-button type="button" variant="primary" size="md" onclick="window.location.reload()">
        Muat Ulang Halaman
    </x-button>
@endsection
