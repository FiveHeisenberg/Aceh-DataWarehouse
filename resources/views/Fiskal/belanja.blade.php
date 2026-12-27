@extends('layouts.app')

@push('styles')
    @include('Fiskal._style')
@endpush

@section('content')
@php
    $rk = function ($v) {
        $v = (float) $v; $a = abs($v);
        return $a >= 1e12 ? 'Rp ' . number_format($v / 1e12, 2, ',', '.') . ' T' : ($a >= 1e9 ? 'Rp ' . number_format($v / 1e9, 2, ',', '.') . ' M' : ($a >= 1e6 ? 'Rp ' . number_format($v / 1e6, 1, ',', '.') . ' jt' : 'Rp ' . number_format($v, 0, ',', '.')));
    };
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $lewat = $kpi['pegawai'] > $batasPegawai;
@endphp
<div class="ds-wrap">
    @include('Fiskal._hero', [
        'judul' => 'Belanja dan Serapan Anggaran',
        'deskripsi' => 'Seberapa cepat anggaran Satuan Kerja Perangkat Aceh (SKPA) dibelanjakan, untuk jenis belanja apa, dan di bidang mana.',
    ])

    @if ($kpi['anggaran'] <= 0)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data belanja untuk tahun ini.</div></div>
    @else
    <div class="row g-3">
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-wallet2', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => "Anggaran Belanja {$tahun}", 'nilai' => $rk($kpi['anggaran']), 'ket' => $perSkpa->count() . ' SKPA'])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-cash-coin', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => 'Realisasi Belanja', 'nilai' => $rk($kpi['realisasi']), 'ket' => 'Serapan <b>' . $n($kpi['persen'], 1) . '%</b>', 'persen' => $kpi['persen']])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => $lewat ? 'bi-person-exclamation' : 'bi-person-check-fill', 'warna' => $lewat ? '#dc2626' : '#16a34a', 'warnaBg' => $lewat ? '#fee2e2' : '#dcfce7',
            'label' => 'Porsi Belanja Pegawai', 'nilai' => $n($kpi['pegawai'], 1) . '%', 'ket' => "Batas maksimal {$batasPegawai}% (UU 1/2022)", 'persen' => $kpi['pegawai']])</div>
        <div class="col-xl-3 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-bricks', 'warna' => '#b8860b', 'warnaBg' => '#fdf4d7',
            'label' => 'Porsi Belanja Modal', 'nilai' => $n($kpi['modal'], 1) . '%', 'ket' => 'Belanja untuk aset tetap', 'persen' => $kpi['modal']])</div>
    </div>

    <div class="mt-3">@include('Fiskal._insight')</div>

    <div class="ds-section">Kecepatan Serapan {{ $tahun }}</div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-graph-up"></i> Serapan Kumulatif per Bulan</h2>
                    <div class="ds-card-sub">Persentase anggaran yang sudah direalisasikan sampai akhir tiap bulan</div>
                </div></div>
                <div id="chartKurva"></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-person-badge"></i> Batas Belanja Pegawai</h2>
                    <div class="ds-card-sub">UU 1/2022 Pasal 146: paling tinggi {{ $batasPegawai }}% dari total belanja</div>
                </div></div>
                <div class="fs-meter">
                    <span style="width: {{ min(100, $kpi['pegawai']) }}%; background: {{ $lewat ? '#dc2626' : '#16a34a' }}"></span>
                    <i class="fs-limit" style="left: {{ $batasPegawai }}%"></i>
                    <span class="fs-limit-lbl" style="left: {{ $batasPegawai }}%">batas {{ $batasPegawai }}%</span>
                </div>
                <div class="ds-val" style="font-size:2rem;font-weight:800;color:{{ $lewat ? '#dc2626' : '#16a34a' }}">{{ $n($kpi['pegawai'], 1) }}%</div>
                <div class="ds-card-sub">{{ $lewat ? 'Melewati batas. Pemda diberi waktu penyesuaian 5 tahun sejak UU 1/2022 berlaku.' : 'Masih di bawah batas yang ditetapkan.' }}</div>
                <div id="chartJenis" class="mt-3"></div>
            </div>
        </div>
    </div>

    <div class="ds-section">Serapan per SKPA dan Bidang</div>
    <div class="row g-3">
        <div class="col-xl-7">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-building"></i> Anggaran vs Realisasi per SKPA</h2>
                    <div class="ds-card-sub">Diurutkan dari anggaran terbesar</div>
                </div></div>
                <div id="chartSkpa"></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-diagram-3-fill"></i> Anggaran per Bidang</h2>
                    <div class="ds-card-sub">Pendidikan, kesehatan, sosial, pekerjaan umum, dan lainnya</div>
                </div></div>
                <div id="chartBidang"></div>
            </div>
        </div>
        @if ($pagu->isNotEmpty())
        <div class="col-12">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-journal-check"></i> Pagu Anggaran per SKPA</h2>
                    <div class="ds-card-sub">Pagu dari dokumen APBA (memakai dokumen Perubahan bila sudah ada)</div>
                </div></div>
                <div id="chartPagu"></div>
            </div>
        </div>
        @endif
    </div>
    @endif
</div>
@endsection

@push('scripts')
@include('Fiskal._js')
<script>
(function () {
    const kurva = @json($kurva);
    DS.grafik('#chartKurva', {
        chart: { type: 'area', height: 330 },
        series: [{ name: 'Serapan kumulatif', data: kurva.map(k => k.persen) }],
        xaxis: { categories: kurva.map(k => DS.NAMA_BULAN[k.bulan - 1]) },
        yaxis: { min: 0, max: 100, tickAmount: 5, labels: { formatter: v => DS.angka(v) + '%' } },
        colors: ['#0a4b78'], stroke: { width: 3, curve: 'smooth' }, fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: .05 } },
        dataLabels: { enabled: true, formatter: v => DS.angka(v, 1) + '%', style: { fontSize: '11px' } },
        tooltip: { y: { formatter: (v, o) => DS.angka(v, 1) + '% (' + DS.rupiahRingkas(kurva[o.dataPointIndex].realisasi) + ')' } },
    });

    const jenis = @json($perJenis);
    DS.donut('#chartJenis', jenis.map(j => j.nama), jenis.map(j => j.anggaran), { totalLabel: 'Anggaran', height: 300 });

    const skpa = @json($perSkpa);
    DS.grafik('#chartSkpa', {
        chart: { type: 'bar', height: Math.max(300, skpa.length * 62) },
        series: [{ name: 'Anggaran', data: skpa.map(s => s.anggaran) }, { name: 'Realisasi', data: skpa.map(s => s.realisasi) }],
        xaxis: { categories: skpa.map(s => DS.pendek(s.nama)), tickAmount: 4, labels: { formatter: v => DS.rupiahRingkas(v) } },
        yaxis: { labels: { maxWidth: 220 } },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '70%' } },
        colors: ['#cbd5e1', '#0f766e'], dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left' },
        tooltip: { shared: true, intersect: false, y: { formatter: (v, o) => DS.rupiah(v) + (o.seriesIndex === 1 ? ' (' + DS.angka(skpa[o.dataPointIndex].persen, 1) + '%)' : '') } },
    });

    const bidang = @json($perBidang);
    DS.donut('#chartBidang', bidang.map(b => b.nama), bidang.map(b => b.anggaran), { totalLabel: 'Anggaran', height: 360 });

    const pagu = @json($pagu);
    DS.grafik('#chartPagu', {
        chart: { type: 'bar', height: 300 },
        series: [{ name: 'Pagu', data: pagu.map(p => Number(p.pagu)) }],
        xaxis: { categories: pagu.map(p => DS.pendek(p.nama_instansi)) }, yaxis: { labels: { formatter: v => DS.rupiahRingkas(v) } },
        colors: ['#d4a017'], plotOptions: { bar: { borderRadius: 5, columnWidth: '45%', distributed: false } },
        dataLabels: { enabled: true, formatter: v => DS.rupiahRingkas(v), offsetY: -18, style: { colors: ['#0f172a'], fontSize: '11px' } },
        tooltip: { y: { formatter: v => DS.rupiah(v) } },
    });
})();
</script>
@endpush
