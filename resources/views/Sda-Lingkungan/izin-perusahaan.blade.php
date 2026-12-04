@extends('layouts.app')

@section('content')
    @include('Sda-Lingkungan.partials.styles')

    <div class="container-fluid py-3">

        <div class="d-flex justify-content-between align-items-start mb-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Home</a></li>
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">SDA &amp; Lingkungan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Izin &amp; Perusahaan</li>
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

        <h2 class="fw-bold mb-1">Izin &amp; Perusahaan</h2>
        <p class="sda-note mb-3">
            Status izin lingkungan per {{ $tahun }}. Daftar audit di bawah memakai seluruh data (all-time)
            agar izin kedaluwarsa dari tahun sebelumnya tetap terpantau.
        </p>

        {{-- KPI --}}
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Total Perusahaan</div>
                        <div class="kpi-value">{{ number_format($totalPerusahaan, 0, ',', '.') }} <span class="fs-6 fw-semibold text-muted">Perusahaan</span></div>
                        <div class="kpi-sub">{{ $sektorCount }} bidang usaha terdaftar</div>
                    </div>
                    <span class="kpi-icon" style="background:#e8eefb;color:#2f6fed;"><i class="bi bi-buildings"></i></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Izin Aktif</div>
                        <div class="kpi-value">{{ number_format($izinAktif, 0, ',', '.') }} <span class="fs-6 fw-semibold text-muted">Izin</span></div>
                        <div class="kpi-sub">Tingkat kepatuhan {{ number_format($kepatuhan, 1, ',', '.') }}%</div>
                    </div>
                    <span class="kpi-icon" style="background:#e6f5f1;color:#0e7c6b;"><i class="bi bi-patch-check"></i></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="sda-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Izin Expired</div>
                        <div class="kpi-value">{{ number_format($expiredCount, 0, ',', '.') }} <span class="fs-6 fw-semibold text-muted">Izin</span></div>
                        <div class="kpi-sub">{{ $expiredAllTime }} izin expired all-time &middot; {{ $belumLengkap }} belum lengkap</div>
                    </div>
                    <span class="kpi-icon" style="background:#fdecec;color:#c0503b;"><i class="bi bi-exclamation-triangle"></i></span>
                </div>
            </div>
        </div>

        {{-- Bar + donut --}}
        <div class="row g-3 mb-3">
            <div class="col-lg-6">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Status Izin per Bidang Usaha</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; 6 bidang dengan izin aktif terbanyak</div>
                    @if (count($statusBidang))
                        <div id="chartStatusBidang" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada izin terbit pada {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-status-bidang">@json($statusBidang)</script>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Komposisi Jenis Dokumen Lingkungan</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; jumlah izin per jenis dokumen</div>
                    @if (count($dokumen))
                        <div id="chartDokumen" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada dokumen lingkungan pada {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-dokumen">@json($dokumen)</script>
                </div>
            </div>
        </div>

        {{-- Tren + tabel audit --}}
        <div class="row g-3 mb-4">
            <div class="col-lg-4">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Tren Penerbitan Izin</h6>
                    <div class="text-muted small mb-2">Jumlah izin terbit per tahun</div>
                    @if (count($tren['tahun']))
                        <div id="chartTrenIzin" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Data tren belum tersedia.</div>
                    @endif
                    <script type="application/json" id="data-tren-izin">@json($tren)</script>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="sda-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h6 class="fw-bold mb-0">Perusahaan dengan Izin Expired</h6>
                        <span class="sda-badge" style="background:#fdecec;color:#c0503b;">Prioritas audit</span>
                    </div>
                    <div class="text-muted small mb-2">Izin kedaluwarsa atau melewati masa berlaku (all-time)</div>
                    @if (count($expiredList))
                        <div class="sda-scroll">
                            <table class="table table-sm table-hover sda-table mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>ID Izin</th>
                                        <th>Perusahaan</th>
                                        <th>Bidang Usaha</th>
                                        <th>Dokumen</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($expiredList as $row)
                                        <tr>
                                            <td class="fw-semibold">{{ $row['id_izin'] }}</td>
                                            <td>{{ $row['perusahaan'] }}</td>
                                            <td>{{ $row['bidang'] }}</td>
                                            <td>{{ $row['dokumen'] }}</td>
                                            <td class="text-center">
                                                <span class="sda-badge" style="background:#fdecec;color:#c0503b;">{{ $row['status'] }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="sda-empty">Tidak ada izin expired. Semua izin dalam masa berlaku.</div>
                    @endif
                </div>
            </div>
        </div>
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

            const bidangEl = $('chartStatusBidang');
            if (bidangEl) {
                const rows = JSON.parse($('data-status-bidang').textContent);
                new ApexCharts(bidangEl, {
                    ...base,
                    series: [
                        { name: 'Aktif', data: rows.map((r) => r.aktif) },
                        { name: 'Expired', data: rows.map((r) => r.expired) },
                    ],
                    chart: { ...base.chart, type: 'bar', height: 300 },
                    colors: ['#0e7c6b', '#ec7a4e'],
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 4 } },
                    xaxis: { categories: rows.map((r) => r.bidang) },
                    yaxis: { labels: { formatter: (v) => Math.round(v) }, forceNiceScale: true },
                    legend: { position: 'top', horizontalAlign: 'right', fontSize: '12px' },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' izin' } },
                }).render();
            }

            const dokEl = $('chartDokumen');
            if (dokEl) {
                const rows = JSON.parse($('data-dokumen').textContent);
                new ApexCharts(dokEl, {
                    ...base,
                    series: rows.map((r) => r.jumlah),
                    labels: rows.map((r) => r.label),
                    chart: { ...base.chart, type: 'donut', height: 300 },
                    colors: rows.map((r) => r.warna),
                    legend: { position: 'bottom', fontSize: '12px' },
                    plotOptions: { pie: { donut: { size: '62%' } } },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' izin' } },
                }).render();
            }

            const trenEl = $('chartTrenIzin');
            if (trenEl) {
                const tren = JSON.parse($('data-tren-izin').textContent);
                new ApexCharts(trenEl, {
                    ...base,
                    series: [{ name: 'Izin terbit', data: tren.jumlah }],
                    chart: { ...base.chart, type: 'bar', height: 300 },
                    colors: ['#0e7c6b'],
                    plotOptions: { bar: { columnWidth: '45%', borderRadius: 4 } },
                    xaxis: { categories: tren.tahun },
                    yaxis: { labels: { formatter: (v) => Math.round(v) }, forceNiceScale: true },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' izin' } },
                }).render();
            }
        });
    </script>
@endsection
