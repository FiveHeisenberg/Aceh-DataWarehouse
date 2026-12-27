@extends('layouts.app')

@push('styles')
    @include('Pariwisata._style')
@endpush

@section('content')
@php
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $rj = fn ($v) => abs((float) $v) >= 1e6 ? number_format((float) $v / 1e6, 2, ',', '.') . ' juta' : number_format((float) $v, 0, ',', '.');
    $namaBulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $per = fn ($akhir) => $akhir >= 12 ? 'Januari-Desember' : 'Januari-' . $namaBulan[$akhir];
@endphp
<div class="ds-wrap">
    @include('Pariwisata._hero', [
        'judul' => 'Kunjungan Wisatawan ke Aceh' . ($tahun ? " {$tahun}" : ''),
        'deskripsi' => 'Berapa banyak wisatawan nusantara dan mancanegara yang datang, dari negara mana, kapan musim ramainya, daerah tujuan, dan event yang digelar.',
        'labelTahun' => 'Tahun kunjungan',
    ])

    @if (! $r)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data kunjungan wisatawan.</div></div>
    @else
    <div class="row g-3">
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-signpost-2-fill', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => 'Wisatawan Nusantara', 'nilai' => $rj($r->wisnus), 'ket' => $per($r->akhir_nus) . " {$tahun}"])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-airplane-fill', 'warna' => '#2563eb', 'warnaBg' => '#dbeafe',
            'label' => 'Wisatawan Mancanegara', 'nilai' => $n($r->wisman), 'ket' => $per($r->akhir_man) . " {$tahun}"])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => $gNus !== null && $gNus < 0 ? 'bi-graph-down-arrow' : 'bi-graph-up-arrow',
            'warna' => $gNus !== null && $gNus < 0 ? '#dc2626' : '#16a34a', 'warnaBg' => $gNus !== null && $gNus < 0 ? '#fee2e2' : '#dcfce7',
            'label' => 'Pertumbuhan Wisnus', 'nilai' => $gNus === null ? '-' : ($gNus >= 0 ? '+' : '') . $n($gNus, 1) . '%', 'ket' => 'Dibanding periode yang sama tahun ' . ($tahun - 1)])</div>
        <div class="col-xl-3 col-md-6">@include('Pariwisata._kpi', ['ikon' => $gMan !== null && $gMan < 0 ? 'bi-graph-down-arrow' : 'bi-graph-up-arrow',
            'warna' => $gMan !== null && $gMan < 0 ? '#dc2626' : '#16a34a', 'warnaBg' => $gMan !== null && $gMan < 0 ? '#fee2e2' : '#dcfce7',
            'label' => 'Pertumbuhan Wisman', 'nilai' => $gMan === null ? '-' : ($gMan >= 0 ? '+' : '') . $n($gMan, 1) . '%', 'ket' => 'Dibanding periode yang sama tahun ' . ($tahun - 1)])</div>
    </div>

    <div class="mt-3">@include('Pariwisata._insight')</div>

    <div class="ds-section">Kunjungan per Bulan <small>{{ $tahun }} dibanding {{ $tahun - 1 }}</small></div>
    @if ($adaBulanan)
    <div class="row g-3">
        <div class="col-xl-6">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-graph-up"></i> Wisatawan Nusantara</h2>
                    <div class="ds-card-sub">Jumlah perjalanan per bulan</div>
                </div>@if ($puncak)<span class="ds-chip">Puncak: {{ $puncak['bulan'] }}</span>@endif</div>
                <div id="chartNus"></div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-bar-chart-fill"></i> Wisatawan Mancanegara</h2>
                    <div class="ds-card-sub">Jumlah kunjungan per bulan</div>
                </div></div>
                <div id="chartMan"></div>
            </div>
        </div>
    </div>
    @else
        <div class="pw-note"><i class="bi bi-info-circle-fill"></i><div>Angka bulanan tahun {{ $tahun }} belum tersedia. Yang tersedia baru angka rekap:
            wisatawan nusantara {{ $per($r->akhir_nus) }} dan wisatawan mancanegara {{ $per($r->akhir_man) }}. Grafik di bawah menampilkan perkembangan per tahun.</div></div>
    @endif

    <div class="ds-section">Perkembangan per Tahun <small>se-Provinsi Aceh</small></div>
    <div class="row g-3">
        <div class="col-xl-6"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-signpost-2-fill"></i> Wisatawan Nusantara per Tahun</h2>
            <div class="ds-card-sub">Tahun yang belum lengkap diberi tanda *</div></div></div>
            <div id="chartTrenNus"></div>
        </div></div>
        <div class="col-xl-6"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-airplane-fill"></i> Wisatawan Mancanegara per Tahun</h2>
            <div class="ds-card-sub">Turun tajam saat pandemi 2020-2021, lalu pulih</div></div></div>
            <div id="chartTrenMan"></div>
        </div></div>
    </div>

    @if ($wilayah->isNotEmpty())
    <div class="ds-section">Kunjungan per Kabupaten/Kota <small>tahun {{ $tahunWilayah }}</small></div>
    @if ($tahunWilayah != $tahun)
        <div class="pw-note mb-3"><i class="bi bi-info-circle-fill"></i><div>Rincian per kabupaten/kota untuk tahun {{ $tahun }} belum tersedia. Yang ditampilkan adalah tahun {{ $tahunWilayah }}.</div></div>
    @endif
    <div class="row g-3">
        <div class="col-xl-7"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-geo-alt-fill"></i> Total Kunjungan per Daerah</h2>
            <div class="ds-card-sub">Wisatawan nusantara + mancanegara, 23 kabupaten/kota</div></div></div>
            <div id="chartWilayah"></div>
        </div></div>
        <div class="col-xl-5"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-globe-asia-australia"></i> Tujuan Utama Wisman</h2>
            <div class="ds-card-sub">Porsi wisatawan mancanegara per daerah</div></div></div>
            <div id="chartWilayahMan"></div>
        </div></div>
    </div>
    @endif

    @if ($negara->isNotEmpty() || $event->isNotEmpty())
    <div class="ds-section">Pasar Wisman dan Event <small>bidang pemasaran</small></div>
    <div class="row g-3">
        @if ($negara->isNotEmpty())
        <div class="col-xl-{{ $event->isNotEmpty() ? 6 : 12 }}"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-flag-fill"></i> Wisman menurut Negara Asal</h2>
            <div class="ds-card-sub">{{ $labelNegara }}@if ($labelNegara && ! str_contains($labelNegara, (string) $tahun)) (data negara asal untuk {{ $tahun }} belum tersedia)@endif</div></div></div>
            <div id="chartNegara"></div>
        </div></div>
        @endif
        @if ($event->isNotEmpty())
        <div class="col-xl-{{ $negara->isNotEmpty() ? 6 : 12 }}"><div class="ds-card">
            <div class="ds-card-head"><div><h2 class="ds-card-title"><i class="bi bi-stars"></i> Pengunjung Event {{ $tahunEvent }}</h2>
            <div class="ds-card-sub">Event budaya dan wisata yang digelar Disbudpar Aceh</div></div></div>
            <div id="chartEvent"></div>
        </div></div>
        @endif
    </div>
    @endif
    @endif
</div>
@endsection

@push('scripts')
@include('Pariwisata._js')
@if ($r)
<script>
(function () {
    const tahun = @json($tahun);
    const g = @json($grafikBulanan);
    if (document.querySelector('#chartNus')) {
        DS.grafik('#chartNus', {
            chart: { type: 'area', height: 320 },
            series: [{ name: String(tahun), data: g.nus[tahun] }, { name: String(tahun - 1), data: g.nus[tahun - 1] }],
            xaxis: { categories: DS.NAMA_BULAN }, colors: ['#0f766e', '#94a3b8'],
            stroke: { width: [3, 2], curve: 'smooth', dashArray: [0, 5] }, fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: .02 } },
            yaxis: { labels: { formatter: v => DS.angka(v / 1e6, 2) + ' jt' } }, dataLabels: { enabled: false },
            tooltip: { y: { formatter: v => v === null ? '-' : DS.angka(v) } }, legend: { position: 'top', horizontalAlign: 'left' },
        });
        DS.grafik('#chartMan', {
            chart: { type: 'bar', height: 320 },
            series: [{ name: String(tahun), data: g.man[tahun] }, { name: String(tahun - 1), data: g.man[tahun - 1] }],
            xaxis: { categories: DS.NAMA_BULAN }, colors: ['#2563eb', '#cbd5e1'],
            plotOptions: { bar: { borderRadius: 3, columnWidth: '60%' } }, dataLabels: { enabled: false },
            yaxis: { labels: { formatter: v => DS.angka(v) } },
            tooltip: { y: { formatter: v => v === null ? '-' : DS.angka(v) } }, legend: { position: 'top', horizontalAlign: 'left' },
        });
    }

    const tren = @json($tren);
    const label = (t, akhir) => akhir < 12 ? t.tahun + '*' : String(t.tahun);
    const warnaTahun = (warna) => tren.map(t => Number(t.tahun) === tahun ? warna : '#cbd5e1');
    DS.grafik('#chartTrenNus', {
        chart: { type: 'bar', height: 300 },
        series: [{ name: 'Wisatawan nusantara', data: tren.map(t => Number(t.wisnus)) }],
        xaxis: { categories: tren.map(t => label(t, t.akhir_nus)) }, colors: warnaTahun('#0f766e'),
        plotOptions: { bar: { borderRadius: 4, columnWidth: '55%', distributed: true, dataLabels: { position: 'top' } } }, legend: { show: false },
        yaxis: { labels: { formatter: v => DS.angka(v / 1e6, 0) + ' jt' } },
        dataLabels: { enabled: true, formatter: v => DS.angka(v / 1e6, 1) + ' jt', offsetY: -18, style: { colors: ['#0f172a'], fontSize: '11px' } },
        tooltip: { y: { formatter: v => DS.angka(v) } },
    });
    DS.grafik('#chartTrenMan', {
        chart: { type: 'bar', height: 300 },
        series: [{ name: 'Wisatawan mancanegara', data: tren.map(t => Number(t.wisman)) }],
        xaxis: { categories: tren.map(t => label(t, t.akhir_man)) }, colors: warnaTahun('#2563eb'),
        plotOptions: { bar: { borderRadius: 4, columnWidth: '55%', distributed: true, dataLabels: { position: 'top' } } }, legend: { show: false },
        yaxis: { labels: { formatter: v => DS.angka(v) } },
        dataLabels: { enabled: true, formatter: v => DS.angka(v), offsetY: -18, style: { colors: ['#0f172a'], fontSize: '11px' } },
        tooltip: { y: { formatter: v => DS.angka(v) } },
    });

    const w = @json($wilayah);
    if (w.length) {
        DS.grafik('#chartWilayah', {
            chart: { type: 'bar', height: 620, stacked: true },
            series: [{ name: 'Wisatawan nusantara', data: w.map(x => Number(x.wisnus)) }, { name: 'Wisatawan mancanegara', data: w.map(x => Number(x.wisman)) }],
            xaxis: { categories: w.map(x => x.nama_wilayah), labels: { formatter: v => DS.angka(v / 1e6, 1) + ' jt' } },
            plotOptions: { bar: { horizontal: true, borderRadius: 3, barHeight: '70%' } }, colors: ['#0f766e', '#d4a017'],
            dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left' },
            tooltip: { y: { formatter: v => DS.angka(v) } },
        });
        const man = [...w].sort((a, b) => b.wisman - a.wisman);
        const top = man.slice(0, 5), lain = man.slice(5).reduce((s, x) => s + Number(x.wisman), 0);
        DS.donut('#chartWilayahMan', top.map(x => x.nama_wilayah).concat(lain > 0 ? ['Daerah lainnya'] : []),
            top.map(x => Number(x.wisman)).concat(lain > 0 ? [lain] : []),
            { rupiah: false, totalLabel: 'Wisman', satuan: ' kunjungan', colors: ['#2563eb', '#0f766e', '#d4a017', '#7c3aed', '#0891b2', '#cbd5e1'], height: 380 });
    }

    const ng = @json($negara);
    if (ng.length && document.querySelector('#chartNegara')) {
        DS.donut('#chartNegara', ng.map(x => x.negara), ng.map(x => Number(x.jumlah)),
            { rupiah: false, totalLabel: 'Wisman', satuan: ' kunjungan', height: 360,
              colors: ng.map((x, i) => x.negara === 'Lainnya' ? '#cbd5e1' : DS.PALET[i % DS.PALET.length]) });
    }
    const ev = @json($event);
    if (ev.length && document.querySelector('#chartEvent')) {
        const WARNA_EV = { Budaya: '#d4a017', Seni: '#db2777', Religi: '#0f766e', Kuliner: '#dc2626', Olahraga: '#2563eb', Wisata: '#7c3aed' };
        DS.grafik('#chartEvent', {
            chart: { type: 'bar', height: 360 },
            series: [{ name: 'Pengunjung', data: ev.map(x => Number(x.jumlah_pengunjung || 0)) }],
            xaxis: { categories: ev.map(x => x.nama_event), labels: { formatter: v => DS.angka(v) } },
            yaxis: { labels: { maxWidth: 220 } },
            plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '55%', distributed: true } },
            colors: ev.map(x => WARNA_EV[x.jenis_event] || '#64748b'), legend: { show: false },
            dataLabels: { enabled: true, formatter: v => DS.angka(v), style: { colors: ['#fff'] } },
            tooltip: { custom: ({ dataPointIndex: i }) => { const x = ev[i];
                return '<div class="p-2 small"><b>' + x.nama_event + '</b><br>Jenis: ' + x.jenis_event + '<br>Pengunjung: ' + DS.angka(x.jumlah_pengunjung)
                    + (x.lama_hari ? '<br>' + x.lama_hari + ' hari (rata-rata ' + DS.angka(x.rata_pengunjung_per_hari) + ' per hari)' : '') + '</div>'; } },
        });
    }
})();
</script>
@endif
@endpush
