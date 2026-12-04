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
                    <li class="breadcrumb-item active" aria-current="page">Kualitas Air &amp; Udara</li>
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

        <h2 class="fw-bold mb-1">Kualitas Air &amp; Udara</h2>
        <p class="sda-note mb-3">
            IKA &amp; IKU adalah skor ringkas 0–100 yang diturunkan dari status mutu air dan kategori ISPU udara,
            bukan indeks resmi pemerintah. Angka mentah tetap tampil pada grafik dan tabel.
        </p>

        {{-- KPI --}}
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Indeks Kualitas Air (IKA)</div>
                        <div class="kpi-value">{{ number_format($ika, 1, ',', '.') }} <span class="fs-6 fw-semibold text-muted">Poin</span></div>
                        <div class="kpi-sub">Rata-rata status mutu {{ $tahun }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#e6f5f1;color:#0e7c6b;"><i class="bi bi-droplet-half"></i></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Indeks Kualitas Udara (IKU)</div>
                        <div class="kpi-value">{{ number_format($iku, 1, ',', '.') }} <span class="fs-6 fw-semibold text-muted">Poin</span></div>
                        <div class="kpi-sub">Rata-rata kategori ISPU {{ $tahun }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#e8eefb;color:#2f6fed;"><i class="bi bi-wind"></i></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Stasiun Pantau</div>
                        <div class="kpi-value">{{ number_format($totalStasiun, 0, ',', '.') }} <span class="fs-6 fw-semibold text-muted">Stasiun</span></div>
                        <div class="kpi-sub">{{ $stasiunAir }} stasiun air &middot; {{ $stasiunUdara }} stasiun udara</div>
                    </div>
                    <span class="kpi-icon" style="background:#fdf1e3;color:#c2761a;"><i class="bi bi-broadcast-pin"></i></span>
                </div>
            </div>
        </div>

        {{-- Peta + tren --}}
        <div class="row g-3 mb-3">
            <div class="col-lg-7">
                <div class="sda-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h6 class="fw-bold mb-0">Sebaran Stasiun Pantau</h6>
                        <div class="d-flex align-items-center gap-2">
                            <span class="sda-note" title="Jumlah kabupaten/kota yang memiliki stasiun pantau">{{ $kabupatenCount }} dari {{ $kabupatenTotal }} kabupaten/kota</span>
                            @if (count($stasiun))
                                <button type="button" class="sda-expand-btn" data-map-expand="petaSda"
                                        title="Perbesar peta" aria-label="Perbesar peta">
                                    <i class="bi bi-arrows-fullscreen"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div class="text-muted small mb-0">Titik stasiun air &amp; udara beserta kabupaten/kota-nya</div>
                        @if (count($stasiun))
                            <div class="sda-map-filters" data-station-filters>
                                <button type="button" class="sda-filter-btn is-active" data-station-filter="all">Semua</button>
                                <button type="button" class="sda-filter-btn" data-station-filter="Air">Stasiun Air</button>
                                <button type="button" class="sda-filter-btn" data-station-filter="Udara">Stasiun Udara</button>
                            </div>
                        @endif
                    </div>
                    @if (count($stasiun))
                        <div id="petaSda" data-geojson="{{ asset('js/Penduduk/aceh-kabupaten.geojson') }}"></div>
                    @else
                        <div class="sda-empty">Belum ada stasiun pantau dengan koordinat valid.</div>
                    @endif
                    <script type="application/json" id="data-stasiun">@json($stasiun)</script>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Tren Kualitas Air &amp; Udara</h6>
                    <div class="text-muted small mb-2">Skor IKA &amp; IKU per tahun (0–100)</div>
                    @if (count($tren['tahun']))
                        <div id="chartTrenKualitas" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Data tren belum tersedia.</div>
                    @endif
                    <script type="application/json" id="data-tren-kualitas">@json($tren)</script>
                </div>
            </div>
        </div>

        {{-- Bar per kabupaten + donut status --}}
        <div class="row g-3 mb-4">
            <div class="col-lg-7">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Nilai IKA &amp; IKU per Kabupaten/Kota</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; 8 wilayah dengan IKA tertinggi</div>
                    @if (count($perKabupaten))
                        <div id="chartPerKabupaten" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada data kualitas air/udara untuk tahun {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-per-kabupaten">@json($perKabupaten)</script>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Status Mutu Sampel Air</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; jumlah sampel air per status</div>
                    @if (count($statusMutu))
                        <div id="chartStatusMutu" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada data status mutu untuk tahun {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-status-mutu">@json($statusMutu)</script>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const $ = (id) => document.getElementById(id);
            const num = (n) => Number(n).toLocaleString('id-ID');

            // Filter tahun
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

            // Tren IKA & IKU
            const trenEl = $('chartTrenKualitas');
            if (trenEl) {
                const tren = JSON.parse($('data-tren-kualitas').textContent);
                new ApexCharts(trenEl, {
                    ...base,
                    series: [
                        { name: 'IKA', data: tren.ika },
                        { name: 'IKU', data: tren.iku },
                    ],
                    chart: { ...base.chart, type: 'line', height: 380 },
                    colors: ['#0e7c6b', '#2f6fed'],
                    stroke: { curve: 'smooth', width: 2.5 },
                    markers: { size: 4 },
                    xaxis: { categories: tren.tahun },
                    yaxis: { min: 0, max: 100, labels: { formatter: (v) => Math.round(v) } },
                }).render();
            }

            // IKA/IKU per kabupaten
            const kabEl = $('chartPerKabupaten');
            if (kabEl) {
                const rows = JSON.parse($('data-per-kabupaten').textContent);
                new ApexCharts(kabEl, {
                    ...base,
                    series: [
                        { name: 'IKA', data: rows.map((r) => r.ika) },
                        { name: 'IKU', data: rows.map((r) => r.iku) },
                    ],
                    chart: { ...base.chart, type: 'bar', height: 300 },
                    colors: ['#0e7c6b', '#c4cbd6'],
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
                    xaxis: { categories: rows.map((r) => r.nama.replace(/^Kabupaten\s+/i, 'Kab. ').replace(/^Kota\s+/i, '')) },
                    yaxis: { min: 0, max: 100 },
                }).render();
            }

            // Donut status mutu
            const statusEl = $('chartStatusMutu');
            if (statusEl) {
                const rows = JSON.parse($('data-status-mutu').textContent);
                new ApexCharts(statusEl, {
                    ...base,
                    series: rows.map((r) => r.jumlah),
                    labels: rows.map((r) => r.label),
                    chart: { ...base.chart, type: 'donut', height: 300 },
                    colors: rows.map((r) => r.warna),
                    legend: { position: 'bottom', fontSize: '12px' },
                    plotOptions: { pie: { donut: { size: '62%' } } },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' lokasi' } },
                }).render();
            }
        });
    </script>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/Sda-Lingkungan/sda-map.js') }}"></script>
@endpush
