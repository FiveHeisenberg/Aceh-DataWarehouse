@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/infrastruktur.css') }}">
<link rel="stylesheet" href="{{ asset('css/jalan-jembatan.css') }}">
@endpush

@section('content')
<main id="infra" class="roads">
    <small><a href="{{ url('/index') }}">Home</a>　/　<a href="{{ route('infrastruktur.overview') }}">Infrastruktur</a>　/　Jalan &amp; Jembatan</small>
    <div class="tags"><span>● Infrastruktur</span><span>Gudang data Aceh · DWH</span></div>
    <h1>Jalan &amp; <em>Jembatan</em></h1>
    @if ($assets === null)
        <p class="alert alert-warning">Data gagal dimuat. <a href="{{ route('infrastruktur.jalan-jembatan') }}">Coba lagi</a></p>
    @elseif ($assets->whereIn('type', ['jalan', 'jembatan'])->isEmpty())
        <p>Belum ada data jalan dan jembatan.</p>
    @else
        <noscript>Aktifkan JavaScript untuk menampilkan dasbor.</noscript>
        <section class="hero">
            <small>PERTANYAAN UTAMA</small>
            <div>Seberapa banyak jalan &amp; jembatan yang rusak, dan apakah memburuk?</div>
            <div id="headline" aria-live="polite"></div>
            <div id="priority"></div>
        </section>
        <form id="filters">
            <label>Posisi data <select disabled><option>{{ substr($assets->whereIn('type', ['jalan','jembatan'])->max('loaded'), 0, 10) }} (terbaru)</option></select></label>
            <label>Bandingkan dengan <select disabled><option>Riwayat belum tersedia</option></select></label>
            <label>Tahun pembangunan <select id="from" aria-label="Mulai tahun"></select> – <select id="until" aria-label="Sampai tahun"></select></label>
            <label>Kabupaten/Kota <select id="region"><option value="">Semua wilayah</option></select></label>
            <label>Kondisi <select id="condition"><option value="">Semua kondisi</option></select></label>
            <label>Status <select id="status"><option value="">Semua status</option></select></label>
            <button type="reset">Atur ulang</button>
        </form>
        <div class="tags" id="summary"></div>
        <section class="explore">
            <div><h2>Telusuri aset per wilayah</h2><small>Pilih wilayah atau cari nama jalan dan jembatan.</small></div>
            <button id="browse">Lihat Daftar Aset　›</button>
        </section>
        <div id="kpis"></div>
        <div class="pair">
            <section><h2>Panjang Jalan menurut Kondisi</h2><p>Kilometer jalan pada posisi data terbaru.</p>
                <div class="plot"><canvas id="lengths"></canvas></div></section>
            <section><h2>Aset Dibangun vs Dipelihara per Tahun</h2><p id="coverage"></p>
                <div class="plot"><canvas id="timeline"></canvas></div></section>
            <section><h2>Usia dan Kondisi Jalan</h2><p>Kilometer menurut tahun pembangunan dan kondisi saat ini.</p>
                <div class="plot"><canvas id="age"></canvas></div></section>
            <section><h2>Backlog Pemeliharaan menurut Tipe Jalan</h2><p id="cutoff"></p>
                <div id="backlog"></div><p id="missing"></p></section>
            <section><h2>Celah Perbaikan</h2><div id="gaps"></div>
                <p>Mencakup jalan, jembatan dan pengairan yang rusak berat. Status mengikuti catatan proyek atau operasional. Pilih angka untuk memeriksa aset.</p></section>
            <section><h2>Kondisi Jembatan menurut Tipe Konstruksi</h2><p>Jumlah jembatan per tipe dan kondisi.</p>
                <div class="scroll" id="bridgeMatrix"></div></section>
            <section><h2>Usia vs Kapasitas Beban Jembatan</h2><p>Setiap titik mewakili jembatan. Warna menunjukkan kondisi.</p>
                <div class="plot"><canvas id="capacity"></canvas></div></section>
            <section><h2>Jalan Rusak (km) per Kabupaten/Kota</h2><p>Lima wilayah dengan ruas rusak ringan dan berat terpanjang.</p>
                <div id="topRoads"></div></section>
        </div>
        <section>
            <header><h2>Aset Jalan dan Jembatan per Kabupaten/Kota</h2><button id="allAssets">Lihat aset ›</button></header>
            <div class="tabs" id="metrics">
                @foreach (['Jumlah aset','Panjang jalan (km)','Aset rusak','Anggaran tercatat'] as $label)
                    <button>{{ $label }}</button>
                @endforeach
            </div>
            <div id="districts"></div>
            <p>Pilih wilayah untuk melihat aset. Tanda — berarti tidak ada catatan yang sesuai.</p>
        </section>
        <section><h2>Kualitas dan Sumber Data</h2><p>Kelengkapan seluruh catatan sebelum filter.</p>
            <div id="quality" class="scroll"></div>
            <details><summary>Definisi KPI dan asal kolom</summary>
                Panjang jalan menggunakan panjang_km dan panjang jembatan menggunakan panjang_m.
                Kerusakan mencakup rusak ringan dan berat. Tahun pemeliharaan terakhir hanya mencatat kegiatan terakhir setiap aset.
                Umur dihitung dari tahun muat dikurangi tahun pembangunan. Anggaran tercatat berasal dari anggaran_rupiah dan tidak menunjukkan realisasi belanja.
            </details>
        </section>
        <dialog id="inventory" aria-labelledby="listTitle">
            <header><h2 id="listTitle"></h2><button id="closeList">Tutup ×</button></header>
            <input type="search" id="searchAsset" placeholder="Cari nama atau wilayah" aria-label="Cari aset">
            <div class="scroll" id="rows"></div>
        </dialog>
    @endif
</main>
@endsection

@push('scripts')
@include('Infrastruktur.partials.browse', ['scope' => 'jalan-jembatan'])
@if ($assets?->whereIn('type', ['jalan','jembatan'])->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/Infrastruktur/jalan-jembatan.js') }}"></script>
<script>renderRoads({{ Js::from($assets) }}, {{ Js::from($regions) }});</script>
@endif
@endpush
