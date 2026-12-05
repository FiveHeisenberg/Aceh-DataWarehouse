@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    @include('Sda-Lingkungan.partials.styles')

    <div class="container-fluid py-3">

        <div class="d-flex justify-content-between align-items-start mb-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Home</a></li>
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">SDA &amp; Lingkungan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Timbulan &amp; Sampah</li>
                </ol>
            </nav>
            <select id="filterTahun" class="form-select form-select-sm w-auto">
                @forelse ($tahunList as $t)
                    <option value="{{ $t }}" @selected((int) $t === (int) $tahun)>{{ $t }}</option>
                @empty
                    <option value="{{ $tahun }}">{{ $tahun }}</option>
                @endforelse
            </select>
        </div>

        <h2 class="fw-bold mb-1">Timbulan &amp; Sampah</h2>
        <p class="sda-note mb-3">
            Volume timbulan tahun {{ $tahun }} dibandingkan kapasitas fasilitas aktif.
            Wilayah bertanda prioritas adalah yang volumenya melampaui kapasitas.
        </p>

        {{-- KPI --}}
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Total Timbulan Sampah</div>
                        <div class="kpi-value">{{ number_format($totalTimbulan, 1, ',', '.') }} <span class="fs-6 fw-semibold text-muted">Ton</span></div>
                        <div class="kpi-sub">Volume masuk fasilitas, {{ $tahun }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#e6f5f1;color:#0e7c6b;"><i class="bi bi-trash3"></i></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Kapasitas Maksimal</div>
                        <div class="kpi-value">{{ number_format($kapasitasAktif, 1, ',', '.') }} <span class="fs-6 fw-semibold text-muted">Ton</span></div>
                        <div class="kpi-sub">{{ $fasilitasAktif }} fasilitas aktif &middot; {{ $fasilitasNon }} non-aktif</div>
                    </div>
                    <span class="kpi-icon" style="background:#e8eefb;color:#2f6fed;"><i class="bi bi-box-seam"></i></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Utilisasi Kapasitas</div>
                        <div class="kpi-value">{{ number_format($utilisasi, 1, ',', '.') }}<span class="fs-6 fw-semibold text-muted">%</span></div>
                        <div class="kpi-sub">{{ $wilayahPrioritas }} wilayah melebihi kapasitas</div>
                    </div>
                    <span class="kpi-icon" style="background:#fdf1e3;color:#c2761a;"><i class="bi bi-speedometer2"></i></span>
                </div>
            </div>
        </div>

        {{-- Peta + tren --}}
        <div class="row g-3 mb-3">
            <div class="col-lg-7">
                <div class="sda-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h6 class="fw-bold mb-0">Sebaran Volume Timbulan per Kabupaten/Kota</h6>
                        <div class="d-flex align-items-center gap-2">
                            <span class="sda-note">{{ $tahun }}</span>
                            @if (count($petaVolume))
                                <button type="button" class="sda-expand-btn" data-map-expand="petaTimbulan"
                                        title="Perbesar peta" aria-label="Perbesar peta">
                                    <i class="bi bi-arrows-fullscreen"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                    <div class="text-muted small mb-2">Volume masuk fasilitas (ton) — warna makin gelap makin besar</div>
                    @if (count($petaVolume))
                        <div id="petaTimbulan" data-geojson="{{ asset('js/Penduduk/aceh-kabupaten.geojson') }}"></div>
                    @else
                        <div class="sda-empty">Belum ada volume timbulan untuk tahun {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-peta-volume">@json($petaVolume)</script>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Tren Timbulan Sampah</h6>
                    <div class="text-muted small mb-2">Total volume masuk per tahun (ton)</div>
                    @if (count($tren['tahun']))
                        <div id="chartTrenSampah" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Data tren belum tersedia.</div>
                    @endif
                    <script type="application/json" id="data-tren-sampah">@json($tren)</script>
                </div>
            </div>
        </div>

        {{-- Bar + donut --}}
        <div class="row g-3 mb-4">
            <div class="col-lg-7">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Timbulan vs Kapasitas Maksimal</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; 8 kabupaten/kota dengan volume terbesar (ton)</div>
                    @if (count($perKabupaten))
                        <div id="chartVolumeKapasitas" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada data kapasitas untuk tahun {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-volume-kapasitas">@json($perKabupaten)</script>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Komposisi Jenis Sampah</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; klik irisan untuk detail wilayah</div>
                    @if (count($komposisi))
                        <div id="chartKomposisiSampah" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada komposisi jenis sampah untuk tahun {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-komposisi-sampah">@json($komposisi)</script>
                    <script type="application/json" id="data-detail-komposisi">@json($detailKomposisi)</script>
                </div>
            </div>
        </div>

        {{-- Rekap per wilayah --}}
        @php
            $fmt1 = fn ($n) => number_format((float) $n, 1, ',', '.');
            $fmtInt = fn ($n) => number_format((float) $n, 0, ',', '.');
        @endphp
        <div class="sec-title">Timbulan &amp; Kapasitas Sampah Per Wilayah</div>
        <div class="prod-panel mb-4">
            <div class="table-responsive">
                <table class="table tbl-prod">
                    <thead>
                        <tr>
                            <th>Wilayah</th>
                            <th class="num">Timbulan Sampah</th>
                            <th class="num">Kapasitas Fasilitas</th>
                            <th class="num">Utilisasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekapWilayah as $r)
                            <tr>
                                <td>{{ $r['wilayah'] }}</td>
                                <td class="num">{{ $fmt1($r['timbulan_ton']) }} ton</td>
                                <td class="num">{{ $fmt1($r['kapasitas_ton']) }} ton</td>
                                <td class="num">{{ $fmt1($r['utilisasi_persen']) }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">Belum ada data timbulan sampah untuk tahun {{ $tahun }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Shared drill-down modal (self-contained, no Bootstrap dependency) --}}
        @include('Sda-Lingkungan.partials.drill-modal')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);
            const num = (n) => Number(n).toLocaleString('id-ID');
            const shortName = (s) => String(s).replace(/^Kabupaten\s+/i, 'Kab. ').replace(/^Kota\s+/i, '');

            const filterTahun = $('filterTahun');
            if (filterTahun) {
                filterTahun.addEventListener('change', function () {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tahun', this.value);
                    window.location.href = url.toString();
                });
            }

            const base = {
                chart: { toolbar: { show: false }, fontFamily: 'Segoe UI, sans-serif' },
                dataLabels: { enabled: false },
                grid: { borderColor: '#eef1f4', strokeDashArray: 4 },
                tooltip: { theme: 'light' },
            };

            const trenEl = $('chartTrenSampah');
            if (trenEl) {
                const tren = JSON.parse($('data-tren-sampah').textContent);
                new ApexCharts(trenEl, {
                    ...base,
                    series: [{ name: 'Volume', data: tren.volume }],
                    chart: { ...base.chart, type: 'area', height: 300 },
                    colors: ['#0e7c6b'],
                    stroke: { curve: 'smooth', width: 2.5 },
                    fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: .05 } },
                    xaxis: { categories: tren.tahun },
                    yaxis: { labels: { formatter: (v) => num(Math.round(v)) } },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' ton' } },
                }).render();
            }

            const vkEl = $('chartVolumeKapasitas');
            if (vkEl) {
                const rows = JSON.parse($('data-volume-kapasitas').textContent);
                new ApexCharts(vkEl, {
                    ...base,
                    series: [
                        { name: 'Timbulan', data: rows.map((r) => r.volume) },
                        { name: 'Kapasitas', data: rows.map((r) => r.kapasitas) },
                    ],
                    chart: { ...base.chart, type: 'bar', height: 300 },
                    colors: ['#0e7c6b', '#c4cbd6'],
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
                    xaxis: { categories: rows.map((r) => shortName(r.nama)) },
                    yaxis: { labels: { formatter: (v) => num(Math.round(v)) } },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' ton' } },
                }).render();
            }

            const komEl = $('chartKomposisiSampah');
            if (komEl) {
                const rows = JSON.parse($('data-komposisi-sampah').textContent);
                const detail = JSON.parse($('data-detail-komposisi').textContent);

                function showKomposisiDetail(row) {
                    const items = detail[row.label] || [];
                    window.SdaDrill.open({
                        title: 'Detail Wilayah Jenis Sampah',
                        badge: { text: row.label, color: row.warna },
                        emptyText: 'Tidak ada catatan untuk jenis sampah ini.',
                        columns: [
                            { label: 'Kabupaten/Kota', key: 'wilayah' },
                            { label: 'Volume Timbulan (Ton)', key: 'volume', render: function (v) {
                                return { text: v === null || v === undefined ? '-' : num(v) + ' ton' };
                            } },
                            { label: 'Kapasitas Fasilitas (Ton)', key: 'kapasitas', render: function (v) {
                                return { text: v === null || v === undefined ? '-' : num(v) + ' ton' };
                            } },
                            { label: 'Tanggal/Periode', key: 'tanggal' },
                        ],
                        rows: items,
                    });
                }

                const chartKomposisi = new ApexCharts(komEl, {
                    ...base,
                    series: rows.map((r) => r.jumlah),
                    labels: rows.map((r) => r.label),
                    chart: { ...base.chart, type: 'donut', height: 300, events: {
                        dataPointSelection: function (e, ctx, cfg) {
                            const r = rows[cfg && cfg.dataPointIndex];
                            if (r) showKomposisiDetail(r);
                        },
                    } },
                    colors: rows.map((r) => r.warna),
                    legend: { position: 'bottom', fontSize: '12px', onItemClick: { toggleDataSeries: false } },
                    plotOptions: { pie: { donut: { size: '62%' } } },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' ton' } },
                });
                chartKomposisi.render();
                window.SdaDrill.bindChart(komEl, rows, showKomposisiDetail);
            }
        });
    </script>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/Sda-Lingkungan/sda-map.js') }}"></script>
@endpush
