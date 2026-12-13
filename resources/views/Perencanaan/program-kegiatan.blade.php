@extends('layouts.app')

@section('content')
    @include('Perencanaan.partials.styles')

    @php
        $statusToneClass = [
            'green'  => 'background:#d1fae5;color:#065f46',
            'coral'  => 'background:#fdecec;color:#c0503b',
            'amber'  => 'background:#fef3c7;color:#92400e',
            'slate'  => 'background:#eef2f6;color:#64748b',
        ];

        $programJson = [
            'alokasiBidang'   => $alokasiBidang ?? [],
            'sumberDana'      => $sumberDana ?? [],
            'statusPerSkpa'   => $statusPerSkpa ?? [],
            'statusTotals'    => $statusTotals ?? [],
            'topWilayah'      => $topWilayah ?? [],
            'monitoring'      => $monitoringRows ?? [],
            'portfolioSkpa'   => $portfolioSkpa ?? [],
            'programTerbesar' => $programTerbesar ?? null,
            'programTerkecil' => $programTerkecil ?? null,
        ];
    @endphp

    <div class="container-fluid py-3">

        {{-- Header + filter tahun --}}
        <div class="d-flex justify-content-between align-items-start mb-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ url('/index') }}" class="text-decoration-none text-dark">Home</a></li>
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Perencanaan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Program &amp; Kegiatan</li>
                </ol>
            </nav>
            <select name="tahun" id="filterTahun" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Tahun anggaran">
                @foreach ($tahunList as $t)
                    <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                @endforeach
            </select>
        </div>

        <h2 class="fw-bold mb-1">Program &amp; Kegiatan</h2>
        <p class="prc-note mb-3">Alokasi pagu, komposisi sumber dana, dan status pelaksanaan program per SKPA tahun {{ $tahun }}.</p>

        {{-- KPI Row (4 cards) --}}
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="prc-kpi">
                    <div class="kpi-label">Total Program Induk</div>
                    <div class="kpi-value">{{ $kpi['total_program'] }} Program</div>
                    <div class="kpi-sub">{{ $kpi['skpa_pelaksana'] }} SKPA pelaksana utama</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="prc-kpi">
                    <div class="kpi-label">Total Kegiatan</div>
                    <div class="kpi-value">{{ $kpi['total_kegiatan'] }} Kegiatan</div>
                    <div class="kpi-sub">Rata-rata pagu {{ $kpi['avg_pagu_kegiatan_label'] }}/kegiatan</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="prc-kpi">
                    <div class="kpi-label">Total Pagu Anggaran</div>
                    <div class="kpi-value">{{ $kpi['total_pagu_label'] }}</div>
                    <div class="kpi-sub">Pagu program tahun {{ $kpi['tahun'] }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="prc-kpi">
                    <div class="kpi-label">Anggaran dalam Risiko</div>
                    <div class="kpi-value">{{ $kpi['pagu_risiko_label'] }}</div>
                    <div class="kpi-sub">{{ $kpi['kegiatan_risiko'] }} kegiatan terkendala &middot; {{ implode(', ', $kpi['skpa_risiko']) }}</div>
                </div>
            </div>
        </div>

        {{-- Baris 1: Alokasi Pagu per Bidang Urusan & Sumber Dana | Komposisi Sumber Dana (Split + Insight) --}}
        <div class="row g-3 mb-3">

            {{-- Kiri: Stacked Horizontal Bar per Bidang Urusan --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Alokasi Pagu per Bidang Urusan &amp; Sumber Dana</h6>
                    <div class="text-muted small mb-2">Komparasi pembiayaan APBA vs APBN vs Non-APBA/Hibah tahun {{ $tahun }}</div>
                    @if (count($alokasiBidang))
                        <div id="chartAlokasiBidang" class="prc-chart"></div>
                    @else
                        <div class="prc-empty">Belum data alokasi pagu untuk tahun {{ $tahun }}.</div>
                    @endif
                </div>
            </div>

            {{-- Kanan: Donut Sumber Dana (Split Layout + Insight Strip) --}}
            <div class="col-lg-6">
                <div class="prc-card prc-card-flex p-3 h-100">
                    <div>
                        <h6 class="fw-bold mb-0">Komposisi &amp; Distribusi Sumber Dana</h6>
                        <div class="text-muted small mb-2">Bauran anggaran dan profil ukuran kegiatan</div>
                    </div>
                    @if (count($sumberDana))
                        <div class="prc-donut-split">
                            <div id="chartSumberDana"></div>
                            <div class="prc-donut-list" id="sumberDanaList">
                                @foreach ($sumberDana as $sd)
                                    <div class="prc-donut-row" data-sumber="{{ $sd['label'] }}" role="button" tabindex="0"
                                         aria-label="Lihat detail sumber dana {{ $sd['label'] }}">
                                        <div class="prc-donut-row-head">
                                            <span class="prc-donut-dot" style="background:{{ $sd['warna'] }}"></span>
                                            <span class="prc-donut-name">{{ $sd['label'] }}</span>
                                            <span class="prc-donut-count">{{ $sd['pct_label'] }}</span>
                                            <span class="prc-donut-pct">{{ $sd['pagu_label'] }}</span>
                                        </div>
                                        <div class="prc-donut-track">
                                            <div class="prc-donut-fill" style="width:{{ $sd['pct'] }}%;background:{{ $sd['warna'] }}"></div>
                                        </div>
                                    </div>
                                @endforeach
                                <hr class="my-2" style="border-color:#e9edf1">
                                <div class="prc-donut-row" data-sumber="terbesar" role="button" tabindex="0"
                                     aria-label="Lihat detail program dengan pagu terbesar">
                                    <div class="prc-donut-row-head" style="gap:8px;font-size:.78rem;color:#475569">
                                        <span class="prc-donut-dot" style="background:#0E7C6B"></span>
                                        <span class="prc-donut-name" style="font-weight:700">Pagu Terbesar</span>
                                        <span class="prc-donut-count">{{ $programTerbesar['pagu_label'] }}</span>
                                    </div>
                                </div>
                                <div class="prc-donut-row" data-sumber="terkecil" role="button" tabindex="0"
                                     aria-label="Lihat detail program dengan pagu terkecil">
                                    <div class="prc-donut-row-head" style="gap:8px;font-size:.78rem;color:#475569">
                                        <span class="prc-donut-dot" style="background:#64748B"></span>
                                        <span class="prc-donut-name" style="font-weight:700">Pagu Terkecil</span>
                                        <span class="prc-donut-count">{{ $programTerkecil['pagu_label'] }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="prc-insight-strip mt-3">
                            <div class="prc-insight-item">
                                <span class="prc-insight-dot" style="background:#0E7C6B"></span>
                                <span class="prc-insight-label">APBA Dominan</span>
                                <span class="prc-insight-value">{{ ($sumberDana[0]['pct'] ?? 0) }}%</span>
                                <span class="prc-insight-hint">Pembiayaan daerah</span>
                            </div>
                            <div class="prc-insight-item">
                                <span class="prc-insight-dot" style="background:#2563EB"></span>
                                <span class="prc-insight-label">APBN</span>
                                <span class="prc-insight-value">{{ (count($sumberDana) > 1 ? $sumberDana[1]['pct'] : 0) }}%</span>
                                <span class="prc-insight-hint">Pembiayaan pusat</span>
                            </div>
                            <div class="prc-insight-item">
                                <span class="prc-insight-dot" style="background:#D97706"></span>
                                <span class="prc-insight-label">Non-APBA/Hibah</span>
                                <span class="prc-insight-value">{{ (count($sumberDana) > 2 ? $sumberDana[2]['pct'] : 0) }}%</span>
                                <span class="prc-insight-hint">Hibah &amp; lain-lain</span>
                            </div>
                        </div>
                    @else
                        <div class="prc-empty">Belum data sumber dana untuk tahun {{ $tahun }}.</div>
                    @endif
                </div>
            </div>

        </div>

        {{-- Baris 2: Status Pelaksanaan per SKPA | Sebaran Lokasi Top 8 --}}
        <div class="row g-3 mb-3">

            {{-- Kiri: Stacked Horizontal Bar Status per SKPA --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Status Pelaksanaan Kegiatan per SKPA</h6>
                    <div class="text-muted small mb-2">Jumlah kegiatan berjalan, terkendala, dan belum mulai tahun {{ $tahun }}</div>
                    @if (count($statusPerSkpa))
                        <div id="chartStatusPerSkpa" class="prc-chart"></div>
                    @else
                        <div class="prc-empty">Belum data status pelaksanaan untuk tahun {{ $tahun }}.</div>
                    @endif
                </div>
            </div>

            {{-- Kanan: Horizontal Bar Top 8 Wilayah --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Sebaran Lokasi &amp; Pagu Kegiatan per Kabupaten/Kota</h6>
                    <div class="text-muted small mb-2">Top 8 wilayah dengan alokasi kegiatan terbanyak</div>
                    @if (count($topWilayah))
                        <div id="chartTopWilayah" class="prc-chart"></div>
                    @else
                        <div class="prc-empty">Belum data lokasi kegiatan untuk tahun {{ $tahun }}.</div>
                    @endif
                </div>
            </div>

        </div>

        {{-- Baris 3: Tabel Portofolio per SKPA (full width) --}}
        <div class="row g-3">
            <div class="col-12">
                <div class="prc-card p-3">
                    <div class="prc-rekap-head">
                        <div>
                            <h6 class="fw-bold mb-0">Portofolio Program &amp; Kegiatan per SKPA</h6>
                            <div class="text-muted small">Rekapitulasi lengkap jumlah program, kegiatan, pagu, dan status per dinas</div>
                        </div>
                        <div class="prc-filter-pills" role="group" aria-label="Filter portofolio SKPA">
                            <button type="button" class="prc-pill is-active" data-portfolio-filter="semua">Semua SKPA</button>
                            <button type="button" class="prc-pill" data-portfolio-filter="kendala">Ada Kendala</button>
                        </div>
                    </div>

                    @if (count($portfolioSkpa))
                        <div class="prc-table-wrap">
                            <table class="prc-rekap-table">
                                <thead>
                                    <tr>
                                        <th style="min-width:280px">SKPA</th>
                                        <th class="text-center" style="width:90px">PROGRAM</th>
                                        <th class="text-center" style="width:90px">KEGIATAN</th>
                                        <th class="text-end" style="width:140px">TOTAL PAGU</th>
                                        <th class="text-center" style="width:180px">SUMBER DANA</th>
                                        <th class="text-center" style="width:180px">STATUS PELAKSANAAN</th>
                                    </tr>
                                </thead>
                                <tbody id="portfolioBody">
                                    @foreach ($portfolioSkpa as $r)
                                        <tr data-kendala="{{ $r['ada_kendala'] ? '1' : '0' }}">
                                            <td>
                                                <div class="prc-rekap-nama">{{ $r['nama'] }}</div>
                                                <div class="prc-rekap-bidang">{{ $r['bidang'] }}</div>
                                            </td>
                                            <td class="text-center">
                                                <span class="prc-rekap-jumlah">{{ $r['jumlah_program'] }}</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="prc-rekap-jumlah">{{ $r['jumlah_kegiatan'] }}</span>
                                            </td>
                                            <td class="text-end prc-rekap-pagu">{{ $r['total_pagu_label'] }}</td>
                                            <td class="text-center">
                                                <span class="prc-badge" style="background:#eef2f6;color:#475569">{{ $r['sumber_label'] }}</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="prc-badge" style="{{ $statusToneClass[$r['status_tone']] }}">{{ $r['status_label'] }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="prc-empty prc-rekap-empty d-none" id="portfolioEmpty">Tidak ada SKPA dengan kegiatan terkendala pada tahun {{ $tahun }}.</div>
                    @else
                        <div class="prc-empty">Belum data portofolio SKPA untuk tahun {{ $tahun }}.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Drill-down modal --}}
        @include('Perencanaan.partials.drill-modal')
    </div>

    <script type="application/json" id="data-prc-program">
        {!! json_encode($programJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
    <script src="{{ asset('js/Perencanaan/program-kegiatan.js') }}"></script>
    <script>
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