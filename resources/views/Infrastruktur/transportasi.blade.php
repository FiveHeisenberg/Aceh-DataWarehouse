@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/infrastruktur.css') }}">
<style>
#infra.transport #kpis { grid-template-columns:repeat(auto-fit,minmax(190px,1fr)) }
.transport .plot { position:relative; height:265px }
.transport .facilities { display:grid; grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); gap:10px; margin-top:16px }
#infra.transport .facilities button { text-align:left; padding:12px; background:#f8fafc; color:#234060 }
.transport .facilities i { float:left; background:#e1f3ee; color:#14776f; padding:8px; margin:3px 10px 0 0; border-radius:8px; font-size:17px }
.transport .facilities strong { display:block; font-size:20px }
.transport .strip { display:flex; height:34px; margin:18px 0; overflow:hidden; border-radius:6px }
.transport .strip span { display:grid; place-items:center; color:white; font-size:12px; font-weight:bold }
#infra.transport .key { border:0; display:flex; gap:8px; width:100%; align-items:center; padding:6px }
#infra.transport .key i { width:10px; height:10px; border-radius:3px }
.transport .key b { margin-left:auto }
#infra.transport .explore { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; background:#effaf8; gap:10px }
#infra.transport #browse { background:var(--teal); color:white; padding:10px 16px }
#infra.transport .facilities button:hover { border-color:var(--teal) }
</style>
@endpush

@section('content')
<main id="infra" class="transport">
    <small><a href="{{ url('/index') }}">Home</a>　/　<a href="{{ route('infrastruktur.overview') }}">Infrastruktur</a>　/　Transportasi</small>
    <div class="tags"><span>● Infrastruktur</span><span>Gudang data Aceh · DWH</span></div>
    <h1>Transportasi <em>dan Fasilitas</em></h1>
    @if ($assets === null)
        <p class="alert alert-warning">Data gagal dimuat. <a href="{{ route('infrastruktur.transportasi') }}">Coba lagi</a></p>
    @elseif ($assets->isEmpty())
        <p>Belum ada data transportasi.</p>
    @else
        <noscript>Aktifkan JavaScript untuk menampilkan dasbor.</noscript>
        <section class="hero">
            <small>PERTANYAAN UTAMA</small>
            <div>Berapa fasilitas transportasi yang beroperasi, dan berapa kapasitas yang tidak tersedia?</div>
            <div id="headline" aria-live="polite"></div><div id="priority"></div>
        </section>
        <form id="filters">
            <label>Posisi data <select disabled><option>{{ substr($assets->max('loaded'),0,10) }} (terbaru)</option></select></label>
            <label>Bandingkan dengan <select disabled><option>Riwayat belum tersedia</option></select></label>
            @foreach (['from'=>'Tahun pembangunan','until'=>'sampai'] as $id=>$title)
                <label>{{ $title }} <select id="{{ $id }}">
                    @foreach (range($assets->min('built'), $assets->max('built')) as $year)
                        <option @selected($id==='until' && $loop->last)>{{ $year }}</option>
                    @endforeach
                </select></label>
            @endforeach
            @foreach (['region'=>'Kabupaten/Kota','kind'=>'Jenis fasilitas','kondisi'=>'Kondisi','status'=>'Status'] as $id=>$title)
                <label>{{ $title }} <select id="{{ $id }}"><option value="">Semua</option>
                    @foreach ($assets->pluck($id)->filter()->unique()->sort() as $val)
                        <option value="{{ $val }}">{{ ucfirst($val) }}</option>
                    @endforeach
                </select></label>
            @endforeach
            <button type="reset">Atur ulang</button>
        </form>
        <section class="explore">
            <div><h2>Telusuri aset per wilayah</h2><small>Periksa kapasitas dan status setiap fasilitas transportasi.</small></div>
            <button id="browse">Lihat Daftar Aset　›</button>
        </section>
        <div id="kpis">
            @foreach (['Jumlah Fasilitas'=>'buildings','Kapasitas Penumpang'=>'people','Fasilitas Beroperasi'=>'check-circle','Renovasi / Tutup'=>'cone-striped'] as $label=>$icon)
                <section class="kpi"><i class="bi bi-{{ $icon }} bg-light"></i>{{ $label }}<strong>—</strong><span></span>
                    @if ($loop->index === 1)<div class="note">Periode kapasitas antarjenis belum terkonfirmasi.</div>@endif
                </section>
            @endforeach
        </div>
        <div class="pair">
            <section><h2>Fasilitas menurut Jenis</h2><div class="facilities" id="types"></div></section>
            <section><h2>Kondisi Fasilitas</h2><div id="conditions"></div></section>
            <section><h2>Status Operasional</h2><div id="operations"></div></section>
            <section><h2>Fasilitas Tidak Beroperasi per Kabupaten/Kota</h2><p>Kapasitas penumpang tidak tersedia di lima wilayah teratas.</p><div id="districts"></div></section>
        </div>
        <section><h2>Kapasitas Penumpang Tersedia dan Tidak Tersedia</h2>
            <p>Kapasitas tercatat per jenis fasilitas. Angka tidak menunjukkan jumlah penumpang aktual. Periode pengukuran dapat berbeda.</p>
            <div class="plot"><canvas id="capacity"></canvas></div>
        </section>
        <section><h2>Renovasi Terakhir per Tahun</h2><p id="coverage"></p>
            <div class="plot"><canvas id="renovations"></canvas></div>
        </section>
        <section><h2>Kualitas dan Sumber Data</h2>
            <p>Seluruh catatan fact_transportasi sebelum filter · Waktu muat terakhir {{ $assets->max('loaded') }}</p>
            <div class="scroll"><table>
                <thead><tr><th>Kolom</th><th>Terisi</th><th>Dampak pada indikator</th></tr></thead>
                <tbody>
                    @foreach (['capacity'=>['Kapasitas penumpang','Jumlah kapasitas tercatat tanpa penyetaraan periode.'],'maintained'=>['Tahun renovasi','Grafik hanya mencakup tahun renovasi terakhir yang tercatat.'],'budget'=>['Anggaran pembangunan','Nilai tercatat tidak menunjukkan realisasi belanja.']] as $field=>[$label,$description])
                        <tr><td>{{ $label }}</td><td>{{ $assets->whereNotNull($field)->count() }} / {{ $assets->count() }}</td><td>{{ $description }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
            <details><summary>Definisi KPI dan asal kolom</summary>
                Persentase beroperasi dihitung dari status_operasional seluruh fasilitas terpilih.
                Kapasitas tidak tersedia mencakup kapasitas_penumpang fasilitas dalam renovasi, tutup sementara atau tidak beroperasi.
                Tahun renovasi berasal dari tahun_renovasi_terakhir. Riwayat kondisi belum tersedia.
            </details>
        </section>
        <dialog id="inventory" aria-labelledby="listTitle">
            <header><h2 id="listTitle"></h2><button id="closeList">Tutup ×</button></header>
            <input type="search" id="searchAsset" placeholder="Cari fasilitas atau wilayah" aria-label="Cari fasilitas">
            <div id="rows" class="scroll"></div>
        </dialog>
    @endif
</main>
@endsection

@push('scripts')
@include('Infrastruktur.partials.browse', ['scope' => 'transportasi'])
@if ($assets?->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/Infrastruktur/transportasi.js') }}"></script>
<script>renderTransport({{ Js::from($assets) }});</script>
@endif
@endpush
