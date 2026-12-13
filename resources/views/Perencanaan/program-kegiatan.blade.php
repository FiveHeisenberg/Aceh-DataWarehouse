@extends('layouts.app')

@section('content')
    @include('Perencanaan.partials.styles')

    @php
        $statusStyle = [
            'Berjalan' => 'prc-status-berjalan',
            'Terkendala' => 'prc-status-terkendala',
            'Belum Mulai' => 'prc-status-belum',
            'Selesai' => 'prc-status-selesai',
        ];
        $programJson = [
            'alokasi' => $alokasiSkpa,
            'sumberDana' => $sumberDana,
            'statusPerSkpa' => $statusPerSkpa ?? [],
            'bidangUrusan' => $bidangUrusan ?? [],
            'monitoring' => $monitoringRows ?? [],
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

        {{-- KPI Row --}}
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="prc-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Total Program</div>
                        <div class="kpi-value">{{ $kpi['total_program'] }}</div>
                        <div class="kpi-sub">Program aktif tahun {{ $kpi['tahun'] }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#e6f4ef;color:#0d7a5f;"><i class="bi bi-collection"></i></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="prc-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Total Kegiatan</div>
                        <div class="kpi-value">{{ $kpi['total_kegiatan'] }}</div>
                        <div class="kpi-sub">Kegiatan dalam program aktif</div>
                    </div>
                    <span class="kpi-icon" style="background:#e8eefb;color:#2f6fed;"><i class="bi bi-list-task"></i></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="prc-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Total Pagu</div>
                        <div class="kpi-value">{{ $kpi['total_pagu_label'] }}</div>
                        <div class="kpi-sub">{{ $kpi['pagu_terhambat_label'] }} pagu terkendala</div>
                    </div>
                    <span class="kpi-icon" style="background:#fdf1e3;color:#c2761a;"><i class="bi bi-cash-stack"></i></span>
                </div>
            </div>
            <div class="col-md-3">
                <div class="prc-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Sumber Dana</div>
                        <div class="kpi-value">{{ count($sumberDana) }} <span class="fs-6 fw-semibold text-muted">jenis</span></div>
                        <div class="kpi-sub">APBA, APBN, Non-APBA/Hibah</div>
                    </div>
                    <span class="kpi-icon" style="background:#f3e8ff;color:#7e22ce;"><i class="bi bi-bank"></i></span>
                </div>
            </div>
        </div>

        {{-- Grid 2x2 Visual Analytics --}}
        <div class="row g-3 mb-4">

            {{-- 1. Alokasi Pagu Anggaran per SKPA (Horizontal Bar) --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Alokasi Pagu Anggaran per SKPA</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; dalam miliar Rupiah</div>
                    @if (count($alokasiSkpa))
                        <div id="chartAlokasiSkpa" class="prc-chart"></div>
                    @else
                        <div class="prc-empty">Belum ada data alokasi pagu untuk tahun {{ $tahun }}.</div>
                    @endif
                </div>
            </div>

            {{-- 2. Komposisi Sumber Dana (Donut - clickable) --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Komposisi Sumber Dana</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; berdasarkan total pagu &middot; klik irisan untuk detail</div>
                    @if (count($sumberDana))
                        <div id="chartSumberDana" class="prc-chart"></div>
                    @else
                        <div class="prc-empty">Belum ada data sumber dana untuk tahun {{ $tahun }}.</div>
                    @endif
                </div>
            </div>

            {{-- 3. Status Pelaksanaan Kegiatan per SKPA (Stacked Horizontal Bar) --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Status Pelaksanaan Kegiatan per SKPA</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; Stacked Bar: Berjalan / Terkendala / Belum Mulai</div>
                    @if (count($statusPerSkpa))
                        <div id="chartStatusPerSkpa" class="prc-chart-lg"></div>
                    @else
                        <div class="prc-empty">Belum ada data status pelaksanaan untuk tahun {{ $tahun }}.</div>
                    @endif
                </div>
            </div>

            {{-- 4. Distribusi Pagu per Bidang Urusan (Donut - clickable) --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Distribusi Pagu per Bidang Urusan</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; klik irisan untuk detail</div>
                    @if (count($bidangUrusan))
                        <div id="chartBidangUrusan" class="prc-chart"></div>
                    @else
                        <div class="prc-empty">Belum ada data bidang urusan untuk tahun {{ $tahun }}.</div>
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