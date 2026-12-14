@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/infrastruktur.css') }}">
<link rel="stylesheet" href="{{ asset('css/pengairan.css') }}">
@endpush

@section('content')
<main id="infra" class="water">
    <small><a href="{{ url('/index') }}">Home</a>　/　<a href="{{ route('infrastruktur.overview') }}">Infrastruktur</a>　/　Pengairan</small>
    <div class="tags"><span>● Infrastruktur</span><span>Gudang data Aceh · DWH</span></div>
    <h1>Pengairan <em>dan Irigasi</em></h1>
    @if ($assets === null)
        <p class="alert alert-warning">Data gagal dimuat. <a href="{{ route('infrastruktur.pengairan') }}">Coba lagi</a></p>
    @elseif ($assets->isEmpty())
        <p>Belum ada data pengairan.</p>
    @else
        <noscript>Aktifkan JavaScript untuk menampilkan dasbor.</noscript>
        <section class="hero">
            <small>PERTANYAAN UTAMA</small>
            <div>Berapa banyak jaringan pengairan yang beroperasi, dan berapa luas layanan yang terdampak?</div>
            <div id="headline" aria-live="polite"></div>
            <div id="priority"></div>
        </section>
        <form id="filters">
            <label>Posisi data <select disabled><option>{{ substr($assets->max('loaded'), 0, 10) }} (terbaru)</option></select></label>
            <label>Bandingkan dengan <select disabled><option>Riwayat belum tersedia</option></select></label>
            <label>Tahun pembangunan <select id="from" aria-label="Mulai tahun"></select> – <select id="until" aria-label="Sampai tahun"></select></label>
            @foreach (['region'=>'Kabupaten/Kota','kind'=>'Jenis aset','kondisi'=>'Kondisi','status'=>'Status operasional'] as $key=>$label)
                <label>{{ $label }} <select id="{{ $key }}"><option value="">Semua</option>
                    @foreach ($assets->pluck($key)->filter()->unique()->sort() as $value)
                        <option value="{{ $value }}">{{ ucfirst($value) }}</option>
                    @endforeach
                </select></label>
            @endforeach
            <button type="reset">Atur ulang</button>
        </form>
        <div id="summary" class="tags"></div>
        <section class="explore">
            <div><h2>Telusuri aset per wilayah</h2><small>Cari aset pengairan dan periksa kondisi serta status operasionalnya.</small></div>
            <button id="browse">Lihat Daftar Aset　›</button>
        </section>
        <div id="kpis">
            @foreach (['Jumlah Aset Pengairan'=>'droplet','Total Luas Layanan'=>'bounding-box','Total Panjang Saluran'=>'rulers','Aset Beroperasi'=>'check-circle'] as $title=>$icon)
                <section class="kpi"><i class="bi bi-{{ $icon }}"></i>{{ $title }}<strong>—</strong><span></span></section>
            @endforeach
            <section class="kpi pending"><i class="bi bi-exclamation-triangle"></i>Kapasitas Debit<strong>Menunggu konfirmasi</strong>Satuan kapasitas_debit_m3 belum jelas.</section>
        </div>
        <p><b>Perlu konfirmasi.</b> Kapasitas belum ditampilkan karena sumber belum membedakan volume dan debit per satuan waktu.</p>
        <div class="water-grid">
            <section><h2>Jumlah Aset menurut Jenis</h2><div id="types"></div></section>
            <section><h2>Kondisi Fisik Aset</h2><div id="conditions"></div></section>
            <section><h2>Status Operasional</h2><div id="operations"></div>
                <div class="stats"><button id="affected">Luas layanan terganggu<strong></strong></button><button id="overdue">Pemeliharaan terakhir &gt; 5 tahun<strong></strong></button></div>
            </section>
        </div>
        <div class="pair">
            <section><h2>Luas Layanan Terganggu per Kabupaten/Kota</h2>
                <p>Lima wilayah teratas berdasarkan luas layanan aset yang tidak beroperasi atau dalam perbaikan.</p>
                <div id="districts"></div><p>Luas layanan antar-aset dapat tumpang tindih.</p>
            </section>
            <section><h2>Usia dan Kondisi Aset Pengairan</h2><p>Jumlah aset menurut tahun pembangunan dan kondisi saat ini.</p>
                <div class="plot"><canvas id="ages"></canvas></div>
            </section>
        </div>
        <section><h2>Backlog Pemeliharaan menurut Jenis</h2>
            <p id="cutoff"></p><div id="backlog"></div><p id="missing"></p>
        </section>
        <section><h2>Kualitas dan Sumber Data</h2>
            <p>Seluruh catatan fact_pengairan sebelum filter · Waktu muat terakhir {{ $assets->max('loaded') }}</p>
            <div class="scroll"><table>
                <thead><tr><th>Kolom</th><th>Terisi</th><th>Dampak pada indikator</th></tr></thead>
                <tbody>
                    @foreach ([
                        'hectares'=>['Luas layanan','Total hanya mencakup luas yang tercatat.'],
                        'channel_km'=>['Panjang saluran','Aset tanpa panjang tercatat dikecualikan dari total kilometer.'],
                        'maintained'=>['Tahun pemeliharaan','Tahun kosong perlu verifikasi sebelum menetapkan keterlambatan.'],
                        'budget'=>['Anggaran','Anggaran tercatat tidak menunjukkan realisasi belanja.']
                    ] as $field=>[$label,$description])
                        <tr><td>{{ $label }}</td><td>{{ $assets->whereNotNull($field)->count() }} / {{ $assets->count() }}</td><td>{{ $description }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
            <details><summary>Definisi KPI dan asal kolom</summary>
                Persentase beroperasi menggunakan status_operasional dibagi jumlah aset terpilih.
                Luas dan panjang dijumlahkan terpisah dari luas_layanan_ha dan panjang_saluran_km.
                Usia pemeliharaan dihitung dari tahun muat dikurangi tahun_pemeliharaan_terakhir.
                Perbandingan historis menunggu rekaman kondisi berkala.
            </details>
        </section>
        <dialog id="inventory" aria-labelledby="listTitle">
            <header><h2 id="listTitle"></h2><button id="closeList">Tutup ×</button></header>
            <input id="searchAsset" type="search" placeholder="Cari nama aset atau wilayah" aria-label="Cari aset">
            <div id="rows" class="scroll"></div>
            <small>Tanda — berarti data belum tersedia.</small>
        </dialog>
    @endif
</main>
@endsection

@push('scripts')
@include('Infrastruktur.partials.browse', ['scope' => 'pengairan'])
@if ($assets?->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/Infrastruktur/pengairan.js') }}"></script>
<script>renderIrrigation({{ Js::from($assets) }});</script>
@endif
@endpush
