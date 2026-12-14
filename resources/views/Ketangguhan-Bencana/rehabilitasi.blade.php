@extends('layouts.app')

@push('styles')
    <style>
        :root {
            --ov-ink: #1f2937;
            --ov-muted: #6b7280;
            --ov-line: #e5e7eb;
            --ov-soft: #f8fafc;
            --ov-navy: #2f4b78;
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

        .ov-card { background: #fff; border: 1px solid var(--ov-line); border-radius: .75rem; }
        .ov-card-h { padding: .8rem .9rem .2rem; }
        .ov-card-title { font-size: .92rem; font-weight: 700; color: #1f2937; margin: 0; }
        .ov-card-sub { font-size: .72rem; color: #6b7280; margin: .12rem 0 0; }
        .ov-card-body { padding: .6rem .9rem .9rem; }
        .ov-note { font-size: .7rem; color: #8a94a3; line-height: 1.45; }
        .ov-chart { position: relative; height: 250px; }

        .ov-hero {
            background: linear-gradient(180deg, #0f6e62 0%, #0b5c52 100%);
            border-radius: .75rem; color: #fff; padding: 1rem 1.2rem 1.05rem;
        }
        .ov-hero .eyebrow { font-size: .66rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; opacity: .85; }
        .ov-hero .q { font-size: .95rem; font-weight: 700; margin: .1rem 0 .55rem; }
        .ov-hero .row-hero { display: flex; align-items: baseline; gap: .7rem; flex-wrap: wrap; }
        .ov-hero .big { font-size: 2.4rem; font-weight: 800; line-height: 1; letter-spacing: -.02em; }
        .ov-hero .big span { font-size: .95rem; font-weight: 600; letter-spacing: 0; }
        .ov-hero .pill {
            display: inline-block; font-size: .72rem;
            background: rgba(255, 255, 255, .16); border-radius: 999px; padding: .22rem .7rem;
        }

        .ov-kpi {
            position: relative; background: #fff; border: 1px solid var(--ov-line);
            border-radius: .75rem; padding: .7rem .8rem .75rem; height: 100%;
        }
        .ov-kpi.alert { background: #fdf6e7; border-color: #f2e3c2; }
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
        .ov-kpi.alert .k-label { color: #a86b12; }
        .ov-kpi.alert .k-value { font-size: 1.05rem; color: #a86b12; }
        .ov-kpi.alert .k-unit { color: #a86b12; }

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
        .bdg.partial { background: #fdf6e7; color: #a86b12; }

        .ov-hbar { display: grid; grid-template-columns: 180px 1fr 78px; align-items: center; gap: .5rem; margin-bottom: .5rem; }
        .ov-hbar .nm { font-size: .76rem; color: #334155; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ov-hbar .track { height: 12px; background: #eef2f7; border-radius: 3px; overflow: hidden; }
        .ov-hbar .fill { height: 100%; border-radius: 3px; background: #2f4b78; }
        .ov-hbar .val { font-size: .74rem; font-weight: 700; color: #1f2937; text-align: right; font-variant-numeric: tabular-nums; }

        .ov-rank-row { display: grid; grid-template-columns: 92px 1fr 40px; align-items: center; gap: .55rem; margin-bottom: .55rem; }
        .ov-rank-name { font-size: .76rem; color: #334155; }
        .ov-rank-track { height: 9px; background: #eef2f7; border-radius: 4px; overflow: hidden; }
        .ov-rank-fill { height: 100%; background: #2f4b78; border-radius: 4px; }
        .ov-rank-val { font-size: .74rem; font-weight: 700; color: #1f2937; text-align: right; font-variant-numeric: tabular-nums; }

        .ov-stack { display: flex; height: 26px; border-radius: .4rem; overflow: hidden; }
        .ov-stack .seg { display: flex; align-items: center; justify-content: center; font-size: .68rem; font-weight: 700; color: #fff; }
        .ov-legend { display: flex; flex-wrap: wrap; gap: .35rem .9rem; margin-top: .55rem; }
        .ov-legend span { display: inline-flex; align-items: center; gap: .3rem; font-size: .7rem; color: #475569; }
        .ov-legend i { width: 10px; height: 10px; border-radius: 2px; display: inline-block; }

        .ov-footer-note { font-size: .7rem; color: #94a3b8; line-height: 1.5; }
        .ov-footer-note b { color: #6b7280; font-weight: 600; }
    </style>
@endpush

@section('content')
    @php
        $peak = fn (array $rows, string $key) => ($values = array_column($rows, $key)) ? max($values) : 1;
        $telatMax = $peak($keterlambatan, 'hari');
        $rumahMax = $peak($perbaikanRumah, 'value');
    @endphp

    <div class="ov-wrap container-fluid py-3">

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('ketangguhan-bencana.overview') }}" class="text-decoration-none text-dark">Ketangguhan Bencana</a></li>
                <li class="breadcrumb-item active" aria-current="page">Rehabilitasi</li>
            </ol>
        </nav>

        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="ov-badge teal"><span class="ov-badge-dot" style="background:#0d9488;"></span> Ketangguhan Bencana</span>
            <span class="ov-badge amber"><span class="ov-badge-dot" style="background:#d99a2b;"></span> Data warehouse terhubung</span>
        </div>
        <h1 class="ov-title">Rehabilitasi <span class="accent">Pascabencana</span></h1>

        <div class="ov-hero mt-3">
            <div class="eyebrow">Pertanyaan utama</div>
            <div class="q">Seberapa jauh pemulihan berjalan dibanding rencana?</div>
            <div class="row-hero">
                <div class="big">{{ $kpis[1]['value'] }} <span>{{ $kpis[1]['unit'] }}</span></div>
                <span class="pill">rata-rata progres {{ $kpis[2]['value'] }} · {{ $kpis[3]['unit'] }}</span>
            </div>
        </div>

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

        <div class="row g-3 mb-3">
            @foreach ($kpis as $k)
                <div class="col-6 col-xl">
                    <div class="ov-kpi">
                        <span class="k-icon"><i class="bi {{ $k['icon'] }}"></i></span>
                        <div class="k-label">{{ $k['label'] }}</div>
                        <div class="k-value">{{ $k['value'] }}</div>
                        <div class="k-unit">{{ $k['unit'] }}</div>
                        <div class="k-foot">
                            <span class="k-delta {{ $k['tone'] }}">
                                @if ($k['tone'] === 'up')<span class="tri">▲</span>@elseif ($k['tone'] === 'down')<span class="tri">▼</span>@endif
                                {{ trim(str_replace(['▼', '▲'], '', $k['delta'])) }}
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
            <div class="col-12">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Keterlambatan menurut Jenis Rehabilitasi</p>
                        <p class="ov-card-sub">Rata-rata hari melewati jadwal; jumlah kegiatan terlambat di kanan</p>
                    </div>
                    <div class="ov-card-body pt-3">
                        @forelse ($keterlambatan as $t)
                            <div class="ov-hbar">
                                <div class="nm">{{ $t['jenis'] }}</div>
                                <div class="track">
                                    <div class="fill" style="width: {{ $telatMax > 0 ? round($t['hari'] / $telatMax * 100) : 0 }}%;"></div>
                                </div>
                                <div class="val">{{ $t['hari'] }} hari · {{ $t['jumlah'] }}</div>
                            </div>
                        @empty
                            <div style="padding:2rem 1rem;text-align:center;color:#64748b;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:8px;">Tidak ada kegiatan yang terlambat berdasarkan tanggal selesai yang tercatat.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Progres terhadap Waktu Terpakai</p>
                        <p class="ov-card-sub">Tiap titik = satu kegiatan yang belum selesai ({{ count($progresWaktu) }} kegiatan)</p>
                    </div>
                    <div class="ov-card-body">
                        <div class="ov-chart" style="height:280px;"><canvas id="progresChart"></canvas></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Perbaikan Rumah per 1.000 Unit Rumah Rusak</p>
                        <p class="ov-card-sub">Cakupan rehabilitasi terhadap kerusakan (tb_rehabilitasi × tb_kerusakan_bencana)</p>
                    </div>
                    <div class="ov-card-body pt-3">
                        @forelse ($perbaikanRumah as $r)
                            <div class="ov-hbar">
                                <div class="nm">{{ $r['nama'] }}</div>
                                <div class="track">
                                    <div class="fill" style="width: {{ $rumahMax > 0 ? round($r['value'] / $rumahMax * 100) : 0 }}%;"></div>
                                </div>
                                <div class="val">{{ number_format($r['value'], 1, ',', '.') }}</div>
                            </div>
                        @empty
                            <div style="padding:2rem 1rem;text-align:center;color:#64748b;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:8px;">Belum ada kegiatan perbaikan rumah pada wilayah dengan data unit rumah rusak.</div>
                        @endforelse
                        <p class="ov-note mt-2 mb-0">Jumlah kegiatan perbaikan dibagi unit rumah rusak (per 1.000 unit) pada wilayah yang sama.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Status Pelaksanaan <span class="ov-note">(posisi 30 Nov 2026)</span></p>
                    </div>
                    <div class="ov-card-body pt-2">
                        <div class="ov-stack">
                            @foreach ($statusPelaksanaan as $s)
                                <div class="seg" style="width: {{ $s['pct'] }}%; background: {{ $s['color'] }};">{{ $s['pct'] }}%</div>
                            @endforeach
                        </div>
                        <div class="ov-legend">
                            @foreach ($statusPelaksanaan as $s)
                                <span><i style="background: {{ $s['color'] }};"></i>{{ $s['label'] }} · {{ $s['value'] }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Anggaran Tercatat menurut Sumber Dana</p>
                    </div>
                    <div class="ov-card-body pt-2">
                        <div class="ov-stack">
                            @foreach ($anggaran as $a)
                                <div class="seg" style="width: {{ $a['pct'] }}%; background: {{ $a['color'] }};">{{ $a['pct'] }}%</div>
                            @endforeach
                        </div>
                        <div class="ov-legend">
                            @foreach ($anggaran as $a)
                                <span><i style="background: {{ $a['color'] }};"></i>{{ $a['sumber'] }} · {{ $a['nilai'] }}</span>
                            @endforeach
                        </div>
                        <p class="ov-note mt-2 mb-0">Rencana, kontrak, atau realisasi belum dikonfirmasi; karena itu serapan anggaran belum ditampilkan.</p>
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
            <b>Sumber data:</b> dwh.fact_rehabilitasi · <b>Periode:</b> mengikuti tanggal mulai/selesai yang tersedia.
            Tren historis belum tersedia karena warehouse belum menyimpan snapshot progres berkala.
            Anggaran dan estimasi kerugian adalah nilai tercatat (rencana, kontrak, atau realisasi belum dikonfirmasi).
        </p>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const progres = @json($progresWaktu);

            const warna = { ok: '#2f4b78', late: '#d99a2b', far: '#b42318' };
            const grup = { ok: [], late: [], far: [] };
            const nama = { ok: 'sesuai atau lebih cepat', late: 'mulai tertinggal', far: 'jauh tertinggal' };
            progres.forEach((p) => grup[p.tone].push({ x: p.waktu, y: p.progres }));

            const _el_progresChart = document.getElementById('progresChart');
            if (_el_progresChart) new Chart(_el_progresChart, {
                type: 'scatter',
                data: {
                    datasets: [
                        ...Object.keys(grup).map((tone) => ({
                            label: nama[tone],
                            data: grup[tone],
                            backgroundColor: warna[tone],
                            pointRadius: 5,
                            pointHoverRadius: 7,
                        })),
                        {
                            label: 'Garis sesuai jadwal',
                            data: [{ x: 0, y: 0 }, { x: 100, y: 100 }],
                            type: 'line',
                            borderColor: '#cbd5e1',
                            borderDash: [4, 4],
                            borderWidth: 1.5,
                            pointRadius: 0,
                            fill: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { min: 0, max: 105, ticks: { callback: (v) => v + '%' }, title: { display: true, text: 'Waktu terpakai (%)', font: { size: 10 } }, grid: { color: '#eef2f7' } },
                        y: { min: 0, max: 110, ticks: { callback: (v) => v + '%' }, title: { display: true, text: 'Progres (%)', font: { size: 10 } }, grid: { color: '#eef2f7' } },
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 8, usePointStyle: true, pointStyle: 'circle', padding: 10, filter: (item) => item.text !== 'Garis sesuai jadwal' } },
                        tooltip: { callbacks: { label: (ctx) => 'Waktu ' + ctx.raw.x + '% · progres ' + ctx.raw.y + '%' } },
                    },
                },
            });
        });
    </script>
@endpush
