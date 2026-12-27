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
        'judul' => 'Kebudayaan Aceh',
        'deskripsi' => 'Warisan budaya takbenda, cagar budaya, sanggar seni, dan pengunjung museum yang dikelola Dinas Kebudayaan dan Pariwisata Aceh.',
        'labelTahun' => 'Tahun data museum',
    ])

    <div class="row g-3">
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-music-note-beamed', 'warna' => '#7c3aed', 'warnaBg' => '#ede9fe',
            'label' => 'Warisan Budaya Takbenda', 'nilai' => $n($wbtb['total']), 'ket' => $wbtb['total'] ? 'Karya budaya sejak 2013, <b>+' . $n($wbtb['akhir']) . '</b> pada ' . $wbtb['tahun_akhir'] : 'Belum ada data'])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-bank', 'warna' => '#b8860b', 'warnaBg' => '#fdf4d7',
            'label' => 'Cagar Budaya Tercatat', 'nilai' => $n($cagar['total']), 'ket' => '<b>' . $n($cagar['nasional']) . '</b> berperingkat nasional',
            'persen' => $cagar['total'] ? 100 * $cagar['nasional'] / $cagar['total'] : 0])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-people-fill', 'warna' => '#0891b2', 'warnaBg' => '#cffafe',
            'label' => 'Sanggar Seni', 'nilai' => $n($sanggar['total']), 'ket' => $sanggar['total'] ? 'Terbanyak bidang <b>' . e(strtolower($sanggar['bidang']->keys()->first())) . '</b>' : 'Belum ada data'])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-building', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => 'Pengunjung Museum' . ($tahun ? " {$tahun}" : ''), 'nilai' => $n($museum['total']),
            'ket' => $museum['pertumbuhan'] === null ? 'Museum Tsunami Aceh dan Museum Aceh'
                : (($museum['pertumbuhan'] >= 0 ? '<span style="color:#16a34a">&#9650; ' : '<span style="color:#dc2626">&#9660; ') . $n(abs($museum['pertumbuhan']), 1) . '%</span> dari tahun lalu')])</div>
    </div>

    <div class="mt-3">@include('Pariwisata._insight')</div>

    {{-- ===================== WBTb ===================== --}}
    <div class="ds-section">Warisan Budaya Takbenda <small>karya budaya Aceh yang ditetapkan sebagai WBTb Indonesia</small></div>
    @if ($wbtb['total'] == 0)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data warisan budaya takbenda.</div></div>
    @else
    <div class="row g-3">
        <div class="col-xl-7"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-bar-chart-fill"></i> Penetapan WBTb per Tahun</h2>
            <div class="ds-card-sub">Jumlah karya budaya yang ditetapkan tiap tahun</div></div></div>
            <div id="chartWbtbTahun"></div>
        </div></div>
        <div class="col-xl-5"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-pie-chart-fill"></i> WBTb per Domain</h2>
            <div class="ds-card-sub">Lima domain warisan budaya takbenda</div></div></div>
            <div id="chartWbtbDomain"></div>
        </div></div>
    </div>
    @endif

    {{-- ===================== CAGAR BUDAYA ===================== --}}
    <div class="ds-section">Cagar Budaya <small>kategori dan peringkat menurut UU 11/2010</small></div>
    @if ($cagar['total'] == 0)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data cagar budaya.</div></div>
    @else
    <div class="row g-3">
        <div class="col-xl-5"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-pie-chart-fill"></i> Cagar Budaya per Kategori</h2>
            <div class="ds-card-sub">Benda, bangunan, struktur, situs, dan kawasan</div></div></div>
            <div id="chartKategori"></div>
        </div></div>
        <div class="col-xl-7"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-geo-alt-fill"></i> Cagar Budaya per Kabupaten/Kota</h2>
            <div class="ds-card-sub">Jumlah objek yang tercatat di tiap daerah</div></div></div>
            <div id="chartCagarWilayah"></div>
        </div></div>
    </div>
    @endif

    {{-- ===================== MUSEUM ===================== --}}
    <div class="ds-section">Pengunjung Museum {{ $tahun }} <small>UPTD Museum Tsunami Aceh dan UPTD Museum Aceh</small></div>
    @if ($museum['total'] == 0)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data pengunjung museum.</div></div>
    @else
    <div class="ds-card">
        <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-graph-up"></i> Pengunjung Museum per Bulan</h2>
        <div class="ds-card-sub">Jumlah pengunjung tiap museum</div></div>
        @if ($rasio)<span class="ds-chip">Rasio pengunjung {{ $rasio->tahun }}: {{ $n($rasio->realisasi, 2) }}</span>@endif</div>
        <div id="chartMuseum"></div>
    </div>
    @endif

    {{-- ===================== SANGGAR ===================== --}}
    <div class="ds-section">Sanggar Seni <small>dibina Bidang Bahasa dan Seni serta UPTD Taman Seni dan Budaya</small></div>
    @if ($sanggar['total'] == 0)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data sanggar seni.</div></div>
    @else
    <div class="row g-3">
        <div class="col-xl-5"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-pie-chart-fill"></i> Sanggar per Bidang Seni</h2>
            <div class="ds-card-sub">Tari, musik, teater, seni rupa, sastra, dan campuran</div></div></div>
            <div id="chartSanggarBidang"></div>
        </div></div>
        <div class="col-xl-7"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-geo-alt"></i> Sanggar per Kabupaten/Kota</h2>
            <div class="ds-card-sub">Sepuluh daerah dengan sanggar terbanyak</div></div></div>
            <div id="chartSanggarWilayah"></div>
        </div></div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
@include('Pariwisata._js')
<script>
(function () {
    const barH = (sel, data, nama, warna, satuan, tinggi) => DS.grafik(sel, {
        chart: { type: 'bar', height: tinggi || 340 },
        series: [{ name: nama, data: Object.values(data) }],
        xaxis: { categories: Object.keys(data) },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '65%' } }, colors: [warna],
        dataLabels: { enabled: true, style: { colors: ['#fff'] } }, tooltip: { y: { formatter: v => DS.angka(v) + satuan } },
    });

    const wTahun = @json($wbtb['tahun']);
    if (document.querySelector('#chartWbtbTahun')) {
        DS.grafik('#chartWbtbTahun', {
            chart: { type: 'bar', height: 340 },
            series: [{ name: 'Karya budaya', data: Object.values(wTahun) }],
            xaxis: { categories: Object.keys(wTahun) },
            colors: ['#7c3aed'],
            dataLabels: { enabled: true, offsetY: -18, style: { colors: ['#334155'] } },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '55%', dataLabels: { position: 'top' } } },
            yaxis: { min: 0, labels: { formatter: v => DS.angka(v) } }, tooltip: { y: { formatter: v => DS.angka(v) + ' karya' } },
        });
        const dom = @json($wbtb['domain']);
        const WARNA_DOM = { 'Seni Pertunjukan': '#db2777', 'Tradisi dan Ekspresi Lisan': '#7c3aed', 'Adat Istiadat, Ritus, dan Perayaan': '#d4a017',
            'Keterampilan dan Kemahiran Kerajinan Tradisional': '#0f766e', 'Pengetahuan dan Kebiasaan mengenai Alam Semesta': '#0a4b78', 'Belum Diketahui': '#94a3b8' };
        DS.donut('#chartWbtbDomain', Object.keys(dom), Object.values(dom),
            { rupiah: false, totalLabel: 'Karya budaya', satuan: ' karya', colors: Object.keys(dom).map(k => WARNA_DOM[k] || '#94a3b8'), height: 360 });
    }

    const kat = @json($cagar['kategori']);
    if (document.querySelector('#chartKategori')) {
        const WARNA_KAT = { Situs: '#d4a017', Bangunan: '#0a4b78', Struktur: '#0f766e', Benda: '#7c3aed', Kawasan: '#dc2626' };
        DS.donut('#chartKategori', Object.keys(kat), Object.values(kat),
            { rupiah: false, totalLabel: 'Cagar budaya', satuan: ' objek', colors: Object.keys(kat).map(k => WARNA_KAT[k] || '#94a3b8'), height: 340 });
        barH('#chartCagarWilayah', @json($cagar['wilayah']), 'Cagar budaya', '#b8860b', ' objek');
    }

    const mus = @json($grafikMuseum);
    if (document.querySelector('#chartMuseum')) {
        DS.grafik('#chartMuseum', {
            chart: { type: 'area', height: 320 },
            series: Object.keys(mus).map(k => ({ name: k, data: mus[k] })),
            xaxis: { categories: DS.NAMA_BULAN }, colors: ['#0a4b78', '#d4a017'],
            stroke: { width: 3, curve: 'smooth' }, fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: .05 } },
            yaxis: { min: 0, labels: { formatter: v => DS.angka(v) } }, dataLabels: { enabled: false },
            legend: { position: 'top', horizontalAlign: 'left' }, tooltip: { shared: true, y: { formatter: v => v === null ? '-' : DS.angka(v) + ' orang' } },
        });
    }

    const bid = @json($sanggar['bidang']);
    if (document.querySelector('#chartSanggarBidang')) {
        DS.donut('#chartSanggarBidang', Object.keys(bid), Object.values(bid), { rupiah: false, totalLabel: 'Sanggar', satuan: ' sanggar', height: 340 });
        const w = @json($sanggar['wilayah']->take(10));
        barH('#chartSanggarWilayah', w, 'Sanggar', '#0891b2', ' sanggar');
    }
})();
</script>
@endpush
