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
        'judul' => 'Pengadaan Barang/Jasa dan Aset Aceh',
        'deskripsi' => 'Paket pengadaan yang dibiayai APBA, nilai kontrak dibanding pagu, serta jumlah, nilai, dan kondisi aset tetap Pemerintah Aceh.',
    ])

    <div class="row g-3">
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-box-seam', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => "Paket Pengadaan {$tahun}", 'nilai' => $n($kpi['paket']) . ' paket', 'ket' => 'Pagu ' . $rk($kpi['pagu'])])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-file-earmark-check-fill', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => 'Nilai Kontrak', 'nilai' => $rk($kpi['kontrak']), 'ket' => 'Paket berstatus kontrak, berjalan, atau selesai'])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-piggy-bank-fill', 'warna' => '#16a34a', 'warnaBg' => '#dcfce7',
            'label' => 'Selisih Kontrak dari Pagu', 'nilai' => $n($kpi['efisiensi'], 1) . '%', 'ket' => 'Hemat ' . $rk($kpi['pagu_terkontrak'] - $kpi['kontrak']), 'persen' => $kpi['efisiensi']])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-buildings-fill', 'warna' => '#b8860b', 'warnaBg' => '#fdf4d7',
            'label' => 'Nilai Aset Tetap', 'nilai' => $rk($kpi['aset_nilai']), 'ket' => $n($kpi['aset_jumlah']) . ' aset &middot; <b>' . $n($kpi['aset_rusak_berat'], 1) . '%</b> rusak berat'])</div>
    </div>

    <div class="mt-3">@include('Fiskal._insight')</div>

    <div class="ds-section">Pengadaan Barang/Jasa {{ $tahun }}</div>
    @if ($kpi['paket'] <= 0)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data paket pengadaan untuk tahun ini.</div></div>
    @else
    <div class="row g-3">
        <div class="col-xl-4">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-diagram-2-fill"></i> Metode Pengadaan</h2>
                    <div class="ds-card-sub">Jumlah paket per metode</div>
                </div></div>
                <div id="chartMetode"></div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-list-check"></i> Tahapan Paket</h2>
                    <div class="ds-card-sub">Posisi terakhir setiap paket pengadaan</div>
                </div></div>
                <div id="chartStatus"></div>
            </div>
        </div>
        <div class="col-12">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-building"></i> Pagu dan Nilai Kontrak per SKPA</h2>
                    <div class="ds-card-sub">Diurutkan dari pagu terbesar</div>
                </div></div>
                <div id="chartSkpa"></div>
            </div>
        </div>
    </div>
    @endif

    <div class="ds-section">Aset Tetap Pemerintah Aceh <small>posisi terkini, aset yang sudah dihapus tidak dihitung</small></div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-bar-chart-fill"></i> Nilai Perolehan per Jenis Aset</h2>
                    <div class="ds-card-sub">Nilai saat aset diperoleh</div>
                </div></div>
                <div id="chartAset"></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-heart-pulse-fill"></i> Kondisi Aset</h2>
                    <div class="ds-card-sub">Jumlah aset per kondisi</div>
                </div></div>
                <div id="chartKondisi"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('Fiskal._js')
<script>
(function () {
    const metode = @json($metode);
    DS.donut('#chartMetode', Object.keys(metode), Object.values(metode), { totalLabel: 'Paket', rupiah: false, satuan: ' paket', height: 330 });

    const status = @json($status);
    const warnaStatus = { 'Persiapan': '#94a3b8', 'Proses Pemilihan': '#f59e0b', 'Kontrak': '#2563eb', 'Berjalan': '#0891b2', 'Selesai': '#16a34a', 'Dibatalkan': '#dc2626', 'Belum Ada Kontrak': '#cbd5e1' };
    DS.grafik('#chartStatus', {
        chart: { type: 'bar', height: 330 },
        series: [{ name: 'Paket', data: Object.values(status) }],
        xaxis: { categories: Object.keys(status) },
        plotOptions: { bar: { borderRadius: 5, columnWidth: '50%', distributed: true, dataLabels: { position: 'top' } } },
        colors: Object.keys(status).map(s => warnaStatus[s] || '#0a4b78'), legend: { show: false },
        dataLabels: { enabled: true, offsetY: -20, style: { colors: ['#0f172a'] } },
        tooltip: { y: { formatter: v => DS.angka(v) + ' paket' } },
    });

    const skpa = @json($perSkpa);
    DS.grafik('#chartSkpa', {
        chart: { type: 'bar', height: 320 },
        series: [{ name: 'Pagu', data: skpa.map(s => s.pagu) }, { name: 'Nilai kontrak', data: skpa.map(s => s.kontrak) }],
        xaxis: { categories: skpa.map(s => DS.pendek(s.nama)) }, yaxis: { labels: { formatter: v => DS.rupiahRingkas(v) } },
        colors: ['#cbd5e1', '#0a4b78'], plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } }, dataLabels: { enabled: false },
        legend: { position: 'top', horizontalAlign: 'left' }, tooltip: { shared: true, intersect: false, y: { formatter: v => DS.rupiah(v) } },
    });

    const aset = @json($asetJenis);
    DS.grafik('#chartAset', {
        chart: { type: 'bar', height: Math.max(300, aset.length * 60) },
        series: [{ name: 'Nilai perolehan', data: aset.map(a => a.nilai) }],
        xaxis: { categories: aset.map(a => a.nama), tickAmount: 4, labels: { formatter: v => DS.rupiahRingkas(v) } },
        plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '62%', dataLabels: { position: 'top' } } },
        fill: { type: 'gradient', gradient: { shade: 'light', type: 'horizontal', gradientToColors: ['#0f766e'], stops: [0, 100] } },
        colors: ['#0a4b78'], dataLabels: { enabled: true, offsetX: 52, formatter: v => DS.rupiahRingkas(v), style: { colors: ['#0f172a'], fontSize: '12px' } },
        tooltip: { y: { formatter: (v, o) => DS.rupiah(v) + ' (' + DS.angka(aset[o.dataPointIndex].jumlah) + ' aset)' } },
    });

    const kondisi = @json($asetKondisi);
    DS.donut('#chartKondisi', Object.keys(kondisi), Object.values(kondisi), { totalLabel: 'Aset', rupiah: false, satuan: ' aset', colors: ['#16a34a', '#f59e0b', '#dc2626'], height: 330 });
})();
</script>
@endpush
