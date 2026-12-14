@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        :root {
            --ov-ink: #1f2937;
            --ov-muted: #6b7280;
            --ov-line: #e5e7eb;
            --ov-soft: #f8fafc;
            --ov-navy: #2f4b78;
            --ov-teal: #3f8fb0;
            --ov-teal-ink: #0d9488;
        }

        .ov-wrap { max-width: 1500px; }
        .ov-badge {
            display: inline-flex; align-items: center; gap: .35rem;
            font-size: .72rem; font-weight: 700; letter-spacing: .01em;
            padding: .28rem .6rem; border-radius: .4rem; line-height: 1;
        }
        .ov-badge.teal { background: #e7f6f3; color: #0d7a70; border: 1px solid #c7ece5; }
        .ov-badge.amber { background: #fdf3e2; color: #a86b12; border: 1px solid #f5e2c2; }
        .ov-badge-dot { width: .42rem; height: .42rem; border-radius: 50%; display: inline-block; }

        .ov-title { font-size: 2.15rem; font-weight: 800; color: #111827; letter-spacing: -.02em; margin: .35rem 0 .2rem; line-height: 1.15; }
        .ov-title .accent { color: var(--ov-teal-ink); }
        .ov-subtitle { font-size: .8rem; color: #6b7280; }

        .ov-filter { padding: .15rem 0 .35rem; }
        .ov-filter label { font-size: .72rem; color: #64748b; margin-bottom: 0; font-weight: 500; white-space: nowrap; }
        .ov-filter .form-select { font-size: .82rem; min-width: 150px; border-color: #d1d9e2; border-radius: .4rem; color: #1f2937; }
        .ov-filter .form-select:focus { border-color: #93b4a3; box-shadow: 0 0 0 .2rem rgba(13, 148, 136, .12); }
        .ov-btn-ghost {
            font-size: .82rem; font-weight: 500; color: #374151;
            background: #fff; border: 1px solid #d1d9e2; border-radius: .4rem;
            padding: .38rem .75rem;
        }
        .ov-btn-ghost:hover { background: #f8fafc; }

        .ov-chip {
            display: inline-flex; align-items: center; gap: .35rem;
            font-size: .72rem; color: #64748b;
            padding: .2rem .55rem; border-radius: .25rem; background: #fff;
            border: 1px solid #e5e7eb;
        }
        .ov-chip.warn { background: #fff9ef; color: #a86b12; border-color: #eadfc9; }
        .ov-dot { width: .38rem; height: .38rem; border-radius: 50%; background: #94a3b8; display: inline-block; }
        .ov-chip.warn .ov-dot { background: #d99a2b; }

        .ov-card {
            background: #fff; border: 1px solid var(--ov-line); border-radius: .75rem;
        }
        .ov-card-h { padding: .8rem .9rem .2rem; }
        .ov-card-title { font-size: .92rem; font-weight: 700; color: #1f2937; margin: 0; }
        .ov-card-sub { font-size: .72rem; color: #6b7280; margin: .12rem 0 0; }
        .ov-card-body { padding: .6rem .9rem .9rem; }
        .ov-note { font-size: .7rem; color: #8a94a3; line-height: 1.45; }
        .ov-note.warn { color: #a86b12; }
        .ov-chart { position: relative; height: 270px; }
        .ov-chart.sm { height: 236px; }

        /* KPI */
        .ov-kpi {
            position: relative; background: #fff; border: 1px solid var(--ov-line);
            border-radius: .75rem; padding: .7rem .8rem .75rem; height: 100%;
        }
        .ov-kpi .k-icon {
            position: absolute; top: .6rem; right: .6rem;
            width: 26px; height: 26px; border-radius: .4rem;
            display: flex; align-items: center; justify-content: center;
            background: #f1f5f9; color: #64748b; font-size: .85rem;
        }
        .ov-kpi .k-label { font-size: .78rem; font-weight: 600; letter-spacing: 0; color: #475569; padding-right: 1.7rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ov-kpi .k-value { font-size: 1.55rem; font-weight: 800; color: #0f172a; line-height: 1.15; margin-top: .2rem; }
        .ov-kpi .k-unit { font-size: .7rem; color: #6b7280; margin-top: .05rem; }
        .ov-kpi .k-foot { display: flex; align-items: center; gap: .4rem; flex-wrap: wrap; margin-top: .45rem; }
        .ov-kpi .k-note { font-size: .68rem; color: #8a94a3; }
        .k-delta {
            font-size: .68rem; font-weight: 700; border-radius: 999px;
            padding: .1rem .42rem; display: inline-flex; align-items: center; gap: .15rem;
        }
        .k-delta.flat,
        .k-delta.up,
        .k-delta.down { background: #eef2f7; color: #334155; }
        .k-delta .tri { font-size: .55rem; color: #334155; }
        .k-warn {
            margin-top: .45rem; font-size: .66rem; color: #a86b12;
            background: #fdf6e7; border: 1px solid #f2e3c2; border-radius: .4rem;
            padding: .28rem .4rem; display: flex; gap: .3rem; align-items: flex-start; line-height: 1.35;
        }

        /* tables */
        .ov-table { margin: 0; }
        .ov-table thead th {
            font-size: .78rem; letter-spacing: 0;
            color: #6b7280; font-weight: 600; border-bottom: 1px solid var(--ov-line);
            white-space: nowrap;
        }
        .ov-table tbody td { font-size: .78rem; color: #334155; vertical-align: middle; border-color: #eef2f7; }
        .ov-table tbody tr:last-child td { border-bottom: 0; }
        .ov-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .ov-table .first { font-weight: 600; color: #1f2937; }
        .ov-selisih.up,
        .ov-selisih.down,
        .ov-selisih.flat { color: #334155; font-weight: 700; }

        .bdg { font-size: .66rem; font-weight: 700; padding: .16rem .45rem; border-radius: 999px; white-space: nowrap; }
        .bdg.done { background: #e7f5ec; color: #2f855a; }
        .bdg.partial { background: #fdf6e7; color: #a86b12; }
        .bdg.none { background: #f1f5f9; color: #64748b; }

        /* map */
        #ovMap { height: 340px; border-radius: .6rem; background: #dbe7ea; transition: height .4s cubic-bezier(.4, 0, .2, 1); }
        #ovMap .leaflet-interactive:focus,
        #ovMap:focus,
        .leaflet-container:focus,
        .leaflet-container:focus-visible { outline: none; }
        .ov-map-tip {
            background: rgba(255, 255, 255, .96); border: 1px solid #cbd5e1;
            border-radius: .4rem; box-shadow: 0 2px 8px rgba(15, 23, 42, .12);
            font-size: .72rem; color: #334155; padding: .35rem .5rem;
        }
        .ov-map-tip strong { color: #0f172a; }
        .ov-map-pin span {
            display: block; width: 10px; height: 10px; border-radius: 50%;
            background: #b42318; border: 2px solid #fff; box-shadow: 0 0 0 1px #b42318;
        }
        .ov-map-legend {
            background: rgba(255, 255, 255, .95); border: 1px solid #e2e8f0;
            border-radius: .45rem; padding: .4rem .55rem; font-size: .68rem; color: #475569;
            box-shadow: 0 1px 4px rgba(15, 23, 42, .08);
        }
        .ov-map-legend .bar {
            height: 8px; width: 130px; border-radius: 4px; margin: .25rem 0 .15rem;
            background: linear-gradient(90deg, #e3ece5, #a8c4ae, #5f8f6f);
        }
        .ov-map-legend .ends { display: flex; justify-content: space-between; }
        .ov-toggle { display: inline-flex; border: 1px solid #dbe1e8; border-radius: .45rem; overflow: hidden; }
        .ov-toggle button {
            font-size: .72rem; font-weight: 600; color: #475569; background: #fff;
            border: 0; padding: .3rem .6rem;
        }
        .ov-toggle button.active { background: #eef2f7; color: #1f2937; }
        .ov-toggle button + button { border-left: 1px solid #dbe1e8; }

        /* expandable map */
        #mapRow .map-col,
        #mapRow .rank-col {
            transition: width .4s cubic-bezier(.4, 0, .2, 1), max-width .4s cubic-bezier(.4, 0, .2, 1);
        }
        #mapRow.map-expanded .map-col,
        #mapRow.map-expanded .rank-col {
            width: 100% !important;
            max-width: 100% !important;
        }
        #mapRow.map-expanded #ovMap { height: 560px; }
        .ov-icon-btn {
            display: inline-flex; align-items: center; justify-content: center;
            width: 32px; height: 32px; padding: 0;
            font-size: .9rem; color: #475569;
            background: #fff; border: 1px solid #d1d9e2; border-radius: .4rem;
        }
        .ov-icon-btn:hover { background: #f8fafc; color: #1f2937; }
        .ov-icon-btn:focus-visible { outline: 2px solid #93b4a3; outline-offset: 1px; }

        /* ranking */
        .ov-rank-row { display: grid; grid-template-columns: 92px 1fr 46px; align-items: center; gap: .55rem; margin-bottom: .6rem; }
        .ov-rank-name { font-size: .76rem; color: #334155; }
        .ov-rank-track { height: 9px; background: #eef2f7; border-radius: 4px; overflow: hidden; }
        .ov-rank-fill { height: 100%; background: #6f93b8; border-radius: 4px; }
        .ov-rank-val { font-size: .74rem; font-weight: 700; color: #1f2937; text-align: right; font-variant-numeric: tabular-nums; }

        /* severity */
        .ov-sev { width: 100%; border-collapse: separate; border-spacing: 3px; }
        .ov-sev th { font-size: .68rem; color: #64748b; font-weight: 700; text-align: center; padding: .2rem; }
        .ov-sev th.rowh { text-align: left; }
        .ov-sev td { text-align: center; font-size: .78rem; font-weight: 700; padding: .5rem .3rem; border-radius: .35rem; color: #1f2937; }
        .ov-sev td.rowh { text-align: left; font-weight: 600; color: #1f2937; background: transparent; font-size: .76rem; }
        .sev-0 { background: #eef2f7; color: #94a3b8 !important; }
        .sev-1 { background: #b9c9dd; }
        .sev-2 { background: #6f8bab; color: #fff !important; }

        /* status */
        .ov-status-bar { display: flex; height: 30px; border-radius: .4rem; overflow: hidden; margin: .3rem 0 .7rem; }
        .ov-status-seg { display: flex; align-items: center; justify-content: center; font-size: .68rem; font-weight: 700; color: #fff; }
        .ov-status-list { display: flex; flex-wrap: wrap; gap: .8rem; }
        .ov-status-item { display: flex; align-items: center; gap: .35rem; font-size: .74rem; color: #475569; }
        .ov-status-swatch { width: 10px; height: 10px; border-radius: 2px; }
        .ov-info-box { border: 1px solid var(--ov-line); border-radius: .5rem; padding: .5rem .6rem; background: var(--ov-soft); }
        .ov-info-box .t { font-size: .66rem; color: #64748b; }
        .ov-info-box .v { font-size: .86rem; font-weight: 700; color: #1f2937; }

        .ov-footer-note { font-size: .7rem; color: #94a3b8; line-height: 1.5; }
        .ov-footer-note b { color: #6b7280; font-weight: 600; }
    </style>
@endpush

@section('content')
    @php
        $rankValues = array_column($ranking, 'value');
        $rankMax = $rankValues ? max($rankValues) : 1;
        $statusTotal = array_sum(array_column($statusTanggap, 'pct'));
        $tanggapDaruratCount = 0;
        foreach ($statusTanggap as $st) {
            if ($st['label'] === 'Tanggap darurat') {
                $tanggapDaruratCount = $st['value'];
                break;
            }
        }
    @endphp

    <div class="ov-wrap container-fluid py-3">

        {{-- Breadcrumb --}}
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Home</a></li>
                <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Ketangguhan Bencana</a></li>
                <li class="breadcrumb-item active" aria-current="page">Overview Bencana</li>
            </ol>
        </nav>

        {{-- Header --}}
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="ov-badge teal"><span class="ov-badge-dot" style="background:#0d9488;"></span> Ketangguhan Bencana</span>
            <span class="ov-badge amber"><span class="ov-badge-dot" style="background:#d99a2b;"></span> Data warehouse terhubung</span>
        </div>
        <h1 class="ov-title">Overview <span class="accent">Bencana</span></h1>

        {{-- Filter --}}
        <div class="ov-filter mt-3">
            <div class="d-flex flex-wrap align-items-center gap-3 gap-lg-4">
                <div class="d-flex align-items-center gap-2">
                    <label for="fPeriode">Periode</label>
                    <select id="fPeriode" class="form-select form-select-sm">
                        <option selected>{{ $filters['periode'] }}</option>
                    </select>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label for="fBanding">Bandingkan dengan</label>
                    <select id="fBanding" class="form-select form-select-sm">
                        <option selected>{{ $filters['bandingkan'] }}</option>
                    </select>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label for="fPosisi">Posisi data per</label>
                    <select id="fPosisi" class="form-select form-select-sm">
                        <option selected>{{ $filters['posisi'] }}</option>
                    </select>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <div class="d-flex align-items-center gap-2">
                    <label for="fWilayah">Kabupaten/Kota</label>
                    <select id="fWilayah" class="form-select form-select-sm">
                        <option selected>{{ $filters['wilayah'] }}</option>
                    </select>
                </div>
                <button type="button" class="ov-btn-ghost">Filter lainnya (3)</button>
                <button type="button" class="ov-btn-ghost">Atur ulang</button>
            </div>
        </div>

        {{-- Status chips --}}
        <div class="d-flex flex-wrap gap-2 mt-2 mb-3">
            @foreach ($statusChips as $chip)
                <span class="ov-chip {{ $chip['tone'] }}">{{ $chip['label'] }}</span>
            @endforeach
        </div>

        {{-- KPI --}}
        <div class="row g-3 mb-3">
            @foreach ($kpis as $k)
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="ov-kpi">
                        <span class="k-icon"><i class="bi {{ $k['icon'] }}"></i></span>
                        <div class="k-label">{{ $k['label'] }}</div>
                        <div class="k-value">{{ $k['value'] }}</div>
                        <div class="k-unit">{{ $k['unit'] }}</div>
                            <div class="k-foot">
                                <span class="k-delta {{ $k['tone'] }}">
                                    @if ($k['tone'] === 'up')<span class="tri">▲</span>@elseif ($k['tone'] === 'down')<span class="tri">▼</span>@endif
                                    {{ $k['delta'] }}
                                </span>
                                <span class="k-note">{{ $k['note'] }}</span>
                                <a href="{{ route('ketangguhan-bencana.daftar-kejadian') }}" class="k-note text-decoration-none">Lihat kejadian ›</a>
                            </div>
                        @if (!empty($k['warn']))
                            <div class="k-warn"><i class="bi bi-exclamation-circle"></i><span>{{ $k['warn'] }}</span></div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Row 1: quarterly chart + comparison --}}
        <div class="row g-3 mb-3">
            <div class="col-xl-7">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Kejadian per Triwulan menurut Jenis Bencana</p>
                        <p class="ov-card-sub">Jumlah kejadian; garis putus-putus = tahun sebelumnya.</p>
                    </div>
                    <div class="ov-card-body">
                        <div class="ov-chart"><canvas id="quarterChart"></canvas></div>
                        <p class="ov-note mt-2 mb-0">Triwulan berjalan belum lengkap; angka dibaca sebagai tren, bukan total tahun penuh.</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Perbandingan Tahunan</p>
                        <p class="ov-card-sub">Selisih 2026 vs 2025.</p>
                    </div>
                    <div class="ov-card-body pt-1">
                        <div class="table-responsive">
                            <table class="table table-sm ov-table">
                                <thead>
                                    <tr>
                                        <th>Indikator</th>
                                        <th class="num">2024</th>
                                        <th class="num">2025</th>
                                        <th class="num">2026</th>
                                        <th class="num">Selisih</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($comparison as $row)
                                        <tr>
                                            <td class="first">{{ $row['indikator'] }}</td>
                                            <td class="num">{{ $row['y2024'] }}</td>
                                            <td class="num">{{ $row['y2025'] }}</td>
                                            <td class="num fw-bold">{{ $row['y2026'] }}</td>
                                            <td class="num">
                                                <span class="k-delta {{ $row['tone'] }}">
                                                    @if ($row['tone'] === 'up')<span class="tri">▲</span>@elseif ($row['tone'] === 'down')<span class="tri">▼</span>@endif
                                                    {{ trim(str_replace(['▼', '▲'], '', $row['selisih'])) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Row 2: loss vs budget --}}
        <div class="row g-3 mb-3">
            <div class="col-12">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Kerugian vs Anggaran Pemulihan per Tahun</p>
                        <p class="ov-card-sub">Rp miliar, menurut tahun kejadian.</p>
                    </div>
                    <div class="ov-card-body">
                        <div class="ov-chart sm"><canvas id="lossBudgetChart"></canvas></div>
                        <p class="ov-note mt-2 mb-0">Anggaran adalah nilai tercatat, bukan realisasi belanja; tidak digunakan untuk menyimpulkan rasio pemulihan.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Map + ranking --}}
        <div class="row g-3 mb-3" id="mapRow">
            <div class="col-xl-7 map-col">
                <div class="ov-card h-100">
                    <div class="ov-card-h d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <p class="ov-card-title">Peta Intensitas Dampak</p>
                            <p class="ov-card-sub">Terdampak = meninggal + mengungsi. Wilayah memakai dim_wilayah v1.</p>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="ov-toggle" role="group" aria-label="Mode peta">
                                <button type="button" data-map-mode="kejadian" class="active">Jumlah kejadian</button>
                                <button type="button" data-map-mode="dampak">Warga terdampak</button>
                            </div>
                            <button type="button" class="ov-icon-btn" id="mapExpand" aria-pressed="false" aria-label="Perbesar peta" title="Perbesar peta">
                                <i class="bi bi-arrows-fullscreen"></i>
                            </button>
                        </div>
                    </div>
                    <div class="ov-card-body pt-2">
                        <div id="ovMap"></div>
                        <p class="ov-note mt-2 mb-0">Penyebut penduduk per kabupaten/kota belum tersedia di sumber bencana. Peta menampilkan agregasi wilayah, bukan titik presisi kejadian.</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-5 rank-col">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Warga Terdampak</p>
                        <p class="ov-card-sub">Lima kabupaten/kota tertinggi berdasarkan meninggal + mengungsi.</p>
                    </div>
                    <div class="ov-card-body pt-2">
                        @foreach ($ranking as $r)
                            <div class="ov-rank-row">
                                <div class="ov-rank-name">{{ $r['nama'] }}</div>
                                <div class="ov-rank-track">
                                    <div class="ov-rank-fill" style="width: {{ round($r['value'] / $rankMax * 100) }}%"></div>
                                </div>
                                <div class="ov-rank-val">{{ number_format($r['value'], 0, ',', '.') }}</div>
                            </div>
                        @endforeach
                        <p class="ov-note mt-2 mb-0">Penyebut penduduk belum tersedia; ditampilkan sebagai jumlah absolut.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Lifecycle matrix --}}
        <div class="ov-card mb-3">
            <div class="ov-card-h">
                <p class="ov-card-title">Matriks Siklus Penanganan per Kejadian</p>
                <p class="ov-card-sub">Tiap kolom diagregasi terpisah per id_bencana sebelum digabung. Korban = meninggal · mengungsi. Klik nama kejadian untuk membuka rincian.</p>
            </div>
            <div class="ov-card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-sm ov-table align-middle">
                        <thead>
                            <tr>
                                <th>Kejadian</th>
                                <th class="num">Korban</th>
                                <th class="num">Kerusakan</th>
                                <th>Bantuan</th>
                                <th class="text-center">Rehabilitasi</th>
                                <th class="text-center">Rekonstruksi</th>
                                <th class="text-center">Waktu respons</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($matrix as $m)
                                <tr>
                                    <td>
                                        <a href="{{ route('ketangguhan-bencana.detail-kejadian', $m['id']) }}" class="first text-decoration-none">{{ $m['nama'] }}</a>
                                        <div class="ov-note">{{ $m['jenis'] }} · {{ $m['tanggal'] }}</div>
                                    </td>
                                    <td class="num">{{ $m['korban'] }}</td>
                                    <td class="num">{{ $m['kerusakan'] }}</td>
                                    <td>
                                        @if ($m['bantuan'] === 'Belum ada')
                                            <span class="bdg none">Belum ada</span>
                                        @else
                                            {{ $m['bantuan'] }}
                                        @endif
                                    </td>
                                    <td class="text-center"><span class="bdg {{ $m['rehab_tone'] }}">{{ $m['rehab'] }} selesai</span></td>
                                    <td class="text-center"><span class="bdg {{ $m['rekon_tone'] }}">{{ $m['rekon'] }}{{ $m['rekon_tone'] !== 'none' ? ' selesai' : '' }}</span></td>
                                    <td class="text-center">{{ $m['respons'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Severity + status --}}
        <div class="row g-3 mb-3">
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Jenis Bencana menurut Keparahan</p>
                        <p class="ov-card-sub">Jumlah kejadian 2024–2026.</p>
                    </div>
                    <div class="ov-card-body pt-2">
                        <table class="ov-sev">
                            <thead>
                                <tr>
                                    <th class="rowh">Jenis</th>
                                    <th>Ringan</th>
                                    <th>Sedang</th>
                                    <th>Berat</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($severity as $s)
                                    <tr>
                                        <td class="rowh">{{ $s['jenis'] }}</td>
                                        <td class="sev-{{ $s['ringan'] }}">{{ $s['ringan'] }}</td>
                                        <td class="sev-{{ $s['sedang'] }}">{{ $s['sedang'] }}</td>
                                        <td class="sev-{{ $s['berat'] }}">{{ $s['berat'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <p class="ov-note mt-2 mb-0">Warna lebih gelap berarti nilai lebih tinggi dalam kolom yang sama.</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Status Tanggap <span class="ov-note">({{ $filters['posisi'] }})</span></p>
                        <p class="ov-card-sub">Distribusi status seluruh kejadian.</p>
                    </div>
                    <div class="ov-card-body pt-2">
                        <div class="ov-status-bar">
                            @foreach ($statusTanggap as $st)
                                <div class="ov-status-seg" style="width: {{ $st['pct'] }}%; background: {{ $st['color'] }};">{{ $st['pct'] }}%</div>
                            @endforeach
                        </div>
                        <div class="ov-status-list mb-2">
                            @foreach ($statusTanggap as $st)
                                <span class="ov-status-item">
                                    <span class="ov-status-swatch" style="background: {{ $st['color'] }};"></span>
                                    {{ $st['label'] }} · {{ $st['value'] }}
                                </span>
                            @endforeach
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="ov-info-box">
                                    <div class="t">Tanggap darurat</div>
                                    <div class="v">{{ $tanggapDaruratCount }} kejadian</div>
                                </div>
                            </div>
                        </div>
                        <p class="ov-note mt-2 mb-0">Status ditimpa di sumber; durasi pemulihan belum dapat dihitung tanpa riwayat status berkala.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Data quality --}}
        <div class="ov-card mb-3">
            <div class="ov-card-h">
                <p class="ov-card-title">Kualitas dan Sumber Data</p>
                <p class="ov-card-sub">Status pemuatan dan kelengkapan tiap tabel sumber.</p>
            </div>
            <div class="ov-card-body pt-2">
                <div class="table-responsive">
                    <table class="table table-sm ov-table align-middle">
                        <thead>
                            <tr>
                                <th>Sumber</th>
                                <th>Terakhir ETL</th>
                                <th class="text-center">Status</th>
                                <th>Kelengkapan</th>
                                <th>Dampak pada indikator</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($quality as $q)
                                <tr>
                                    <td class="first">{{ $q['sumber'] }}</td>
                                    <td style="white-space: nowrap;">{{ $q['etl'] }}</td>
                                    <td class="text-center"><span class="bdg {{ $q['tone'] }}">{{ $q['status'] }}</span></td>
                                    <td>{{ $q['kelengkapan'] }}</td>
                                    <td>{{ $q['dampak'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                    <button type="button" class="ov-btn-ghost"><i class="bi bi-book me-1"></i>Lihat definisi KPI</button>
                    <button type="button" class="ov-btn-ghost"><i class="bi bi-diagram-3 me-1"></i>Asal kolom sumber</button>
                    <span class="ov-note ms-auto">Periode data: Mar 2024 – 30 Nov 2026 · Versi KPI: v1.3</span>
                </div>
            </div>
        </div>

        <p class="ov-footer-note mb-2">
            <b>Sumber data:</b> dwh.dim_bencana, dwh.fact_korban, dwh.fact_kerusakan, dwh.fact_bantuan, dwh.fact_rehabilitasi, dwh.fact_rekonstruksi · <b>Periode:</b> mengikuti tanggal pada warehouse.
            Angka merupakan data yang tersedia di warehouse; anggaran dan estimasi kerugian
            adalah nilai tercatat (rencana, kontrak, atau realisasi belum dikonfirmasi).
        </p>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const quarterData = @json($quarterChart);
            const lossBudget = @json($lossBudgetChart);
            const mapDampak = @json($mapValues);
            const geojsonUrl = @json(asset('js/Penduduk/aceh-kabupaten.geojson'));

            Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
            Chart.defaults.font.size = 11;
            Chart.defaults.color = '#64748b';

            const rupiahTicks = (v) => 'Rp ' + v + ' M';

            // 1) Kejadian per triwulan (stacked bar + garis tahun sebelumnya)
            const qTotals = quarterData.labels.map((_, i) =>
                quarterData.series.reduce((sum, s) => sum + (s.data[i] || 0), 0)
            );
            const qMax = Math.max(1, ...qTotals);

            const barSets = quarterData.series.map((s) => ({
                type: 'bar',
                label: s.name,
                data: s.data,
                backgroundColor: s.color,
                stack: 'kejadian',
                borderRadius: 2,
                barPercentage: 0.72,
                categoryPercentage: 0.72,
            }));

            const previousLine = {
                type: 'line',
                label: quarterData.previousLabel,
                data: quarterData.previous,
                borderColor: '#94a3b8',
                borderWidth: 1.5,
                borderDash: [5, 4],
                pointRadius: 0,
                pointHoverRadius: 3,
                tension: 0,
                fill: false,
                spanGaps: true,
                order: 0,
            };

            new Chart(document.getElementById('quarterChart'), {
                type: 'bar',
                data: { labels: quarterData.labels, datasets: [...barSets, previousLine] },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { stacked: true, grid: { display: false }, ticks: { font: { size: 10 } } },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            max: qMax,
                            ticks: { stepSize: Math.max(1, Math.ceil(qMax / 4)), precision: 0 },
                            grid: { color: '#eef2f7' },
                        },
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 10, usePointStyle: true, pointStyle: 'rectRounded', padding: 12 },
                        },
                    },
                },
            });

            // 2) Kerugian vs anggaran pemulihan
            new Chart(document.getElementById('lossBudgetChart'), {
                type: 'bar',
                data: {
                    labels: lossBudget.labels,
                    datasets: lossBudget.series.map((s) => ({
                        label: s.name,
                        data: s.data,
                        backgroundColor: s.color,
                        borderRadius: 3,
                        barPercentage: 0.7,
                        categoryPercentage: 0.7,
                    })),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, grid: { color: '#eef2f7' }, ticks: { callback: rupiahTicks } },
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, pointStyle: 'rectRounded', padding: 12 } },
                    },
                },
            });

            // 4) Peta intensitas dampak
            const kejadianMap = @json($mapEvents);

            let mapMode = 'dampak';
            let geoLayer = null;

            function colorDampak(v) {
                if (!v) return '#eef2f7';
                if (v >= 1500) return '#5f8f6f';
                if (v >= 800) return '#7aa889';
                if (v >= 300) return '#a8c4ae';
                if (v >= 150) return '#cddcd0';
                return '#e3ece5';
            }

            function colorKejadian(v) {
                if (!v) return '#eef2f7';
                if (v >= 3) return '#5f8f6f';
                if (v >= 2) return '#7aa889';
                return '#a8c4ae';
            }

            function valueFor(name) {
                if (mapMode === 'kejadian') return kejadianMap[name] || 0;
                return mapDampak[name] || 0;
            }

            function fillFor(name) {
                const v = valueFor(name);
                return mapMode === 'kejadian' ? colorKejadian(v) : colorDampak(v);
            }

            const map = L.map('ovMap', {
                zoomControl: true,
                attributionControl: true,
                scrollWheelZoom: false,
            }).setView([4.2, 96.6], 7);

            L.tileLayer('https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png?key=cb1_5k7r_1_0332db73eb3cda0fef510845', {
                attribution: '&copy; OpenStreetMap &copy; CARTO',
                maxZoom: 19,
            }).addTo(map);

            const legend = L.control({ position: 'bottomleft' });
            legend.onAdd = function () {
                const div = L.DomUtil.create('div', 'ov-map-legend');
                div.innerHTML = '<div>Warga terdampak</div><div class="bar"></div><div class="ends"><span>Rendah</span><span>Tinggi</span></div>';
                return div;
            };
            legend.addTo(map);

            fetch(geojsonUrl)
                .then((res) => res.json())
                .then((gj) => {
                    geoLayer = L.geoJSON(gj, {
                        style: (feature) => ({
                            color: '#334155',
                            weight: 1.2,
                            fillColor: fillFor(feature.properties.nama),
                            fillOpacity: 0.62,
                        }),
                        onEachFeature: (feature, layer) => {
                            const nama = feature.properties.nama;
                            layer.bindTooltip(
                                '<strong>' + nama + '</strong><br>' +
                                Number(valueFor(nama)).toLocaleString('id-ID') +
                                (mapMode === 'kejadian' ? ' kejadian' : ' warga terdampak'),
                                { sticky: true, className: 'ov-map-tip' }
                            );
                            layer.on({
                                mouseover: (e) => e.target.setStyle({ weight: 2.5, color: '#334155' }),
                                mouseout: (e) => geoLayer.resetStyle(e.target),
                            });
                        },
                    }).addTo(map);

                    const fitMap = () => map.fitBounds(geoLayer.getBounds(), { padding: [8, 8] });
                    fitMap();
                    [150, 500, 1200].forEach((delay) => {
                        setTimeout(() => { map.invalidateSize(); fitMap(); }, delay);
                    });

                });

            const mapRow = document.getElementById('mapRow');
            const expandBtn = document.getElementById('mapExpand');
            const expandIcon = expandBtn.querySelector('i');
            let animating = false;

            const tickMap = () => { map.invalidateSize(); };
            const animateMap = (duration) => {
                if (animating) return;
                animating = true;
                const start = performance.now();
                const step = (now) => {
                    tickMap();
                    if (now - start < duration) {
                        requestAnimationFrame(step);
                    } else {
                        animating = false;
                        map.invalidateSize();
                        if (geoLayer) map.fitBounds(geoLayer.getBounds(), { padding: [8, 8], animate: false });
                    }
                };
                requestAnimationFrame(step);
            };

            expandBtn.addEventListener('click', () => {
                const expanded = mapRow.classList.toggle('map-expanded');
                expandBtn.setAttribute('aria-pressed', expanded ? 'true' : 'false');
                expandBtn.setAttribute('aria-label', expanded ? 'Kecilkan peta' : 'Perbesar peta');
                expandBtn.setAttribute('title', expanded ? 'Kecilkan peta' : 'Perbesar peta');
                expandIcon.className = expanded ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
                animateMap(450);
            });

            document.querySelectorAll('[data-map-mode]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    mapMode = btn.getAttribute('data-map-mode');
                    document.querySelectorAll('[data-map-mode]').forEach((b) => b.classList.remove('active'));
                    btn.classList.add('active');
                    if (geoLayer) {
                        geoLayer.eachLayer((layer) => {
                            if (layer.feature) {
                                layer.setStyle({ fillColor: fillFor(layer.feature.properties.nama) });
                                layer.setTooltipContent(
                                    '<strong>' + layer.feature.properties.nama + '</strong><br>' +
                                    Number(valueFor(layer.feature.properties.nama)).toLocaleString('id-ID') +
                                    (mapMode === 'kejadian' ? ' kejadian' : ' warga terdampak')
                                );
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
