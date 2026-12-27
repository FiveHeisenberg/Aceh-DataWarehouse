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
        'judul' => 'Ekonomi Kreatif Aceh' . ($tahun ? " {$tahun}" : ''),
        'deskripsi' => 'Usaha ekonomi kreatif masyarakat Aceh di 17 subsektor, tenaga kerja yang diserapnya, dan sebarannya di kabupaten/kota.',
        'labelTahun' => 'Tahun data',
    ])

    {{-- ===================== EKONOMI KREATIF ===================== --}}
    <div class="ds-section" style="margin-top:.5rem">Ekonomi Kreatif {{ $tahun }} <small>17 subsektor ekonomi kreatif (Perpres 142/2018)</small></div>
    @if ($kpi['usaha'] == 0)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data ekonomi kreatif.</div></div>
    @else
    <div class="row g-3">
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-shop', 'warna' => '#7c3aed', 'warnaBg' => '#ede9fe',
            'label' => "Usaha Ekraf {$tahun}", 'nilai' => $n($kpi['usaha']),
            'ket' => $kpi['pertumbuhan'] === null ? 'Jumlah unit usaha' : (($kpi['pertumbuhan'] >= 0 ? '<span style="color:#16a34a">&#9650; ' : '<span style="color:#dc2626">&#9660; ') . $n(abs($kpi['pertumbuhan']), 1) . '%</span> dari tahun lalu')])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-person-workspace', 'warna' => '#0891b2', 'warnaBg' => '#cffafe',
            'label' => 'Tenaga Kerja Ekraf', 'nilai' => $n($kpi['tenaga_kerja']), 'ket' => 'Orang yang bekerja di usaha ekraf'])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-trophy-fill', 'warna' => '#dc2626', 'warnaBg' => '#fee2e2',
            'label' => 'Subsektor Terbesar', 'nilai' => $kpi['top']->nama ?? '-', 'ket' => '<b>' . $n($kpi['porsi_top'], 1) . '%</b> dari seluruh usaha', 'persen' => $kpi['porsi_top']])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-people', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => 'Tenaga Kerja per Usaha', 'nilai' => $n($kpi['tk_per_usaha'], 1), 'ket' => 'Rata-rata orang per unit usaha'])</div>
    </div>

    <div class="mt-3">@include('Pariwisata._insight')</div>

    <div class="row g-3">
        <div class="col-xl-7"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-bar-chart-fill"></i> Usaha dan Tenaga Kerja per Subsektor</h2>
            <div class="ds-card-sub">Diurutkan dari jumlah usaha terbanyak</div></div></div>
            <div id="chartSubsektor"></div>
        </div></div>
        <div class="col-xl-5"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-geo-alt"></i> Usaha Ekraf per Kabupaten/Kota</h2>
            <div class="ds-card-sub">Sepuluh daerah dengan usaha terbanyak</div></div></div>
            <div id="chartEkrafWilayah"></div>
        </div></div>
    </div>

    @if ($trenEkraf->count() > 1)
    <div class="ds-card mt-3">
        <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-graph-up-arrow"></i> Perkembangan Ekonomi Kreatif</h2>
        <div class="ds-card-sub">Jumlah usaha dan tenaga kerja per tahun</div></div></div>
        <div id="chartTrenEkraf"></div>
    </div>
    @endif
    @endif
</div>
@endsection

@push('scripts')
@include('Pariwisata._js')
<script>
(function () {
    const sub = @json($perSubsektor);
    if (sub.length && document.querySelector('#chartSubsektor')) {
        DS.grafik('#chartSubsektor', {
            chart: { type: 'bar', height: 560 },
            series: [{ name: 'Jumlah usaha', data: sub.map(x => x.usaha) }, { name: 'Tenaga kerja', data: sub.map(x => x.tenaga_kerja) }],
            xaxis: { categories: sub.map(x => x.nama), labels: { formatter: v => DS.angka(v) } },
            plotOptions: { bar: { horizontal: true, borderRadius: 3, barHeight: '75%' } }, colors: ['#7c3aed', '#0891b2'],
            dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left' },
            tooltip: { y: { formatter: v => DS.angka(v) } },
        });
        const w = @json($perWilayah->take(10));
        DS.grafik('#chartEkrafWilayah', {
            chart: { type: 'bar', height: 560 },
            series: [{ name: 'Jumlah usaha', data: w.map(x => x.usaha) }],
            xaxis: { categories: w.map(x => x.nama), labels: { formatter: v => DS.angka(v) } },
            plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '65%' } }, colors: ['#7c3aed'],
            dataLabels: { enabled: true, formatter: v => DS.angka(v), style: { colors: ['#fff'] } },
            tooltip: { y: { formatter: v => DS.angka(v) + ' usaha' } },
        });
    }

    const tren = @json($trenEkraf);
    if (tren.length > 1 && document.querySelector('#chartTrenEkraf')) {
        DS.grafik('#chartTrenEkraf', {
            chart: { type: 'line', height: 300 },
            series: [{ name: 'Jumlah usaha', type: 'column', data: tren.map(t => Number(t.usaha)) },
                     { name: 'Tenaga kerja', type: 'line', data: tren.map(t => Number(t.tenaga_kerja)) }],
            labels: tren.map(t => String(t.tahun)), colors: ['#7c3aed', '#0891b2'],
            stroke: { width: [0, 3] }, markers: { size: [0, 5] }, plotOptions: { bar: { borderRadius: 4, columnWidth: '40%' } },
            yaxis: [{ min: 0, title: { text: 'Usaha' }, labels: { formatter: v => DS.angka(v) } }, { min: 0, opposite: true, title: { text: 'Tenaga kerja' }, labels: { formatter: v => DS.angka(v) } }],
            dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left' }, tooltip: { shared: true, y: { formatter: v => DS.angka(v) } },
        });
    }
})();
</script>
@endpush
