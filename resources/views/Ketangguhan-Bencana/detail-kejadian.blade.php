@extends('layouts.app')

@push('styles')
    <style>
        :root {
            --dk-line: #e5e7eb;
            --dk-muted: #6b7280;
            --dk-navy: #2f4b78;
            --dk-teal: #0d9488;
        }

        .dk-wrap { max-width: 1500px; }
        .dk-badge {
            display: inline-flex; align-items: center; gap: .35rem;
            font-size: .72rem; font-weight: 700; letter-spacing: .01em;
            padding: .28rem .6rem; border-radius: .4rem; line-height: 1;
        }
        .dk-badge.teal { background: #e7f6f3; color: #0d7a70; border: 1px solid #c7ece5; }
        .dk-badge.amber { background: #fdf3e2; color: #a86b12; border: 1px solid #f5e2c2; }
        .dk-badge-dot { width: .42rem; height: .42rem; border-radius: 50%; display: inline-block; }

        .dk-title { font-size: 2.15rem; font-weight: 800; color: #111827; letter-spacing: -.02em; margin: .35rem 0 .1rem; line-height: 1.15; }
        .dk-title .accent { color: var(--dk-teal); }
        .dk-sub { font-size: .8rem; color: #6b7280; margin: 0; }

        .dk-btn, .dk-select {
            font-size: .82rem; font-weight: 500; color: #374151;
            background: #fff; border: 1px solid #d1d9e2; border-radius: .4rem;
            padding: .38rem .75rem; text-decoration: none;
        }
        .dk-btn:hover { background: #f8fafc; color: #1f2937; }
        .dk-select { padding: .32rem .6rem; min-width: 180px; }

        .dk-chip {
            display: inline-flex; align-items: center; gap: .35rem;
            font-size: .72rem; color: #64748b;
            padding: .2rem .55rem; border-radius: .25rem; background: #fff;
            border: 1px solid #e5e7eb;
        }
        .dk-chip.warn { background: #fff9ef; color: #a86b12; border-color: #eadfc9; }
        .dk-dot { width: .38rem; height: .38rem; border-radius: 50%; background: #94a3b8; display: inline-block; }
        .dk-chip.warn .dk-dot { background: #d99a2b; }

        .dk-card { background: #fff; border: 1px solid var(--dk-line); border-radius: .75rem; }
        .dk-card-h { padding: .8rem .9rem .55rem; }
        .dk-card-title { font-size: .92rem; font-weight: 700; color: #1f2937; margin: 0; }
        .dk-card-sub { font-size: .72rem; color: #6b7280; margin: .12rem 0 0; }
        .dk-card-body { padding: .15rem .9rem .9rem; }
        .dk-note { font-size: .7rem; color: #8a94a3; line-height: 1.45; }

        .dk-status { font-size: .66rem; font-weight: 700; padding: .16rem .45rem; border-radius: 999px; white-space: nowrap; }
        .dk-status.berat { background: #fdecea; color: #b42318; }
        .dk-status.darurat { background: #fdf6e7; color: #a86b12; }
        .dk-status.netral { background: #eef2f7; color: #475569; }

        .dk-desc { font-size: .8rem; color: #374151; line-height: 1.55; margin: .6rem 0 0; }
        .dk-meta { display: flex; flex-wrap: wrap; gap: .4rem 1.1rem; margin-top: .7rem; }
        .dk-meta div { font-size: .74rem; color: #64748b; }
        .dk-meta strong { color: #1f2937; font-weight: 600; }

        .dk-timeline { position: relative; margin: .2rem 0 0 .2rem; padding-left: 1.1rem; }
        .dk-timeline::before {
            content: ""; position: absolute; left: .3rem; top: .5rem; bottom: .5rem;
            width: 2px; background: #e2e8f0;
        }
        .dk-step { position: relative; padding: 0 0 .8rem; }
        .dk-step:last-child { padding-bottom: 0; }
        .dk-step::before {
            content: ""; position: absolute; left: -1.1rem; top: .18rem;
            width: .62rem; height: .62rem; border-radius: 50%;
            background: #fff; border: 2px solid var(--dk-navy);
        }
        .dk-step:last-child::before { border-color: #cbd5e1; }
        .dk-step-label { font-size: .78rem; font-weight: 600; color: #1f2937; }
        .dk-step-date { font-size: .72rem; color: #64748b; margin-left: .4rem; }
        .dk-step-jeda { font-size: .66rem; color: #0d7a70; background: #e7f6f3; border-radius: .3rem; padding: .08rem .35rem; margin-left: .4rem; }

        .dk-kpi { position: relative; background: #fff; border: 1px solid var(--dk-line); border-radius: .75rem; padding: .7rem .8rem .75rem; height: 100%; }
        .dk-kpi .k-icon {
            position: absolute; top: .6rem; right: .6rem; width: 26px; height: 26px;
            border-radius: .4rem; display: flex; align-items: center; justify-content: center;
            background: #f1f5f9; color: #64748b; font-size: .85rem;
        }
        .dk-kpi .k-label { font-size: .78rem; font-weight: 600; color: #475569; padding-right: 1.7rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .dk-kpi .k-value { font-size: 1.55rem; font-weight: 800; color: #0f172a; line-height: 1.15; margin-top: .2rem; }
        .dk-kpi .k-unit { font-size: .7rem; color: #6b7280; margin-top: .05rem; }
        .dk-kpi .k-sub { font-size: .68rem; color: #8a94a3; margin-top: .4rem; line-height: 1.35; }

        .dk-toggle {
            width: 100%; display: flex; align-items: center; justify-content: space-between;
            background: #fff; border: 0; border-radius: .75rem;
            padding: .8rem .9rem; text-align: left; cursor: pointer;
        }
        .dk-toggle:hover { background: #fbfcfe; }
        .dk-toggle-title { font-size: .92rem; font-weight: 700; color: #1f2937; }
        .dk-toggle-src { font-size: .7rem; color: #8a94a3; font-weight: 400; margin-left: .5rem; }
        .dk-toggle .bi { font-size: .8rem; color: #64748b; transition: transform .2s ease; }
        .dk-toggle[aria-expanded="true"] .bi { transform: rotate(180deg); }

        .dk-table { margin: 0; }
        .dk-table thead th { font-size: .76rem; color: #6b7280; font-weight: 600; border-bottom: 1px solid var(--dk-line); white-space: nowrap; }
        .dk-table tbody td { font-size: .78rem; color: #334155; vertical-align: middle; border-color: #eef2f7; }
        .dk-table tbody tr:last-child td { border-bottom: 0; }
        .dk-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .dk-table .first { font-weight: 600; color: #1f2937; }

        .dk-empty { padding: 2.2rem 1rem; text-align: center; }
        .dk-empty i { font-size: 2rem; color: #cbd5e1; }
        .dk-empty h2 { font-size: 1rem; font-weight: 700; color: #1f2937; margin: .6rem 0 .3rem; }
        .dk-empty p { font-size: .8rem; color: #6b7280; margin: 0 0 1rem; }

        @media print {
            .dk-btn, .dk-select, .dk-chip-row { display: none !important; }
            .dk-card, .dk-kpi { break-inside: avoid; }
        }
    </style>
@endpush

@section('content')
    <div class="dk-wrap container-fluid py-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small mb-2">
                <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('ketangguhan-bencana.overview') }}" class="text-decoration-none text-dark">Ketangguhan Bencana</a></li>
                <li class="breadcrumb-item"><a href="{{ route('ketangguhan-bencana.kejadian-dampak') }}" class="text-decoration-none text-dark">Kejadian &amp; Dampak</a></li>
                <li class="breadcrumb-item"><a href="{{ route('ketangguhan-bencana.daftar-kejadian') }}" class="text-decoration-none text-dark">Daftar Kejadian</a></li>
                <li class="breadcrumb-item active" aria-current="page">Detail</li>
            </ol>
        </nav>

        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="dk-badge teal"><span class="dk-badge-dot" style="background:#0d9488;"></span> Ketangguhan Bencana</span>
            <span class="dk-badge amber"><span class="dk-badge-dot" style="background:#d99a2b;"></span> Data warehouse terhubung</span>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2">
            <div>
                <h1 class="dk-title">Detail <span class="accent">Kejadian</span></h1>
                <p class="dk-sub">{{ $namaKejadian }} · id_bencana {{ $id ?: '—' }}</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('ketangguhan-bencana.daftar-kejadian') }}" class="dk-btn"><i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Kejadian</a>
                @if ($detail)
                    <button type="button" class="dk-btn" onclick="window.print()"><i class="bi bi-download me-1"></i> Ekspor rincian</button>
                @endif
                <select class="dk-select" aria-label="Posisi data">
                    <option selected>{{ $filters['posisi'] }}</option>
                </select>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2 mt-3 dk-chip-row">
            @foreach ($statusChips as $chip)
                <span class="dk-chip {{ $chip['tone'] === 'warn' ? 'warn' : '' }}">
                    @if ($chip['tone'] === 'warn') <span class="dk-dot"></span> @endif
                    {{ $chip['label'] }}
                </span>
            @endforeach
        </div>

        @if ($detail)
            <div class="row g-3 mt-1 mb-3">
                <div class="col-lg-6">
                    <div class="dk-card h-100">
                        <div class="dk-card-h">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <p class="dk-card-title mb-0">{{ $detail['judul'] }}</p>
                                <span class="dk-status netral">{{ $detail['jenis'] }}</span>
                                <span class="dk-status {{ $detail['keparahan_tone'] }}">{{ $detail['keparahan'] }}</span>
                                <span class="dk-status {{ $detail['status_tone'] }}">{{ $detail['status'] }}</span>
                            </div>
                            <p class="dk-card-sub">{{ $detail['lokasi'] }} · {{ $detail['tanggal'] }}</p>
                        </div>
                        <div class="dk-card-body">
                            <p class="dk-desc">{{ $detail['deskripsi'] }}</p>
                            <div class="dk-meta">
                                <div><strong>Kode kejadian:</strong> {{ $detail['kode'] }}</div>
                                <div><strong>id_bencana:</strong> {{ $id }}</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="dk-card h-100">
                        <div class="dk-card-h">
                            <p class="dk-card-title">Garis Waktu Penanganan</p>
                            <p class="dk-card-sub">Jeda dihitung dari tanggal pada masing-masing tabel.</p>
                        </div>
                        <div class="dk-card-body">
                            <div class="dk-timeline">
                                @foreach ($detail['timeline'] as $step)
                                    <div class="dk-step">
                                        <span class="dk-step-label">{{ $step['label'] }}</span>
                                        <span class="dk-step-date">{{ $step['tanggal'] }}</span>
                                        @if ($step['jeda'] !== '—') <span class="dk-step-jeda">{{ $step['jeda'] }}</span> @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                @foreach ($detail['kpis'] as $kpi)
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="dk-kpi">
                            <div class="k-icon"><i class="bi {{ $kpi['icon'] }}"></i></div>
                            <div class="k-label">{{ $kpi['label'] }}</div>
                            <div class="k-value">{{ $kpi['value'] }}</div>
                            <div class="k-unit">{{ $kpi['unit'] }}</div>
                            <div class="k-sub">{{ $kpi['sub'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            @php
                $sections = [
                    [
                        'id' => 'korban', 'label' => 'Korban', 'sumber' => 'tb_korban_bencana', 'buka' => true,
                        'headers' => ['Jenis korban', 'Jumlah', 'Keterangan'], 'num' => [1], 'rows' => $detail['korban'],
                    ],
                    [
                        'id' => 'kerusakan', 'label' => 'Kerusakan', 'sumber' => 'tb_kerusakan_bencana', 'buka' => true,
                        'headers' => ['Jenis objek', 'Tingkat', 'Unit', 'Estimasi kerugian', 'Lokasi'], 'num' => [2, 3], 'rows' => $detail['kerusakan'],
                    ],
                    [
                        'id' => 'bantuan', 'label' => 'Bantuan', 'sumber' => 'tb_bantuan', 'buka' => false,
                        'headers' => ['Tanggal', 'Jenis', 'Sumber', 'Jumlah', 'Satuan', 'Penerima', 'Lokasi'], 'num' => [3], 'rows' => $detail['bantuan'],
                    ],
                    [
                        'id' => 'rehabilitasi', 'label' => 'Rehabilitasi', 'sumber' => 'tb_rehabilitasi', 'buka' => false,
                        'headers' => ['Jenis', 'Lokasi', 'Anggaran', 'Sumber dana', 'Status', 'Progres'], 'num' => [2, 5], 'rows' => $detail['rehabilitasi'],
                    ],
                    [
                        'id' => 'rekonstruksi', 'label' => 'Rekonstruksi', 'sumber' => 'tb_rekonstruksi', 'buka' => false,
                        'headers' => ['Proyek', 'Jenis', 'Kontraktor', 'Anggaran', 'Target selesai', 'Progres', 'Status'], 'num' => [3, 5], 'rows' => $detail['rekonstruksi'],
                    ],
                ];
            @endphp

            @foreach ($sections as $section)
                <div class="dk-card mb-3">
                    <button type="button" class="dk-toggle" data-bs-toggle="collapse" data-bs-target="#dk-{{ $section['id'] }}"
                            aria-expanded="{{ $section['buka'] ? 'true' : 'false' }}" aria-controls="dk-{{ $section['id'] }}">
                        <span>
                            <span class="dk-toggle-title">{{ $section['label'] }}</span>
                            <span class="dk-toggle-src">{{ $section['sumber'] }}</span>
                        </span>
                        <i class="bi bi-chevron-down"></i>
                    </button>
                    <div class="collapse {{ $section['buka'] ? 'show' : '' }}" id="dk-{{ $section['id'] }}">
                        <div class="dk-card-body">
                            <div class="table-responsive">
                                <table class="table table-sm dk-table align-middle">
                                    <thead>
                                        <tr>
                                            @foreach ($section['headers'] as $header)
                                                <th class="{{ in_array($loop->index, $section['num']) ? 'num' : '' }}">{{ $header }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($section['rows'] as $row)
                                            <tr>
                                                @foreach (array_values($row) as $index => $value)
                                                    <td class="{{ $index === 0 ? 'first' : '' }}{{ in_array($index, $section['num']) ? ' num' : '' }}">{{ $value }}</td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if ($section['id'] === 'bantuan')
                                <p class="dk-note mb-0 mt-2">Jumlah bantuan per satuan tidak dijumlahkan lintas satuan (paket, box, unit).</p>
                            @endif
                            @if ($section['id'] === 'kerusakan')
                                <p class="dk-note mb-0 mt-2">Tabel menampilkan bagian dari catatan kerusakan. Estimasi kosong tidak dihitung nol.</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="dk-card mb-3">
                <div class="dk-card-h">
                    <p class="dk-card-title">Riwayat Perubahan Data Kejadian</p>
                    <p class="dk-card-sub">Riwayat historis belum tersedia pada sumber data warehouse.</p>
                </div>
                <div class="dk-card-body">
                    <div class="table-responsive">
                        <table class="table table-sm dk-table align-middle">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Perubahan</th>
                                    <th>Sebelum → sesudah</th>
                                    <th>Sumber</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($detail['riwayat'] as $item)
                                    <tr>
                                        <td>{{ $item['waktu'] }}</td>
                                        <td class="first">{{ $item['perubahan'] }}</td>
                                        <td>{{ $item['nilai'] }}</td>
                                        <td>{{ $item['sumber'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @else
            <div class="dk-card dk-empty mt-1 mb-3">
                <i class="bi bi-info-circle"></i>
                <h2>Rincian untuk kejadian ini belum tersedia</h2>
                <p>Pilih kejadian dari daftar untuk melihat ringkasan faktual yang tersedia di data warehouse.</p>
                <a href="{{ route('ketangguhan-bencana.daftar-kejadian') }}" class="dk-btn">Kembali ke Daftar Kejadian</a>
            </div>
        @endif

        <p class="dk-note mb-0">
            Terakhir diperbarui: {{ $filters['posisi'] }} · Sumber data: db_ketaben · Periode: {{ $filters['periode'] }}.
            Angka merupakan data yang tersedia di warehouse. Anggaran dan estimasi kerugian adalah nilai tercatat (rencana, kontrak, atau realisasi belum dikonfirmasi).
        </p>
    </div>
@endsection
