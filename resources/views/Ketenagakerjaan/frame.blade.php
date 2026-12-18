@extends('layouts.app')
@push('styles')
<link href="{{ asset('css/tenaga.css') }}" rel="stylesheet">
@endpush
@section('content')
<main class="tk">
    <nav class="tk-crumb"><a href="{{ url('/index') }}">Home</a> / Tenaga Kerja /
        <a href="{{ route('tenaga.'.$origin,request()->only('tahun','wilayah','banding')) }}">{{ \App\Http\Controllers\Ketenagakerjaan\KetenagakerjaanController::PAGES[$origin] }}</a>
        @if(request()->routeIs('tenaga.daftar','tenaga.detail')) / Daftar Catatan @endif
        @if(request()->routeIs('tenaga.detail')) / Detail @endif
    </nav>
    <div class="tk-meta"><b>● &nbsp; Tenaga Kerja</b><span class="warn">Data pengembangan · belum terverifikasi</span></div>
    <h1>{{ Str::before($title,' ') }} <em>{{ Str::after($title,' ') }}</em></h1>
    @yield('lead')
    <div class="tk-meta">
        <span>Disnaker · {{ $cutoff ?: '—' }}</span>
        <span>Domisili Dukcapil · {{ $all['people']->max('residence_date') ?: '—' }}</span>
        <span>{{ $all['people']->whereIn('region',$regions)->count() }} / {{ $all['people']->count() }} pencari kerja terpetakan</span>
        <span class="warn">Satu versi data · periode berjalan belum lengkap</span>
    </div>
    @yield('panels')
    <small>Data pengembangan untuk evaluasi dashboard. Identitas pencari kerja tidak ditampilkan.</small>
</main>
@endsection
