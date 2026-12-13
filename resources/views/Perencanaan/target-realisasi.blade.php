@extends('layouts.app')

@section('content')
    @include('Perencanaan.partials.styles')

    @php
        $anomaliStyle = [
            'Duplikat Laporan' => ['bg' => '#fdecec', 'color' => '#c0503b'],
            'Jurnal Koreksi' => ['bg' => '#fdecec', 'color' => '#c0503b'],
            'Over-Target' => ['bg' => '#e0edff', 'color' => '#1d4ed8'],
            'Pagu Nol' => ['bg' => '#e2e8f0', 'color' => '#475569'],
            'Tanggal Tidak Valid' => ['bg' => '#f3e8ff', 'color' => '#7e22ce'],
            'Kendala Lapangan' => ['bg' => '#fef4e2', 'color' => '#b45309'],
        ];
        $targetJson = [
            'kurvaS' => $kurvaS,
            'perSkpa' => $perSkpa,
            'anomaliKendala' => $anomaliKendala ?? [],
            'realisasiPerTw' => $realisasiPerTw ?? [],
            'logKendala' => $logKendala ?? [],
        ];
    @endphp

    <div class="container-fluid py-3">

        {{-- Header + filter tahun --}}
        <div class="d-flex justify-content-between align-items-start mb-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ url('/index') }}" class="text-decoration-none text-dark">Home</a></li>
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none text-dark">Perencanaan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Target &amp; Realisasi</li>
                </ol>
            </nav>
            <select name="tahun" id="filterTahun" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Tahun anggaran">
                @foreach ($tahunList as $t)
                    <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                @endforeach
            </select>
        </div>

        <h2 class="fw-bold mb-1">Target &amp; Realisasi</h2>
        <p class="prc-note mb-3">Kurva S kumulatif, capaian per SKPA, serta komposisi anomali dan kendala lapangan tahun {{ $tahun }}.</p>

        {{-- KPI Row --}}
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="prc-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label">Total Realisasi Anggaran</div>
                        <div class="kpi-value">{{ $kpi['total_realisasi_label'] }}</div>
                        <div class="kpi-sub">Serapan {{ number_format($kpi['serapan_pagu'], 2, ',', '.') }}% dari pagu program</div>
                    </div>
                    <span class="kpi-icon" style="background:#e6f4ef;color:#0d7a5f;"><i class="bi bi-cash"></i></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="prc-kpi d-flex justify-content-between align-items-start">
                    <div>
                        <div class="kpi-label d-flex align-items-center gap-2">
                            Rata-Rata Capaian Fisik
                            <span class="fw-bold" style="font-size:.75rem; color: {{ $kpi['delta_fisik'] >= 0 ? '#0d7a5f' : '#c0503b' }};"
                                  title="Selisih capaian fisik terhadap serapan anggaran">
                                {{ $kpi['delta_fisik'] >= 0 ? '+' : '' }}{{ number_format($kpi['delta_fisik'], 2, ',', '.') }}% vs serapan
                            </span>
                        </div>
                        <div class="kpi-value">{{ number_format($kpi['avg_fisik'], 1, ',', '.') }}%</div>
                        <div class="kpi-sub">Serapan anggaran rata-rata {{ number_format($kpi['avg_serapan'], 1, ',', '.') }}%</div>
                    </div>
                    <span class="kpi-icon" style="background:#e8eefb;color:#2f6fed;"><i class="bi bi-bar-chart-line"></i></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="prc-kpi d-flex justify-content-between align-items-start" style="border-left:4px solid #e06d53;">
                    <div>
                        <div class="kpi-label">Anomali &amp; Kendala Lapangan</div>
                        <div class="kpi-value" style="color:#c0503b;">{{ $kpi['jml_anomali'] + $kpi['jml_kendala'] }} <span style="font-size:.8rem;color:#94a3b8;">catatan kritis</span></div>
                        <div class="kpi-sub">{{ $kpi['jml_anomali'] }} anomali pelaporan &middot; {{ $kpi['jml_kendala'] }} kendala lapangan {{ $tahun }}</div>
                    </div>
                    <span class="kpi-icon" style="background:#fdece8;color:#c0503b;"><i class="bi bi-exclamation-triangle"></i></span>
                </div>
            </div>
        </div>

        {{-- Grid 2x2 Visual Analytics --}}
        <div class="row g-3 mb-4">

            {{-- 1. Kurva S - Kumulatif Fisik vs Serapan Anggaran --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Kurva S &mdash; Kumulatif Fisik vs Serapan Anggaran</h6>
                    <div class="text-muted small mb-2">Persentase kumulatif terhadap target s.d. triwulan berjalan</div>
                    @if (collect($kurvaS['fisik'])->filter(fn ($v) => $v !== null)->count() > 0)
                        <div id="chartSCurve" class="prc-chart"></div>
                    @else
                        <div class="prc-empty">
                            Belum ada realisasi triwulanan.<br>
                            Pilih tahun lain pada filter di atas.
                        </div>
                    @endif
                </div>
            </div>

            {{-- 2. Capaian Fisik vs Serapan Anggaran per SKPA (Horizontal Bar) --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Capaian Fisik vs Serapan Anggaran per SKPA</h6>
                    <div class="text-muted small mb-2">Rata-rata persentase per SKPA tahun {{ $tahun }}</div>
                    @if (count($perSkpa))
                        <div id="chartGroupedBar" class="prc-chart-lg"></div>
                    @else
                        <div class="prc-empty">Belum ada realisasi pada filter ini.</div>
                    @endif
                </div>
            </div>

            {{-- 3. Komposisi Anomali Pelaporan & Kendala (Donut - clickable) --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Komposisi Anomali Pelaporan &amp; Kendala</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; klik irisan untuk detail laporan</div>
                    @if (count($anomaliKendala))
                        <div id="chartAnomaliKendala" class="prc-chart"></div>
                    @else
                        <div class="prc-empty">Tidak ada catatan anomali atau kendala.</div>
                    @endif
                </div>
            </div>

            {{-- 4. Realisasi Anggaran per Triwulan (Bar: Pagu vs Realisasi) --}}
            <div class="col-lg-6">
                <div class="prc-card p-3 h-100">
                    <h6 class="fw-bold mb-0">Realisasi Anggaran per Triwulan</h6>
                    <div class="text-muted small mb-2">{{ $tahun }} &middot; Pagu vs Realisasi (Miliar Rupiah)</div>
                    @if (count($realisasiPerTw))
                        <div id="chartRealisasiPerTw" class="prc-chart"></div>
                    @else
                        <div class="prc-empty">Belum ada data realisasi per triwulan.</div>
                    @endif
                </div>
            </div>

        </div>

        {{-- Drill-down modal --}}
        @include('Perencanaan.partials.drill-modal')
    </div>

    <script type="application/json" id="data-prc-target">
        {!! json_encode($targetJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
    <script src="{{ asset('js/Perencanaan/target-realisasi.js') }}"></script>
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