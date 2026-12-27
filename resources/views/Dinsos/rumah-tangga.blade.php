@extends('layouts.app')

@push('styles')
    @include('Dinsos._style')
@endpush

@section('content')
@php
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $rt = (int) $keparahan->sum('jumlah_rumah_tangga');
    $berat = (int) $peta->sum('berat');
    $layak = (int) $keparahan->sum('jumlah_layak');
    $terparah = $keparahan->first();
    $pBerat = $rt ? 100 * $berat / $rt : 0;
@endphp
<div class="ds-wrap">
    @include('Dinsos._hero', [
        'judul' => 'Kondisi Rumah Tangga dan PSKS',
        'deskripsi' => 'Tingkat keparahan kondisi rumah tangga per kabupaten/kota dan Potensi serta Sumber Kesejahteraan Sosial (PSKS) yang tersedia di Aceh.',
    ])

    <div class="row g-3">
        <div class="col-xl-3 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-houses-fill', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => 'Rumah Tangga Dinilai', 'nilai' => $n($rt), 'ket' => 'di ' . $keparahan->count() . ' kabupaten/kota'])</div>
        <div class="col-xl-3 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-house-exclamation-fill', 'warna' => '#dc2626', 'warnaBg' => '#fee2e2',
            'label' => 'Kondisi Rumah Berat', 'nilai' => $n($berat) . ' RT', 'ket' => '<b>' . $n($pBerat, 1) . '%</b> dari rumah tangga dinilai', 'persen' => $pBerat])</div>
        <div class="col-xl-3 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-house-check-fill', 'warna' => '#16a34a', 'warnaBg' => '#dcfce7',
            'label' => 'Rumah Layak', 'nilai' => $n($layak) . ' RT', 'ket' => '<b>' . $n($rt ? 100 * $layak / $rt : 0, 1) . '%</b> dari rumah tangga dinilai', 'persen' => $rt ? 100 * $layak / $rt : 0])</div>
        <div class="col-xl-3 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-hand-thumbs-up-fill', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => 'Total PSKS', 'nilai' => $n($psks->sum('jumlah')), 'ket' => $psks->count() . ' jenis potensi kesejahteraan sosial'])</div>
    </div>

    <div class="mt-3">@include('Dinsos._insight')</div>

    <div class="ds-section">Wilayah dengan Kondisi Rumah Paling Parah</div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-map-fill"></i> Peta Persentase Rumah Kondisi Berat</h2>
                        <div class="ds-card-sub">Persentase rumah tangga berkategori Berat/Sangat Berat terhadap rumah tangga dinilai</div>
                    </div>
                    @if ($terparah)<span class="ds-chip red">Terparah: {{ $terparah->kabkota_nama }}</span>@endif
                </div>
                <div id="petaRumah" class="dw-map" data-geojson="{{ asset('js/Penduduk/aceh-kabupaten.geojson') }}"></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-pie-chart-fill"></i> Tingkat Keparahan Rumah</h2>
                        <div class="ds-card-sub">Seluruh rumah tangga dinilai di Aceh</div>
                    </div>
                </div>
                <div id="chartKeparahan"></div>
            </div>
        </div>
        <div class="col-12">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-bar-chart-steps"></i> Komposisi Keparahan Rumah per Kabupaten/Kota</h2>
                        <div class="ds-card-sub">Diurutkan dari persentase rumah berat tertinggi</div>
                    </div>
                </div>
                <div id="chartPerKab"></div>
            </div>
        </div>
    </div>

    <div class="ds-section">Potensi dan Sumber Kesejahteraan Sosial (PSKS)</div>
    <div class="ds-card">
        <div class="ds-card-head">
            <div>
                <h2 class="ds-card-title"><i class="bi bi-hand-thumbs-up-fill"></i> Jumlah PSKS per Jenis</h2>
                <div class="ds-card-sub">Lembaga dan pilar sosial yang mendukung penanganan PPKS di Aceh</div>
            </div>
            <span class="ds-chip">{{ $n($psks->sum('jumlah')) }} PSKS</span>
        </div>
        <div id="chartPsks"></div>
    </div>

</div>
@endsection

@push('scripts')
@include('Dinsos._js')
<script>
(function () {
    DS.peta('petaRumah', @json($peta), {
        label: '% rumah berat', satuan: '%', desimal: 1,
        tooltip: d => `<tr><th>Rumah berat</th><td>${DS.angka(d.berat)}</td></tr><tr><th>Rumah tangga</th><td>${DS.angka(d.rumah_tangga)}</td></tr>`,
    });

    const kep = @json($keparahan->values());
    const sum = (f) => kep.reduce((s, r) => s + f(r), 0);
    const totalKep = {
        'Layak': sum(r => Number(r.jumlah_layak || 0)),
        'Ringan': sum(r => Number(r.jumlah_ringan || 0)),
        'Sedang': sum(r => Number(r.jumlah_sedang || 0)),
        'Berat': sum(r => Number(r.jumlah_berat || 0) + Number(r.jumlah_sangat_berat || 0)),
    };
    const nilaiKep = Object.values(totalKep);
    const WARNA_KEP = ['#16a34a', '#2563eb', '#f59e0b', '#dc2626'];
    DS.grafik('#chartKeparahan', {
        chart: { type: 'donut', height: 400 },
        series: nilaiKep, labels: Object.keys(totalKep), colors: WARNA_KEP,
        legend: { position: 'bottom' }, stroke: { width: 3 },
        dataLabels: { formatter: (v) => DS.angka(v, 0) + '%', dropShadow: { enabled: false } },
        plotOptions: { pie: { donut: { size: '62%', labels: { show: true, value: { fontSize: '22px', fontWeight: 800 },
            total: { show: true, label: 'Rumah tangga', formatter: () => DS.angka(nilaiKep.reduce((a, b) => a + b, 0)) } } } } },
        tooltip: { y: { formatter: v => DS.angka(v) + ' RT' } },
    });

    DS.grafik('#chartPerKab', {
        chart: { type: 'bar', height: 440, stacked: true, stackType: '100%' },
        series: [
            { name: 'Layak', data: kep.map(r => Number(r.jumlah_layak || 0)) },
            { name: 'Ringan', data: kep.map(r => Number(r.jumlah_ringan || 0)) },
            { name: 'Sedang', data: kep.map(r => Number(r.jumlah_sedang || 0)) },
            { name: 'Berat', data: kep.map(r => Number(r.jumlah_berat || 0) + Number(r.jumlah_sangat_berat || 0)) },
        ],
        xaxis: { categories: kep.map(r => DS.pendek(r.kabkota_nama)), labels: { rotate: -45, style: { fontSize: '11px' } } },
        yaxis: { labels: { formatter: v => DS.angka(v, 0) + '%' } },
        plotOptions: { bar: { columnWidth: '66%' } },
        colors: WARNA_KEP, dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left' },
        tooltip: { shared: true, intersect: false, y: { formatter: v => DS.angka(v) + ' RT' } },
    });

    const psks = @json($psks->values());
    DS.grafik('#chartPsks', {
        chart: { type: 'bar', height: 320 },
        series: [{ name: 'Jumlah PSKS', data: psks.map(p => Number(p.jumlah)) }],
        xaxis: { categories: psks.map(p => p.jenis_psks) },
        yaxis: { title: { text: 'Jumlah' } },
        plotOptions: { bar: { distributed: true, borderRadius: 6, columnWidth: '50%', dataLabels: { position: 'top' } } },
        colors: DS.PALET, legend: { show: false },
        dataLabels: { enabled: true, offsetY: -22, style: { colors: ['#0f172a'], fontSize: '12px' } },
    });

})();
</script>
@endpush
