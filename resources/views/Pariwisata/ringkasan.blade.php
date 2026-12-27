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
    $tumbuh = function ($g) use ($n) {
        if ($g === null) return 'belum ada pembanding';
        return ($g >= 0 ? '<span style="color:#16a34a">&#9650; ' : '<span style="color:#dc2626">&#9660; ') . $n(abs($g), 1) . '%</span> dari tahun lalu';
    };
@endphp
<div class="ds-wrap">
    @include('Pariwisata._hero', [
        'judul' => 'Ringkasan Kebudayaan dan Pariwisata Aceh' . ($tahun ? " {$tahun}" : ''),
        'deskripsi' => 'Gambaran singkat kunjungan wisatawan, capaian indikator kinerja, destinasi, kebudayaan, dan ekonomi kreatif Aceh.',
        'labelTahun' => 'Tahun kunjungan',
    ])

    @if (! $r)
        <div class="ds-card"><div class="fs-empty"><i class="bi bi-inbox"></i>Belum ada data kunjungan wisatawan. Jalankan <b>01_db_pariwisata.sql</b> lalu DAG <b>pariwisata</b> di Airflow.</div></div>
    @else
    <div class="row g-3">
        <div class="col-xl-4 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-people-fill', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => "Total Kunjungan Wisatawan {$tahun}", 'nilai' => $rj($r->wisnus + $r->wisman), 'ket' => 'Wisatawan nusantara dan mancanegara' . ($r->akhir_nus < 12 ? ' (wisnus baru sampai ' . $namaBulan[$r->akhir_nus] . ')' : '')])</div>
        <div class="col-xl-4 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-signpost-2-fill', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => 'Wisatawan Nusantara', 'nilai' => $rj($r->wisnus), 'ket' => $per($r->akhir_nus) . ' &middot; ' . $tumbuh($gNus)])</div>
        <div class="col-xl-4 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-airplane-fill', 'warna' => '#2563eb', 'warnaBg' => '#dbeafe',
            'label' => 'Wisatawan Mancanegara', 'nilai' => $n($r->wisman), 'ket' => $per($r->akhir_man) . ' &middot; ' . $tumbuh($gMan)])</div>
        <div class="col-xl-4 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-cash-coin', 'warna' => '#16a34a', 'warnaBg' => '#dcfce7',
            'label' => 'Kontribusi Pariwisata ke PDRB' . ($pdrb ? " {$pdrb->tahun}" : ''), 'nilai' => $pdrb ? $n($pdrb->realisasi, 2) . '%' : '-',
            'ket' => $pdrb && $pdrb->target !== null ? 'Target ' . $n($pdrb->target, 2) . '% &middot; capaian <b>' . $n($pdrb->capaian_persen, 1) . '%</b>' : 'Indikator kinerja Disbudpar'])</div>
        <div class="col-xl-4 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-hourglass-split', 'warna' => '#f59e0b', 'warnaBg' => '#fef3c7',
            'label' => 'Lama Kunjungan Wisatawan' . ($lama ? " {$lama->tahun}" : ''), 'nilai' => $lama ? $n($lama->realisasi, 2) . ' hari' : '-',
            'ket' => $lama && $lama->target !== null ? 'Target ' . $n($lama->target, 0) . ' hari' : 'Indikator kinerja Disbudpar',
            'persen' => $lama && $lama->capaian_persen !== null ? $lama->capaian_persen : null])</div>
        <div class="col-xl-4 col-md-6">@include('Pariwisata._kpi', ['ikon' => 'bi-person-workspace', 'warna' => '#0891b2', 'warnaBg' => '#cffafe',
            'label' => 'Tenaga Kerja Pariwisata' . ($tk ? " {$tk->tahun}" : ''), 'nilai' => $tk ? $n($tk->realisasi) . ' orang' : '-',
            'ket' => $tk && $tk->target !== null ? 'Target ' . $n($tk->target) . ' orang' : 'Indikator kinerja Disbudpar'])</div>
    </div>

    <div class="mt-3">@include('Pariwisata._insight')</div>

    <div class="ds-section">Perkembangan Kunjungan Wisatawan <small>per tahun, se-Provinsi Aceh</small></div>
    <div class="ds-card">
        <div class="ds-card-head"><div>
            <h2 class="ds-card-title"><i class="bi bi-bar-chart-line-fill"></i> Wisatawan Nusantara dan Mancanegara</h2>
            <div class="ds-card-sub">Batang = wisatawan nusantara (sumbu kiri), garis = wisatawan mancanegara (sumbu kanan). Tahun yang belum lengkap diberi tanda *.</div>
        </div></div>
        <div id="chartTren"></div>
    </div>

    @if ($grafikKinerja->isNotEmpty())
    <div class="ds-section">Capaian Indikator Kinerja {{ $tahunKinerja }} <small>target dan realisasi menurut Laporan Kinerja Disbudpar Aceh</small></div>
    <div class="ds-card">
        <div class="ds-card-head"><div>
            <h2 class="ds-card-title"><i class="bi bi-clipboard-check-fill"></i> Persentase Capaian terhadap Target</h2>
            <div class="ds-card-sub">Garis putus-putus = 100% (target tercapai). Hijau = tercapai, merah = belum tercapai.</div>
        </div></div>
        <div id="chartKinerja"></div>
    </div>
    @endif

    <div class="ds-section">Bidang Disbudpar <small>klik untuk melihat rinciannya</small></div>
    <div class="pw-bidang">
        <a href="{{ route('pariwisata.kunjungan', ['tahun' => $tahun]) }}" style="background:linear-gradient(120deg,#0a4b78,#0f766e)">
            <div class="pw-b-ico"><i class="bi bi-airplane-fill"></i></div>
            <div class="pw-b-lbl">Pemasaran</div>
            <div class="pw-b-val">{{ $rj($r->wisnus + $r->wisman) }}</div>
            <div class="pw-b-sub">kunjungan wisatawan tahun {{ $tahun }}</div>
            <div class="pw-b-go">Lihat kunjungan <i class="bi bi-arrow-right"></i></div>
        </a>
        <a href="{{ route('pariwisata.destinasi') }}" style="background:linear-gradient(120deg,#166534,#16a34a)">
            <div class="pw-b-ico"><i class="bi bi-geo-alt-fill"></i></div>
            <div class="pw-b-lbl">Destinasi &amp; Usaha Pariwisata</div>
            <div class="pw-b-val">{{ $n($bidang['destinasi']) }} destinasi</div>
            <div class="pw-b-sub">{{ $n($bidang['desa']) }} desa wisata, data hotel dan hunian kamar</div>
            <div class="pw-b-go">Lihat destinasi <i class="bi bi-arrow-right"></i></div>
        </a>
        <a href="{{ route('pariwisata.kebudayaan') }}" style="background:linear-gradient(120deg,#92400e,#d4a017)">
            <div class="pw-b-ico"><i class="bi bi-bank"></i></div>
            <div class="pw-b-lbl">Kebudayaan</div>
            <div class="pw-b-val">{{ $n($bidang['wbtb']) }} WBTb</div>
            <div class="pw-b-sub">{{ $n($cagar['total']) }} cagar budaya, sanggar seni, dan museum</div>
            <div class="pw-b-go">Lihat kebudayaan <i class="bi bi-arrow-right"></i></div>
        </a>
        <a href="{{ route('pariwisata.ekraf', ['tahun' => $ekraf['tahun']]) }}" style="background:linear-gradient(120deg,#5b21b6,#7c3aed)">
            <div class="pw-b-ico"><i class="bi bi-palette-fill"></i></div>
            <div class="pw-b-lbl">Ekonomi Kreatif</div>
            <div class="pw-b-val">{{ $n($ekraf['usaha']) }} usaha</div>
            <div class="pw-b-sub">terbesar: {{ $ekraf['subsektor']->keys()->take(3)->implode(', ') }}</div>
            <div class="pw-b-go">Lihat ekonomi kreatif <i class="bi bi-arrow-right"></i></div>
        </a>
    </div>
    @endif
</div>
@endsection

@push('scripts')
@include('Pariwisata._js')
@if ($r)
<script>
(function () {
    const tren = @json($tren);
    const label = tren.map(t => (t.akhir_nus < 12 || t.akhir_man < 12) ? t.tahun + '*' : String(t.tahun));
    DS.grafik('#chartTren', {
        chart: { type: 'line', height: 360 },
        series: [
            { name: 'Wisatawan nusantara', type: 'column', data: tren.map(t => Number(t.wisnus)) },
            { name: 'Wisatawan mancanegara', type: 'line', data: tren.map(t => Number(t.wisman)) },
        ],
        labels: label,
        stroke: { width: [0, 3], curve: 'smooth' }, markers: { size: [0, 5] },
        colors: ['#0f766e', '#d4a017'], plotOptions: { bar: { borderRadius: 4, columnWidth: '50%' } },
        yaxis: [
            { title: { text: 'Nusantara' }, labels: { formatter: v => DS.angka(v / 1e6, 1) + ' jt' } },
            { opposite: true, title: { text: 'Mancanegara' }, labels: { formatter: v => DS.angka(v) } },
        ],
        dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left' },
        tooltip: { shared: true, y: { formatter: v => DS.angka(v) } },
    });

    const kin = @json($grafikKinerja);
    if (kin.length && document.querySelector('#chartKinerja')) {
        DS.grafik('#chartKinerja', {
            chart: { type: 'bar', height: Math.max(260, 52 * kin.length) },
            series: [{ name: 'Capaian', data: kin.map(k => Number(k.capaian_persen)) }],
            xaxis: { categories: kin.map(k => k.nama_indikator), labels: { formatter: v => DS.angka(v) + '%' } },
            yaxis: { labels: { maxWidth: 300 } },
            plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%', distributed: true } },
            colors: kin.map(k => Number(k.capaian_persen) >= 100 ? '#16a34a' : '#dc2626'), legend: { show: false },
            dataLabels: { enabled: true, formatter: v => DS.angka(v, 1) + '%', style: { colors: ['#fff'] } },
            annotations: { xaxis: [{ x: 100, borderColor: '#0f172a', strokeDashArray: 5, label: { text: 'Target', style: { background: '#0f172a', color: '#fff' } } }] },
            tooltip: { custom: ({ dataPointIndex: i }) => { const k = kin[i];
                return '<div class="p-2 small"><b>' + k.nama_indikator + '</b><br>Target: ' + DS.angka(k.target, 2) + ' ' + k.satuan
                    + '<br>Realisasi: ' + DS.angka(k.realisasi, 2) + ' ' + k.satuan + '<br>Capaian: ' + DS.angka(k.capaian_persen, 1) + '%</div>'; } },
        });
    }
})();
</script>
@endif
@endpush
