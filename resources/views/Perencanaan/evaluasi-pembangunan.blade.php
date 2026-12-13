@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    @include('Perencanaan.partials.styles')

    @php
        $predikatStyle = [
            'Sangat Tinggi' => ['bg' => '#d1fae5', 'color' => '#065f46'],
            'Tinggi' => ['bg' => '#d1fae5', 'color' => '#065f46'],
            'Sedang' => ['bg' => '#fef3c7', 'color' => '#92400e'],
            'Rendah' => ['bg' => '#fdecec', 'color' => '#c0503b'],
            'Sangat Rendah' => ['bg' => '#fdecec', 'color' => '#c0503b'],
        ];
        $tindakStyle = [
            'Dipertahankan' => ['bg' => '#d1fae5', 'color' => '#065f46'],
            'Perlu Percepatan' => ['bg' => '#fef3c7', 'color' => '#92400e'],
            'Evaluasi Ulang' => ['bg' => '#fdecec', 'color' => '#c0503b'],
        ];
        $evaluasiJson = [
            'predikat' => $distribusiPredikat,
            'tindakLanjut' => $distribusiTindakLanjut,
            'ranking' => $rankingSkpa,
            'allEvaluasi' => $allEvaluasi ?? [],
        ];
        $kabupatenTerisi = collect($skorPerKabupaten)->filter(fn ($row) => is_numeric($row['skor'] ?? null))->count();

        // Rincian predikat (5 kategori tetap) + insight untuk panel kanan donut.
        $predikatOrder = ['Sangat Tinggi', 'Tinggi', 'Sedang', 'Rendah', 'Sangat Rendah'];
        $predikatWarnaMap = [
            'Sangat Tinggi' => '#0D7A5F',
            'Tinggi' => '#2A9D8F',
            'Sedang' => '#F59E0B',
            'Rendah' => '#E06D53',
            'Sangat Rendah' => '#C53030',
        ];
        $predikatByLabel = collect($distribusiPredikat)->keyBy('label');
        $predikatTotal = (int) collect($distribusiPredikat)->sum('jumlah');
        $predikatList = collect($predikatOrder)->map(function ($label) use ($predikatByLabel, $predikatWarnaMap, $predikatTotal) {
            $row = $predikatByLabel->get($label);
            $jumlah = $row ? (int) $row['jumlah'] : 0;
            $warna = $row['warna'] ?? ($predikatWarnaMap[$label] ?? '#94a3b8');
            $pct = $predikatTotal > 0 ? ($jumlah / $predikatTotal) * 100 : 0;

            return [
                'label' => $label,
                'jumlah' => $jumlah,
                'warna' => $warna,
                'pct' => round($pct, 1),
                'pct_label' => number_format($pct, 1, ',', '.') . '%',
            ];
        })->all();
        $jumlahOptimal = (int) collect($distribusiPredikat)->whereIn('label', ['Sangat Tinggi', 'Tinggi'])->sum('jumlah');
        $jumlahPerhatian = (int) collect($distribusiPredikat)->whereIn('label', ['Rendah', 'Sangat Rendah'])->sum('jumlah');
        $optimalPct = $predikatTotal > 0 ? round($jumlahOptimal / $predikatTotal * 100, 1) : 0;
        $perhatianPct = $predikatTotal > 0 ? round($jumlahPerhatian / $predikatTotal * 100, 1) : 0;
    @endphp

    <div class="container-fluid py-3">

        {{-- Header + filter tahun --}}
        <div class="d-flex justify-content-between align-items-start mb-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ url('/index') }}" class="text-decoration-none text-dark">Home</a></li>
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Perencanaan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Evaluasi Pembangunan</li>
                </ol>
            </nav>
            <select name="tahun" id="filterTahun" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Tahun anggaran">
                @foreach ($tahunList as $t)
                    <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                @endforeach
            </select>
        </div>

        <h2 class="fw-bold mb-1">Evaluasi Pembangunan</h2>
        <p class="prc-note mb-3">Skor capaian kinerja SKPA dan evaluasi pembangunan daerah Provinsi Aceh tahun {{ $tahun }}.</p>

        {{-- KPI Row --}}
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="prc-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Total Pagu Perencanaan</div>
                        <div class="kpi-value">{{ $kpi['total_pagu_label'] }}</div>
                        <div class="kpi-sub">Pagu program tahun {{ $kpi['tahun'] }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#ECFDF5;color:#0E7C6B;"><i class="bi bi-currency-dollar"></i></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="prc-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label d-flex align-items-center gap-2 flex-wrap">
                            Rata-Rata Skor Kinerja
                            <span class="prc-badge" style="background:{{ $kpi['predikat_bg'] }}; color:{{ $kpi['predikat_color'] }};">{{ $kpi['predikat'] }}</span>
                        </div>
                        <div class="kpi-value">{{ number_format($kpi['avg_skor'], 2, ',', '.') }} <span class="fs-6 fw-semibold text-muted">poin</span></div>
                        <div class="kpi-sub">Skala 0&ndash;100 &middot; predikat {{ $kpi['predikat'] }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#F1F5F9;color:#475569;"><i class="bi bi-graph-up"></i></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="prc-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Status Tindak Lanjut</div>
                        <div class="kpi-value">{{ $kpi['perlu_tindak'] }} <span class="fs-6 fw-semibold text-muted">evaluasi</span></div>
                        <div class="kpi-sub">{{ $kpi['detail_tindak'] }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#ECFDF5;color:#0E7C6B;"><i class="bi bi-flag"></i></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="prc-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Capaian Fisik &amp; Serapan</div>
                        <div class="kpi-value">{{ number_format($kpi['avg_fisik'], 1, ',', '.') }}% / {{ number_format($kpi['avg_serapan'], 1, ',', '.') }}%</div>
                        <div class="kpi-sub">Rata-rata realisasi fisik dan serapan anggaran</div>
                    </div>
                    <span class="kpi-icon" style="background:#F1F5F9;color:#475569;"><i class="bi bi-speedometer2"></i></span>
                </div>
            </div>
        </div>

        {{-- Grid 2x2 Visual Analytics --}}
        <div class="row g-3 mb-4">

            {{-- 1. Peta Choropleth (kartu tunggal) --}}
            <div class="col-lg-6">
                @include('Perencanaan.partials.peta-choropleth', [
                    'skorPerKabupaten' => $skorPerKabupaten,
                    'judul' => 'Sebaran Skor Evaluasi per Kabupaten/Kota',
                    'subtitle' => 'Rata-rata skor capaian kinerja',
                    'mapId' => 'petaPerencanaan',
                    'tahun' => $tahun,
                ])
            </div>

            {{-- 2. Proporsi Predikat Kinerja (Donut + panel rincian) --}}
            <div class="col-lg-6">
                <div class="prc-card prc-card-flex p-3 h-100">
                    <div>
                        <h6 class="fw-bold mb-0">Proporsi Predikat Kinerja</h6>
                        <div class="text-muted small mb-2">{{ $tahun }} &middot; klik irisan atau baris untuk detail evaluasi</div>
                    </div>
                    @if (count($distribusiPredikat))
                        <div class="prc-donut-split">
                            <div id="chartPredikatEvaluasi"></div>
                            <div class="prc-donut-list" id="predikatList">
                                @foreach ($predikatList as $p)
                                    <div class="prc-donut-row" data-predikat="{{ $p['label'] }}" role="button" tabindex="0"
                                         aria-label="Lihat detail predikat {{ $p['label'] }}">
                                        <div class="prc-donut-row-head">
                                            <span class="prc-donut-dot" style="background:{{ $p['warna'] }}"></span>
                                            <span class="prc-donut-name">{{ $p['label'] }}</span>
                                            <span class="prc-donut-count">{{ $p['jumlah'] }} evaluasi</span>
                                            <span class="prc-donut-pct">{{ $p['pct_label'] }}</span>
                                        </div>
                                        <div class="prc-donut-track">
                                            <div class="prc-donut-fill" style="width:{{ $p['pct'] }}%;background:{{ $p['warna'] }}"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="prc-insight-strip">
                            <div class="prc-insight-item">
                                <span class="prc-insight-dot" style="background:#0D7A5F"></span>
                                <span class="prc-insight-label">Capaian Optimal</span>
                                <span class="prc-insight-value">{{ $jumlahOptimal }} evaluasi &middot; {{ number_format($optimalPct, 1, ',', '.') }}%</span>
                                <span class="prc-insight-hint">Sangat Tinggi &amp; Tinggi</span>
                            </div>
                            <div class="prc-insight-item">
                                <span class="prc-insight-dot" style="background:#E06D53"></span>
                                <span class="prc-insight-label">Perlu Perhatian</span>
                                <span class="prc-insight-value">{{ $jumlahPerhatian }} evaluasi &middot; {{ number_format($perhatianPct, 1, ',', '.') }}%</span>
                                <span class="prc-insight-hint">Rendah &amp; Sangat Rendah</span>
                            </div>
                        </div>
                    @else
                        <div class="prc-empty">Belum ada evaluasi untuk tahun {{ $tahun }}.</div>
                    @endif
                </div>
            </div>

            {{-- 3. Ranking Skor Capaian per SKPA (Horizontal Bar) --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Ranking Skor Capaian per SKPA</h6>
                    <div class="text-muted small mb-2">Rata-rata skor evaluasi per SKPA tahun {{ $tahun }}</div>
                    @if (count($rankingSkpa))
                        <div id="chartRankingSkpa"></div>
                    @else
                        <div class="prc-empty">Belum ada data skor SKPA.</div>
                    @endif
                </div>
            </div>

            {{-- 4. Status Tindak Lanjut Evaluasi (Bar - clickable) --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Status Tindak Lanjut Evaluasi</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; klik batang untuk detail evaluasi</div>
                    @if (count($distribusiTindakLanjut))
                        <div id="chartTindakLanjut"></div>
                    @else
                        <div class="prc-empty">Belum ada data tindak lanjut untuk tahun {{ $tahun }}.</div>
                    @endif
                </div>
            </div>

            {{-- 5. Rekapitulasi Evaluasi Kinerja per SKPA (full width) --}}
            <div class="col-12">
                <div class="prc-card p-3">
                    <div class="prc-rekap-head">
                        <div>
                            <h6 class="fw-bold mb-0">Rekapitulasi Evaluasi Kinerja per SKPA</h6>
                            <div class="text-muted small">Ringkasan agregat pagu, skor capaian, dan tindak lanjut tiap dinas tahun {{ $tahun }}</div>
                        </div>
                        <div class="prc-filter-pills" role="group" aria-label="Filter rekapitulasi SKPA">
                            <button type="button" class="prc-pill is-active" data-rekap-filter="semua">Semua SKPA</button>
                            <button type="button" class="prc-pill" data-rekap-filter="perhatian">Perlu Perhatian</button>
                        </div>
                    </div>

                    @if (count($rekapSkpa))
                        <div class="prc-table-wrap">
                            <table class="prc-rekap-table">
                                <thead>
                                    <tr>
                                        <th>SKPA</th>
                                        <th class="text-center">Program / Evaluasi</th>
                                        <th class="text-end">Total Pagu</th>
                                        <th style="min-width:180px">Rata-Rata Skor</th>
                                        <th class="text-center">Predikat</th>
                                        <th class="text-center">Tindak Lanjut Dominan</th>
                                    </tr>
                                </thead>
                                <tbody id="rekapSkpaBody">
                                    @foreach ($rekapSkpa as $r)
                                        <tr data-perhatian="{{ $r['perlu_perhatian'] ? '1' : '0' }}">
                                            <td>
                                                <div class="prc-rekap-nama">{{ $r['nama'] }}</div>
                                                <div class="prc-rekap-bidang">{{ $r['bidang'] }}</div>
                                            </td>
                                            <td class="text-center">
                                                <span class="prc-rekap-jumlah">{{ $r['jumlah_evaluasi'] }}</span>
                                            </td>
                                            <td class="text-end prc-rekap-pagu">{{ $r['total_pagu_label'] }}</td>
                                            <td>
                                                <div class="prc-rekap-skor">
                                                    <span class="prc-rekap-skor-val">{{ number_format($r['avg_skor'], 2, ',', '.') }}</span>
                                                    <div class="prc-rekap-track">
                                                        <div class="prc-rekap-fill" style="width:{{ max(0, min(100, $r['avg_skor'])) }}%;background:{{ $r['predikat_color'] }}"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="prc-badge" style="background:{{ $r['predikat_bg'] }};color:{{ $r['predikat_color'] }}">{{ $r['predikat'] }}</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="prc-badge prc-badge-tindak">{{ $r['tindak'] }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="prc-empty prc-rekap-empty d-none" id="rekapSkpaEmpty">Tidak ada SKPA yang perlu perhatian pada tahun {{ $tahun }}.</div>
                    @else
                        <div class="prc-empty">Belum ada data evaluasi SKPA untuk tahun {{ $tahun }}.</div>
                    @endif
                </div>
            </div>

        </div>

        {{-- Drill-down modal --}}
        @include('Perencanaan.partials.drill-modal')
    </div>

    <script type="application/json" id="data-prc-evaluasi">
        {!! json_encode($evaluasiJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
    <script src="{{ asset('js/Perencanaan/evaluasi-pembangunan.js') }}"></script>
    <script>
        // Tahun filter handler (like SDA)
        document.addEventListener('DOMContentLoaded', function () {
            var filterTahun = document.getElementById('filterTahun');
            if (filterTahun) {
                filterTahun.addEventListener('change', function () {
                    var url = new URL(window.location.href);
                    url.searchParams.set('tahun', this.value);
                    window.location.href = url.toString();
                });
            }
        });
    </script>
@endpush