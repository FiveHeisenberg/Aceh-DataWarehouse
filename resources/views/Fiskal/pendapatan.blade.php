@extends('layouts.app')

@push('styles')
    @include('Fiskal._style')
@endpush

@section('content')
@php
    $rk = function ($v) {
        $v = (float) $v; $a = abs($v);
        return $a >= 1e12 ? 'Rp ' . number_format($v / 1e12, 2, ',', '.') . ' T' : ($a >= 1e9 ? 'Rp ' . number_format($v / 1e9, 2, ',', '.') . ' M' : ($a >= 1e6 ? 'Rp ' . number_format($v / 1e6, 1, ',', '.') . ' jt' : 'Rp ' . number_format($v, 0, ',', '.')));
    };
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
@endphp
<div class="ds-wrap">
    @include('Fiskal._hero', [
        'judul' => 'Pendapatan dan Pajak Aceh',
        'deskripsi' => 'Target dan realisasi Pendapatan Asli Aceh, pendapatan transfer, serta penerimaan per jenis pajak provinsi.',
    ])

    @if ($kpi['target'] <= 0 && $pajak->isEmpty())
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data pendapatan untuk tahun ini.</div></div>
    @else
    <div class="row g-3">
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-bullseye', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => "Target Pendapatan {$tahun}", 'nilai' => $rk($kpi['target']), 'ket' => $perJenis->count() . ' jenis pendapatan'])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-cash-coin', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => 'Realisasi Pendapatan', 'nilai' => $rk($kpi['realisasi']), 'ket' => 'Capaian <b>' . $n($kpi['persen'], 1) . '%</b> dari target', 'persen' => $kpi['persen']])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-house-check-fill', 'warna' => '#b8860b', 'warnaBg' => '#fdf4d7',
            'label' => 'Realisasi PAD', 'nilai' => $rk($kpi['pad']), 'ket' => '<b>' . $n($kpi['realisasi'] > 0 ? 100 * $kpi['pad'] / $kpi['realisasi'] : 0, 1) . '%</b> dari pendapatan diterima'])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-receipt', 'warna' => '#7c3aed', 'warnaBg' => '#ede9fe',
            'label' => 'Penerimaan Pajak', 'nilai' => $rk($kpi['pajak_realisasi']), 'ket' => 'Capaian <b>' . $n($kpi['persen_pajak'], 1) . '%</b> dari target pajak', 'persen' => $kpi['persen_pajak']])</div>
    </div>

    <div class="mt-3">@include('Fiskal._insight')</div>

    <div class="ds-section">Target dan Realisasi {{ $tahun }} <small>per jenis pendapatan</small></div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-bar-chart-line-fill"></i> Target vs Realisasi</h2>
                    <div class="ds-card-sub">Dikelompokkan menurut kode rekening pendapatan</div>
                </div></div>
                <div id="chartJenis"></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-pie-chart-fill"></i> PAD vs Transfer</h2>
                    <div class="ds-card-sub">Komposisi pendapatan yang sudah diterima</div>
                </div></div>
                <div id="chartKelompok"></div>
            </div>
        </div>
        <div class="col-12">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-graph-up"></i> Realisasi Kumulatif per Bulan</h2>
                    <div class="ds-card-sub">Persentase pendapatan yang sudah diterima dibanding target setahun</div>
                </div></div>
                <div id="chartKurva"></div>
            </div>
        </div>
    </div>

    <div class="ds-section">Pajak Daerah {{ $tahun }} <small>jenis pajak provinsi menurut UU 1/2022</small></div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-receipt-cutoff"></i> Penerimaan per Jenis Pajak</h2>
                    <div class="ds-card-sub">Target dibanding realisasi</div>
                </div><span class="ds-chip">{{ $pajak->count() }} jenis</span></div>
                <div id="chartPajak"></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-percent"></i> Capaian Target Pajak</h2>
                    <div class="ds-card-sub">Persentase realisasi terhadap target</div>
                </div></div>
                <div id="chartCapaian"></div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
@include('Fiskal._js')
<script>
(function () {
    const jenis = @json($perJenis);
    DS.grafik('#chartJenis', {
        chart: { type: 'bar', height: Math.max(300, jenis.length * 58) },
        series: [{ name: 'Target', data: jenis.map(j => j.target) }, { name: 'Realisasi', data: jenis.map(j => j.realisasi) }],
        xaxis: { categories: jenis.map(j => j.nama), tickAmount: 4, labels: { formatter: v => DS.rupiahRingkas(v) } },
        yaxis: { labels: { maxWidth: 260 } },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '70%' } },
        colors: ['#cbd5e1', '#0a4b78'], dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left' },
        tooltip: { shared: true, intersect: false, y: { formatter: v => DS.rupiah(v) } },
    });

    const kelompok = @json($perKelompok);
    DS.donut('#chartKelompok', Object.keys(kelompok), Object.values(kelompok), { totalLabel: 'Diterima', colors: ['#0a4b78', '#d4a017', '#94a3b8'] });

    const kurva = @json($kurva);
    DS.grafik('#chartKurva', {
        chart: { type: 'area', height: 300 },
        series: [{ name: 'Realisasi kumulatif', data: kurva.map(k => k.persen) }],
        xaxis: { categories: kurva.map(k => DS.NAMA_BULAN[k.bulan - 1]) },
        yaxis: { min: 0, max: 100, tickAmount: 5, labels: { formatter: v => DS.angka(v) + '%' } },
        colors: ['#0f766e'], stroke: { width: 3, curve: 'smooth' }, fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: .05 } },
        dataLabels: { enabled: true, formatter: v => DS.angka(v, 1) + '%', style: { fontSize: '11px' } },
        tooltip: { y: { formatter: (v, o) => DS.angka(v, 1) + '% (' + DS.rupiahRingkas(kurva[o.dataPointIndex].realisasi) + ')' } },
    });

    const pajak = @json($pajak);
    DS.grafik('#chartPajak', {
        chart: { type: 'bar', height: Math.max(280, pajak.length * 56) },
        series: [{ name: 'Target', data: pajak.map(p => p.target) }, { name: 'Realisasi', data: pajak.map(p => p.realisasi) }],
        xaxis: { categories: pajak.map(p => p.nama), tickAmount: 4, labels: { formatter: v => DS.rupiahRingkas(v) } },
        yaxis: { labels: { maxWidth: 260 } },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '70%' } },
        colors: ['#e9d8a6', '#7c3aed'], dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left' },
        tooltip: { shared: true, intersect: false, y: { formatter: v => DS.rupiah(v) } },
    });
    DS.grafik('#chartCapaian', {
        chart: { type: 'bar', height: Math.max(280, pajak.length * 56) },
        series: [{ name: 'Capaian', data: pajak.map(p => p.persen) }],
        xaxis: { categories: pajak.map(p => p.nama), max: 100, labels: { formatter: v => DS.angka(v) + '%' } },
        yaxis: { labels: { maxWidth: 180 } },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%', dataLabels: { position: 'top' } } },
        colors: ['#0f766e'], dataLabels: { enabled: true, offsetX: 26, formatter: v => DS.angka(v, 1) + '%', style: { colors: ['#0f172a'] } },
        tooltip: { y: { formatter: v => DS.angka(v, 2) + '%' } },
    });
})();
</script>
@endpush
