@extends('layouts.app')

@push('styles')
    @include('Fiskal._style')
@endpush

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $rk = function ($v) {
        $v = (float) $v; $a = abs($v);
        return $a >= 1e12 ? 'Rp ' . number_format($v / 1e12, 2, ',', '.') . ' T' : ($a >= 1e9 ? 'Rp ' . number_format($v / 1e9, 2, ',', '.') . ' M' : 'Rp ' . number_format($v, 0, ',', '.'));
    };
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
@endphp
<div class="ds-wrap">
    @include('Fiskal._hero', [
        'judul' => 'Ringkasan APBA Aceh' . ($tahun ? " {$tahun}" : ''),
        'deskripsi' => 'Gambaran Anggaran Pendapatan dan Belanja Aceh: dari mana uang Aceh berasal, ke mana dibelanjakan, dan bagaimana selisihnya ditutup.',
    ])

    @if (! $r)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data struktur APBA. Jalankan <b>01_revisi_db_fiskal.sql</b> lalu DAG <b>fiskal</b> di Airflow.</div></div>
    @else
    @php
        $surplus = (float) $r->surplus_defisit;
    @endphp
    <div class="row g-3">
        <div class="col-xl-4 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-cash-stack', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => "Pendapatan Aceh {$tahun}", 'nilai' => $rk($r->pendapatan), 'ket' => 'PAD ' . $rk($r->pad) . ' &middot; Transfer ' . $rk($r->transfer)])</div>
        <div class="col-xl-4 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-wallet2', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => "Belanja Aceh {$tahun}", 'nilai' => $rk($r->belanja), 'ket' => 'Operasi <b>' . $n($r->porsi_belanja_operasi, 1) . '%</b> &middot; Modal <b>' . $n($r->porsi_belanja_modal, 1) . '%</b>'])</div>
        <div class="col-xl-4 col-md-6">@include('Fiskal._kpi', ['ikon' => $surplus >= 0 ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow', 'warna' => $surplus >= 0 ? '#16a34a' : '#dc2626', 'warnaBg' => $surplus >= 0 ? '#dcfce7' : '#fee2e2',
            'label' => $surplus >= 0 ? 'Surplus Anggaran' : 'Defisit Anggaran', 'nilai' => $rk(abs($surplus)), 'ket' => 'Selisih pendapatan dan belanja'])</div>
        <div class="col-xl-4 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-house-check-fill', 'warna' => '#b8860b', 'warnaBg' => '#fdf4d7',
            'label' => 'Kemandirian Fiskal', 'nilai' => $n($r->rasio_kemandirian, 1) . '%', 'ket' => 'Porsi PAD dalam total pendapatan', 'persen' => $r->rasio_kemandirian])</div>
        <div class="col-xl-4 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-shield-check', 'warna' => '#7c3aed', 'warnaBg' => '#ede9fe',
            'label' => 'Dana Otonomi Khusus', 'nilai' => (float) $r->otsus > 0 ? $rk($r->otsus) : '-', 'ket' => (float) $r->otsus > 0 ? '<b>' . $n($r->porsi_otsus_pendapatan, 1) . '%</b> dari pendapatan Aceh' : 'Belum ada data alokasi', 'persen' => $r->porsi_otsus_pendapatan])</div>
        <div class="col-xl-4 col-md-6">@include('Fiskal._kpi', ['ikon' => 'bi-piggy-bank-fill', 'warna' => '#0891b2', 'warnaBg' => '#cffafe',
            'label' => 'SiLPA Tahun Sebelumnya', 'nilai' => $rk($r->silpa), 'ket' => 'Sisa anggaran yang dibawa ke tahun ' . $tahun])</div>
    </div>

    <div class="mt-3">@include('Fiskal._insight')</div>

    {{-- Arus APBA --}}
    <div class="ds-section">Alur Anggaran {{ $tahun }} <small>pendapatan, belanja, dan pembiayaan</small></div>
    <div class="ds-card">
        <div class="fs-flow">
            <div class="fs-flow-item" style="--fb:#e0ecf6; --fc:#0a4b78"><div class="fs-flow-lbl">Pendapatan</div><div class="fs-flow-val">{{ $rk($r->pendapatan) }}</div><div class="fs-flow-sub">uang yang diterima Aceh</div></div>
            <div class="fs-flow-item" style="--fb:#ddf3ef; --fc:#0f766e"><span class="fs-flow-op">&minus;</span><div class="fs-flow-lbl">Belanja</div><div class="fs-flow-val">{{ $rk($r->belanja) }}</div><div class="fs-flow-sub">uang yang dibelanjakan</div></div>
            <div class="fs-flow-item" style="--fb:{{ $surplus >= 0 ? '#dcfce7' : '#fee2e2' }}; --fc:{{ $surplus >= 0 ? '#15803d' : '#b91c1c' }}"><span class="fs-flow-op">=</span><div class="fs-flow-lbl">{{ $surplus >= 0 ? 'Surplus' : 'Defisit' }}</div><div class="fs-flow-val">{{ $rk(abs($surplus)) }}</div><div class="fs-flow-sub">selisih</div></div>
            <div class="fs-flow-item" style="--fb:#cffafe; --fc:#0e7490"><span class="fs-flow-op">+</span><div class="fs-flow-lbl">Penerimaan Pembiayaan</div><div class="fs-flow-val">{{ $rk($r->penerimaan_pembiayaan) }}</div><div class="fs-flow-sub">termasuk SiLPA {{ $rk($r->silpa) }}</div></div>
            <div class="fs-flow-item" style="--fb:#fdf4d7; --fc:#92400e"><span class="fs-flow-op">&minus;</span><div class="fs-flow-lbl">Pengeluaran Pembiayaan</div><div class="fs-flow-val">{{ $rk($r->pengeluaran_pembiayaan) }}</div><div class="fs-flow-sub">mis. dana abadi, penyertaan modal</div></div>
        </div>
    </div>

    {{-- Komposisi --}}
    <div class="ds-section">Komposisi Pendapatan dan Belanja</div>
    <div class="row g-3">
        <div class="col-xl-6">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-pie-chart-fill"></i> Sumber Pendapatan</h2>
                    <div class="ds-card-sub">PAD (pajak, retribusi, kekayaan, lain-lain) dibanding transfer pusat</div>
                </div><span class="ds-chip">{{ $rk($r->pendapatan) }}</span></div>
                <div id="chartPendapatan"></div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="ds-card">
                <div class="ds-card-head"><div>
                    <h2 class="ds-card-title"><i class="bi bi-pie-chart"></i> Jenis Belanja</h2>
                    <div class="ds-card-sub">Belanja operasi, modal, tidak terduga, dan transfer ke kabupaten/kota</div>
                </div><span class="ds-chip">{{ $rk($r->belanja) }}</span></div>
                <div id="chartBelanja"></div>
            </div>
        </div>
    </div>

    @if ($tren->count() > 1)
    <div class="ds-section">Perkembangan APBA <small>antar tahun</small></div>
    <div class="ds-card"><div id="chartTren"></div></div>
    @endif
    @endif
</div>
@endsection

@push('scripts')
@include('Fiskal._js')
@if ($r)
<script>
(function () {
    const r = @json($r);
    DS.donut('#chartPendapatan',
        ['Pajak Daerah', 'Retribusi Daerah', 'Hasil Kekayaan Dipisahkan', 'Lain-lain PAD', 'Pendapatan Transfer', 'Lain-lain Pendapatan'],
        [r.pajak_daerah, r.retribusi, r.kekayaan_dipisahkan, r.lain_pad, r.transfer, r.lain_pendapatan],
        { totalLabel: 'Pendapatan', colors: ['#0a4b78', '#2563eb', '#0891b2', '#60a5fa', '#d4a017', '#94a3b8'], height: 380 });
    DS.donut('#chartBelanja',
        ['Belanja Operasi', 'Belanja Modal', 'Belanja Tidak Terduga', 'Belanja Transfer'],
        [r.belanja_operasi, r.belanja_modal, r.belanja_tidak_terduga, r.belanja_transfer],
        { totalLabel: 'Belanja', colors: ['#0f766e', '#d4a017', '#dc2626', '#7c3aed'], height: 380 });

    const tren = @json($tren);
    if (tren.length > 1) {
        DS.grafik('#chartTren', {
            chart: { type: 'bar', height: 340 },
            series: [{ name: 'Pendapatan', data: tren.map(t => Number(t.pendapatan)) }, { name: 'Belanja', data: tren.map(t => Number(t.belanja)) }],
            xaxis: { categories: tren.map(t => t.tahun) }, yaxis: { labels: { formatter: v => DS.rupiahRingkas(v) } },
            colors: ['#0a4b78', '#0f766e'], dataLabels: { enabled: false }, plotOptions: { bar: { borderRadius: 4, columnWidth: '45%' } },
            tooltip: { y: { formatter: v => DS.rupiah(v) } }, legend: { position: 'top', horizontalAlign: 'left' },
        });
    }
})();
</script>
@endif
@endpush
