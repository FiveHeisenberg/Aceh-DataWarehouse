@extends('layouts.app')

@push('styles')
    @include('Dinsos._style')
@endpush

@section('content')
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $totalTrx = array_sum($status);
    $pagu = (float) $anggaran->sum('pagu');
    $tersalur = (float) $anggaran->sum('nominal_tersalur');
    $serapan = $pagu > 0 ? 100 * $tersalur / $pagu : 0;
    $pct = fn ($v) => $totalTrx > 0 ? 100 * $v / $totalTrx : 0;
@endphp
<div class="ds-wrap">
    @include('Dinsos._hero', [
        'judul' => 'Program Bantuan Sosial',
        'deskripsi' => 'Anggaran, realisasi penyaluran, tahap sesuai jadwal resmi, serta alasan penyaluran gagal dan pending. Besaran bantuan mengikuti kebijakan pemerintah.',
    ])

    <div class="row g-3">
        <div class="col-xl-4 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-wallet2', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => "Pagu {$tahun}", 'nilai' => $rp($pagu), 'ket' => $anggaran->count() . ' program'])</div>
        <div class="col-xl-4 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-cash-coin', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => "Dana Tersalur {$tahun}", 'nilai' => $rp($tersalur), 'ket' => 'Serapan <b>' . $n($serapan, 2) . '%</b>', 'persen' => $serapan])</div>
        <div class="col-xl-4 col-md-12">@include('Dinsos._kpi', ['ikon' => 'bi-receipt', 'warna' => '#475569', 'warnaBg' => '#f1f5f9',
            'label' => "Total Transaksi {$tahun}", 'nilai' => $n($totalTrx), 'ket' => 'seluruh status penyaluran'])</div>
        @foreach ([
            'Disalurkan' => ['bi-check-circle-fill', '#16a34a', '#dcfce7', 'Dana sudah diterima KPM'],
            'Valid' => ['bi-shield-check', '#2563eb', '#dbeafe', 'Lolos validasi, menunggu salur'],
            'Pending' => ['bi-hourglass-split', '#d97706', '#fef3c7', 'Tertunda, lihat alasan'],
            'Gagal' => ['bi-x-octagon-fill', '#dc2626', '#fee2e2', 'Gagal salur, lihat alasan'],
        ] as $s => [$ikon, $w, $bg, $desc])
            <div class="col-xl-3 col-md-6">@include('Dinsos._kpi', ['ikon' => $ikon, 'warna' => $w, 'warnaBg' => $bg,
                'label' => $s, 'nilai' => $n($status[$s]), 'ket' => '<b>' . $n($pct($status[$s]), 1) . '%</b> &middot; ' . $desc, 'persen' => $pct($status[$s])])</div>
        @endforeach
    </div>

    <div class="mt-3">@include('Dinsos._insight')</div>

    <div class="ds-section">Anggaran dan Realisasi {{ $tahun }}</div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-bar-chart-line-fill"></i> Pagu vs Dana Tersalur per Program</h2>
                        <div class="ds-card-sub">Pagu dari dokumen anggaran dibanding dana berstatus Disalurkan</div>
                    </div>
                </div>
                <div id="chartAnggaran"></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-pie-chart-fill"></i> Status Penyaluran</h2>
                        <div class="ds-card-sub">Seluruh transaksi tahun {{ $tahun }}</div>
                    </div>
                </div>
                <div id="chartStatus"></div>
            </div>
        </div>
    </div>

    <div class="ds-section">Sebaran dan Tahap Penyaluran</div>
    <div class="row g-3">
        <div class="col-xl-7">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-map-fill"></i> Peta Transaksi Penyaluran {{ $tahun }}</h2>
                        <div class="ds-card-sub">Jumlah transaksi per kab/kota; arahkan kursor untuk rincian status</div>
                    </div>
                </div>
                <div id="petaSalur" class="dw-map" data-geojson="{{ asset('js/Penduduk/aceh-kabupaten.geojson') }}"></div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-calendar3"></i> Penyaluran per Tahap </h2>
                        <div class="ds-card-sub">PKH dan BPNT/Sembako: 4 tahap per tahun. Tahap 1 Jan–Mar, 2 Apr–Jun, 3 Jul–Sep, 4 Okt–Des</div>
                    </div>
                </div>
                <div id="chartTahap"></div>
            </div>
        </div>
    </div>

    <div class="ds-section">Kendala Penyaluran {{ $tahun }}</div>
    <div class="row g-3">
        @foreach (['Gagal' => ['chartGagal', 'Alasan Gagal Penyaluran', 'bi-x-octagon-fill', '#dc2626', 'red'], 'Pending' => ['chartPending', 'Alasan Penyaluran Pending', 'bi-hourglass-split', '#f59e0b', 'amber']] as $jenis => [$id, $judul, $ikon, $w, $chip])
            <div class="col-lg-6">
                <div class="ds-card">
                    <div class="ds-card-head">
                        <div>
                            <h2 class="ds-card-title"><i class="bi {{ $ikon }}" style="color:{{ $w }}"></i> {{ $judul }}</h2>
                            <div class="ds-card-sub">Jumlah transaksi per penyebab</div>
                        </div>
                        <span class="ds-chip {{ $chip }}">{{ $n($alasan->where('jenis_alasan', $jenis)->sum('jumlah_transaksi')) }} transaksi</span>
                    </div>
                    <div id="{{ $id }}"></div>
                </div>
            </div>
        @endforeach
    </div>

    @php
        $ketentuanResmi = $ketentuan->filter(fn ($k) => $k->status_verifikasi !== 'Simulasi')
            ->unique(fn ($k) => $k->nama_program . '|' . $k->nominal . '|' . $k->kuantitas . '|' . $k->satuan . '|' . $k->periode_bulan)
            ->groupBy('nama_program');
    @endphp
    @if ($ketentuanResmi->isNotEmpty())
    <div class="ds-section">Besaran Bantuan per Penerima {{ $tahun }}</div>
    <div class="row g-3">
        @foreach ($ketentuanResmi as $program => $daftar)
            <div class="col-xl-4 col-md-6">
                <div class="ds-card">
                    <h2 class="ds-card-title mb-2"><i class="bi bi-gift-fill"></i> {{ $program }}</h2>
                    <ul class="list-unstyled mb-0">
                        @foreach ($daftar as $k)
                            <li class="d-flex justify-content-between gap-3 py-2 border-bottom" style="font-size:.85rem">
                                <span>{{ $k->komponen }}</span>
                                <span class="text-end text-nowrap">
                                    <b style="color:#0a4b78">{{ $k->nominal !== null ? $rp($k->nominal) : rtrim(rtrim(number_format((float) $k->kuantitas, 2, ',', '.'), '0'), ',') . ' ' . $k->satuan }}</b>
                                    <div class="ds-note">per {{ $k->satuan_penerima }}{{ $k->periode_bulan ? ' / ' . $k->periode_bulan . ' bulan' : '' }}</div>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endforeach
    </div>
    @endif
</div>
@endsection

@push('scripts')
@php
    $jsAnggaran = $anggaran->map(fn ($a) => ['nama_program' => $a->nama_program, 'pagu' => (float) $a->pagu, 'nominal_tersalur' => (float) $a->nominal_tersalur])->values();
    $jsAlasan = $alasan->filter(fn ($a) => $a->jenis_data_alasan === 'Resmi' || $a->jumlah_transaksi > 0)->map(fn ($a) => ['jenis_alasan' => $a->jenis_alasan, 'nama_alasan' => $a->nama_alasan, 'jumlah_transaksi' => (int) $a->jumlah_transaksi, 'nominal_tertahan' => (float) $a->nominal_tertahan])->values();
    $jsTahap = $tahap->map(fn ($t) => ['nama_program' => $t->nama_program, 'nomor_tahap' => (int) $t->nomor_tahap, 'jumlah_transaksi' => (int) $t->jumlah_transaksi, 'resmi' => $t->jenis_data_tahap === 'Resmi'])->values();
@endphp
@include('Dinsos._js')
<script>
(function () {
    DS.peta('petaSalur', @json($petaSalur), {
        label: 'Transaksi',
        skala: ['#dbeafe', '#93c5fd', '#3b82f6', '#1d4ed8', '#0a3d62'],
        tooltip: d => `<tr><th>Disalurkan</th><td>${d.disalurkan}</td></tr><tr><th>Pending</th><td>${d.pending}</td></tr>` +
                      `<tr><th>Gagal</th><td>${d.gagal}</td></tr><tr><th>Dana tersalur</th><td>${DS.rupiah(d.nominal)}</td></tr>`,
    });

    const status = @json($status);
    const nilaiStatus = Object.values(status);
    DS.grafik('#chartStatus', {
        chart: { type: 'donut', height: 380 },
        series: nilaiStatus, labels: Object.keys(status), colors: Object.keys(status).map(s => DS.STATUS[s]),
        legend: { position: 'bottom' }, stroke: { width: 3 },
        dataLabels: { formatter: (v) => DS.angka(v, 0) + '%', dropShadow: { enabled: false } },
        plotOptions: { pie: { donut: { size: '64%', labels: { show: true, value: { fontSize: '22px', fontWeight: 800 },
            total: { show: true, label: 'Transaksi', formatter: () => DS.angka(nilaiStatus.reduce((a, b) => a + b, 0)) } } } } },
    });

    const anggaran = @json($jsAnggaran);
    DS.grafik('#chartAnggaran', {
        chart: { type: 'bar', height: Math.max(320, anggaran.length * 50) },
        series: [{ name: 'Pagu', data: anggaran.map(a => Number(a.pagu || 0)) },
                 { name: 'Tersalur', data: anggaran.map(a => Number(a.nominal_tersalur || 0)) }],
        xaxis: { categories: anggaran.map(a => a.nama_program),
                 tickAmount: 4, labels: { formatter: v => DS.rupiahRingkas(v) } },
        yaxis: { labels: { maxWidth: 260 } },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '72%' } },
        colors: ['#0a4b78', '#d4a017'], dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left' },
        tooltip: { shared: true, intersect: false, y: { formatter: v => DS.rupiah(v) } },
    });

    // hanya program bertahap triwulanan (4 tahap resmi) yang punya transaksi
    const tahapSemua = @json($jsTahap);
    const program = [...new Set(tahapSemua.map(t => t.nama_program))].filter(p => {
        const baris = tahapSemua.filter(t => t.nama_program === p);
        return baris.length === 4 && baris.every(t => t.resmi) && baris.some(t => Number(t.jumlah_transaksi) > 0);
    });
    const tahap = tahapSemua.filter(t => program.includes(t.nama_program));
    const nomor = [...new Set(tahap.map(t => Number(t.nomor_tahap)))].sort((a, b) => a - b);
    const seriTahap = program.map(p => ({ name: p, data: nomor.map(n => Number(tahap.find(t => t.nama_program === p && Number(t.nomor_tahap) === n)?.jumlah_transaksi || 0)) }));
    const maksTahap = Math.max(1, ...seriTahap.flatMap(s => s.data));
    DS.grafik('#chartTahap', {
        chart: { type: 'bar', height: 400 },
        series: seriTahap,
        xaxis: { categories: nomor.map(n => 'Tahap ' + n) },
        yaxis: { title: { text: 'Jumlah transaksi' }, min: 0, max: maksTahap <= 5 ? maksTahap : undefined, tickAmount: Math.min(maksTahap, 5), labels: { formatter: v => Math.round(v) } },
        plotOptions: { bar: { borderRadius: 5, columnWidth: '58%', dataLabels: { position: 'top' } } },
        colors: ['#0a4b78', '#0f766e', '#d4a017'], dataLabels: { enabled: true, offsetY: -20, style: { colors: ['#0f172a'] } },
        legend: { position: 'bottom' },
    });

    const alasan = @json($jsAlasan);
    [['Gagal', '#chartGagal', '#dc2626'], ['Pending', '#chartPending', '#f59e0b']].forEach(([jenis, el, warna]) => {
        const data = alasan.filter(a => a.jenis_alasan === jenis);
        const maks = Math.max(1, ...data.map(a => Number(a.jumlah_transaksi) || 0));
        DS.grafik(el, {
            chart: { type: 'bar', height: Math.max(240, data.length * 46) },
            series: [{ name: 'Transaksi', data: data.map(a => Number(a.jumlah_transaksi || 0)) }],
            xaxis: { categories: data.map(a => a.nama_alasan),
                     tickAmount: Math.min(maks, 5), max: maks <= 5 ? maks : undefined, labels: { formatter: v => Math.round(v) } },
            yaxis: { labels: { maxWidth: 280 } },
            plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '62%', dataLabels: { position: 'top' } } },
            colors: [warna], dataLabels: { enabled: true, offsetX: 22, style: { colors: ['#0f172a'] } },
            tooltip: { y: { formatter: (v, o) => DS.angka(v) + ' transaksi · tertahan ' + DS.rupiah(data[o.dataPointIndex]?.nominal_tertahan) } },
        });
    });
})();
</script>
@endpush
