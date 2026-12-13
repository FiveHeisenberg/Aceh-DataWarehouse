@extends('layouts.app')

@push('styles')
    @include('Dinsos._style')
@endpush

@section('content')
@php
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $totalPpks = $perKategori->sum();
    $nKategori = (int) ($perKategori[$kategori] ?? 0);
    $teratas = $peta->first();
    $wilayahAda = $peta->where('jumlah', '>', 0)->count();
    $filterKategori = '<form method="GET" class="mt-2"><label class="form-label d-block">Kategori PPKS</label>'
        . '<select name="kategori" class="form-select" onchange="this.form.submit()">'
        . $kategoriList->map(fn ($k) => '<option value="' . e($k) . '"' . ($k === $kategori ? ' selected' : '') . '>' . e($k) . '</option>')->implode('')
        . '</select></form>';
@endphp
<div class="ds-wrap">
    @include('Dinsos._hero', [
        'judul' => 'Pemerlu Pelayanan Kesejahteraan Sosial (PPKS)',
        'deskripsi' => 'Sebaran PPKS per kategori dan per kabupaten/kota di Aceh. Pilih kategori untuk melihat peta dan peringkat wilayahnya.',
        'filterLain' => $filterKategori,
    ])

    <div class="row g-3">
        <div class="col-xl-3 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-people-fill', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => 'Total PPKS', 'nilai' => $n($totalPpks) . ' orang', 'ket' => $perKategori->count() . ' kategori'])</div>
        <div class="col-xl-3 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-person-fill-exclamation', 'warna' => '#7c3aed', 'warnaBg' => '#ede9fe',
            'label' => $kategori, 'nilai' => $n($nKategori) . ' orang', 'ket' => '<b>' . $n($totalPpks ? 100 * $nKategori / $totalPpks : 0, 1) . '%</b> dari total PPKS', 'persen' => $totalPpks ? 100 * $nKategori / $totalPpks : 0])</div>
        <div class="col-xl-3 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-geo-alt-fill', 'warna' => '#dc2626', 'warnaBg' => '#fee2e2',
            'label' => 'Wilayah Terbanyak', 'nilai' => $n($teratas['jumlah'] ?? 0) . ' orang', 'ket' => e($teratas['nama'] ?? '-')])</div>
        <div class="col-xl-3 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-pin-map-fill', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => 'Cakupan Wilayah', 'nilai' => $wilayahAda . ' / ' . $peta->count(), 'ket' => 'kab/kota punya data ' . e(strtolower($kategori)), 'persen' => $peta->count() ? 100 * $wilayahAda / $peta->count() : 0])</div>
    </div>

    <div class="mt-3">@include('Dinsos._insight')</div>

    <div class="ds-section">Peta Kategori PPKS per Wilayah</div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-map-fill"></i> Peta Persebaran: {{ $kategori }}</h2>
                        <div class="ds-card-sub">Arahkan kursor ke wilayah untuk melihat rincian semua kategori</div>
                    </div>
                    <span class="ds-chip">{{ $n($nKategori) }} orang</span>
                </div>
                <div id="petaPpks" class="dw-map" data-geojson="{{ asset('js/Penduduk/aceh-kabupaten.geojson') }}"></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-pie-chart-fill"></i> Komposisi Kategori</h2>
                        <div class="ds-card-sub">Klasifikasi Permensos No. 8 Tahun 2012</div>
                    </div>
                </div>
                <div id="chartKategori"></div>
            </div>
        </div>
        <div class="col-12">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-bar-chart-steps"></i> Komposisi Kategori PPKS di Setiap Kabupaten/Kota</h2>
                        <div class="ds-card-sub">Jumlah orang per kategori, diurutkan dari total PPKS terbanyak. Klik nama kategori di legenda untuk menyembunyikan/menampilkan.</div>
                    </div>
                </div>
                <div id="chartPerKab"></div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
@include('Dinsos._js')
<script>
(function () {
    const peta = @json($peta);
    DS.peta('petaPpks', peta, {
        label: @json($kategori), satuan: ' orang',
        tooltip: d => `<tr><th>Total PPKS</th><td>${DS.angka(d.total)}</td></tr>` +
            Object.entries(d.rincian || {}).sort((a, b) => b[1] - a[1]).map(([k, v]) => `<tr><th>· ${k}</th><td>${DS.angka(v)}</td></tr>`).join(''),
    });

    const perKategori = @json($perKategori);
    const kategori = Object.keys(perKategori);
    const nilai = Object.values(perKategori);
    DS.grafik('#chartKategori', {
        chart: { type: 'donut', height: 420 },
        series: nilai, labels: kategori, colors: DS.PALET,
        legend: { position: 'bottom' }, stroke: { width: 2 },
        dataLabels: { formatter: (v) => DS.angka(v, 0) + '%', dropShadow: { enabled: false } },
        plotOptions: { pie: { donut: { size: '60%', labels: { show: true, value: { fontSize: '22px', fontWeight: 800 },
            total: { show: true, label: 'Total PPKS', formatter: () => DS.angka(nilai.reduce((a, b) => a + b, 0)) } } } } },
        tooltip: { y: { formatter: v => DS.angka(v) + ' orang' } },
    });

    const perKab = [...peta].sort((a, b) => b.total - a.total);
    DS.grafik('#chartPerKab', {
        chart: { type: 'bar', height: 460, stacked: true },
        series: kategori.map(k => ({ name: k, data: perKab.map(d => Number((d.rincian || {})[k] || 0)) })),
        xaxis: { categories: perKab.map(d => DS.pendek(d.nama)), labels: { rotate: -45, style: { fontSize: '11px' } } },
        yaxis: { title: { text: 'Jumlah orang' } },
        plotOptions: { bar: { columnWidth: '62%', borderRadius: 2 } },
        colors: DS.PALET, dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left' },
        tooltip: { shared: true, intersect: false, y: { formatter: v => DS.angka(v) + ' orang' } },
    });

})();
</script>
@endpush
