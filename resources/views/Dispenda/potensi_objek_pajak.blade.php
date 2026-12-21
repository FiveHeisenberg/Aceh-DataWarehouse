@php
    $rp = fn ($v) => 'Rp ' . number_format((float) ($v ?? 0), 0, ',', '.');
    $rpShort = fn ($v) => $v >= 1_000_000_000
        ? 'Rp ' . number_format($v / 1_000_000_000, 1, ',', '.') . ' M'
        : ($v >= 1_000_000
            ? 'Rp ' . number_format($v / 1_000_000, 0, ',', '.') . ' Jt'
            : 'Rp ' . number_format($v, 0, ',', '.'));

    // Detail config for modal (reuse existing pattern)
    $detailConfig = [
        'urlTemplate' => route('dispenda.objek-pajak.detail', ['id' => '__ID__']),
        'sections' => [
            [
                'title' => 'Informasi Objek',
                'statusText' => 'Aktif',
                'fields' => [
                    ['label' => 'ID Objek', 'key' => 'id_objek', 'type' => 'mono'],
                    ['label' => 'Jenis Pajak', 'key' => 'nama_pajak'],
                    ['label' => 'Nomor Identitas Aset', 'key' => 'nomor_identitas_aset', 'type' => 'mono', 'showIf' => true],
                    ['label' => 'Tarif Pajak', 'key' => 'tarif_persentase', 'type' => 'percent', 'showIf' => true],
                    ['label' => 'Nilai Aset / Potensi Pajak', 'key' => 'nilai_aset', 'type' => 'money', 'span' => true],
                    ['label' => 'Rincian Objek', 'key' => 'rincian_objek', 'span' => true, 'type' => 'plain', 'showIf' => true],
                ],
            ],
            [
                'title' => 'Wajib Pajak (Pemilik)',
                'fields' => [
                    ['label' => 'NIK', 'key' => 'nik_wp', 'type' => 'mono'],
                    ['label' => 'NPWPD', 'key' => 'npwpd', 'type' => 'mono'],
                    ['label' => 'Nama Lengkap', 'key' => 'pemilik', 'span' => true],
                    ['label' => 'Alamat', 'key' => 'alamat', 'span' => true, 'type' => 'plain'],
                    ['label' => 'Kabupaten/Kota', 'key' => 'nama_kabupaten_kota', 'type' => 'strip'],
                ],
            ],
        ],
    ];
@endphp
@extends('layouts.app')

@push('styles')
    @include('Perencanaan.partials.styles')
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
        .prc-rekap-table tbody tr.is-total {
            background: #f8fafc;
            font-weight: 700;
        }
        .prc-rekap-table tbody tr.is-total td {
            border-top: 2px solid #e2e8f0;
        }

        .prc-rekap-kategori {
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
        .prc-rekap-pct-med { color: #F59E0B; }
        .prc-rekap-pct-high { color: #0E7C6B; }

        /* Status badges - soft colors */
        .prc-status {
            display: inline-block;
            padding: .15rem .55rem;
            border-radius: 999px;
            font-size: .68rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .prc-status-berjalan { background: #d1fae5; color: #065f46; }
        .prc-status-terkendala { background: #fef3c7; color: #92400e; }
        .prc-status-belum { background: #fdecec; color: #c0503b; }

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
    </style>
@endpush

@section('content')
    <div class="d-flex flex-column gap-4 mx-auto" style="max-width: 1400px;">

        {{-- HEADER + FILTER --}}
        <form method="GET" action="{{ route('dispenda.potensi-objek') }}" id="filter-potensi" class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-3">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb small mb-0">
                        <li class="breadcrumb-item"><a href="{{ url('/index') }}" class="text-decoration-none text-dark">Home</a></li>
                        <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Pendapatan Daerah</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Potensi & Sebaran Objek Pajak</li>
                    </ol>
                </nav>
                <h1 class="h3 fw-bold mb-0" style="color: #111827;">Potensi & Sebaran Objek Pajak</h1>
                <p class="mb-0 mt-1" style="font-size: .875rem; color: #6b7280;">Analisis sebaran potensi pajak per wilayah, komposisi kategori, dan celah realisasi (tax gap).</p>
            </div>
            <div class="d-flex gap-2 align-items-center flex-shrink-0 flex-wrap">
                <div>
                    <label for="filter-kategori" class="visually-hidden">Kategori Pajak</label>
                    <select name="kategori" id="filter-kategori" class="form-select form-select-sm shadow-sm" style="width: auto; min-width: 200px;">
                        <option value="Semua" @selected($kategori === 'Semua')>Semua Kategori</option>
                        @foreach ($kategoriOptions as $k)
                            <option value="{{ $k['id'] }}" @selected((string) $kategori === (string) $k['id'])>{{ $k['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-kabupaten" class="visually-hidden">Kabupaten/Kota</label>
                    <select name="kabupaten" id="filter-kabupaten" class="form-select form-select-sm shadow-sm" style="width: auto; min-width: 200px;">
                        <option value="Semua" @selected($kabupaten === 'Semua')>Semua Daerah</option>
                        @foreach ($wilayahOptions as $w)
                            <option value="{{ $w['id'] }}" @selected((string) $kabupaten === (string) $w['id'])>{{ $w['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-sm text-white" style="background-color: #111827; border-color: #111827;">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <button type="submit" formaction="{{ route('dispenda.potensi-objek.export') }}" class="btn btn-sm text-white" style="background-color: #0d9488; border-color: #0d9488;">
                    <i class="bi bi-download me-1"></i>Export
                </button>
            </div>
        </form>

        {{-- 4 KPI CARDS TIPOGRAFIS MURNI --}}
        <div class="row g-3">
            {{-- 1. Total Objek Pajak --}}
            <div class="col-12 col-md-6 col-lg-3">
                <div class="prc-kpi">
                    <p class="kpi-label mb-0">Total Objek Pajak</p>
                    <p class="kpi-value mt-1 mb-0">{{ number_format((int) $kpi['total_objek'], 0, ',', '.') }} Unit</p>
                    <p class="kpi-sub mb-0">Terdaftar di seluruh Aceh</p>
                </div>
            </div>

            {{-- 2. Total Potensi Pajak --}}
            <div class="col-12 col-md-6 col-lg-3">
                <div class="prc-kpi">
                    <p class="kpi-label mb-0">Total Potensi Pajak</p>
                    <p class="kpi-value mt-1 mb-0">{{ $rpShort($kpi['total_potensi']) }}</p>
                    <p class="kpi-sub mb-0">Proyeksi potensi tahunan</p>
                </div>
            </div>

            {{-- 3. Rasio Objek Aktif --}}
            <div class="col-12 col-md-6 col-lg-3">
                <div class="prc-kpi">
                    <p class="kpi-label mb-0">Rasio Objek Aktif</p>
                    <p class="kpi-value mt-1 mb-0">{{ number_format((float) $kpi['rasio_aktif'], 1, ',', '.') }}%</p>
                    <p class="kpi-sub mb-0">{{ number_format((int) $kpi['objek_aktif'], 0, ',', '.') }} objek punya tagihan tahun ini</p>
                </div>
            </div>

            {{-- 4. Sektor Potensi Utama --}}
            <div class="col-12 col-md-6 col-lg-3">
                <div class="prc-kpi">
                    <p class="kpi-label mb-0">Sektor Potensi Utama</p>
                    <p class="kpi-value mt-1 mb-0" style="font-size: 1.1rem;">{{ $kpi['sektor_utama'] }}</p>
                    <p class="kpi-sub mb-0">Kategori pajak kontribusi terbesar</p>
                </div>
            </div>
        </div>

        {{-- ROW 1: CHARTS --}}
        <div class="row g-3 mb-4">

            {{-- KIRI: Horizontal Bar — Sebaran Potensi per Kabupaten/Kota --}}
            <div class="col-12 col-lg-6">
                <div class="prc-card p-3 h-100 prc-chart-card">
                    <h6 class="fw-bold mb-0">Sebaran Potensi Pajak per Kabupaten/Kota</h6>
                    <p class="text-muted small mb-3">Estimasi potensi pajak tahunan · Emerald gradient</p>
                    @if (count($potensiPerWilayah))
                        <div id="chartPotensiWilayah"></div>
                    @else
                        <div class="prc-empty">Tidak ada data potensi untuk filter terpilih.</div>
                    @endif
                </div>
            </div>

            {{-- KANAN: Donut Split — Komposisi Potensi per Kategori Pajak --}}
            <div class="col-12 col-lg-6">
                <div class="prc-card prc-donut-card p-3 h-100 prc-chart-card-sm">
                    <div>
                        <h6 class="fw-bold mb-0">Komposisi Potensi per Kategori Pajak</h6>
                        <p class="text-muted small mb-2">Distribusi nilai aset objek pajak</p>
                    </div>
                    <div class="prc-donut-body">
                    @if (count($komposisiPotensi))
                        <div class="prc-donut-split">
                            <div id="chartKomposisiKategori" style="height: 320px;"></div>
                            <div class="prc-donut-list" id="komposisiKategoriList">
                                @foreach ($komposisiPotensi as $item)
                                    <div class="prc-donut-row" data-kategori="{{ $item['nama_pajak'] }}" role="button" tabindex="0"
                                         aria-label="Lihat detail kategori {{ $item['nama_pajak'] }}">
                                        <div class="prc-donut-row-head">
                                            <span class="prc-donut-dot" style="background:{{ $item['color'] ?? '#0E7C6B' }}"></span>
                                            <span class="prc-donut-name">{{ $item['nama_pajak'] }}</span>
                                            <span class="prc-donut-count">{{ number_format($item['jumlah_objek'], 0, ',', '.') }} objek</span>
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
                                $top2 = collect($komposisiPotensi)->take(2);
                                $top2Labels = $top2->pluck('nama_pajak')->implode(' & ');
                                $top2Pct = $top2->sum('pct');
                                $top2Nominal = $top2->sum('total_potensi');
                            @endphp
                            <div class="prc-insight-item">
                                <span class="prc-insight-dot" style="background:{{ $top2->first()['color'] ?? '#0E7C6B' }}"></span>
                                <span class="prc-insight-label">Kontribusi Utama</span>
                                <span class="prc-insight-value">{{ $top2Labels }}</span>
                                <span class="prc-insight-hint">{{ number_format($top2Pct, 1, ',', '.') }}% potensi total ({{ $rpShort($top2Nominal) }})</span>
                            </div>
                            <div class="prc-insight-item">
                                <span class="prc-insight-dot" style="background:#64748B"></span>
                                <span class="prc-insight-label">Total Potensi</span>
                                <span class="prc-insight-value">{{ $rpShort($kpi['total_potensi']) }}</span>
                                <span class="prc-insight-hint">{{ number_format($komposisiPotensi->count()) }} kategori pajak</span>
                            </div>
                        </div>
                    @else
                        <div class="prc-empty">Tidak ada data komposisi untuk filter terpilih.</div>
                    @endif
                    </div>
                </div>
            </div>

        </div>

        {{-- ROW 2: REKAPITULASI BASIS OBJEK & CELAH REALISASI (TAX GAP) --}}
        <div class="prc-card p-3">
            <div class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-3 mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Rekapitulasi Basis Objek & Celah Realisasi (Tax Gap)</h6>
                    <p class="text-muted small mb-0">1 baris per Kategori Pajak + baris Total/Rata-rata · Realisasi dari pembayaran aktual</p>
                </div>
            </div>

            @if (count($rekapRows))
                <div class="prc-table-wrap">
                    <table class="prc-rekap-table">
                        <thead>
                            <tr>
                                <th style="min-width: 220px;">KATEGORI PAJAK</th>
                                <th class="text-center" style="min-width: 110px;">JUMLAH OBJEK</th>
                                <th class="text-end" style="min-width: 160px;">POTENSI TAHUNAN</th>
                                <th class="text-end" style="min-width: 160px;">REALISASI TAGIHAN</th>
                                <th class="text-center" style="min-width: 180px;">STATUS OPTIMALISASI</th>
                            </tr>
                        </thead>
                        <tbody id="rekapBody">
                            @foreach ($rekapRows as $row)
                                <tr class="{{ ($row['is_total'] ?? false) ? 'is-total' : '' }}">
                                    <td>
                                        <div class="prc-rekap-kategori">{{ $row['kategori'] }}</div>
                                    </td>
                                    <td class="text-center">
                                        <span class="prc-rekap-jumlah">{{ number_format($row['jumlah_objek'], 0, ',', '.') }} Unit</span>
                                    </td>
                                    <td class="text-end prc-rekap-nominal">{{ $rpShort($row['potensi_tahunan']) }}</td>
                                    <td class="text-end prc-rekap-nominal">{{ $rpShort($row['realisasi_tagihan']) }}</td>
                                    <td class="text-center">
                                        @php
                                            $pct = (float) $row['pct_realisasi'];
                                            $pctClass = $pct >= 90 ? 'prc-rekap-pct-high' : ($pct >= 60 ? 'prc-rekap-pct-med' : 'prc-rekap-pct-low');
                                        @endphp
                                        <div class="d-flex align-items-center justify-content-center gap-2">
                                            <span class="prc-rekap-pct {{ $pctClass }}">{{ number_format($pct, 1, ',', '.') }}%</span>
                                            <span class="prc-status {{ $row['status_class'] }}">{{ $row['status'] }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="prc-empty">Tidak ada data rekapitulasi untuk filter terpilih.</div>
            @endif
        </div>

    </div>
@endsection

@push('scripts')
    @include('Perencanaan.partials.drill-modal')
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
    <script src="{{ asset('js/Dispenda/filters.js') }}"></script>
    <script src="{{ asset('js/Dispenda/detail-modal.js') }}"></script>
    <script src="{{ asset('js/Dispenda/potensi-objek-pajak.js') }}"></script>

    <script type="application/json" id="data-potensi-wilayah">@json($potensiPerWilayah)</script>
    <script type="application/json" id="data-komposisi-kategori">@json($komposisiPotensi)</script>
    <script type="application/json" id="detail-config">@json($detailConfig)</script>
@endpush