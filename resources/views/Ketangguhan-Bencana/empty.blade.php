@extends('layouts.app')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bencana.css') }}">
@endpush
@section('content')
    <main class="ov-wrap container-fluid py-3">
        <a href="{{ route('index') }}">Home</a> / <a href="{{ route('ketangguhan-bencana.overview') }}">Ketangguhan Bencana</a>
        <h1 class="ov-title mt-3">{{ $title }}</h1>
        @include('Ketangguhan-Bencana.filters')
        <section class="ov-card p-4 text-center">
            <h2 class="h5">Tidak ada kejadian yang cocok</h2>
            <p class="mb-0">Ubah pilihan filter atau pilih Atur ulang untuk melihat semua kejadian.</p>
        </section>
    </main>
@endsection
