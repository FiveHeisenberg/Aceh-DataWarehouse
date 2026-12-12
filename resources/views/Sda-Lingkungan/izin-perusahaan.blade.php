@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        /* Modal profil perusahaan — self-contained, tanpa Bootstrap modal. */
        #modalPerusahaan {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(15, 23, 42, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        #modalPerusahaan.is-open { display: flex; }
        #modalPerusahaan .modal-card {
            background: #fff;
            border-radius: 12px;
            width: 100%;
            max-width: 760px;
            max-height: 85vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 24px 70px rgba(15, 23, 42, 0.45);
            animation: modalPerusahaanIn 0.15s ease-out;
        }
        @keyframes modalPerusahaanIn {
            from { opacity: 0; transform: translateY(-10px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        #modalPerusahaan .modal-header {
            display: flex; align-items: center; justify-content: space-between;
            padding: 1rem 1.25rem; border-bottom: 1px solid #eef1f4;
        }
        #modalPerusahaan .modal-title { font-size: 1.05rem; font-weight: 700; color: #0f172a; margin: 0; }
        #modalPerusahaan .btn-close-custom {
            background: none; border: none; font-size: 1.5rem; line-height: 1;
            color: #64748b; cursor: pointer; width: 32px; height: 32px;
            display: flex; align-items: center; justify-content: center; border-radius: 8px;
        }
        #modalPerusahaan .btn-close-custom:hover { background: #f1f5f9; color: #0f172a; }
        #modalPerusahaan .modal-body { padding: 1rem 1.25rem; overflow-y: auto; flex: 1; }
        #modalPerusahaan .profile-grid {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .5rem 1rem; margin-bottom: 1rem;
        }
        #modalPerusahaan .profile-grid .lbl { font-size: .68rem; text-transform: uppercase; letter-spacing: .03em; color: #64748b; font-weight: 700; }
        #modalPerusahaan .profile-grid .val { font-size: .85rem; color: #1f2937; }
        #modalPerusahaan .kpi-strip { display: flex; gap: .5rem; margin-bottom: 1rem; flex-wrap: wrap; }
        #modalPerusahaan .kpi-pill {
            border: 1px solid #e9edf1; border-radius: 10px; padding: .5rem .75rem;
            font-size: .78rem; color: #475569;
        }
        #modalPerusahaan .kpi-pill strong { display: block; font-size: 1.1rem; color: #0f172a; }
        #modalPerusahaan table { width: 100%; }
        #modalPerusahaan th {
            font-size: .68rem; text-transform: uppercase; letter-spacing: .02em;
            color: #64748b; font-weight: 700; background: #f8fafc;
            border-bottom: 1px solid #eef1f4; white-space: nowrap; padding: .5rem;
        }
        #modalPerusahaan td { font-size: .8rem; color: #1f2937; border-bottom: 1px solid #f1f5f9; padding: .5rem; }
        #modalPerusahaan .table-wrap { max-height: 45vh; overflow-y: auto; }
        #petaPerusahaan { height: 340px; border-radius: .5rem; background: #f8fafc; z-index: 1; }
        #petaPerusahaan:focus, #petaPerusahaan .leaflet-container:focus { outline: none; }
        .sda-tr-click { cursor: pointer; }
        
        /* Point map styles */
        .leaflet-marker-icon.perusahaan-marker {
            background: #2f6fed;
            border: 2px solid #fff;
            border-radius: 50%;
            width: 12px;
            height: 12px;
        }
        .leaflet-marker-icon.perusahaan-marker.expired {
            background: #c0503b;
        }
        .leaflet-marker-icon.perusahaan-marker:hover {
            transform: scale(1.3);
            z-index: 1000;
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

        {{-- Peta + donut bidang usaha --}}
        <div class="row g-3 mb-3">
            <div class="col-lg-7">
                <div class="sda-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h6 class="fw-bold mb-0">Sebaran Perusahaan per Kabupaten/Kota</h6>
                        <span class="sda-note">{{ $tahun }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div class="text-muted small mb-0">Pilih bidang usaha untuk menampilkan titik perusahaan</div>
                        <select id="filterJenisUsaha" class="form-select form-select-sm w-auto" aria-label="Filter bidang usaha">
                            <option value="">Semua Bidang Usaha</option>
                            @foreach ($jenisUsahaList as $bidang)
                                <option value="{{ $bidang }}">{{ $bidang }}</option>
                            @endforeach
                        </select>
                        <select id="filterPerusahaan" class="form-select form-select-sm w-auto" aria-label="Filter perusahaan" disabled>
                            <option value="">Pilih bidang usaha dulu</option>
                        </select>
                    </div>
                    @if (count($petaPerusahaan))
                        <div id="petaPerusahaan" data-geojson="{{ asset('js/Penduduk/aceh-kabupaten.geojson') }}"></div>
                    @else
                        <div class="sda-empty">Belum ada data perusahaan untuk tahun {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-peta-perusahaan">@json($petaPerusahaan)</script>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Perusahaan per Bidang Usaha</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; jumlah perusahaan per bidang usaha &middot; klik irisan untuk detail perusahaan</div>
                    @if (count($statusBidang))
                        <div id="chartStatusBidang" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada izin terbit pada {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-status-bidang">@json($statusBidang)</script>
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
                        <div id="chartStatusBidangBar" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada izin terbit pada {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-status-bidang-bar">@json($statusBidang)</script>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="sda-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Komposisi Jenis Dokumen Lingkungan</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; jumlah izin per jenis dokumen &middot; klik irisan untuk detail izin</div>
                    @if (count($dokumen))
                        <div id="chartDokumen" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Belum ada dokumen lingkungan pada {{ $tahun }}.</div>
                    @endif
                    <script type="application/json" id="data-dokumen">@json($dokumen)</script>
                    <script type="application/json" id="data-detail-dokumen">@json($detailDokumen)</script>
                </div>
            </div>
        </div>

        {{-- Tren + tabel audit --}}
        <div class="row g-3 mb-4">
            <div class="col-lg-4">
                <div class="sda-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h6 class="fw-bold mb-0">Tren Penerbitan Izin</h6>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Mode tren">
                            <input type="radio" class="btn-check" name="trenMode" id="trenTahunan" value="tahunan" checked autocomplete="off">
                            <label class="btn btn-outline-secondary" for="trenTahunan">Tahunan</label>
                            <input type="radio" class="btn-check" name="trenMode" id="trenBulanan" value="bulanan" autocomplete="off">
                            <label class="btn btn-outline-secondary" for="trenBulanan">Bulanan</label>
                        </div>
                    </div>
                    <div class="text-muted small mb-2" id="trenSubtitle">Jumlah izin terbit per tahun (2024–2026)</div>
                    @if (count($tren['tahun']))
                        <div id="chartTrenIzin" class="sda-chart"></div>
                    @else
                        <div class="sda-empty">Data tren belum tersedia.</div>
                    @endif
                    <script type="application/json" id="data-tren-izin">@json($tren)</script>
                    <script type="application/json" id="data-tren-izin-bulanan">@json($trenBulanan)</script>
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

        {{-- Daftar perusahaan --}}
        <div class="sda-card p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <h6 class="fw-bold mb-0">Daftar Perusahaan</h6>
                <span class="sda-badge" style="background:#e8eefb;color:#2f6fed;">Klik baris untuk profil</span>
            </div>
            <div class="text-muted small mb-2">Diurutkan berdasarkan izin terbit tahun {{ $tahun }}, lalu izin kadaluarsa</div>
            @if (count($perusahaanList))
                <div class="sda-scroll">
                    <table class="table table-sm table-hover sda-table mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>Perusahaan</th>
                                <th>Bidang Usaha</th>
                                <th>Kabupaten/Kota</th>
                                <th class="text-center">Total Izin</th>
                                <th class="text-center">Aktif</th>
                                <th class="text-center">Kadaluarsa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($perusahaanList as $row)
                                <tr class="sda-tr-click" data-perusahaan-key="{{ $row['key'] }}">
                                    <td class="fw-semibold">{{ $row['nama'] }}</td>
                                    <td>{{ $row['bidang'] }}</td>
                                    <td>{{ $row['kabupaten'] }}</td>
                                    <td class="text-center">{{ $row['total_izin'] }}</td>
                                    <td class="text-center"><span class="sda-badge" style="background:#d1fae5;color:#065f46;">{{ $row['aktif'] }}</span></td>
                                    <td class="text-center"><span class="sda-badge" style="background:#fdecec;color:#c0503b;">{{ $row['expired'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="sda-empty">Belum ada perusahaan terdaftar.</div>
            @endif
        </div>

        {{-- Modal profil perusahaan --}}
        <div id="modalPerusahaan" role="dialog" aria-modal="true" aria-labelledby="modalPerusahaanLabel">
            <div class="modal-card">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalPerusahaanLabel">Profil Perusahaan</h5>
                    <button type="button" class="btn-close-custom" aria-label="Tutup">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="profile-grid" id="modalProfileGrid"></div>
                    <div class="kpi-strip" id="modalKpiStrip"></div>
                    <div class="fw-bold mb-2" style="font-size:.85rem;">Riwayat Izin</div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID Izin</th>
                                    <th>Jenis Dokumen</th>
                                    <th>Tanggal Terbit</th>
                                    <th>Masa Berlaku</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="modalIzinBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <script type="application/json" id="data-detail-perusahaan">@json($detailPerusahaan)</script>

        {{-- Rekap per wilayah --}}
        @php
            $fmt1 = fn ($n) => number_format((float) $n, 1, ',', '.');
            $fmtInt = fn ($n) => number_format((float) $n, 0, ',', '.');
        @endphp
        <div class="sec-title">Rekapitulasi Izin Lingkungan Per Wilayah</div>
        <div class="prod-panel mb-4">
            <div class="table-responsive">
                <table class="table tbl-prod">
                    <thead>
                        <tr>
                            <th>Wilayah</th>
                            <th class="num">Perusahaan</th>
                            <th class="num">Izin Aktif</th>
                            <th class="num">Kedaluwarsa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekapWilayah as $r)
                            <tr>
                                <td>{{ $r['wilayah'] }}</td>
                                <td class="num">{{ $fmtInt($r['jumlah_perusahaan']) }} perusahaan</td>
                                <td class="num">{{ $fmtInt($r['izin_aktif']) }} izin</td>
                                <td class="num">{{ $fmtInt($r['izin_kadaluarsa']) }} izin</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">Belum ada data izin lingkungan untuk tahun {{ $tahun }}.</td>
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

            // Donut: Perusahaan per Bidang Usaha
            const bidangDonutEl = $('chartStatusBidang');
            if (bidangDonutEl) {
                const rows = JSON.parse($('data-status-bidang').textContent);

                function showBidangDetail(row) {
                    const detail = JSON.parse($('data-detail-perusahaan').textContent);
                    const items = Object.keys(detail)
                        .map(function (k) { return detail[k]; })
                        .filter(function (p) { return p.bidang === row.bidang; })
                        .map(function (p) {
                            return {
                                nama: p.nama,
                                kabupaten: p.kabupaten,
                                aktif: p.aktif,
                                status: p.aktif > 0 ? 'Aktif' : (p.expired > 0 ? 'Kedaluwarsa' : 'Belum Ada Izin'),
                            };
                        });

                    window.SdaDrill.open({
                        title: 'Perusahaan pada Bidang Usaha',
                        badge: { text: row.bidang, color: row.warna || '#94A3B8' },
                        emptyText: 'Tidak ada perusahaan pada bidang usaha ini.',
                        columns: [
                            { label: 'Nama Perusahaan', key: 'nama' },
                            { label: 'Kabupaten/Kota', key: 'kabupaten' },
                            { label: 'Jumlah Izin Aktif', key: 'aktif', render: function (v) {
                                return { text: num(v || 0) + ' izin' };
                            } },
                            { label: 'Status', key: 'status', render: function (v) {
                                return { html: window.SdaDrill.statusBadge(v || '-') };
                            } },
                        ],
                        rows: items,
                    });
                }

                const bidangChart = new ApexCharts(bidangDonutEl, {
                    ...base,
                    series: rows.map((r) => r.perusahaan || 0),
                    labels: rows.map((r) => r.bidang),
                    chart: { ...base.chart, type: 'donut', height: 300, events: {
                        dataPointSelection: function (e, ctx, cfg) {
                            const r = rows[cfg && cfg.dataPointIndex];
                            if (r) showBidangDetail(r);
                        },
                    } },
                    colors: rows.map((r) => r.warna || '#94A3B8'),
                    legend: { position: 'bottom', fontSize: '12px', onItemClick: { toggleDataSeries: false } },
                    plotOptions: { pie: { donut: { size: '62%' } } },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' perusahaan' } },
                });
                bidangChart.render();
                window.SdaDrill.bindChart(bidangDonutEl, rows, showBidangDetail);
            }

            // Bar: Status Izin per Bidang Usaha
            const bidangBarEl = $('chartStatusBidangBar');
            if (bidangBarEl) {
                const rows = JSON.parse($('data-status-bidang-bar').textContent);
                new ApexCharts(bidangBarEl, {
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
                const dokDetail = JSON.parse($('data-detail-dokumen').textContent);

                function showDokumenDetail(row) {
                    const items = dokDetail[row.label] || [];
                    window.SdaDrill.open({
                        title: 'Detail Izin Lingkungan per Jenis Dokumen',
                        badge: { text: row.label, color: row.warna },
                        emptyText: 'Tidak ada izin untuk jenis dokumen ini.',
                        columns: [
                            { label: 'Nama Perusahaan', key: 'perusahaan' },
                            { label: 'Bidang Usaha', key: 'bidang' },
                            { label: 'Nomor Dokumen', key: 'nomor' },
                            { label: 'Tanggal Terbit', key: 'tanggal_terbit' },
                            { label: 'Status', key: 'status', render: function (v) {
                                return { html: window.SdaDrill.statusBadge(v || '-') };
                            } },
                        ],
                        rows: items,
                    });
                }

                const dokChart = new ApexCharts(dokEl, {
                    ...base,
                    series: rows.map((r) => r.jumlah),
                    labels: rows.map((r) => r.label),
                    chart: { ...base.chart, type: 'donut', height: 300, events: {
                        dataPointSelection: function (e, ctx, cfg) {
                            const r = rows[cfg && cfg.dataPointIndex];
                            if (r) showDokumenDetail(r);
                        },
                    } },
                    colors: rows.map((r) => r.warna),
                    legend: { position: 'bottom', fontSize: '12px', onItemClick: { toggleDataSeries: false } },
                    plotOptions: { pie: { donut: { size: '62%' } } },
                    tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' izin' } },
                });
                dokChart.render();
                window.SdaDrill.bindChart(dokEl, rows, showDokumenDetail);
            }

            const trenEl = $('chartTrenIzin');
            if (trenEl) {
                const trenTahunan = JSON.parse($('data-tren-izin').textContent);
                const trenBulanan = JSON.parse($('data-tren-izin-bulanan').textContent);
                const subtitleEl = $('trenSubtitle');
                let currentChart = null;

                function renderTren(mode) {
                    const isBulanan = mode === 'bulanan';
                    const data = isBulanan ? trenBulanan : trenTahunan;
                    const categories = isBulanan ? data.bulan : data.tahun;
                    const label = isBulanan ? 'Bulan' : 'Tahun';
                    const subtitle = isBulanan
                        ? 'Jumlah izin terbit per bulan pada {{ $tahun }} (0 = tidak ada penerbitan)'
                        : 'Jumlah izin terbit per tahun (2024–2026)';

                    if (subtitleEl) subtitleEl.textContent = subtitle;

                    if (currentChart) {
                        currentChart.destroy();
                    }
                    currentChart = new ApexCharts(trenEl, {
                        ...base,
                        series: [{ name: 'Izin terbit', data: data.jumlah }],
                        chart: { ...base.chart, type: 'bar', height: 300 },
                        colors: ['#0e7c6b'],
                        plotOptions: { bar: { columnWidth: isBulanan ? '55%' : '45%', borderRadius: 4 } },
                        xaxis: { categories: categories, title: { text: label } },
                        yaxis: { labels: { formatter: (v) => Math.round(v) }, forceNiceScale: true, title: { text: 'Jumlah Izin' } },
                        tooltip: { theme: 'light', y: { formatter: (v) => num(v) + ' izin' } },
                    });
                    currentChart.render();
                }

                // Initial render
                renderTren('tahunan');

                // Toggle handler
                document.querySelectorAll('input[name="trenMode"]').forEach((radio) => {
                    radio.addEventListener('change', function () {
                        renderTren(this.value);
                    });
                });
            }

            // --- Modal profil perusahaan ---
            const detailPerusahaan = JSON.parse($('data-detail-perusahaan').textContent);
            const modalPerusahaan = $('modalPerusahaan');

            function esc(v) {
                return String(v == null ? '' : v).replace(/[&<>"']/g, (ch) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
                }[ch]));
            }

            function openPerusahaanModal(key) {
                const d = detailPerusahaan[key];
                if (!d || !modalPerusahaan) return;

                $('modalPerusahaanLabel').textContent = d.nama || 'Profil Perusahaan';

                const grid = $('modalProfileGrid');
                const fields = [
                    ['ID Perusahaan', d.id_perusahaan],
                    ['Bidang Usaha', d.bidang],
                    ['Kabupaten/Kota', d.kabupaten],
                    ['Kecamatan', d.kecamatan],
                    ['Alamat', d.alamat],
                    ['Kontak', d.kontak],
                ];
                grid.innerHTML = fields.map(([lbl, val]) => `
                    <div><div class="lbl">${esc(lbl)}</div><div class="val">${esc(val)}</div></div>
                `).join('');

                const strip = $('modalKpiStrip');
                strip.innerHTML = `
                    <div class="kpi-pill"><strong>${num(d.total_izin)}</strong>Total Izin</div>
                    <div class="kpi-pill"><strong>${num(d.aktif)}</strong>Izin Aktif</div>
                    <div class="kpi-pill"><strong>${num(d.expired)}</strong>Kadaluarsa</div>
                `;

                const body = $('modalIzinBody');
                if (!d.izin || !d.izin.length) {
                    body.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Belum ada izin tercatat.</td></tr>';
                } else {
                    body.innerHTML = d.izin.map((r) => {
                        const badge = r.expired
                            ? '<span class="sda-badge" style="background:#fdecec;color:#c0503b;">Kadaluarsa</span>'
                            : '<span class="sda-badge" style="background:#d1fae5;color:#065f46;">Aktif</span>';
                        return `<tr>
                            <td>${esc(r.id_izin)}</td>
                            <td>${esc(r.jenis_dokumen)}</td>
                            <td>${esc(r.tanggal_terbit || '-')}</td>
                            <td>${r.masa_berlaku_tahun != null ? esc(r.masa_berlaku_tahun) + ' tahun' : '-'}</td>
                            <td>${badge}</td>
                        </tr>`;
                    }).join('');
                }

                modalPerusahaan.classList.add('is-open');
                document.body.style.overflow = 'hidden';
            }

            function closePerusahaanModal() {
                if (!modalPerusahaan) return;
                modalPerusahaan.classList.remove('is-open');
                document.body.style.overflow = '';
            }

            document.querySelectorAll('[data-perusahaan-key]').forEach((tr) => {
                tr.addEventListener('click', () => openPerusahaanModal(tr.dataset.perusahaanKey));
            });

            if (modalPerusahaan) {
                modalPerusahaan.addEventListener('click', (e) => {
                    if (e.target === modalPerusahaan) closePerusahaanModal();
                });
            }
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('.btn-close-custom');
                if (btn && btn.closest('#modalPerusahaan')) {
                    e.preventDefault();
                    closePerusahaanModal();
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && modalPerusahaan && modalPerusahaan.classList.contains('is-open')) {
                    closePerusahaanModal();
                }
            });
        });
    </script>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/Sda-Lingkungan/sda-map.js') }}"></script>
@endpush