@php
    $rp = fn ($v) => 'Rp ' . number_format((float) ($v ?? 0), 0, ',', '.');
    $rpShort = fn ($v) => $v >= 1_000_000_000
        ? 'Rp ' . number_format($v / 1_000_000_000, 1, ',', '.') . ' M'
        : ($v >= 1_000_000
            ? 'Rp ' . number_format($v / 1_000_000, 0, ',', '.') . ' Jt'
            : 'Rp ' . number_format($v, 0, ',', '.'));

    // Detail config for modal (reuse existing pattern)
    $detailConfig = [
        'urlTemplate' => route('dispenda.tagihan.detail', ['id' => '__ID__']),
        'sections' => [
            [
                'title' => 'Informasi Tagihan',
                'status' => ['key' => 'status_tagihan', 'ok' => 'Lunas', 'bad' => 'Belum Lunas'],
                'fields' => [
                    ['label' => 'ID Tagihan', 'key' => 'id_tagihan', 'type' => 'mono'],
                    ['label' => 'Tahun Pajak', 'key' => 'tahun_pajak'],
                    ['label' => 'Nominal Tagihan', 'key' => 'nominal_tagihan', 'type' => 'money'],
                    ['label' => 'Jatuh Tempo', 'key' => 'tanggal_jatuh_tempo', 'type' => 'date'],
                ],
            ],
            [
                'title' => 'Wajib Pajak',
                'fields' => [
                    ['label' => 'NIK', 'key' => 'nik_wp', 'type' => 'mono'],
                    ['label' => 'NPWPD', 'key' => 'npwpd', 'type' => 'mono'],
                    ['label' => 'Nama Lengkap', 'key' => 'nama_wp', 'span' => true],
                    ['label' => 'Alamat', 'key' => 'alamat', 'span' => true, 'type' => 'plain'],
                    ['label' => 'Kabupaten/Kota', 'key' => 'nama_kabupaten_kota', 'type' => 'strip'],
                ],
            ],
            [
                'title' => 'Objek Pajak',
                'showIfAny' => ['nama_pajak', 'rincian_objek'],
                'fields' => [
                    ['label' => 'Jenis Pajak', 'key' => 'nama_pajak', 'showIf' => true],
                    ['label' => 'Tarif', 'key' => 'tarif_persentase', 'type' => 'percent', 'showIf' => true],
                    ['label' => 'Nomor Identitas Aset', 'key' => 'nomor_identitas_aset', 'type' => 'mono', 'showIf' => true],
                    ['label' => 'Nilai Aset', 'key' => 'nilai_aset', 'type' => 'money', 'showIf' => true],
                    ['label' => 'Rincian Objek', 'key' => 'rincian_objek', 'span' => true, 'type' => 'plain', 'showIf' => true],
                ],
            ],
        ],
    ];
@endphp
@extends('layouts.app')

@push('styles')
    @include('Perencanaan.partials.styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        /* KPI tipografis murni - TANPA ikon/kotak warna */
        .prc-kpi {
            border: 1px solid #e5e7eb;
            border-radius: .75rem;
            padding: 1rem 1.25rem;
            background: #fff;
            height: 100%;
            transition: box-shadow .2s, border-color .2s;
        }
        .prc-kpi:hover {
            box-shadow: 0 4px 12px rgba(16, 24, 40, .06);
            border-color: #d1d5db;
        }
        .kpi-label {
            font-size: .72rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: .04em;
            margin-bottom: .35rem;
        }
        .kpi-value {
            font-size: 1.75rem;
            font-weight: 800;
            line-height: 1.2;
            color: #0f172a;
            margin-bottom: .25rem;
        }
        .kpi-sub {
            font-size: .72rem;
            color: #94a3b8;
        }

        /* Chart cards */
        .prc-chart-card {
            min-height: 380px;
        }
        .prc-chart-card-sm {
            min-height: 320px;
        }
        /* Card donut: konten di-center vertikal, bukan space-between */
        .prc-donut-card {
            display: flex;
            flex-direction: column;
        }
        .prc-donut-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 18px;
        }

        /* Donut split layout */
        .prc-donut-split {
            display: grid;
            grid-template-columns: 1.05fr 1fr;
            align-items: center;
            gap: 16px;
            width: 100%;
        }
        .prc-donut-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
            min-width: 0;
        }
        .prc-donut-row {
            cursor: pointer;
            border-radius: 6px;
            padding: 4px 6px;
            transition: background .15s;
        }
        .prc-donut-row:hover,
        .prc-donut-row:focus-visible {
            background: #f1f5f9;
            outline: none;
        }
        .prc-donut-row-head {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: .8rem;
            line-height: 1.2;
        }
        .prc-donut-dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            flex: 0 0 auto;
        }
        .prc-donut-name {
            color: #0f172a;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .prc-donut-count {
            margin-left: auto;
            font-size: .74rem;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
        }
        .prc-donut-pct {
            font-size: .72rem;
            color: #64748b;
            min-width: 46px;
            text-align: right;
            white-space: nowrap;
        }
        .prc-donut-track {
            height: 5px;
            border-radius: 99px;
            background: #eef2f6;
            overflow: hidden;
            margin-top: 4px;
        }
        .prc-donut-fill {
            height: 100%;
            border-radius: 99px;
            transition: width .3s;
        }

        /* Insight strip */
        .prc-insight-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 24px;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 10px 14px;
            margin-top: 12px;
        }
        .prc-insight-item {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 4px 8px;
            font-size: .78rem;
            min-width: 0;
        }
        .prc-insight-dot {
            width: 9px;
            height: 9px;
            border-radius: 999px;
            flex: 0 0 auto;
        }
        .prc-insight-label {
            font-weight: 700;
            color: #0f172a;
        }
        .prc-insight-value {
            font-weight: 700;
            color: #0E7C6B;
        }
        .prc-insight-hint {
            font-size: .7rem;
            color: #94a3b8;
        }

        @media (max-width: 991.98px) {
            .prc-donut-split {
                grid-template-columns: 1fr;
            }
        }

        /* Filter pills */
        .prc-filter-pills {
            display: inline-flex;
            gap: 4px;
            background: #f1f5f9;
            border-radius: 999px;
            padding: 3px;
        }
        .prc-pill {
            background: transparent;
            border: none;
            color: #475569;
            padding: .3rem .8rem;
            font-weight: 600;
            font-size: .76rem;
            border-radius: 999px;
            cursor: pointer;
            transition: all .15s;
        }
        .prc-pill:hover { color: #0f172a; }
        .prc-pill.is-active {
            background: #0E7C6B;
            color: #fff;
            box-shadow: 0 1px 2px rgba(14, 124, 107, .35);
        }
        .prc-pill.is-active:hover { color: #fff; }

        /* Table */
        .prc-table-wrap { overflow-x: auto; }
        .prc-rekap-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: .82rem;
        }
        .prc-rekap-table thead th {
            background: #f8fafc;
            border-bottom: 1px solid #e9edf1;
            color: #64748b;
            font-size: .66rem;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            padding: 8px 10px;
            white-space: nowrap;
        }
        .prc-rekap-table thead th:first-child { border-top-left-radius: 8px; }
        .prc-rekap-table thead th:last-child { border-top-right-radius: 8px; }
        .prc-rekap-table tbody td {
            border-bottom: 1px solid #f1f5f9;
            padding: 9px 10px;
            vertical-align: middle;
            color: #334155;
        }
        .prc-rekap-table tbody tr:last-child td { border-bottom: none; }
        .prc-rekap-table tbody tr:hover { background: #f8fafc; }
        .prc-rekap-table tbody tr.matriks-row-hidden { display: none !important; }
        .prc-matriks-status {
            font-size: .75rem;
            color: #64748b;
        }
        .prc-rekap-table tbody tr.is-total {
            background: #f8fafc;
            font-weight: 700;
        }
        .prc-rekap-table tbody tr.is-total td {
            border-top: 2px solid #e2e8f0;
        }

        .prc-rekap-daerah {
            color: #0f172a;
            font-weight: 600;
            line-height: 1.3;
        }
        .prc-rekap-nominal {
            color: #0f172a;
            font-weight: 700;
            white-space: nowrap;
        }
        .prc-rekap-pct {
            font-weight: 700;
            color: #0f172a;
        }
        .prc-rekap-pct-low { color: #E06D53; }
        .prc-rekap-pct-high { color: #0E7C6B; }
        .prc-rekap-faktor {
            font-size: .78rem;
            color: #475569;
            max-width: 320px;
        }
        .prc-badge-policy {
            display: inline-block;
            padding: .15rem .55rem;
            border-radius: 999px;
            font-size: .68rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .prc-badge-samsat { background: #d1fae5; color: #065f46; }
        .prc-badge-audit { background: #fef3c7; color: #92400e; }
        .prc-badge-sosial { background: #e0e7ff; color: #3730a3; }

        /* Empty state */
        .prc-empty {
            border: 1px dashed #cbd5e1;
            border-radius: .5rem;
            background: #f8fafc;
            color: #64748b;
            font-size: .85rem;
            padding: 2rem;
            text-align: center;
        }

        /* Grid overflow prevention */
        .row.g-3 > [class*="col-"], .row.g-4 > [class*="col-"] {
            min-width: 0;
        }
        .prc-card, .prc-kpi { min-width: 0; }

        /* Stacked bar chart legend */
        .chart-legend {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: .5rem;
            font-size: .75rem;
        }
        .chart-legend-item {
            display: flex;
            align-items: center;
            gap: .35rem;
        }
        .chart-legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 2px;
        }
    </style>
@endpush

@section('content')
    <div class="d-flex flex-column gap-4 mx-auto" style="max-width: 1400px;">

        {{-- HEADER + FILTER --}}
        <form method="GET" action="{{ route('dispenda.kepatuhan') }}" id="filter-kepatuhan" class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-3">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb small mb-0">
                        <li class="breadcrumb-item"><a href="{{ url('/index') }}" class="text-decoration-none text-dark">Home</a></li>
                        <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Pendapatan Daerah</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Kepatuhan & Tunggakan Pajak</li>
                    </ol>
                </nav>
                <h1 class="h3 fw-bold mb-0" style="color: #111827;">Kepatuhan & Tunggakan Pajak</h1>
                <p class="mb-0 mt-1" style="font-size: .875rem; color: #6b7280;">Analisis tingkat kepatuhan wilayah, faktor tunggakan, dan arah kebijakan penagihan.</p>
            </div>
            <div class="d-flex gap-2 align-items-center flex-shrink-0 flex-wrap">
                <div>
                    <label for="filter-tahun" class="visually-hidden">Tahun</label>
                    <select name="tahun" id="filter-tahun" class="form-select form-select-sm shadow-sm" style="width: auto;">
                        @foreach ($availableYears as $y)
                            <option value="{{ $y }}" @selected((int) $y === (int) $tahun)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-kategori" class="visually-hidden">Kategori Pajak</label>
                    <select name="kategori" id="filter-kategori" class="form-select form-select-sm shadow-sm" style="width: auto; min-width: 180px;">
                        <option value="Semua" @selected($kategori === 'Semua')>Semua Kategori</option>
                        @foreach ($kategoriOptions as $k)
                            <option value="{{ $k['id'] }}" @selected((string) $kategori === (string) $k['id'])>{{ $k['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-kabupaten" class="visually-hidden">Kabupaten/Kota</label>
                    <select name="kabupaten" id="filter-kabupaten" class="form-select form-select-sm shadow-sm" style="width: auto; min-width: 180px;">
                        <option value="Semua" @selected($kabupaten === 'Semua')>Semua Daerah</option>
                        @foreach ($wilayahOptions as $w)
                            <option value="{{ $w['id'] }}" @selected((string) $kabupaten === (string) $w['id'])>{{ $w['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-sm text-white" style="background-color: #111827; border-color: #111827;">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <button type="submit" formaction="{{ route('dispenda.kepatuhan.export') }}" class="btn btn-sm text-white" style="background-color: #0d9488; border-color: #0d9488;">
                    <i class="bi bi-download me-1"></i>Export
                </button>
            </div>
        </form>

        {{-- 4 KPI CARDS TIPOGRAFIS MURNI --}}
        <div class="row g-3">
            {{-- 1. Tingkat Kepatuhan Provinsi --}}
            <div class="col-12 col-md-6 col-lg-3">
                <div class="prc-kpi">
                    <p class="kpi-label mb-0">Tingkat Kepatuhan Provinsi</p>
                    <p class="kpi-value mt-1 mb-0">{{ number_format((float) $kpi['tingkat_kepatuhan'], 1, ',', '.') }}%</p>
                    <p class="kpi-sub mb-0">Rata-rata kepatuhan wajib pajak daerah</p>
                </div>
            </div>

            {{-- 2. Realisasi Lunas --}}
            <div class="col-12 col-md-6 col-lg-3">
                <div class="prc-kpi">
                    <p class="kpi-label mb-0">Realisasi Lunas</p>
                    <p class="kpi-value mt-1 mb-0">{{ $rpShort($kpi['realisasi_lunas']) }}</p>
                    <p class="kpi-sub mb-0">Terbayar dari total kewajiban</p>
                </div>
            </div>

            {{-- 3. Potensi Tertunggak --}}
            <div class="col-12 col-md-6 col-lg-3">
                <div class="prc-kpi">
                    <p class="kpi-label mb-0">Potensi Tertunggak</p>
                    <p class="kpi-value mt-1 mb-0">{{ $rpShort($kpi['total_tunggakan']) }}</p>
                    <p class="kpi-sub mb-0">
                        @if ($kpi['lewat_tempo'] > 0 || $kpi['belum_jatuh_tempo'] > 0)
                            Lewat tempo: {{ $rpShort($kpi['lewat_tempo']) }} · Belum jatuh tempo: {{ $rpShort($kpi['belum_jatuh_tempo']) }}
                        @else
                            Tagihan berstatus Belum Lunas
                        @endif
                    </p>
                </div>
            </div>

            {{-- 4. Daerah Prioritas --}}
            <div class="col-12 col-md-6 col-lg-3">
                <div class="prc-kpi">
                    <p class="kpi-label mb-0">Daerah Prioritas</p>
                    <p class="kpi-value mt-1 mb-0" style="font-size: 1.1rem;">{{ $kpi['daerah_prioritas'] }}</p>
                    <p class="kpi-sub mb-0">Fokus penanganan tunggakan tertinggi</p>
                </div>
            </div>
        </div>

        {{-- ROW 1: CHARTS --}}
        <div class="row g-3 mb-4">

            {{-- KIRI: 100% Stacked Horizontal Bar — Kepatuhan per Daerah --}}
            <div class="col-12 col-lg-6">
                <div class="prc-card p-3 h-100 prc-chart-card">
                    <h6 class="fw-bold mb-0">Tingkat Kepatuhan vs Ketidakpatuhan per Daerah</h6>
                    <p class="text-muted small mb-3">Horizontal 100% Stacked Bar · diurutkan % Tidak Patuh tertinggi</p>
                    @if (count($chartKepatuhan))
                        <div id="chartKepatuhanDaerah"></div>
                        <div class="chart-legend">
                            <div class="chart-legend-item">
                                <span class="chart-legend-dot" style="background:#0E7C6B"></span>
                                <span>Patuh <strong>{{ number_format((float) collect($chartKepatuhan)->avg('patuh_pct'), 1, ',', '.') }}%</strong></span>
                            </div>
                            <div class="chart-legend-item">
                                <span class="chart-legend-dot" style="background:#E06D53"></span>
                                <span>Tidak Patuh <strong>{{ number_format((float) collect($chartKepatuhan)->avg('tidak_patuh_pct'), 1, ',', '.') }}%</strong></span>
                            </div>
                        </div>
                    @else
                        <div class="prc-empty">Tidak ada data kepatuhan untuk filter terpilih.</div>
                    @endif
                </div>
            </div>

            {{-- KANAN: Donut Split — Faktor Tunggakan per Kategori Pajak --}}
            <div class="col-12 col-lg-6">
                <div class="prc-card prc-donut-card p-3 h-100 prc-chart-card-sm">
                    <div>
                        <h6 class="fw-bold mb-0">Faktor Tunggakan per Kategori Pajak</h6>
                        <p class="text-muted small mb-2">Distribusi nominal tunggakan (Belum Lunas)</p>
                    </div>
                    <div class="prc-donut-body">
                    @if (count($tunggakanPerKategori))
                        <div class="prc-donut-split">
                            <div id="chartTunggakanKategori" style="height: 320px;"></div>
                            <div class="prc-donut-list" id="tunggakanKategoriList">
                                @foreach ($tunggakanPerKategori as $item)
                                    <div class="prc-donut-row" data-kategori="{{ $item['nama_pajak'] }}" role="button" tabindex="0"
                                         aria-label="Lihat detail kategori {{ $item['nama_pajak'] }}">
                                        <div class="prc-donut-row-head">
                                            <span class="prc-donut-dot" style="background:{{ $item['color'] ?? '#0E7C6B' }}"></span>
                                            <span class="prc-donut-name">{{ $item['nama_pajak'] }}</span>
                                            <span class="prc-donut-count">{{ number_format($item['jumlah_tagihan'], 0, ',', '.') }} tagihan</span>
                                            <span class="prc-donut-pct">{{ number_format($item['pct'], 1, ',', '.') }}%</span>
                                        </div>
                                        <div class="prc-donut-track">
                                            <div class="prc-donut-fill" style="width:{{ $item['pct'] }}%;background:{{ $item['color'] ?? '#0E7C6B' }}"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="prc-insight-strip">
                            @php
                                $top2 = collect($tunggakanPerKategori)->take(2);
                                $top2Labels = $top2->pluck('nama_pajak')->implode(' & ');
                                $top2Pct = $top2->sum('pct');
                                $top2Nominal = $top2->sum('total_tunggakan');
                            @endphp
                            <div class="prc-insight-item">
                                <span class="prc-insight-dot" style="background:{{ $top2->first()['color'] ?? '#E06D53' }}"></span>
                                <span class="prc-insight-label">Penyumbang Terbesar</span>
                                <span class="prc-insight-value">{{ $top2Labels }}</span>
                                <span class="prc-insight-hint">{{ number_format($top2Pct, 1, ',', '.') }}% tunggakan ({{ $rpShort($top2Nominal) }})</span>
                            </div>
                            <div class="prc-insight-item">
                                <span class="prc-insight-dot" style="background:#0E7C6B"></span>
                                <span class="prc-insight-label">Total Tunggakan</span>
                                <span class="prc-insight-value">{{ $rpShort($kpi['total_tunggakan']) }}</span>
                                <span class="prc-insight-hint">{{ number_format($tunggakanPerKategori->count()) }} kategori pajak</span>
                            </div>
                        </div>
                    @else
                        <div class="prc-empty">Tidak ada data tunggakan untuk filter terpilih.</div>
                    @endif
                    </div>
                </div>
            </div>

        </div>

        {{-- ROW 2: MATRIKS ANALISIS KEPATUHAN & ARAH KEBIJAKAN --}}
        <div class="prc-card p-3">
            <div class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-3 mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Matriks Analisis Kepatuhan & Arah Kebijakan Daerah</h6>
                    <p class="text-muted small mb-0">1 baris per Kabupaten/Kota · diurutkan % Tidak Patuh tertinggi</p>
                </div>
                @php
                    $totalMatriks = count($matriks);
                    $totalPrioritas = collect($matriks)->where('is_prioritas', 1)->count();
                @endphp
                <div class="text-sm-end">
                    <div class="prc-filter-pills" role="group" aria-label="Filter matriks daerah">
                        <button type="button" class="prc-pill is-active" data-matriks-filter="semua" aria-pressed="true">Semua Daerah ({{ $totalMatriks }})</button>
                        <button type="button" class="prc-pill" data-matriks-filter="prioritas" aria-pressed="false">Prioritas Penagihan ({{ $totalPrioritas }})</button>
                    </div>
                    <p class="prc-matriks-status mb-0 mt-1" id="matriksStatus">Menampilkan semua {{ $totalMatriks }} daerah</p>
                </div>
            </div>

            @if (count($matriks))
                <div class="prc-table-wrap">
                    <table class="prc-rekap-table">
                        <thead>
                            <tr>
                                <th style="min-width: 180px;">DAERAH</th>
                                <th class="text-center" style="min-width: 100px;">TOTAL TAGIHAN</th>
                                <th class="text-center" style="min-width: 90px;">% PATUH</th>
                                <th class="text-center" style="min-width: 90px;">% TIDAK PATUH</th>
                                <th style="min-width: 280px;">FAKTOR DOMINAN TUNGGAKAN</th>
                                <th class="text-center" style="min-width: 200px;">ARAH KEBIJAKAN</th>
                            </tr>
                        </thead>
                        <tbody id="matriksBody">
                            @foreach ($matriks as $row)
                                <tr data-prioritas="{{ $row['is_prioritas'] ? '1' : '0' }}">
                                    <td>
                                        <div class="prc-rekap-daerah">{{ $row['daerah'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="prc-rekap-jumlah">{{ number_format($row['total_tagihan'], 0, ',', '.') }} tagihan</span>
                                        <div class="text-muted" style="font-size: .7rem;">{{ $rpShort($row['total_nominal']) }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="prc-rekap-pct prc-rekap-pct-high">{{ number_format($row['pct_patuh'], 1, ',', '.') }}%</span>
                                    </td>
                                    <td class="text-center">
                                        <span class="prc-rekap-pct prc-rekap-pct-low">{{ number_format($row['pct_tidak_patuh'], 1, ',', '.') }}%</span>
                                    </td>
                                    <td>
                                        <div class="prc-rekap-faktor">{{ $row['faktor_dominan'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        @php
                                            $policyClass = 'prc-badge-sosial';
                                            if (str_contains($row['arah_kebijakan'], 'Samsat')) $policyClass = 'prc-badge-samsat';
                                            elseif (str_contains($row['arah_kebijakan'], 'Audit')) $policyClass = 'prc-badge-audit';
                                        @endphp
                                        <span class="prc-badge-policy {{ $policyClass }}">{{ $row['arah_kebijakan'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="prc-empty">Tidak ada data matriks untuk filter terpilih.</div>
            @endif
        </div>

    </div>
@endsection

@push('scripts')
    @include('Perencanaan.partials.drill-modal')
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
    <script src="{{ asset('js/Dispenda/filters.js') }}"></script>
    <script src="{{ asset('js/Dispenda/detail-modal.js') }}"></script>
    <script src="{{ asset('js/Dispenda/kepatuhan-tunggakan.js') }}"></script>

    <script type="application/json" id="data-chart-kepatuhan">@json($chartKepatuhan)</script>
    <script type="application/json" id="data-tunggakan-kategori">@json($tunggakanPerKategori)</script>
    <script type="application/json" id="detail-config">@json($detailConfig)</script>

@endpush