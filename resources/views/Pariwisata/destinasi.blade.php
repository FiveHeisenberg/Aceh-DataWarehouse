@extends('layouts.app')

@push('styles')
    @include('Pariwisata._style')
@endpush

@section('content')
@php
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
@endphp
<div class="ds-wrap">
    @include('Pariwisata._hero', [
        'judul' => 'Destinasi dan Akomodasi Wisata Aceh',
        'deskripsi' => 'Daya tarik wisata dan desa wisata di kabupaten/kota, serta tingkat hunian dan lama menginap tamu hotel di Aceh.',
        'labelTahun' => 'Tahun data hotel',
    ])

    <div class="row g-3">
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-tree-fill', 'warna' => '#16a34a', 'warnaBg' => '#dcfce7',
            'label' => 'Destinasi Wisata', 'nilai' => $n($kpi['destinasi']), 'ket' => 'Daya tarik wisata di ' . $n($destWilayah->count()) . ' kabupaten/kota'])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-house-heart-fill', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => 'Desa Wisata', 'nilai' => $n($kpi['desa']), 'ket' => '<b>' . $n($kpi['desa_maju']) . '</b> berklasifikasi maju/mandiri',
            'persen' => $kpi['desa'] ? 100 * $kpi['desa_maju'] / $kpi['desa'] : 0])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-building-fill', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => 'TPK Hotel Bintang' . ($tahun ? " {$tahun}" : ''), 'nilai' => $tpkBintang === null ? '-' : $n($tpkBintang, 2) . '%',
            'ket' => 'Rata-rata hunian kamar per bulan', 'persen' => $tpkBintang ?? 0])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-moon-stars-fill', 'warna' => '#7c3aed', 'warnaBg' => '#ede9fe',
            'label' => 'Lama Menginap' . ($tahun ? " {$tahun}" : ''), 'nilai' => $lamaDom === null ? '-' : $n($lamaDom, 2) . ' malam',
            'ket' => 'Tamu domestik hotel bintang' . ($lamaAsing !== null ? ', tamu asing <b>' . $n($lamaAsing, 2) . '</b>' : '')])</div>
    </div>

    <div class="mt-3">@include('Pariwisata._insight')</div>

    {{-- ===================== AKOMODASI ===================== --}}
    <div class="ds-section">Hotel dan Akomodasi {{ $tahun }} <small>se-Provinsi Aceh</small></div>
    @if ($daftarTahun->isEmpty())
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data hotel.</div></div>
    @else
    <div class="row g-3">
        <div class="col-xl-7"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-graph-up"></i> Tingkat Penghunian Kamar per Bulan</h2>
            <div class="ds-card-sub">Persentase kamar hotel yang terisi</div></div></div>
            <div id="chartTpk"></div>
        </div></div>
        <div class="col-xl-5"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-moon-stars"></i> Rata-rata Lama Menginap</h2>
            <div class="ds-card-sub">Tamu hotel bintang, dalam malam</div></div></div>
            <div id="chartLama"></div>
        </div></div>
    </div>
    <div class="row g-3 mt-1">
        @if ($trenTpk->count() > 1)
        <div class="col-xl-5"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-bar-chart-line-fill"></i> TPK Hotel Bintang per Tahun</h2>
            <div class="ds-card-sub">Rata-rata 12 bulan</div></div></div>
            <div id="chartTrenTpk"></div>
        </div></div>
        @endif
        @if ($hotel->isNotEmpty())
        <div class="col-xl-{{ $trenTpk->count() > 1 ? 7 : 12 }}"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-door-open-fill"></i> Kamar Hotel Bintang per Kabupaten/Kota</h2>
            <div class="ds-card-sub">Tahun {{ $tahunHotel }}, daerah yang memiliki hotel bintang</div></div>
            <span class="ds-chip">{{ $n($kpi['kamar']) }} kamar</span></div>
            <div id="chartHotel"></div>
        </div></div>
        @endif
    </div>
    @endif

    {{-- ===================== DESTINASI ===================== --}}
    <div class="ds-section">Destinasi dan Desa Wisata <small>dibina Bidang Pengembangan Destinasi</small></div>
    @if ($kpi['destinasi'] == 0 && $kpi['desa'] == 0)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data destinasi.</div></div>
    @else
    <div class="row g-3">
        <div class="col-xl-6"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-pie-chart-fill"></i> Destinasi per Jenis</h2>
            <div class="ds-card-sub">Wisata alam, bahari, budaya, religi, dan buatan</div></div></div>
            <div id="chartJenis"></div>
        </div></div>
        <div class="col-xl-6"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-house-heart-fill"></i> Desa Wisata per Klasifikasi</h2>
            <div class="ds-card-sub">Rintisan, berkembang, maju, mandiri</div></div></div>
            <div id="chartDesa"></div>
        </div></div>
    </div>
    <div class="ds-card mt-3">
        <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-geo-alt-fill"></i> Destinasi per Kabupaten/Kota</h2>
        <div class="ds-card-sub">Dirinci menurut jenis destinasi</div></div></div>
        <div id="chartDestWilayah"></div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
@include('Pariwisata._js')
<script>
(function () {
    const tpk = @json($grafikTpk);
    if (document.querySelector('#chartTpk')) {
        DS.grafik('#chartTpk', {
            chart: { type: 'line', height: 320 },
            series: Object.keys(tpk).map(k => ({ name: 'Hotel ' + k.toLowerCase(), data: tpk[k] })),
            xaxis: { categories: DS.NAMA_BULAN }, colors: ['#0a4b78', '#d4a017'],
            stroke: { width: 3, curve: 'smooth' }, markers: { size: 4 },
            yaxis: { min: 0, max: 100, labels: { formatter: v => DS.angka(v) + '%' } }, dataLabels: { enabled: false },
            legend: { position: 'top', horizontalAlign: 'left' }, tooltip: { shared: true, y: { formatter: v => v === null ? 'belum ada data' : DS.persen(v, 2) } },
            noData: { text: 'Angka TPK tahun ini belum tersedia' },
        });
        const lama = @json($grafikLama);
        DS.grafik('#chartLama', {
            chart: { type: 'bar', height: 320 },
            series: Object.keys(lama).map(k => ({ name: k, data: lama[k] })),
            xaxis: { categories: DS.NAMA_BULAN }, colors: ['#7c3aed', '#0f766e'],
            plotOptions: { bar: { borderRadius: 3, columnWidth: '70%' } },
            yaxis: { min: 0, labels: { formatter: v => DS.angka(v, 1) } }, dataLabels: { enabled: false },
            legend: { position: 'top', horizontalAlign: 'left' }, tooltip: { shared: true, intersect: false, y: { formatter: v => v === null ? 'belum ada data' : DS.angka(v, 2) + ' malam' } },
        });
    }

    const tren = @json($trenTpk);
    if (document.querySelector('#chartTrenTpk')) {
        DS.grafik('#chartTrenTpk', {
            chart: { type: 'bar', height: 320 },
            series: [{ name: 'TPK hotel bintang', data: tren.map(t => t.tpk) }],
            xaxis: { categories: tren.map(t => String(t.tahun)) }, colors: ['#0a4b78'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '55%', dataLabels: { position: 'top' } } },
            dataLabels: { enabled: true, offsetY: -18, formatter: v => DS.angka(v, 1) + '%', style: { colors: ['#334155'] } },
            yaxis: { min: 0, labels: { formatter: v => DS.angka(v) + '%' } }, tooltip: { y: { formatter: v => DS.persen(v, 2) } },
        });
    }

    const hotel = @json($hotel);
    if (document.querySelector('#chartHotel')) {
        const h = hotel.filter(x => x.jumlah_kamar !== null);
        DS.grafik('#chartHotel', {
            chart: { type: 'bar', height: 320 },
            series: [{ name: 'Kamar', data: h.map(x => Number(x.jumlah_kamar)) }],
            xaxis: { categories: h.map(x => x.nama_wilayah), labels: { formatter: v => DS.angka(v) } },
            plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '65%' } }, colors: ['#0a4b78'],
            dataLabels: { enabled: true, formatter: v => DS.angka(v), style: { colors: ['#fff'] } },
            tooltip: { y: { formatter: v => DS.angka(v) + ' kamar' } },
        });
    }

    const jenis = @json($perJenis);
    if (document.querySelector('#chartJenis')) {
        const WARNA_JENIS = { Alam: '#16a34a', Bahari: '#0891b2', Budaya: '#d4a017', Religi: '#0a4b78', Buatan: '#7c3aed' };
        DS.donut('#chartJenis', Object.keys(jenis), Object.values(jenis),
            { rupiah: false, totalLabel: 'Destinasi', satuan: ' destinasi', colors: Object.keys(jenis).map(k => WARNA_JENIS[k]), height: 320 });
        const desa = @json($perKlasifikasi);
        DS.grafik('#chartDesa', {
            chart: { type: 'bar', height: 320 },
            series: [{ name: 'Desa wisata', data: Object.values(desa) }],
            xaxis: { categories: Object.keys(desa) },
            plotOptions: { bar: { borderRadius: 5, columnWidth: '50%', distributed: true, dataLabels: { position: 'top' } } },
            colors: ['#99f6e4', '#2dd4bf', '#0d9488', '#115e59'], legend: { show: false },
            dataLabels: { enabled: true, offsetY: -18, style: { colors: ['#334155'] } },
            yaxis: { min: 0, labels: { formatter: v => DS.angka(v) } }, tooltip: { y: { formatter: v => DS.angka(v) + ' desa' } },
        });
        const w = @json($destWilayah);
        const urut = Object.keys(jenis);
        DS.grafik('#chartDestWilayah', {
            chart: { type: 'bar', height: 380, stacked: true },
            series: urut.map(j => ({ name: j, data: w.map(x => x.jenis[j] || 0) })),
            xaxis: { categories: w.map(x => x.nama), labels: { rotate: -45, trim: false } },
            colors: urut.map(k => WARNA_JENIS[k]), plotOptions: { bar: { borderRadius: 2, columnWidth: '60%' } },
            yaxis: { min: 0, labels: { formatter: v => DS.angka(v) } }, dataLabels: { enabled: false },
            legend: { position: 'top', horizontalAlign: 'left' }, tooltip: { shared: true, intersect: false, y: { formatter: v => DS.angka(v) + ' destinasi' } },
        });
    }
})();
</script>
@endpush
