@extends('layouts.app')

@push('styles')
    @include('Dinsos._style')
@endpush

@section('content')
@php
    // Nilai bawaan supaya halaman tetap terbuka walau controller belum versi terbaru
    $controllerLama = ! isset($status, $keparahan, $perKategori);
    $status = $status ?? ['Disalurkan' => 0, 'Valid' => 0, 'Pending' => 0, 'Gagal' => 0];
    $alasan = $alasan ?? collect();
    $perKategori = $perKategori ?? collect();
    $keparahan = $keparahan ?? collect();
    $psks = $psks ?? collect();
    $insight = $insight ?? [];
    $kpi = array_merge(['pagu' => 0, 'tersalur' => 0, 'transaksi' => array_sum($status), 'disalurkan' => $status['Disalurkan'] ?? 0,
        'total_ppks' => 0, 'fakir_miskin' => 0, 'rumah_tangga' => 0, 'rumah_berat' => 0, 'psks' => 0], $kpi ?? []);
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $n = fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
    $serapan = $kpi['pagu'] > 0 ? 100 * $kpi['tersalur'] / $kpi['pagu'] : 0;
    $persenSalur = $kpi['transaksi'] > 0 ? 100 * $kpi['disalurkan'] / $kpi['transaksi'] : 0;
    $persenBerat = $kpi['rumah_tangga'] > 0 ? 100 * $kpi['rumah_berat'] / $kpi['rumah_tangga'] : 0;
@endphp
<div class="ds-wrap">
    @include('Dinsos._hero', [
        'judul' => 'Dashboard Kesejahteraan Sosial Aceh',
        'deskripsi' => 'Ringkasan anggaran dan penyaluran bantuan sosial, sebaran Pemerlu Pelayanan Kesejahteraan Sosial (PPKS), fakir miskin, serta kondisi rumah tangga per kabupaten/kota.',
    ])

    @if ($controllerLama)
        <div class="alert alert-warning small">File <b>app/Http/Controllers/Dinsos/DinsosController.php</b> masih versi lama, jadi sebagian grafik kosong. Timpa file itu dengan versi di zip terbaru, lalu muat ulang halaman.</div>
    @endif

    {{-- KPI --}}
    <div class="row g-3">
        <div class="col-xl-4 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-wallet2', 'warna' => '#0a4b78', 'warnaBg' => '#e0ecf6',
            'label' => "Pagu Anggaran Bansos {$tahun}", 'nilai' => $rp($kpi['pagu']), 'ket' => $anggaran->count() . ' program bantuan sosial'])</div>
        <div class="col-xl-4 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-cash-coin', 'warna' => '#0f766e', 'warnaBg' => '#ddf3ef',
            'label' => "Dana Tersalur {$tahun}", 'nilai' => $rp($kpi['tersalur']), 'ket' => 'Serapan <b>' . $n($serapan, 2) . '%</b> dari pagu', 'persen' => $serapan])</div>
        <div class="col-xl-4 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-send-check-fill', 'warna' => '#16a34a', 'warnaBg' => '#dcfce7',
            'label' => "Transaksi Disalurkan {$tahun}", 'nilai' => $n($kpi['disalurkan']) . ' / ' . $n($kpi['transaksi']), 'ket' => '<b>' . $n($persenSalur, 1) . '%</b> transaksi berhasil disalurkan', 'persen' => $persenSalur])</div>
        <div class="col-xl-4 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-person-fill-exclamation', 'warna' => '#7c3aed', 'warnaBg' => '#ede9fe',
            'label' => 'Fakir Miskin Terdata', 'nilai' => $n($kpi['fakir_miskin']) . ' orang', 'ket' => 'di ' . $fakirMiskin->where('jumlah_fakir_miskin', '>', 0)->count() . ' kabupaten/kota'])</div>
        <div class="col-xl-4 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-people-fill', 'warna' => '#b8860b', 'warnaBg' => '#fdf4d7',
            'label' => 'Total PPKS', 'nilai' => $n($kpi['total_ppks']) . ' orang', 'ket' => $perKategori->count() . ' kategori (Permensos 8/2012)'])</div>
        <div class="col-xl-4 col-md-6">@include('Dinsos._kpi', ['ikon' => 'bi-house-exclamation-fill', 'warna' => '#dc2626', 'warnaBg' => '#fee2e2',
            'label' => 'Rumah Kondisi Berat', 'nilai' => $n($kpi['rumah_berat']) . ' RT', 'ket' => '<b>' . $n($persenBerat, 1) . '%</b> dari ' . $n($kpi['rumah_tangga']) . ' rumah tangga dinilai', 'persen' => $persenBerat])</div>
    </div>

    <div class="mt-3">@include('Dinsos._insight')</div>

    {{-- Fakir miskin --}}
    <div class="ds-section">Sebaran Fakir Miskin <small>per kabupaten/kota</small></div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-map-fill"></i> Peta Jumlah Fakir Miskin</h2>
                        <div class="ds-card-sub">Semakin gelap warnanya, semakin banyak fakir miskin. Arahkan kursor ke wilayah untuk detail.</div>
                    </div>
                    <span class="ds-chip">{{ $n($kpi['fakir_miskin']) }} orang</span>
                </div>
                <div id="petaFakir" class="dw-map" data-geojson="{{ asset('js/Penduduk/aceh-kabupaten.geojson') }}"></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-trophy-fill"></i> 10 Wilayah Terbanyak</h2>
                        <div class="ds-card-sub">Jumlah fakir miskin terdata</div>
                    </div>
                </div>
                <div id="chartFakir"></div>
            </div>
        </div>
    </div>

    {{-- Bansos --}}
    <div class="ds-section">Anggaran dan Penyaluran Bansos {{ $tahun }}</div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-bar-chart-line-fill"></i> Pagu vs Dana Tersalur per Program</h2>
                        <div class="ds-card-sub">Pagu dari dokumen anggaran dibanding dana berstatus Disalurkan</div>
                    </div>
                    <span class="ds-chip">{{ $anggaran->count() }} program</span>
                </div>
                <div id="chartAnggaran"></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-pie-chart-fill"></i> Status Penyaluran</h2>
                        <div class="ds-card-sub">Seluruh transaksi bansos tahun {{ $tahun }}</div>
                    </div>
                </div>
                <div id="chartStatus"></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-x-octagon-fill" style="color:#dc2626"></i> Alasan Gagal Penyaluran</h2>
                        <div class="ds-card-sub">Jumlah transaksi per penyebab</div>
                    </div>
                    <span class="ds-chip red">{{ $n($status['Gagal']) }} gagal</span>
                </div>
                <div id="chartGagal"></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-hourglass-split" style="color:#f59e0b"></i> Alasan Penyaluran Pending</h2>
                        <div class="ds-card-sub">Transaksi tertunda dan penyebabnya</div>
                    </div>
                    <span class="ds-chip amber">{{ $n($status['Pending']) }} pending</span>
                </div>
                <div id="chartPending"></div>
            </div>
        </div>
    </div>

    {{-- PPKS & rumah --}}
    <div class="ds-section">PPKS dan Kondisi Rumah Tangga</div>
    <div class="row g-3">
        <div class="col-xl-5">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-diagram-3-fill"></i> Komposisi Kategori PPKS</h2>
                        <div class="ds-card-sub">Klasifikasi Permensos No. 8 Tahun 2012</div>
                    </div>
                    <a href="{{ route('dinsos.ppks') }}" class="small text-decoration-none text-nowrap">Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div id="chartPpks"></div>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="ds-card">
                <div class="ds-card-head">
                    <div>
                        <h2 class="ds-card-title"><i class="bi bi-house-exclamation-fill" style="color:#dc2626"></i> 10 Wilayah Kondisi Rumah Terparah</h2>
                        <div class="ds-card-sub">Komposisi tingkat keparahan rumah, diurutkan dari persentase berat tertinggi</div>
                    </div>
                    <a href="{{ route('dinsos.rumah-tangga') }}" class="small text-decoration-none text-nowrap">Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div id="chartRumah"></div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
@php
    $jsAnggaran = $anggaran->map(fn ($a) => ['nama_program' => $a->nama_program, 'pagu' => (float) $a->pagu, 'nominal_tersalur' => (float) $a->nominal_tersalur])->values();
    $jsAlasan = $alasan->filter(fn ($a) => $a->jenis_data_alasan === 'Resmi' || $a->jumlah_transaksi > 0)->map(fn ($a) => ['jenis_alasan' => $a->jenis_alasan, 'nama_alasan' => $a->nama_alasan, 'jumlah_transaksi' => (int) $a->jumlah_transaksi, 'nominal_tertahan' => (float) $a->nominal_tertahan])->values();
@endphp
@include('Dinsos._js')
<script>
(function () {
    const fakir = @json($fakirMiskin->map(fn ($r) => ['kode' => $r->kabkota_kode_resmi, 'nama' => $r->kabkota_nama, 'jumlah' => (int) $r->jumlah_fakir_miskin])->values());
    const totalFakir = fakir.reduce((s, d) => s + d.jumlah, 0);
    DS.peta('petaFakir', fakir, { label: 'Fakir miskin', satuan: ' orang',
        tooltip: d => `<tr><th>Porsi Aceh</th><td>${DS.angka(totalFakir ? 100 * d.jumlah / totalFakir : 0, 1)}%</td></tr>` });

    const top10 = fakir.filter(d => d.jumlah > 0).slice(0, 10);
    DS.grafik('#chartFakir', {
        chart: { type: 'bar', height: 440 },
        series: [{ name: 'Fakir miskin', data: top10.map(d => d.jumlah) }],
        xaxis: { categories: top10.map(d => DS.pendek(d.nama)) },
        plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '68%', dataLabels: { position: 'top' } } },
        fill: { type: 'gradient', gradient: { shade: 'light', type: 'horizontal', gradientToColors: ['#0f766e'], stops: [0, 100] } },
        colors: ['#0a4b78'], dataLabels: { enabled: true, offsetX: 26, style: { colors: ['#0f172a'], fontSize: '12px' } },
        tooltip: { y: { formatter: v => DS.angka(v) + ' orang' } },
    });

    const anggaran = @json($jsAnggaran);
    DS.grafik('#chartAnggaran', {
        chart: { type: 'bar', height: Math.max(320, anggaran.length * 52) },
        series: [{ name: 'Pagu', data: anggaran.map(a => Number(a.pagu || 0)) },
                 { name: 'Tersalur', data: anggaran.map(a => Number(a.nominal_tersalur || 0)) }],
        xaxis: { categories: anggaran.map(a => a.nama_program),
                 tickAmount: 4, labels: { formatter: v => DS.rupiahRingkas(v) } },
        yaxis: { labels: { maxWidth: 260, style: { fontSize: '12px' } } },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '72%' } },
        colors: ['#0a4b78', '#d4a017'], dataLabels: { enabled: false }, legend: { position: 'top', horizontalAlign: 'left' },
        tooltip: { shared: true, intersect: false, y: { formatter: v => DS.rupiah(v) } },
    });

    const status = @json($status);
    const nilaiStatus = Object.values(status);
    DS.grafik('#chartStatus', {
        chart: { type: 'donut', height: 360 },
        series: nilaiStatus, labels: Object.keys(status), colors: Object.keys(status).map(s => DS.STATUS[s]),
        legend: { position: 'bottom' }, stroke: { width: 3 },
        dataLabels: { formatter: (v) => DS.angka(v, 0) + '%', dropShadow: { enabled: false } },
        plotOptions: { pie: { donut: { size: '64%', labels: { show: true, value: { fontSize: '22px', fontWeight: 800 },
            total: { show: true, label: 'Transaksi', formatter: () => DS.angka(nilaiStatus.reduce((a, b) => a + b, 0)) } } } } },
    });

    const alasan = @json($jsAlasan);
    [['Gagal', '#chartGagal', '#dc2626'], ['Pending', '#chartPending', '#f59e0b']].forEach(([jenis, el, warna]) => {
        const data = alasan.filter(a => a.jenis_alasan === jenis);
        const maks = Math.max(1, ...data.map(a => Number(a.jumlah_transaksi) || 0));
        DS.grafik(el, {
            chart: { type: 'bar', height: Math.max(230, data.length * 44) },
            series: [{ name: 'Transaksi', data: data.map(a => Number(a.jumlah_transaksi || 0)) }],
            xaxis: { categories: data.map(a => a.nama_alasan),
                     tickAmount: Math.min(maks, 5), max: maks <= 5 ? maks : undefined, labels: { formatter: v => Math.round(v) } },
            yaxis: { labels: { maxWidth: 280 } },
            plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '62%', dataLabels: { position: 'top' } } },
            colors: [warna], dataLabels: { enabled: true, offsetX: 22, style: { colors: ['#0f172a'] } },
        });
    });

    const ppks = @json($perKategori);
    const nilaiPpks = Object.values(ppks);
    DS.grafik('#chartPpks', {
        chart: { type: 'donut', height: 380 },
        series: nilaiPpks, labels: Object.keys(ppks), colors: DS.PALET,
        legend: { position: 'bottom' }, stroke: { width: 2 },
        dataLabels: { formatter: (v) => DS.angka(v, 0) + '%', dropShadow: { enabled: false } },
        plotOptions: { pie: { donut: { size: '60%', labels: { show: true, value: { fontSize: '22px', fontWeight: 800 },
            total: { show: true, label: 'Total PPKS', formatter: () => DS.angka(nilaiPpks.reduce((a, b) => a + b, 0)) } } } } },
        tooltip: { y: { formatter: v => DS.angka(v) + ' orang' } },
    });

    const rumah = @json($keparahan->take(10)->values());
    DS.grafik('#chartRumah', {
        chart: { type: 'bar', height: 400, stacked: true, stackType: '100%' },
        series: [
            { name: 'Layak', data: rumah.map(r => Number(r.jumlah_layak || 0)) },
            { name: 'Ringan', data: rumah.map(r => Number(r.jumlah_ringan || 0)) },
            { name: 'Sedang', data: rumah.map(r => Number(r.jumlah_sedang || 0)) },
            { name: 'Berat', data: rumah.map(r => Number(r.jumlah_berat || 0) + Number(r.jumlah_sangat_berat || 0)) },
        ],
        xaxis: { categories: rumah.map(r => DS.pendek(r.kabkota_nama)), labels: { formatter: v => v + '%' } },
        plotOptions: { bar: { horizontal: true, barHeight: '70%' } },
        colors: ['#16a34a', '#2563eb', '#f59e0b', '#dc2626'],
        dataLabels: { enabled: true, formatter: (v) => v >= 8 ? DS.angka(v, 0) + '%' : '', style: { fontSize: '11px' } },
        legend: { position: 'top', horizontalAlign: 'left' },
        tooltip: { y: { formatter: v => DS.angka(v) + ' RT' } },
    });
})();
</script>
@endpush
