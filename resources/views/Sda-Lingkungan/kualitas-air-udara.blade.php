@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        /* Donut tabs */
        .donut-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .donut-tab {
            padding: 0.375rem 0.75rem;
            font-size: 0.8rem;
            font-weight: 600;
            color: #64748b;
            background: #f1f5f9;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .donut-tab:hover {
            background: #e2e8f0;
            color: #0f172a;
        }
        .donut-tab.is-active {
            background: #0e7c6b;
            color: #fff;
        }
        .donut-tab[data-tab="udara"].is-active {
            background: #2f6fed;
        }
        .donut-panel {
            display: none;
        }
        .donut-panel.is-active {
            display: block;
        }
    </style>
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
            <div class="d-flex align-items-center gap-2">
                <select id="filterWilayah" class="form-select form-select-sm w-auto" aria-label="Filter wilayah">
                    <option value="">Semua Kabupaten/Kota</option>
                    @foreach ($wilayahList as $w)
                        <option value="{{ $w }}" @selected($wilayahFilter === $w)>{{ $w }}</option>
                    @endforeach
                </select>
                <select id="filterTahun" class="form-select form-select-sm w-auto" aria-label="Filter tahun">
                    @forelse ($tahunList as $t)
                        <option value="{{ $t }}" @selected((int) $t === (int) $tahun)>{{ $t }}</option>
                    @empty
                        <option value="{{ $tahun }}">{{ $tahun }}</option>
                    @endforelse
                </select>
            </div>
        </div>

        <h2 class="fw-bold mb-1">Kualitas Air &amp; Udara</h2>
        <p class="sda-note mb-3">
            IKA &amp; IKU adalah skor ringkas 0–100 yang diturunkan dari status mutu air dan kategori ISPU udara,
            bukan indeks resmi pemerintah. Angka mentah tetap tampil pada grafik dan tabel.
            @if ($wilayahFilter)
                <span class="d-block mt-1 text-secondary"><i class="bi bi-funnel"></i> Difilter ke {{ $wilayahFilter }}.</span>
            @endif
        </p>

        {{-- KPI --}}
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label d-flex align-items-center gap-2 flex-wrap">Indeks Kualitas Air (IKA)
                            <span class="sda-badge" style="background:{{ $ikaBadge['bg'] }};color:{{ $ikaBadge['color'] }};">{{ $ikaBadge['label'] }}</span>
                            <button type="button" class="btn btn-link p-0 text-muted" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $ikaFormula }}" aria-label="Rumus IKA"><i class="bi bi-info-circle"></i></button>
                        </div>
                        <div class="kpi-value">{{ number_format($ika, 1, ',', '.') }} <span class="fs-6 fw-semibold text-muted">Poin</span></div>
                        <div class="kpi-sub">Rata-rata status mutu {{ $tahun }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#e6f5f1;color:#0e7c6b;"><i class="bi bi-droplet-half"></i></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label d-flex align-items-center gap-2 flex-wrap">Indeks Kualitas Udara (IKU)
                            <span class="sda-badge" style="background:{{ $ikuBadge['bg'] }};color:{{ $ikuBadge['color'] }};">{{ $ikuBadge['label'] }}</span>
                            <button type="button" class="btn btn-link p-0 text-muted" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $ikuFormula }}" aria-label="Rumus IKU"><i class="bi bi-info-circle"></i></button>
                        </div>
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
                        <h6 class="fw-bold mb-0">Peta Kualitas Air &amp; Udara</h6>
                        <div class="d-flex align-items-center gap-2">
                            <span class="sda-note" title="Jumlah kabupaten/kota yang memiliki stasiun pantau">{{ $kabupatenCount }} dari {{ $kabupatenTotal }} kabupaten/kota</span>
                            @if (count($stasiun) || count($petaIka) || count($petaIku))
                                <button type="button" class="sda-expand-btn" data-map-expand="petaSda"
                                        title="Perbesar peta" aria-label="Perbesar peta">
                                    <i class="bi bi-arrows-fullscreen"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div class="text-muted small mb-0" id="petaSdaSubtitle">Titik stasiun air &amp; udara beserta kabupaten/kota-nya</div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="sda-map-filters" data-map-mode>
                                <button type="button" class="sda-filter-btn is-active" data-map-mode="stasiun">Stasiun</button>
                                <button type="button" class="sda-filter-btn" data-map-mode="ika">IKA</button>
                                <button type="button" class="sda-filter-btn" data-map-mode="iku">IKU</button>
                            </div>
                            @if (count($stasiun))
                                <div class="sda-map-filters" data-station-filters>
                                    <button type="button" class="sda-filter-btn is-active" data-station-filter="all">Semua</button>
                                    <button type="button" class="sda-filter-btn" data-station-filter="Air">Stasiun Air</button>
                                    <button type="button" class="sda-filter-btn" data-station-filter="Udara">Stasiun Udara</button>
                                </div>
                            @endif
                            @if ($mapWilayahList ?? false)
                                <select id="filterMapWilayah" class="form-select form-select-sm w-auto" aria-label="Filter wilayah peta">
                                    <option value="">Semua Wilayah</option>
                                    @foreach ($mapWilayahList as $w)
                                        <option value="{{ $w }}">{{ $w }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                    </div>
                    @if (count($stasiun) || count($petaIka) || count($petaIku))
                        <div id="petaSda" data-geojson="{{ asset('js/Penduduk/aceh-kabupaten.geojson') }}"></div>
                    @else
                        <div class="sda-empty">Belum ada stasiun pantau dengan koordinat valid.</div>
                    @endif
                    <script type="application/json" id="data-stasiun">@json($stasiun)</script>
                    <script type="application/json" id="data-peta-ika">@json($petaIka)</script>
                    <script type="application/json" id="data-peta-iku">@json($petaIku)</script>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="sda-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h6 class="fw-bold mb-0">Tren Kualitas Air &amp; Udara</h6>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <select id="filterTahunTren" class="form-select form-select-sm w-auto" aria-label="Filter tahun tren">
                            @forelse ($tahunList as $t)
                                <option value="{{ $t }}" @selected((int) $t === (int) $tahun)>{{ $t }}</option>
                            @empty
                                <option value="{{ $tahun }}">{{ $tahun }}</option>
                            @endforelse
                        </select>
                        <select id="filterModeTren" class="form-select form-select-sm w-auto" aria-label="Mode tren">
                            <option value="tahunan" selected>Tahunan</option>
                            <option value="bulanan">Bulanan</option>
                        </select>
                        <select id="filterWilayahTren" class="form-select form-select-sm w-auto" aria-label="Filter wilayah tren">
                            <option value="">Semua Wilayah</option>
                            @foreach ($wilayahListForTrend ?? [] as $w)
                                <option value="{{ $w }}">{{ $w }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="text-muted small mb-2" id="trenKualitasSubtitle">Skor IKA &amp; IKU per tahun (0–100)</div>
                    @if (count($tren['tahun']))
                        <div id="chartTrenKualitas" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Data tren belum tersedia.</div>
                    @endif
                    <script type="application/json" id="data-tren-kualitas">@json($tren)</script>
                    <script type="application/json" id="data-tren-kualitas-bulanan">@json($trenBulanan)</script>
                    <script type="application/json" id="data-tren-bulanan-tahun">@json($trenBulananByYear ?? [])</script>
                    <script type="application/json" id="data-tren-per-wilayah">@json($trenPerWilayah ?? [])</script>
                </div>
            </div>
        </div>

        {{-- Bar per kabupaten + donut status (Air/Udara tabs) --}}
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
                    <h6 class="fw-bold mb-0">Status Mutu Sampel</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; klik irisan untuk detail lokasi sampel</div>

                    {{-- Donut dropdown --}}
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <label for="donutFilter" class="form-label mb-0 small">Tampilkan:</label>
                        <select id="donutFilter" class="form-select form-select-sm w-auto" aria-label="Filter donut status mutu">
                            <option value="air" selected>Status Mutu Air</option>
                            <option value="udara">Kategori ISPU Udara</option>
                            <option value="gabungan">Gabungan Air + Udara</option>
                        </select>
                    </div>

                    {{-- Donut container (single, content swapped by JS) --}}
                    <div id="chartStatusMutu" class="sda-chart"></div>

                    <script type="application/json" id="data-status-mutu-air">@json($statusMutu)</script>
                    <script type="application/json" id="data-detail-mutu-air">@json($detailMutuAir)</script>
                    <script type="application/json" id="data-status-mutu-udara">@json($statusMutuUdara ?? [])</script>
                    <script type="application/json" id="data-detail-mutu-udara">@json($detailMutuUdara ?? [])</script>
                    <script type="application/json" id="data-status-mutu-gabungan">@json($statusMutuGabungan ?? [])</script>
                </div>
            </div>
        </div>

        {{-- Rekap per wilayah --}}
        @php
            $fmt1 = fn ($n) => number_format((float) $n, 1, ',', '.');
            $fmtInt = fn ($n) => number_format((float) $n, 0, ',', '.');
        @endphp
        <div class="sec-title">Kualitas Air &amp; Udara Per Wilayah</div>
        <div class="prod-panel mb-4">
            <div class="table-responsive">
                <table class="table tbl-prod">
                    <thead>
                        <tr>
                            <th>Wilayah</th>
                            <th class="num">Jumlah Stasiun</th>
                            <th class="num">Min Stasiun</th>
                            <th class="num">Status</th>
                            <th class="num">Skor IKA</th>
                            <th class="num">Skor IKU</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekapWilayah as $r)
                            <tr>
                                <td>{{ $r['wilayah'] }}</td>
                                <td class="num">{{ $fmtInt($r['jumlah_stasiun']) }} stasiun</td>
                                <td class="num">{{ $fmtInt($r['min_stasiun'] ?? 3) }}</td>
                                <td class="num">
                                    @if (($r['stasiun_cukup'] ?? false))
                                        <span class="sda-badge" style="background:#d1fae5;color:#065f46;">Cukup</span>
                                    @else
                                        <span class="sda-badge" style="background:#fdecec;color:#c0503b;">Kurang</span>
                                    @endif
                                </td>
                                <td class="num">{{ $r['ika'] === null ? '-' : $fmt1($r['ika']) }}</td>
                                <td class="num">{{ $r['iku'] === null ? '-' : $fmt1($r['iku']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">Belum ada data kualitas air/udara untuk tahun {{ $tahun }}.</td>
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

            // Filter wilayah & tahun
            function navigateFilter(key, value) {
                const url = new URL(window.location.href);
                if (value === null || value === '') {
                    url.searchParams.delete(key);
                } else {
                    url.searchParams.set(key, value);
                }
                window.location.href = url.toString();
            }

            const filterTahun = $('filterTahun');
            if (filterTahun) {
                filterTahun.addEventListener('change', function () {
                    navigateFilter('tahun', this.value);
                });
            }

            const filterWilayah = $('filterWilayah');
            if (filterWilayah) {
                filterWilayah.addEventListener('change', function () {
                    navigateFilter('wilayah', this.value);
                });
            }

            const base = {
                chart: { toolbar: { show: false }, fontFamily: 'Segoe UI, sans-serif' },
                dataLabels: { enabled: false },
                grid: { borderColor: '#eef1f4', strokeDashArray: 4 },
                tooltip: { theme: 'light' },
            };

            // Tren IKA & IKU (cascading dropdowns: Tahun → Mode → Wilayah)
            const trenEl = $('chartTrenKualitas');
            if (trenEl) {
                const trenTahunan = JSON.parse($('data-tren-kualitas').textContent);
                const trenBulanan = JSON.parse($('data-tren-kualitas-bulanan').textContent);
                const trenBulananByYear = JSON.parse($('data-tren-bulanan-tahun').textContent || '{}');
                const trenPerWilayah = JSON.parse($('data-tren-per-wilayah').textContent || '{}');
                const trenSubtitle = $('trenKualitasSubtitle');
                let trenChart = null;

                const filterTahunTren = $('filterTahunTren');
                const filterModeTren = $('filterModeTren');
                const filterWilayahTren = $('filterWilayahTren');

                function getTrenData(tahun, mode, wilayah) {
                    const yearKey = String(tahun);
                    if (wilayah && trenPerWilayah[wilayah]) {
                        const w = trenPerWilayah[wilayah];
                        if (mode === 'bulanan') {
                            return w.bulanan?.[yearKey] || {
                                bulan: trenBulanan.bulan,
                                ika: Array(12).fill(null),
                                iku: Array(12).fill(null),
                            };
                        }
                        return w.tahunan || { tahun: [], ika: [], iku: [] };
                    }
                    if (mode === 'bulanan') {
                        return trenBulananByYear[yearKey] || trenBulanan;
                    }
                    return trenTahunan;
                }

                function renderTrenKualitas(tahun, mode, wilayah) {
                    const data = getTrenData(tahun, mode, wilayah);
                    const categories = mode === 'bulanan' ? data.bulan : data.tahun;

                    if (trenSubtitle) {
                        const wilText = wilayah ? ' — ' + wilayah : '';
                        trenSubtitle.textContent = mode === 'bulanan'
                            ? 'Skor IKA & IKU per bulan pada ' + tahun + wilText + ' (0–100)'
                            : 'Skor IKA & IKU per tahun' + wilText + ' (0–100)';
                    }

                    if (trenChart) trenChart.destroy();

                    trenChart = new ApexCharts(trenEl, {
                        ...base,
                        series: [
                            { name: 'IKA', data: data.ika },
                            { name: 'IKU', data: data.iku },
                        ],
                        chart: { ...base.chart, type: 'line', height: 380 },
                        colors: ['#0e7c6b', '#2f6fed'],
                        stroke: { curve: 'smooth', width: 2.5, connectNulls: false },
                        markers: { size: 4 },
                        xaxis: { categories: categories },
                        yaxis: { min: 0, max: 100, labels: { formatter: (v) => Math.round(v) } },
                        tooltip: { theme: 'light', y: { formatter: (v) => (v === null || v === undefined ? '-' : v + ' poin') } },
                    });
                    trenChart.render();
                }

                // Initialize with current filters
                const currentTahun = filterTahunTren ? filterTahunTren.value : '{{ $tahun }}';
                const currentMode = filterModeTren ? filterModeTren.value : 'tahunan';
                const currentWilayah = filterWilayahTren ? filterWilayahTren.value : '';
                renderTrenKualitas(currentTahun, currentMode, currentWilayah);

                // Event listeners for cascading dropdowns
                if (filterTahunTren) {
                    filterTahunTren.addEventListener('change', function () {
                        renderTrenKualitas(this.value, filterModeTren?.value || 'tahunan', filterWilayahTren?.value || '');
                    });
                }
                if (filterModeTren) {
                    filterModeTren.addEventListener('change', function () {
                        renderTrenKualitas(filterTahunTren?.value || '{{ $tahun }}', this.value, filterWilayahTren?.value || '');
                    });
                }
                if (filterWilayahTren) {
                    filterWilayahTren.addEventListener('change', function () {
                        renderTrenKualitas(filterTahunTren?.value || '{{ $tahun }}', filterModeTren?.value || 'tahunan', this.value);
                    });
                }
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

            // --- Donut dropdown (Air/Udara/Gabungan) ---
            const donutFilter = $('donutFilter');
            const donutEl = $('chartStatusMutu');
            const airData = JSON.parse($('data-status-mutu-air').textContent);
            const airDetail = JSON.parse($('data-detail-mutu-air').textContent);
            const udaraData = JSON.parse($('data-status-mutu-udara').textContent);
            const udaraDetail = JSON.parse($('data-detail-mutu-udara').textContent);
            const gabunganData = JSON.parse($('data-status-mutu-gabungan').textContent);

            function ispuScore(kategori) {
                const s = String(kategori || '').toLowerCase();
                if (s.indexOf('berbahaya') !== -1) return 20;
                if (s.indexOf('sangat tidak sehat') !== -1) return 35;
                if (s.indexOf('tidak sehat') !== -1) return 55;
                if (s.indexOf('sedang') !== -1) return 75;
                if (s.indexOf('baik') !== -1) return 90;
                return 70;
            }

            function numOrDash(v) {
                if (v === null || v === undefined || isNaN(v)) return '-';
                return Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            }

            function showAirDetail(row) {
                const items = airDetail[row.label] || [];
                window.SdaDrill.open({
                    title: 'Detail Lokasi Sampel Air',
                    badge: { text: row.label, color: row.warna },
                    emptyText: 'Tidak ada sampel air untuk status ini.',
                    columns: [
                        { label: 'Nama Stasiun', key: 'nama_stasiun' },
                        { label: 'Kabupaten/Kota', key: 'kabupaten_kota' },
                        { label: 'Parameter (pH / BOD / COD / TSS)', key: 'ph', render: function (v, r) {
                            return { html:
                                '<small class="text-muted">pH:</small> ' + numOrDash(r.ph) +
                                ' &middot; <small class="text-muted">BOD:</small> ' + numOrDash(r.bod) + ' mg/L' +
                                '<br><small class="text-muted">COD:</small> ' + numOrDash(r.cod) + ' mg/L' +
                                ' &middot; <small class="text-muted">TSS:</small> ' + numOrDash(r.tss) + ' mg/L' };
                        } },
                        { label: 'Tanggal Ukur', key: 'tanggal_pengukuran' },
                    ],
                    rows: items,
                });
            }

            function showUdaraDetail(row) {
                const items = udaraDetail[row.label] || [];
                const skor = ispuScore(row.label);
                window.SdaDrill.open({
                    title: 'Detail Lokasi Sampel Udara',
                    badge: { text: row.label, color: row.warna },
                    emptyText: 'Tidak ada sampel udara untuk kategori ini.',
                    columns: [
                        { label: 'Nama Stasiun', key: 'nama_stasiun' },
                        { label: 'Kabupaten/Kota', key: 'kabupaten_kota' },
                        { label: 'Kategori ISPU & Skor IKU', key: 'kategori_ispu', render: function (v) {
                            return { html: window.SdaDrill.statusBadge(v || '-') + ' <strong>' + skor + '</strong> poin' };
                        } },
                        { label: 'Tanggal Ukur', key: 'tanggal_pengukuran' },
                    ],
                    rows: items,
                });
            }

            function showGabunganDetail(row) {
                // Gabungan includes both air and udara; use tipe to route
                if (row.tipe === 'Air') {
                    showAirDetail(row);
                } else {
                    showUdaraDetail(row);
                }
            }

            let donutChart = null;

            function buildDonut(data, detailHandler) {
                if (!donutEl) return;
                if (donutChart) donutChart.destroy();

                donutChart = new ApexCharts(donutEl, {
                    ...base,
                    series: data.map(function (r) { return r.jumlah; }),
                    labels: data.map(function (r) { return r.label; }),
                    chart: { ...base.chart, type: 'donut', height: 300, events: {
                        dataPointSelection: function (e, ctx, cfg) {
                            const r = data[cfg && cfg.dataPointIndex];
                            if (r) detailHandler(r);
                        },
                        legendClick: function (e, ctx, cfg) {
                            const idx = (cfg && cfg.dataPointIndex !== undefined) ? cfg.dataPointIndex : (cfg ? cfg.seriesIndex : undefined);
                            const r = data[idx];
                            if (r) detailHandler(r);
                        },
                    } },
                    colors: data.map(function (r) { return r.warna; }),
                    legend: { position: 'bottom', fontSize: '12px', onItemClick: { toggleDataSeries: false } },
                    plotOptions: { pie: { donut: { size: '62%' } } },
                    tooltip: { theme: 'light', y: { formatter: function (v) { return num(v) + ' lokasi'; } } },
                });
                donutChart.render();
                window.SdaDrill.bindChart(donutEl, data, detailHandler);
            }

            function renderDonut(filter) {
                if (filter === 'udara') {
                    buildDonut(udaraData, showUdaraDetail);
                } else if (filter === 'gabungan') {
                    buildDonut(gabunganData, showGabunganDetail);
                } else {
                    buildDonut(airData, showAirDetail);
                }
            }

            if (donutFilter) {
                donutFilter.addEventListener('change', function () {
                    renderDonut(this.value);
                });
            }

            // Default: Air
            renderDonut('air');

        });
    </script>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/Sda-Lingkungan/sda-map.js') }}"></script>
@endpush