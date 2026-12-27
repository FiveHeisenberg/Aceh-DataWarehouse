@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/infrastruktur.css') }}">
<link rel="stylesheet" href="{{ asset('css/perumahan.css') }}">
@endpush

@section('content')
<main id="infra" class="housing">
    <small><a href="{{ url('/index') }}">Home</a>　/　<a href="{{ route('infrastruktur.overview') }}">Infrastruktur</a>　/　Perumahan</small>
    <div class="tags"><span>● Infrastruktur</span><span>Gudang data Aceh · DWH</span></div>
    <h1>Perumahan <em>dan Permukiman</em></h1>
    @if ($projects === null)
        <p class="alert alert-warning">Data gagal dimuat. <a href="{{ route('infrastruktur.perumahan') }}">Coba lagi</a></p>
    @elseif ($projects->isEmpty())
        <p>Belum ada data perumahan.</p>
    @else
        <noscript>Aktifkan JavaScript untuk menampilkan dasbor.</noscript>
        <section class="hero">
            <small>PERTANYAAN UTAMA</small>
            <div>Seberapa jauh progres pembangunan perumahan dibanding rencana?</div>
            <div id="headline" aria-live="polite"></div>
            <div id="priority"></div>
        </section>
        <form id="filters">
            <label>Posisi data <select disabled><option>{{ substr($projects->max('loaded'), 0, 10) }} (terbaru)</option></select></label>
            <label>Bandingkan dengan <select disabled><option>Riwayat belum tersedia</option></select></label>
            <label>Tahun pembangunan <select id="from" aria-label="Mulai tahun"></select> – <select id="until" aria-label="Sampai tahun"></select></label>
            <label>Kabupaten/Kota <select id="region"><option value="">Semua wilayah</option></select></label>
            <label>Program <select id="program"><option value="">Semua program</option></select></label>
            <label>Status <select id="status"><option value="">Semua status</option></select></label>
            <button type="reset">Atur ulang</button>
        </form>
        <div id="summary" class="tags"></div>
        <section class="explore">
            <div><h2>Telusuri aset per wilayah</h2><small>Cari proyek dan periksa jumlah unit, penghuni serta progresnya.</small></div>
            <button id="browse">Lihat Daftar Aset　›</button>
        </section>
        <div id="kpis"></div>
        <section><h2>Status Proyek Perumahan</h2><div id="statuses"></div></section>
        <div class="pair">
            <section><h2>Unit Dimulai dan Selesai (kumulatif per tahun)</h2>
                <p>Unit dihitung menurut tahun mulai proyek dan tahun selesai yang sesuai dengan status selesai.</p>
                <div class="plot"><canvas id="units"></canvas></div><p id="unitShare"></p>
            </section>
            <section><h2>Progres terhadap Waktu Terpakai</h2>
                <p>Setiap titik mewakili satu proyek belum selesai. Simulasi memakai durasi tiga tahun sejak tahun mulai, tanpa jadwal resmi.</p>
                <div class="plot"><canvas id="schedule"></canvas></div>
                <p>Garis putus-putus menunjukkan progres linear. Waktu terpakai dibatasi hingga 100%.</p>
            </section>
        </div>
        <div class="breakdowns">
            <section><h2>Jenis Program</h2><p>Persentase dan jumlah proyek.</p><div id="programs"></div></section>
            <section><h2>Jumlah Unit per Kabupaten/Kota</h2><p>Enam wilayah dengan unit terbanyak.</p><div id="districts"></div></section>
            <section><h2>Kondisi Bangunan</h2><p>Hanya proyek berstatus selesai.</p><div id="conditions"></div></section>
        </div>
        <section><h2>Penyelesaian menurut Tahun Mulai</h2><p>Jumlah proyek dimulai dan yang kini sudah selesai, dikelompokkan berdasarkan tahun mulai.</p>
            <div class="plot"><canvas id="cohorts"></canvas></div>
        </section>
        <section><h2>Kualitas dan Sumber Data</h2>
            <p>Seluruh catatan fact_perumahan sebelum filter · Waktu muat terakhir {{ $projects->max('loaded') }}</p>
            <div class="scroll" id="quality"></div>
            <details><summary>Definisi KPI dan asal kolom</summary>
                Progres adalah rata-rata sederhana persentase_penyelesaian yang terisi. Jumlah unit mencakup seluruh jumlah_unit yang tercatat.
                Penghuni dihitung dari jumlah_penghuni pada proyek dengan status_proyek selesai. Tahun selesai yang bertentangan dengan status dikeluarkan dari grafik penyelesaian.
                Perbandingan historis menunggu rekaman progres berkala.
            </details>
        </section>
        <dialog id="inventory" aria-labelledby="listTitle">
            <header><h2 id="listTitle"></h2><button id="closeList">Tutup ×</button></header>
            <input id="searchAsset" type="search" placeholder="Cari nama proyek atau wilayah" aria-label="Cari proyek">
            <div id="rows" class="scroll"></div>
            <small>Penghuni dan tahun selesai ditampilkan sesuai catatan sumber. Tanda — berarti data belum tersedia.</small>
        </dialog>
    @endif
</main>
@endsection

@push('scripts')
@include('Infrastruktur.partials.browse', ['scope' => 'perumahan'])
@if ($projects?->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/Infrastruktur/perumahan.js') }}"></script>
<script>renderHousing({{ Js::from($projects) }});</script>
@endif
@endpush
