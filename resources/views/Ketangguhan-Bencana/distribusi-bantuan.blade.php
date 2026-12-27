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
        .ov-hero .big { font-size: 2.4rem; font-weight: 800; line-height: 1; letter-spacing: -.02em; }
        .ov-hero .big span { font-size: .95rem; font-weight: 600; letter-spacing: 0; }
        .ov-hero .pill {
            display: inline-block; margin-top: .55rem;
            font-size: .72rem; background: rgba(255, 255, 255, .16);
            border-radius: 999px; padding: .22rem .7rem;
        }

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
        .ov-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }

        .bdg { font-size: .66rem; font-weight: 700; padding: .16rem .45rem; border-radius: 999px; white-space: nowrap; }
        .bdg.done { background: #e7f5ec; color: #2f855a; }
        .bdg.partial { background: #fdf6e7; color: #a86b12; }

        .ov-hbar { display: grid; grid-template-columns: 150px 1fr 58px; align-items: center; gap: .5rem; margin-bottom: .42rem; }
        .ov-hbar .nm { font-size: .76rem; color: #334155; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ov-hbar .track { height: 12px; background: transparent; position: relative; }
        .ov-hbar .fill { height: 100%; border-radius: 3px; }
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

        .ov-mini { border: 1px solid var(--ov-line); border-radius: .5rem; padding: .5rem .65rem; background: var(--ov-soft); height: 100%; }
        .ov-mini .t { font-size: .68rem; color: #64748b; }
        .ov-mini .v { font-size: 1.15rem; font-weight: 800; color: #0f172a; line-height: 1.2; }
        .ov-mini .d { font-size: .68rem; color: #64748b; }

        .ov-footer-note { font-size: .7rem; color: #94a3b8; line-height: 1.5; }
        .ov-footer-note b { color: #6b7280; font-weight: 600; }
    </style>
@endpush

@section('content')
    @php
        $peak = fn (array $rows, string $key) => max(array_merge([1], array_column($rows, $key)));
        $jenisMax = $peak($responsJenis, 'hari');
        $kejadianMax = $peak($responsKejadian, 'hari');
        $rasioMax = $peak($rasioWilayah, 'value');
        $komposisiTotal = max(1, array_sum(array_column($komposisi, 'catatan')));
        $cakupanTotal = max(1, $cakupan['dengan'] + $cakupan['tanpa']);
    @endphp

    <div class="ov-wrap container-fluid py-3">

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('ketangguhan-bencana.overview') }}" class="text-decoration-none text-dark">Ketangguhan Bencana</a></li>
                <li class="breadcrumb-item active" aria-current="page">Distribusi Bantuan</li>
            </ol>
        </nav>

        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="ov-badge teal"><span class="ov-badge-dot" style="background:#0d9488;"></span> Ketangguhan Bencana</span>
            <span class="ov-badge amber"><span class="ov-badge-dot" style="background:#d99a2b;"></span> Data warehouse terhubung</span>
        </div>
        <h1 class="ov-title">Distribusi <span class="accent">Bantuan</span></h1>

        <div class="ov-hero mt-3">
            <div class="eyebrow">Pertanyaan utama</div>
            <div class="q">Seberapa cepat bantuan pertama tiba setelah kejadian?</div>
            <div class="big">{{ $kpis[1]['value'] }} <span>{{ $kpis[1]['unit'] }}</span></div>
            <div class="pill">{{ $kpis[2]['value'] }} kejadian menerima bantuan · {{ $kpis[3]['value'] }} respons melebihi 3 hari</div>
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

        <div class="ov-card mb-3">
            <div class="ov-card-h">
                <p class="ov-card-title">Distribusi per Triwulan dan Kejadian Bencana</p>
            </div>
            <div class="ov-card-body">
                <div class="ov-chart" style="height: 280px;"><canvas id="distribusiChart"></canvas></div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Median Waktu Respons per Tahun</p>
                        <p class="ov-card-sub">Hari ke distribusi pertama (target 2 hari)</p>
                    </div>
                    <div class="ov-card-body">
                        <div class="ov-chart"><canvas id="responsTahunChart"></canvas></div>
                        <p class="ov-note mt-2 mb-0">Nilai dihitung dari tanggal kejadian hingga tanggal distribusi pertama pada warehouse.</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Median Waktu Respons per Jenis Bencana</p>
                        <p class="ov-card-sub">Oranye = melebihi target 2 hari.</p>
                    </div>
                    <div class="ov-card-body pt-3">
                        @foreach ($responsJenis as $r)
                            <div class="ov-hbar">
                                <div class="nm">{{ $r['jenis'] }}</div>
                                <div class="track">
                                    <div class="fill" style="width: {{ round($r['hari'] / $jenisMax * 100) }}%; background: {{ $r['over'] ? '#c2410c' : '#2f4b78' }};"></div>
                                </div>
                                <div class="val">{{ number_format($r['hari'], 1, ',', '.') }} hari</div>
                            </div>
                        @endforeach
                        <p class="ov-note mt-2 mb-0">Garis putus-putus menandai target 2 hari.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Waktu Respons per Kejadian</p>
                        <p class="ov-card-sub">Oranye = melebihi target</p>
                    </div>
                    <div class="ov-card-body pt-3">
                        @foreach ($responsKejadian as $r)
                            <div class="ov-hbar">
                                <div class="nm">{{ $r['nama'] }}</div>
                                <div class="track">
                                    <div class="fill" style="width: {{ round($r['hari'] / $kejadianMax * 100) }}%; background: {{ $r['over'] ? '#c2410c' : '#2f4b78' }};"></div>
                                </div>
                                <div class="val">{{ $r['hari'] }} hari</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Cakupan Bantuan (seluruh periode)</p>
                    </div>
                    <div class="ov-card-body pt-3">
                        <div class="ov-stack">
                            <div class="seg" style="width: {{ round($cakupan['dengan'] / $cakupanTotal * 100) }}%; background: #2f855a;">{{ round($cakupan['dengan'] / $cakupanTotal * 100) }}%</div>
                            <div class="seg" style="width: {{ round($cakupan['tanpa'] / $cakupanTotal * 100) }}%; background: #c2410c;">{{ round($cakupan['tanpa'] / $cakupanTotal * 100) }}%</div>
                        </div>
                        <div class="ov-legend">
                            <span><i style="background:#2f855a;"></i>dengan bantuan · {{ $cakupan['dengan'] }}</span>
                            <span><i style="background:#c2410c;"></i>tanpa catatan bantuan · {{ $cakupan['tanpa'] }}</span>
                        </div>
                        <div class="row g-2 mt-2">
                            <div class="col-6">
                                <div class="ov-mini">
                                    <div class="t">Kejadian tanpa catatan</div>
                                    <div class="v">{{ count($cakupan['tanpaCatatan']) }}</div>
                                    <div class="d">{{ implode('; ', $cakupan['tanpaCatatan']) }}</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="ov-mini">
                                    <div class="t">Median pengungsi per kejadian</div>
                                    <div class="v">{{ $cakupan['medianPengungsi'] }}</div>
                                </div>
                            </div>
                        </div>
                        <p class="ov-note mt-2 mb-0">Kecukupan bantuan belum dapat dihitung: kebutuhan dan target penerima belum tercatat.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Catatan Distribusi per 1.000 Pengungsi</p>
                        <p class="ov-card-sub">Lima kabupaten/kota tertinggi</p>
                    </div>
                    <div class="ov-card-body pt-2">
                        @foreach ($rasioWilayah as $r)
                            <div class="ov-rank-row">
                                <div class="ov-rank-name">{{ $r['nama'] }}</div>
                                <div class="ov-rank-track">
                                    <div class="ov-rank-fill" style="width: {{ round($r['value'] / $rasioMax * 100) }}%"></div>
                                </div>
                                <div class="ov-rank-val">{{ number_format($r['value'], 1, ',', '.') }}</div>
                            </div>
                        @endforeach
                        <p class="ov-note mt-2 mb-0">Penerima bantuan bisa berupa individu, kelompok, atau desa; angka ini bukan jumlah orang terlayani.</p>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="ov-card h-100">
                    <div class="ov-card-h">
                        <p class="ov-card-title">Komposisi Bantuan</p>
                        <p class="ov-card-sub">Sumber bantuan (catatan)</p>
                    </div>
                    <div class="ov-card-body pt-2">
                        <div class="ov-stack">
                            @foreach ($komposisi as $k)
                                <div class="seg" style="width: {{ round($k['catatan'] / $komposisiTotal * 100) }}%; background: {{ $k['color'] }};">{{ round($k['catatan'] / $komposisiTotal * 100) }}%</div>
                            @endforeach
                        </div>
                        <div class="ov-legend">
                            @foreach ($komposisi as $k)
                                <span><i style="background: {{ $k['color'] }};"></i>{{ $k['sumber'] }} · {{ $k['catatan'] }}</span>
                            @endforeach
                        </div>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm ov-table">
                                <thead>
                                    <tr>
                                        <th>Jenis bantuan</th>
                                        <th>Satuan</th>
                                        <th class="num">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($jumlahBantuan as $j)
                                        <tr>
                                            <td class="first">{{ $j['jenis'] }}</td>
                                            <td>{{ $j['satuan'] }}</td>
                                            <td class="num">{{ $j['jumlah'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="ov-note mb-0">Jumlah tidak dijumlahkan lintas satuan.</p>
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
            <b>Sumber data:</b> dwh.fact_bantuan dan dwh.dim_waktu · <b>Periode:</b> mengikuti tanggal distribusi dan tanggal kejadian yang tersedia.
            Waktu respons dihitung dari tanggal distribusi (dim_waktu); kejadian tanpa tanggal distribusi tidak dihitung.
            Anggaran dan estimasi kerugian adalah nilai tercatat (rencana, kontrak, atau realisasi belum dikonfirmasi).
        </p>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const distribusi = @json($distribusiChart);
            const respons = @json($responsTahun);

            Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
            Chart.defaults.font.size = 11;
            Chart.defaults.color = '#64748b';

            const runningIndex = distribusi.labels.length - 1;

            const bandPlugin = {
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

            const classPlugin = {
                id: 'classLine',
                afterDraw(chart) {
                    const { ctx, chartArea, scales } = chart;
                    const idx = distribusi.labels.indexOf("Q1'25");
                    if (idx < 1) return;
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

            new Chart(document.getElementById('distribusiChart'), {
                data: {
                    labels: distribusi.labels,
                    datasets: [
                        {
                            type: 'line',
                            label: 'Catatan distribusi',
                            data: distribusi.catatan,
                            borderColor: '#2f4b78',
                            backgroundColor: '#2f4b78',
                            borderWidth: 2,
                            pointRadius: 3,
                            tension: 0.25,
                            yAxisID: 'y',
                            order: 1,
                        },
                        {
                            type: 'line',
                            label: 'Tahun sebelumnya',
                            data: distribusi.previous,
                            borderColor: '#94a3b8',
                            borderWidth: 1.5,
                            borderDash: [5, 4],
                            pointRadius: 0,
                            tension: 0.25,
                            spanGaps: true,
                            yAxisID: 'y',
                            order: 2,
                        },
                        {
                            type: 'scatter',
                            label: 'Triwulan terjadi kejadian',
                            data: distribusi.kejadian.map((v, i) => v ? { x: i, y: 0 } : null).filter(Boolean),
                            backgroundColor: '#b42318',
                            pointStyle: 'triangle',
                            pointRadius: 6,
                            yAxisID: 'y',
                            order: 0,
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
                        y: { beginAtZero: true, max: 10, ticks: { stepSize: 3 }, grid: { color: '#eef2f7' } },
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, padding: 12 } },
                    },
                },
                plugins: [bandPlugin, classPlugin],
            });

            const targetPlugin = {
                id: 'targetLine',
                afterDraw(chart) {
                    const { ctx, chartArea, scales } = chart;
                    const y = scales.y.getPixelForValue(2);
                    ctx.save();
                    ctx.strokeStyle = '#b42318';
                    ctx.setLineDash([4, 3]);
                    ctx.beginPath();
                    ctx.moveTo(chartArea.left, y);
                    ctx.lineTo(chartArea.right, y);
                    ctx.stroke();
                    ctx.restore();
                },
            };

            new Chart(document.getElementById('responsTahunChart'), {
                type: 'bar',
                data: {
                    labels: respons.labels,
                    datasets: [{
                        label: 'Median waktu respons',
                        data: respons.data,
                        backgroundColor: '#2f4b78',
                        borderRadius: 3,
                        barPercentage: 0.55,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, max: 3.5, ticks: { stepSize: 1 }, grid: { color: '#eef2f7' } },
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, pointStyle: 'rectRounded', padding: 12 } },
                    },
                },
                plugins: [targetPlugin, {
                    id: 'barLabels',
                    afterDatasetsDraw(chart) {
                        const { ctx } = chart;
                        ctx.save();
                        ctx.font = '700 11px Segoe UI';
                        ctx.fillStyle = '#1f2937';
                        ctx.textAlign = 'center';
                        chart.getDatasetMeta(0).data.forEach((bar, i) => {
                            const v = respons.data[i];
                            ctx.fillText(String(v).replace('.', ',') + ' hari', bar.x, bar.y - 6);
                        });
                        ctx.restore();
                    },
                }],
            });
        });
    </script>
@endpush
