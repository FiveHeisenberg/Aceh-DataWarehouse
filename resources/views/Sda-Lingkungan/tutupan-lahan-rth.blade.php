@extends('layouts.app')

@section('content')
    @include('Sda-Lingkungan.partials.styles')

    <div class="container-fluid py-3">

        <div class="d-flex justify-content-between align-items-start mb-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Home</a></li>
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">SDA &amp; Lingkungan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Tutupan Lahan &amp; RTH</li>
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

        <h2 class="fw-bold mb-1">Tutupan Lahan &amp; RTH</h2>
        <p class="sda-note mb-3">
            Luas tutupan lahan dari poligon citra satelit tahun {{ $tahun }}.
            Rasio RTH dihitung terhadap total luas tutupan pada data, status evaluasi memakai ambang 30%.
            Luas lahan pertanian diambil dari modul Ekonomi Pangan (Sawah, Ladang/Tegalan, Kebun) untuk memberi konteks lintas modul.
        </p>

        {{-- KPI (3 cards: Tutupan SDA, Rasio RTH vs target, Poligon tervalidasi) --}}
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Tutupan Lahan SDA</div>
                        <div class="kpi-value">{{ number_format($totalLuas, 1, ',', '.') }} <span class="fs-6 fw-semibold text-muted">Ha</span></div>
                        <div class="kpi-sub">{{ $poligonCount }} poligon &middot; {{ $kabupatenCount }} kab/kota</div>
                    </div>
                    <span class="kpi-icon" style="background:#e6f5f1;color:#0e7c6b;"><i class="bi bi-map"></i></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Rasio RTH vs Target 30%</div>
                        <div class="kpi-value">{{ number_format($rasioRth, 1, ',', '.') }}<span class="fs-6 fw-semibold text-muted">%</span></div>
                        <div class="kpi-sub">{{ number_format($rthLuas, 1, ',', '.') }} Ha RTH dari {{ number_format($totalLuas, 1, ',', '.') }} Ha</div>
                    </div>
                    <span class="kpi-icon" style="background:#fdf1e3;color:#c2761a;"><i class="bi bi-percent"></i></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Poligon Tervalidasi</div>
                        <div class="kpi-value">{{ number_format($poligonCount, 0, ',', '.') }} <span class="fs-6 fw-semibold text-muted">poligon</span></div>
                        <div class="kpi-sub">Poligon citra &middot; {{ $kabupatenCount }} kab/kota</div>
                    </div>
                    <span class="kpi-icon" style="background:#e8eefb;color:#2f6fed;"><i class="bi bi-check2-circle"></i></span>
                </div>
            </div>
        </div>

        {{-- Bar + donut --}}
        <div class="row g-3 mb-3">
            <div class="col-lg-6">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Luas Tutupan Lahan per Kabupaten/Kota</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; 8 wilayah dengan tutupan terluas (Ha)</div>
                    @if (count($perKabupaten))
                        <div id="chartLuasKabupaten" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada data tutupan lahan untuk tahun {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-luas-kabupaten">@json($perKabupaten)</script>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Proporsi Jenis Tutupan Lahan</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; proporsi luas per jenis &middot; klik irisan untuk detail poligon</div>
                    @if (count($proporsi))
                        <div id="chartProporsiLahan" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada proporsi tutupan lahan untuk tahun {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-proporsi-lahan">@json($proporsi)</script>
                    <script type="application/json" id="data-detail-proporsi">@json($detailProporsi)</script>
                </div>
            </div>
        </div>

        {{-- Sumber citra + tabel evaluasi --}}
        <div class="row g-3 mb-4">
            <div class="col-lg-4">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Sumber Citra Satelit</h6>
                    <div class="text-muted small mb-2">Jumlah poligon per sumber citra</div>
                    @if (count($sumber))
                        <div id="chartSumberCitra" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada data sumber citra.</div>
                    @endif
                    <script type="application/json" id="data-sumber-citra">@json($sumber)</script>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="sda-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h6 class="fw-bold mb-0">Evaluasi Target RTH Kota</h6>
                        <span class="sda-badge" style="background:#fdf1e3;color:#b45309;">Ambang 30%</span>
                    </div>
                    <div class="text-muted small mb-2">Poligon RTH terluas beserta status rasio wilayahnya</div>
                    @if (count($evaluasi))
                        <div class="sda-scroll">
                            <table class="table table-sm table-hover sda-table mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>ID Poligon</th>
                                        <th>Wilayah</th>
                                        <th>Jenis Tutupan</th>
                                        <th class="text-end">Luas (Ha)</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($evaluasi as $row)
                                        <?php $optimal = $row['status'] === 'Optimal'; ?>
                                        <tr>
                                            <td class="fw-semibold">{{ $row['id_poligon'] }}</td>
                                            <td>{{ $row['wilayah'] }}</td>
                                            <td>{{ $row['jenis'] }}</td>
                                            <td class="text-end">{{ number_format($row['luas'], 2, ',', '.') }}</td>
                                            <td class="text-center">
                                                <span class="sda-badge" style="background:{{ $optimal ? '#d1fae5' : '#fef3c7' }};color:{{ $optimal ? '#065f46' : '#92400e' }};">
                                                    {{ $row['status'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="sda-empty">Belum ada poligon RTH untuk dievaluasi pada {{ $tahun }}.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Rekap per wilayah (with Sawah/Perkebunan columns) --}}
        @php
            $fmt1 = fn ($n) => number_format((float) $n, 1, ',', '.');
            $fmtInt = fn ($n) => number_format((float) $n, 0, ',', '.');
        @endphp
        <div class="sec-title">Luas Tutupan Lahan, RTH &amp; Lahan Pangan Per Wilayah</div>
        <div class="prod-panel mb-4">
            <div class="table-responsive">
                <table class="table tbl-prod">
                    <thead>
                        <tr>
                            <th>Wilayah</th>
                            <th class="num">Tutupan SDA</th>
                            <th class="num">RTH Kota</th>
                            <th class="num">Rasio RTH</th>
                            <th class="num">Sawah</th>
                            <th class="num">Perkebunan</th>
                            <th class="num">Total Pangan</th>
                            <th class="num">Total Gabungan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekapGabungan as $r)
                            <tr>
                                <td>{{ $r['wilayah'] }}</td>
                                <td class="num">{{ $fmt1($r['sda_tutupan_ha']) }} ha</td>
                                <td class="num">{{ $fmt1($r['sda_rth_ha']) }} ha</td>
                                <td class="num">{{ $fmt1($r['rasio_rth_persen']) }}%</td>
                                <td class="num">{{ $fmt1($r['pangan_sawah_ha'] ?? 0) }} ha</td>
                                <td class="num">{{ $fmt1($r['pangan_kebun_ha'] ?? 0) }} ha</td>
                                <td class="num">{{ $fmt1($r['pangan_ha']) }} ha</td>
                                <td class="num fw-semibold">{{ $fmt1($r['total_ha']) }} ha</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Belum ada data tutupan lahan/lahan pangan untuk tahun {{ $tahun }}.</td>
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

            const kabEl = $('chartLuasKabupaten');
            if (kabEl) {
                const rows = JSON.parse($('data-luas-kabupaten').textContent);
                new ApexCharts(kabEl, {
                    ...base,
                    series: [
                        { name: 'Hutan & Kebun', data: rows.map((r) => r.hutan) },
                        { name: 'RTH Kota', data: rows.map((r) => r.rth) },
                    ],
                    chart: { ...base.chart, type: 'bar', height: 300 },
                    colors: ['#0e7c6b', '#c4cbd6'],
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
                    xaxis: { categories: rows.map((r) => shortName(r.nama)) },
                    yaxis: { labels: { formatter: (v) => num(Math.round(v)) } },
                    legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px' },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' Ha' } },
                }).render();
            }

            const propEl = $('chartProporsiLahan');
            if (propEl) {
                const rows = JSON.parse($('data-proporsi-lahan').textContent);
                const detail = JSON.parse($('data-detail-proporsi').textContent);

                function showProporsiDetail(row) {
                    const items = detail[row.label] || [];
                    window.SdaDrill.open({
                        title: 'Detail Poligon Tutupan Lahan',
                        badge: { text: row.label, color: row.warna },
                        emptyText: 'Tidak ada poligon untuk jenis tutupan ini.',
                        columns: [
                            { label: 'Kabupaten/Kota', key: 'wilayah' },
                            { label: 'Luas Area (Ha)', key: 'luas', render: function (v) {
                                return { text: v === null || v === undefined ? '-' : num(v) + ' Ha' };
                            } },
                            { label: 'Sumber Citra Satelit', key: 'sumber' },
                            { label: 'Status Validasi', key: 'status_validasi', render: function (v) {
                                return { html: window.SdaDrill.statusBadge(v || '-') };
                            } },
                        ],
                        rows: items,
                    });
                }

                const chartProporsi = new ApexCharts(propEl, {
                    ...base,
                    series: rows.map((r) => r.jumlah),
                    labels: rows.map((r) => r.label),
                    chart: { ...base.chart, type: 'donut', height: 300, events: {
                        dataPointSelection: function (e, ctx, cfg) {
                            const r = rows[cfg && cfg.dataPointIndex];
                            if (r) showProporsiDetail(r);
                        },
                    } },
                    colors: rows.map((r) => r.warna),
                    legend: { position: 'bottom', fontSize: '12px', onItemClick: { toggleDataSeries: false } },
                    plotOptions: { pie: { donut: { size: '62%' } } },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' Ha' } },
                });
                chartProporsi.render();
                window.SdaDrill.bindChart(propEl, rows, showProporsiDetail);
            }

            const sumberEl = $('chartSumberCitra');
            if (sumberEl) {
                const rows = JSON.parse($('data-sumber-citra').textContent);
                new ApexCharts(sumberEl, {
                    ...base,
                    series: [{ name: 'Poligon', data: rows.map((r) => r.jumlah) }],
                    chart: { ...base.chart, type: 'bar', height: 300, horizontal: true },
                    colors: ['#0e7c6b'],
                    plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '55%' } },
                    xaxis: { categories: rows.map((r) => r.label) },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' poligon' } },
                }).render();
            }
        });
    </script>
@endsection