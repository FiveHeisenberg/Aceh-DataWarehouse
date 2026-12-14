@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/infrastruktur.css') }}">
<style>
#infra.directory input { width:min(100%,260px); margin:0 }
#infra.directory .tools { display:flex; align-items:center; gap:9px; flex-wrap:wrap; margin:16px 0 }
#infra.directory .scroll { max-height:none }
#infra.directory th,#infra.directory td { padding:11px; font-size:13px }
#infra.directory tr:has(a) { cursor:pointer }
#infra.directory tbody tr:hover { background:#effaf7 }
#infra.directory td:first-child a { font-weight:650; color:#1a3348 }
#infra.directory .action { font-size:13px; font-weight:650; padding:7px 12px; border:1px solid #c9e2de; border-radius:20px }
#infra.directory .tags a { font-size:12px }
</style>
@endpush

@section('content')
<main id="infra" class="directory" data-detail="{{ url('/Infrastruktur/detail-aset') }}">
    <small><a href="{{ url('/index') }}">Home</a>　/　<a href="{{ route('infrastruktur.overview') }}">Infrastruktur</a>　/　Daftar Aset</small>
    <div class="tags"><span>● Infrastruktur</span><span>Gudang data Aceh · DWH</span></div>
    <h1>Daftar <em>Aset</em></h1>
    @if ($assets === null)
        <p class="alert alert-warning">Data gagal dimuat. <a href="{{ route('infrastruktur.daftar-aset') }}">Coba lagi</a></p>
    @elseif ($assets->isEmpty())
        <p>Belum ada data aset.</p>
    @else
        <noscript>Aktifkan JavaScript untuk menampilkan daftar aset.</noscript>
        <div class="tags" id="context"><span>Dimuat {{ $assets->max('loaded') }}</span>
            <a href="{{ route('infrastruktur.daftar-aset') }}">Atur ulang semua filter</a>
        </div>
        <section id="regions">
            <header><h2>Aset per Wilayah</h2><a class="action" id="all">Lihat semua aset ›</a></header>
            <p>Pilih kabupaten/kota untuk melihat aset di wilayah itu.</p>
            <div class="tools">
                <input type="search" id="findRegion" aria-label="Cari kabupaten/kota" placeholder="Cari kabupaten/kota">
                <button id="populated" aria-pressed="true">Hanya wilayah dengan aset</button>
                <label>Urutkan
                    <select id="sort">
                        <option value="amount">Jumlah aset</option><option value="broken">Aset rusak</option>
                        <option value="rate">% rusak</option><option value="budget">Anggaran</option>
                        <option value="name">Nama</option>
                    </select>
                </label>
            </div>
            <div id="regionalTable" class="scroll"></div>
        </section>
        <section id="assets" hidden>
            <header><h2 id="listTitle"></h2><a class="action" id="back">‹ Semua wilayah</a></header>
            <div class="tools">
                <input type="search" id="findAsset" aria-label="Cari aset" placeholder="Cari nama, wilayah atau jenis aset">
                <label>Kelompok <select id="group"><option value="">Semua</option></select></label>
                <label>Kondisi <select id="state"><option value="">Semua</option></select></label>
                <label>Status <select id="activity"><option value="">Semua</option></select></label>
            </div>
            <div id="summary" class="tags" aria-live="polite"></div>
            <div id="assetTable" class="scroll"></div>
        </section>
        <p>Rusak mencakup rusak ringan, rusak berat dan rusak. Backlog mencakup jalan, jembatan dan pengairan dengan tahun pemeliharaan kosong atau setidaknya lima tahun sejak pemeliharaan terakhir. Tahun kosong perlu verifikasi.</p>
        <p>Anggaran tercatat dalam rupiah, bukan realisasi belanja. Tanda — berarti data tidak tersedia.</p>
    @endif
</main>
@endsection

@push('scripts')
@if ($assets?->isNotEmpty())
<script src="{{ asset('js/Infrastruktur/daftar-aset.js') }}"></script>
<script>renderDirectory({{ Js::from($assets) }}, {{ Js::from($groups) }}, {{ Js::from($regions) }});</script>
@endif
@endpush
