@extends('layouts.app')

@push('styles')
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

        .ov-card {
            background: #fff; border: 1px solid var(--ov-line); border-radius: .75rem;
        }
        .ov-card-h { padding: .8rem .9rem .2rem; }
        .ov-card-title { font-size: .92rem; font-weight: 700; color: #1f2937; margin: 0; }
        .ov-card-sub { font-size: .72rem; color: #6b7280; margin: .12rem 0 0; }
        .ov-card-body { padding: .6rem .9rem .9rem; }
        .ov-note { font-size: .7rem; color: #8a94a3; line-height: 1.45; }
        .ov-chart { position: relative; height: 250px; }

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
        .ov-kpi .k-label { font-size: .78rem; font-weight: 600; color: #475569; padding-right: 1.7rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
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

        .ov-table { margin: 0; }
        .ov-table thead th {
            font-size: .78rem; color: #6b7280; font-weight: 600; border-bottom: 1px solid var(--ov-line);
            white-space: nowrap;
        }
        .ov-table tbody td { font-size: .78rem; color: #334155; vertical-align: middle; border-color: #eef2f7; }
        .ov-table tbody tr:last-child td { border-bottom: 0; }
        .ov-table .first { font-weight: 600; color: #1f2937; }

        .bdg { font-size: .66rem; font-weight: 700; padding: .16rem .45rem; border-radius: 999px; white-space: nowrap; }
        .bdg.done { background: #e7f5ec; color: #2f855a; }

        .ov-rank-row { display: grid; grid-template-columns: 92px 1fr 46px; align-items: center; gap: .55rem; margin-bottom: .55rem; }
        .ov-rank-name { font-size: .76rem; color: #334155; }
        .ov-rank-track { height: 9px; background: #eef2f7; border-radius: 4px; overflow: hidden; }
        .ov-rank-fill { height: 100%; background: #2f4b78; border-radius: 4px; }
        .ov-rank-val { font-size: .74rem; font-weight: 700; color: #1f2937; text-align: right; font-variant-numeric: tabular-nums; }

        .ov-heat { width: 100%; border-collapse: separate; border-spacing: 4px; }
        .ov-heat th { font-size: .68rem; color: #64748b; font-weight: 600; text-align: center; padding: .15rem; }
        .ov-heat td.rowh { font-size: .76rem; font-weight: 600; color: #1f2937; white-space: nowrap; }
        .ov-heat td.cell {
            text-align: center; font-size: .78rem; font-weight: 700; color: #1f2937;
            padding: .42rem .3rem; border-radius: .35rem; font-variant-numeric: tabular-nums;
        }

        .ov-dmg-row { display: grid; grid-template-columns: 84px 1fr 52px; align-items: center; gap: .5rem; margin-bottom: .5rem; }
        .ov-dmg-name { font-size: .76rem; color: #334155; }
        .ov-dmg-bar { display: flex; height: 14px; border-radius: 3px; overflow: hidden; background: #eef2f7; }
        .ov-dmg-seg { height: 100%; }
        .ov-dmg-val { font-size: .74rem; font-weight: 700; color: #1f2937; text-align: right; font-variant-numeric: tabular-nums; }
        .ov-legend { display: flex; flex-wrap: wrap; gap: .9rem; margin-top: .6rem; }
        .ov-legend span { display: inline-flex; align-items: center; gap: .3rem; font-size: .7rem; color: #64748b; }
        .ov-legend i { width: 10px; height: 10px; border-radius: 2px; display: inline-block; }

        .ov-footer-note { font-size: .7rem; color: #94a3b8; line-height: 1.5; }
        .ov-footer-note b { color: #6b7280; font-weight: 600; }
    </style>
@endpush

@section('content')
    @php
        $peak = fn (array $rows, string $key) => ($values = array_column($rows, $key)) ? max($values) : 0;

        $heatCols = ['meninggal', 'luka', 'hilang', 'mengungsi'];
        $colMax = [];
        foreach ($heatCols as $col) {
            $colMax[$col] = $peak($victimMatrix, $col);
        }
        $heatColor = function ($value, $max) {
            if ($max <= 0 || $value <= 0) return '#eef2f7';
            $t = $value / $max;
            if ($t >= 0.75) return '#2f4b78';
            if ($t >= 0.4) return '#6f8bab';
            if ($t >= 0.15) return '#b9c9dd';
            return '#dce4ee';
        };
        $heatText = function ($value, $max) {
            return ($max > 0 && $value / $max >= 0.4) ? '#fff' : '#1f2937';
        };

        $dmgMax = 0;
        foreach ($damage as $d) {
            $dmgMax = max($dmgMax, $d['ringan'] + $d['berat']);
        }
    @endphp

    <div class="ov-wrap container-fluid py-3">

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('ketangguhan-bencana.overview') }}" class="text-decoration-none text-dark">Ketangguhan Bencana</a></li>
                <li class="breadcrumb-item active" aria-current="page">Kejadian &amp; Dampak</li>
            </ol>
        </nav>

        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="ov-badge teal"><span class="ov-badge-dot" style="background:#0d9488;"></span> Ketangguhan Bencana</span>
            <span class="ov-badge amber"><span class="ov-badge-dot" style="background:#d99a2b;"></span> Data warehouse terhubung</span>
        </div>
        <h1 class="ov-title">Kejadian <span class="accent">&amp; Dampak</span></h1>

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

        <div class="d-flex flex-wrap gap-2 mt-2 mb-3">
            @foreach ($statusChips as $chip)
                <span class="ov-chip {{ $chip['tone'] }}">{{ $chip['label'] }}</span>
            @endforeach
        </div>

        <div class="ov-card mb-3" style="background:#f3faf7;border-color:#d5eee6;">
            <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap p-3">
                <div>
                    <div class="fw-bold" style="color:#0d7a70;">Telusuri kejadian per wilayah</div>
                    <div class="ov-note">Lihat dari daerah mana korban dan kerugian berasal, lalu buka rincian tiap kejadian.</div>
                </div>
                <a href="{{ route('ketangguhan-bencana.daftar-kejadian') }}" class="btn btn-sm text-white" style="background:#0d9488;font-weight:700;">Lihat Daftar Kejadian ›</a>
            </div>
        </div>

        <div class="row g-3 mb-3">
            @foreach ($kpis as $k)
                <div class="col-6 col-xl-3">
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
                        </div>
                        @if (!empty($k['warn']))
                            <div class="k-warn"><i class="bi bi-exclamation-circle"></i><span>{{ $k['warn'] }}</span></div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-3 mb-3">
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Kejadian Berat per Triwulan</p>
                    </div>
                    <div class="ov-card-body">
                        <div class="ov-chart"><canvas id="beratChart"></canvas></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Korban Meninggal per Triwulan</p>
                    </div>
                    <div class="ov-card-body">
                        <div class="ov-chart"><canvas id="meninggalChart"></canvas></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Keparahan vs Estimasi Kerugian per Kabupaten/Kota</p>
                        <p class="ov-card-sub">Tiap titik = satu kejadian, diberi nama kabupaten/kota</p>
                    </div>
                    <div class="ov-card-body">
                        <div class="ov-chart" style="height: 290px;"><canvas id="scatterChart"></canvas></div>
                        <p class="ov-note mt-2 mb-0">Tingkat keparahan tidak selalu sebanding dengan estimasi kerugian; bandingkan posisi titik per kejadian.</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Konsentrasi Korban Meninggal per Kejadian (Pareto)</p>
                        <p class="ov-card-sub">K1–K8 = kejadian diurutkan menurun korban meninggal</p>
                    </div>
                    <div class="ov-card-body">
                        <div class="ov-chart" style="height: 290px;"><canvas id="paretoChart"></canvas></div>
                        <p class="ov-note mt-2 mb-0">Kolom: korban meninggal; garis: persentase kumulatif.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Jenis Bencana menurut Jenis Korban</p>
                    </div>
                    <div class="ov-card-body pt-2">
                        <table class="ov-heat">
                            <thead>
                                <tr>
                                    <th></th>
                                    <th>meninggal</th>
                                    <th>luka</th>
                                    <th>hilang</th>
                                    <th>mengungsi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($victimMatrix as $row)
                                    <tr>
                                        <td class="rowh">{{ $row['jenis'] }}</td>
                                        @foreach ($heatCols as $col)
                                            <td class="cell" style="background: {{ $heatColor($row[$col], $colMax[$col]) }}; color: {{ $heatText($row[$col], $colMax[$col]) }};">
                                                {{ number_format($row[$col], 0, ',', '.') }}
                                            </td>
                                        @endforeach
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
                        <p class="ov-card-title">Kerusakan menurut Jenis Objek dan Tingkat</p>
                        <p class="ov-card-sub">Satuan: unit tercatat (bukan aset unik). Total di kanan.</p>
                    </div>
                    <div class="ov-card-body pt-2">
                        @foreach ($damage as $d)
                            @php $total = $d['ringan'] + $d['berat']; @endphp
                            <div class="ov-dmg-row">
                                <div class="ov-dmg-name">{{ $d['objek'] }}</div>
                                <div class="ov-dmg-bar" style="width: {{ round($total / $dmgMax * 100) }}%;">
                                    <div class="ov-dmg-seg" style="width: {{ round($d['ringan'] / $total * 100) }}%; background: #e0a24a;"></div>
                                    <div class="ov-dmg-seg" style="width: {{ round($d['berat'] / $total * 100) }}%; background: #c2410c;"></div>
                                </div>
                                <div class="ov-dmg-val">{{ number_format($total, 0, ',', '.') }}</div>
                            </div>
                        @endforeach
                        <div class="ov-legend">
                            <span><i style="background:#e0a24a;"></i>rusak ringan</span>
                            <span><i style="background:#c2410c;"></i>rusak berat</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ov-card mb-3">
            <div class="ov-card-h">
                <p class="ov-card-title">Kualitas dan Sumber Data</p>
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
                    <button type="button" class="ov-btn-ghost">Lihat definisi KPI</button>
                    <button type="button" class="ov-btn-ghost">Asal kolom sumber</button>
                    <span class="ov-note ms-auto">Periode data: Mar 2024 – 30 Nov 2026 · Versi KPI: v1.3</span>
                </div>
            </div>
        </div>

        <p class="ov-footer-note mb-2">
            <b>Sumber data:</b> dwh.dim_bencana, dwh.fact_korban, dwh.fact_kerusakan · <b>Periode:</b> mengikuti tanggal pada warehouse.
            Angka merupakan data yang tersedia di warehouse; rasio penduduk dan rumah belum dihitung karena penyebut belum tersedia.
            Anggaran dan estimasi kerugian adalah nilai tercatat (rencana, kontrak, atau realisasi belum dikonfirmasi).
        </p>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const berat = @json($beratChart);
            const meninggal = @json($meninggalChart);
            const scatter = @json($scatter);
            const pareto = @json($pareto);

            Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
            Chart.defaults.font.size = 11;
            Chart.defaults.color = '#64748b';

            const runningIndex = berat.labels.length - 1;
            const runningPlugin = {
                id: 'runningBand',
                afterDraw(chart) {
                    const { ctx, chartArea, scales } = chart;
                    const x = scales.x.getPixelForValue(runningIndex);
                    const prev = scales.x.getPixelForValue(runningIndex - 1);
                    const left = (prev + x) / 2;
                    ctx.save();
                    ctx.fillStyle = 'rgba(253, 246, 231, .7)';
                    ctx.fillRect(left, chartArea.top, chartArea.right - left, chartArea.bottom - chartArea.top);
                    ctx.fillStyle = '#a86b12';
                    ctx.font = '10px Segoe UI';
                    ctx.textAlign = 'center';
                    ctx.fillText('berjalan', x, chartArea.bottom - 4);
                    ctx.restore();
                },
            };

            const classLine = {
                id: 'classLine',
                afterDraw(chart) {
                    const { ctx, chartArea, scales } = chart;
                    const idx = berat.labels.indexOf("Q1'25");
                    if (idx < 0) return;
                    const x = (scales.x.getPixelForValue(idx) + scales.x.getPixelForValue(idx - 1)) / 2;
                    ctx.save();
                    ctx.strokeStyle = '#d99a2b';
                    ctx.setLineDash([3, 3]);
                    ctx.beginPath();
                    ctx.moveTo(x, chartArea.top);
                    ctx.lineTo(x, chartArea.bottom);
                    ctx.stroke();
                    ctx.fillStyle = '#a86b12';
                    ctx.font = '10px Segoe UI';
                    ctx.textAlign = 'center';
                    ctx.fillText('klasifikasi v2', x, chartArea.top + 10);
                    ctx.restore();
                },
            };

            new Chart(document.getElementById('beratChart'), {
                type: 'bar',
                data: {
                    labels: berat.labels,
                    datasets: [
                        {
                            type: 'bar',
                            label: 'Keparahan berat',
                            data: berat.berat,
                            backgroundColor: '#8b2e2e',
                            borderRadius: 2,
                            barPercentage: 0.6,
                            categoryPercentage: 0.7,
                            order: 2,
                        },
                        {
                            type: 'line',
                            label: 'Tahun sebelumnya',
                            data: berat.previous,
                            borderColor: '#94a3b8',
                            borderWidth: 1.5,
                            borderDash: [5, 4],
                            pointRadius: 0,
                            tension: 0,
                            spanGaps: true,
                            order: 1,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { top: 14 } },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                        y: { beginAtZero: true, max: 2, ticks: { stepSize: 1, precision: 0 }, grid: { color: '#eef2f7' } },
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, pointStyle: 'rectRounded', padding: 12 } },
                    },
                },
                plugins: [runningPlugin, classLine],
            });

            new Chart(document.getElementById('meninggalChart'), {
                type: 'line',
                data: {
                    labels: meninggal.labels,
                    datasets: [
                        {
                            label: 'Korban meninggal',
                            data: meninggal.data,
                            borderColor: '#b42318',
                            backgroundColor: '#b42318',
                            borderWidth: 2,
                            pointRadius: 3,
                            pointHoverRadius: 4,
                            tension: 0.25,
                        },
                        {
                            label: 'Tahun sebelumnya',
                            data: meninggal.previous,
                            borderColor: '#94a3b8',
                            borderWidth: 1.5,
                            borderDash: [5, 4],
                            pointRadius: 0,
                            tension: 0.25,
                            spanGaps: true,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { top: 14 } },
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                        y: { beginAtZero: true, max: 14, ticks: { stepSize: 4 }, grid: { color: '#eef2f7' } },
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, padding: 12 } },
                    },
                },
                plugins: [runningPlugin, classLine],
            });

            const jenisWarna = {
                'Gempa bumi': '#2f4b78',
                'Banjir': '#3f8fb0',
                'Tanah longsor': '#6b4fa0',
                'Kebakaran': '#c07a9b',
                'Puting beliung': '#94a3b8',
            };
            const grouped = {};
            scatter.forEach((p) => {
                (grouped[p.jenis] = grouped[p.jenis] || []).push({ x: p.keparahan, y: p.kerugian, nama: p.nama });
            });

            new Chart(document.getElementById('scatterChart'), {
                type: 'scatter',
                data: {
                    datasets: Object.keys(grouped).map((jenis) => ({
                        label: jenis,
                        data: grouped[jenis],
                        backgroundColor: jenisWarna[jenis] || '#64748b',
                        pointRadius: 6,
                        pointHoverRadius: 8,
                    })),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            min: -0.4, max: 2.6,
                            ticks: { stepSize: 1, callback: (v) => ['ringan', 'sedang', 'berat'][v] ?? '' },
                            grid: { color: '#eef2f7' },
                            title: { display: false },
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: '#eef2f7' },
                            title: { display: true, text: 'Estimasi kerugian (Rp miliar)', font: { size: 10 } },
                        },
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 8, usePointStyle: true, pointStyle: 'circle', padding: 10 } },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => ctx.raw.nama + ' · Rp ' + ctx.raw.y + ' M',
                            },
                        },
                    },
                },
                plugins: [{
                    id: 'scatterLabels',
                    afterDatasetsDraw(chart) {
                        const { ctx } = chart;
                        ctx.save();
                        ctx.font = '10px Segoe UI';
                        ctx.fillStyle = '#475569';
                        ctx.textAlign = 'left';
                        chart.data.datasets.forEach((ds, i) => {
                            chart.getDatasetMeta(i).data.forEach((pt, j) => {
                                ctx.fillText(ds.data[j].nama, pt.x + 8, pt.y - 6);
                            });
                        });
                        ctx.restore();
                    },
                }],
            });

            new Chart(document.getElementById('paretoChart'), {
                data: {
                    labels: pareto.labels,
                    datasets: [
                        {
                            type: 'bar',
                            label: 'Korban meninggal',
                            data: pareto.values,
                            backgroundColor: '#2f4b78',
                            borderRadius: 2,
                            barPercentage: 0.6,
                            yAxisID: 'y',
                            order: 2,
                        },
                        {
                            type: 'line',
                            label: 'Kumulatif',
                            data: pareto.cumulative,
                            borderColor: '#1f2937',
                            backgroundColor: '#1f2937',
                            borderWidth: 1.5,
                            pointRadius: 2,
                            tension: 0.3,
                            yAxisID: 'y1',
                            order: 1,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { top: 16 } },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, position: 'left', grid: { color: '#eef2f7' }, ticks: { precision: 0 } },
                        y1: {
                            beginAtZero: true, max: 100, position: 'right',
                            grid: { display: false },
                            ticks: { callback: (v) => v + '%' },
                        },
                    },
                    plugins: { legend: { display: false } },
                },
                plugins: [{
                    id: 'paretoMarks',
                    afterDraw(chart) {
                        const { ctx, chartArea, scales } = chart;
                        const y = scales.y1.getPixelForValue(80);
                        ctx.save();
                        ctx.strokeStyle = '#b42318';
                        ctx.setLineDash([4, 3]);
                        ctx.beginPath();
                        ctx.moveTo(chartArea.left, y);
                        ctx.lineTo(chartArea.right, y);
                        ctx.stroke();
                        ctx.fillStyle = '#b42318';
                        ctx.font = '10px Segoe UI';
                        ctx.textAlign = 'left';
                        ctx.fillText('80% kumulatif', chartArea.left + 4, y - 4);

                        ctx.fillStyle = '#475569';
                        ctx.textAlign = 'center';
                        pareto.cumulative.forEach((v, i) => {
                            const x = scales.x.getPixelForValue(i);
                            const yy = scales.y1.getPixelForValue(v);
                            ctx.fillText(v + '%', x, yy - 8);
                        });
                        ctx.restore();
                    },
                }],
            });
        });
    </script>
@endpush
