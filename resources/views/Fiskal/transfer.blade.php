@extends('layouts.app')

@push('styles')
    @include('Fiskal._style')
@endpush

@section('content')
@php
    $rk = function ($v) {
        $v = (float) $v; $a = abs($v);
        return $a >= 1e12 ? 'Rp ' . number_format($v / 1e12, 2, ',', '.') . ' T' : ($a >= 1e9 ? 'Rp ' . number_format($v / 1e9, 2, ',', '.') . ' M' : 'Rp ' . number_format($v, 0, ',', '.'));
    };
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
@endphp
<div class="ds-wrap">
    @include('Fiskal._hero', [
        'judul' => 'Pendapatan Transfer dan Dana Otonomi Khusus',
        'deskripsi' => 'Seberapa besar APBA bergantung pada dana dari pemerintah pusat, termasuk Dana Otonomi Khusus yang menjadi ciri khas Aceh.',
    ])

    @if (! $r)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data struktur APBA untuk tahun ini.</div></div>
    @else
    @php $porsiOtsusTransfer = (float) $r->transfer > 0 ? 100 * $r->otsus / $r->transfer : 0; @endphp
    <div class="row g-3">
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-arrow-left-right', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => "Pendapatan Transfer {$tahun}", 'nilai' => $rk($r->transfer), 'ket' => '<b>' . $n($r->rasio_ketergantungan, 1) . '%</b> dari pendapatan', 'persen' => $r->rasio_ketergantungan])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-shield-check', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => 'Dana Otonomi Khusus', 'nilai' => (float) $r->otsus > 0 ? $rk($r->otsus) : '-', 'ket' => '<b>' . $n($porsiOtsusTransfer, 1) . '%</b> dari pendapatan transfer', 'persen' => $porsiOtsusTransfer])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-house-check-fill', 'warna' => '#b8860b', 'warnaBg' => '#fdf4d7',
            'label' => 'Pendapatan Asli Aceh', 'nilai' => $rk($r->pad), 'ket' => '<b>' . $n($r->rasio_kemandirian, 1) . '%</b> dari pendapatan', 'persen' => $r->rasio_kemandirian])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-percent', 'warna' => '#7c3aed', 'warnaBg' => '#ede9fe',
            'label' => 'Perbandingan Transfer : PAD', 'nilai' => ((float) $r->pad > 0 ? $n($r->transfer / $r->pad, 2) : '-') . ' : 1', 'ket' => 'Setiap Rp1 PAD diiringi transfer sebesar ini'])</div>
    </div>

    <div class="mt-3">@include('Fiskal._insight')</div>

    <div class="ds-section">Komposisi Pendapatan {{ $tahun }}</div>
    <div class="row g-3">
        <div class="col-xl-6">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-pie-chart-fill"></i> Rincian Pendapatan Transfer</h2>
                    <div class="ds-card-sub">Dana Otsus dibanding transfer lain dari pemerintah pusat</div>
                </div><span class="ds-chip">{{ $rk($r->transfer) }}</span></div>
                <div id="chartTransfer"></div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-bar-chart-steps"></i> Dana Otsus, PAD, dan Pajak Aceh</h2>
                    <div class="ds-card-sub">Perbandingan besaran sumber pendapatan utama</div>
                </div></div>
                <div id="chartBanding"></div>
            </div>
        </div>
    </div>

    <div class="ds-section">Kebijakan Dana Otonomi Khusus Aceh <small>UU 11/2006 tentang Pemerintahan Aceh, Pasal 183</small></div>
    <div class="ds-card">
        <div class="fs-timeline">
            <div class="fs-phase" style="background:linear-gradient(120deg,#0a4b78,#0f766e)"><small>Tahun ke-1 s.d. ke-15</small><b>2008 &ndash; 2022</b>setara 2% plafon DAU nasional</div>
            <div class="fs-phase" style="background:linear-gradient(120deg,#0f766e,#b8860b)"><small>Tahun ke-16 s.d. ke-20</small><b>2023 &ndash; 2027</b>setara 1% plafon DAU nasional</div>
            <div class="fs-phase" style="background:linear-gradient(120deg,#64748b,#334155)"><small>Setelah tahun ke-20</small><b>2028 &ndash;</b>bergantung pada revisi UU Pemerintahan Aceh</div>
        </div>
        <div class="ds-card-sub mt-3">Dana Otsus digunakan untuk pembangunan dan pemeliharaan infrastruktur, pemberdayaan ekonomi rakyat, pengentasan kemiskinan, serta pendanaan pendidikan, sosial, dan kesehatan.</div>
    </div>

    @if ($tren->count() > 1)
    <div class="ds-section">Perkembangan Antar Tahun</div>
    <div class="ds-card"><div id="chartTren"></div></div>
    @endif
    @endif
</div>
@endsection

@push('scripts')
@include('Fiskal._js')
@if ($r)
<script>
(function () {
    const komposisi = @json($komposisi);
    DS.donut('#chartTransfer', Object.keys(komposisi), Object.values(komposisi), { totalLabel: 'Transfer', colors: ['#0f766e', '#cbd5e1', '#0a4b78', '#d4a017'], height: 360 });

    const r = @json($r);
    const banding = [['Pendapatan Transfer', r.transfer, '#0a4b78'], ['Dana Otonomi Khusus', r.otsus, '#0f766e'], ['Pendapatan Asli Aceh', r.pad, '#d4a017'], ['Pajak Aceh', r.pajak_daerah, '#7c3aed']]
        .filter(b => Number(b[1]) > 0);
    DS.grafik('#chartBanding', {
        chart: { type: 'bar', height: 360 },
        series: [{ name: 'Nilai', data: banding.map(b => Number(b[1])) }],
        xaxis: { categories: banding.map(b => b[0]), labels: { formatter: v => DS.rupiahRingkas(v) } },
        plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '62%', distributed: true, dataLabels: { position: 'top' } } },
        colors: banding.map(b => b[2]), legend: { show: false },
        dataLabels: { enabled: true, offsetX: 60, formatter: v => DS.rupiahRingkas(v), style: { colors: ['#0f172a'], fontSize: '12px' } },
        tooltip: { y: { formatter: v => DS.rupiah(v) } },
    });

    const tren = @json($tren);
    if (tren.length > 1) {
        DS.grafik('#chartTren', {
            chart: { type: 'bar', height: 340, stacked: true },
            series: [{ name: 'PAD', data: tren.map(t => Number(t.pad)) }, { name: 'Transfer', data: tren.map(t => Number(t.transfer)) },
                     { name: 'Lain-lain', data: tren.map(t => Number(t.lain_pendapatan)) }],
            xaxis: { categories: tren.map(t => t.tahun) }, yaxis: { labels: { formatter: v => DS.rupiahRingkas(v) } },
            colors: ['#d4a017', '#0a4b78', '#94a3b8'], dataLabels: { enabled: false }, plotOptions: { bar: { columnWidth: '45%' } },
            tooltip: { y: { formatter: v => DS.rupiah(v) } }, legend: { position: 'top', horizontalAlign: 'left' },
        });
    }
})();
</script>
@endif
@endpush
