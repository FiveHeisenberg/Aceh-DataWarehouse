@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="{{ asset('css/infrastruktur.css') }}">
@endpush

@section('content')
<main id="infra">
    <small><a href="{{ url('/index') }}">Home</a>　/　Infrastruktur　/　Overview Infrastruktur</small>
    <div class="tags"><span>● Infrastruktur</span><span>Gudang data Aceh · DWH</span></div>
    <h1>Overview <em>Infrastruktur</em></h1>
    @if ($assets === null)
        <p class="alert alert-warning">Data infrastruktur gagal dimuat. <a href="{{ route('infrastruktur.overview') }}">Coba lagi</a></p>
    @elseif ($assets->isEmpty())
        <p>Belum ada data infrastruktur.</p>
    @else
    <noscript>Aktifkan JavaScript untuk menampilkan dasbor.</noscript>
    <section class="hero">
        <small>PERTANYAAN UTAMA</small>
        <div>Di wilayah mana infrastruktur paling perlu perhatian?</div>
        <div id="headline" aria-live="polite"></div>
        <div id="priority"></div>
    </section>
    <form id="filters">
        <label>Posisi data <select disabled><option>{{ substr($assets->max('loaded'), 0, 10) }} (terbaru)</option></select></label>
        <label>Bandingkan dengan <select disabled><option>Riwayat belum tersedia</option></select></label>
        <label>Tahun pembangunan <select id="from" aria-label="Mulai tahun"></select> – <select id="until" aria-label="Sampai tahun"></select></label>
        <label>Kabupaten/Kota <select id="region"><option value="">Semua wilayah</option></select></label>
        <label>Kondisi <select id="condition"><option value="">Semua kondisi</option></select></label>
        <button type="reset">Atur ulang</button>
    </form>
    <div id="summary" class="tags"></div>
    <div id="kpis"></div>
    <div class="panels">
        <section id="mapPanel">
            <header><h2>Peta Kondisi Infrastruktur</h2><button id="openList">Lihat aset ›</button><button id="expand">Perluas peta</button></header>
            <div id="categories" class="tabs"></div>
            <div id="metrics" class="tabs"></div>
            <div id="map" data-url="{{ asset('aceh-regencies.json') }}"></div>
            <small id="scale"></small>
        </section>
        <section><h2>Aset Rusak menurut Kabupaten/Kota</h2>
            <p>Persentase aset rusak di wilayah dengan minimal 3 aset tercatat.</p>
            <div id="ranking"></div>
            <p>Pilih wilayah untuk melihat aset. Kategori kerusakan mengikuti kelompok aset.</p>
        </section>
    </div>
    <div class="pair">
        <section><h2>Kondisi Jalan, Jembatan, Pengairan</h2>
            <p>Empat tingkat kondisi. Persentase di kanan mencakup rusak ringan dan rusak berat.</p><div id="four"></div>
        </section>
        <section><h2>Kondisi Perumahan dan Transportasi</h2>
            <p>Tiga tingkat kondisi. Setiap proyek perumahan dihitung satu kali.</p><div id="three"></div>
        </section>
        <section><h2>Usia dan Kondisi</h2><p>Jalan, jembatan dan pengairan menurut tahun pembangunan dan kondisi saat ini.</p><div id="ages"></div></section>
        <section><h2>Posisi Sekarang</h2><p>Perbandingan akhir tahun menunggu rekaman kondisi historis.</p><div id="current"></div></section>
    </div>
    <section><header><h2>Kondisi menurut Kabupaten/Kota dan Kelompok</h2><button data-list="">Lihat aset ›</button></header>
        <p>Jumlah aset · persentase rusak. Pilih sel untuk melihat daftar aset. Arsiran menandai wilayah tanpa catatan.</p>
        <div id="matrix" class="scroll"></div>
    </section>
    <section><h2>Aset Dibangun per Tahun</h2><p>Jumlah aset menurut tahun pembangunan, termasuk proyek perumahan.</p><div id="years" class="scroll"></div></section>
    <section><h2>Riwayat Perubahan dan Versi</h2>
        <p>Riwayat perubahan kondisi dan versi klasifikasi belum tersedia. Tahun pembangunan dan pemeliharaan terakhir hanya menunjukkan waktu kegiatan.</p>
    </section>
    <section><h2>Kualitas dan Sumber Data</h2><p>Kelengkapan dihitung dari seluruh catatan sumber sebelum filter.</p><div id="quality" class="scroll"></div></section>
    <details><summary>Definisi KPI dan asal kolom</summary>
        Kerusakan mencakup kondisi rusak, rusak ringan dan rusak berat. Persentase panjang jalan menggunakan panjang_km.
        Persentase aset menggunakan jumlah catatan. Wilayah mengikuti dim_lokasi dan nama sebelum koma jika kabupaten_kota kosong.
        Anggaran berasal dari anggaran_rupiah atau anggaran_pembangunan_rupiah untuk transportasi. Angka ini menunjukkan anggaran tercatat, bukan realisasi belanja.
    </details>
    <dialog id="inventory"><header><h2 id="listTitle"></h2><button id="closeList">Tutup ×</button></header>
        <input id="searchAsset" type="search" placeholder="Cari nama aset atau wilayah" aria-label="Cari aset">
        <div class="scroll" id="rows"></div>
    </dialog>
    @endif
</main>
@endsection

@push('scripts')
@include('Infrastruktur.partials.browse', ['scope' => 'overview'])
@if ($assets?->isNotEmpty())
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/Infrastruktur/overview.js') }}"></script>
<script>renderInfrastructure({{ Js::from($assets) }});</script>
@endif
@endpush
