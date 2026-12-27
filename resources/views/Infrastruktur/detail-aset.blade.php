@extends('layouts.app')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/infrastruktur.css') }}">
<style>
#infra.profile-asset .return { display:inline-block; margin:6px 0; padding:7px 12px; border:1px solid #c7e3dd; border-radius:9px; background:#fff; font-weight:650; font-size:13px }
#infra.profile-asset h2 { font-size:19px }
.profile-asset .timeline { display:flex; padding:0; margin:20px 0; list-style:none }
.profile-asset .timeline li { flex:1; position:relative; text-align:center; padding:20px 4px 0; font-size:12px }
.profile-asset .timeline li::before { position:absolute; content:''; top:5px; left:0; width:100%; height:2px; background:#cedde6 }
.profile-asset .timeline li:first-child::before { left:50%; width:50% }
.profile-asset .timeline li:last-child::before { width:50% }
.profile-asset .timeline li::after { position:absolute; content:''; top:0; left:calc(50% - 6px); width:12px; height:12px; border-radius:50%; background:#31517b }
.profile-asset .timeline li:last-child::after { background:#0d9488 }
.profile-asset .timeline b { display:block }
#infra.profile-asset .kpi strong { font-size:clamp(16px,1.45vw,23px); margin:8px 0; overflow-wrap:anywhere }
#infra.profile-asset .kpi:last-child strong { font-size:17px }
#infra.profile-asset summary { font-weight:700; font-size:15px }
#infra.profile-asset details[open] summary { margin-bottom:12px }
#infra.profile-asset .attributes { white-space:normal; overflow-wrap:anywhere; table-layout:fixed }
.profile-asset .attributes td:first-child { color:#53657b; width:34% }
</style>
@endpush

@section('content')
<main id="infra" class="profile-asset">
    <small><a href="{{ url('/index') }}">Home</a>　/　<a href="{{ route('infrastruktur.overview') }}">Infrastruktur</a>　/　<a href="{{ $back }}">Daftar Aset</a>　/　Detail</small>
    <div class="tags"><span>● Infrastruktur</span><span>Gudang data Aceh · DWH</span></div>
    <h1>Detail <em>Aset</em></h1>
    <a class="return" href="{{ $back }}">‹ Kembali ke Daftar Aset</a>
    <div class="tags"><span>Waktu muat {{ $asset->loaded }}</span><span>fact_{{ $type }} · ID {{ $asset->id }}</span></div>
    <div class="pair">
        <section>
            <h2 id="assetName">{{ $asset->name }}</h2>
            <div class="tags">
                @foreach ([$group, $attributes['Jenis'], $asset->kondisi, $asset->status] as $label)
                    <span>{{ ucfirst($label ?? '—') }}</span>
                @endforeach
            </div>
            <p><i class="bi bi-geo-alt"></i> {{ $asset->location ?? $asset->region }}</p>
            @if ($type === 'perumahan' && $asset->status !== 'selesai')
                <div class="note">Proyek belum berstatus selesai. Penghuni tercatat tidak dihitung dalam KPI penghuni proyek selesai.
                    @if ($asset->finished) Tahun selesai {{ $asset->finished }} perlu diverifikasi. @endif
                </div>
            @elseif ($type === 'transportasi')
                <div class="note">Periode pengukuran kapasitas penumpang belum terkonfirmasi.</div>
            @elseif ($type === 'pengairan')
                <div class="note">Satuan kapasitas debit belum terkonfirmasi.</div>
            @endif
        </section>
        <section>
            <h2>Garis Waktu Aset</h2>
            <ol class="timeline">
                @foreach ($timeline as $label=>$value)
                    <li><b>{{ $label }}</b>{{ $value ?? '—' }}</li>
                @endforeach
            </ol>
            <small>Kondisi dan status menunjukkan catatan terbaru. Tanggal perubahan belum tersedia.</small>
        </section>
    </div>
    <div id="kpis">
        @foreach ($cards as $label=>$value)
            <section class="kpi">{{ $label }}<strong>{{ $value }}</strong></section>
        @endforeach
    </div>
    <details open>
        <summary>Atribut Fisik dan Proyek · fact_{{ $type }}</summary>
        <table class="attributes"><thead><tr><th>Atribut</th><th>Nilai</th></tr></thead>
            <tbody>
                @foreach ($attributes as $label=>$value)
                    <tr><td>{{ $label }}</td><td>{{ $value ?? '—' }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </details>
    <details open>
        <summary>Riwayat Kondisi</summary>
        <div class="scroll"><table>
            <thead><tr><th>Waktu muat</th><th>Kondisi</th><th>Status</th></tr></thead>
            <tbody><tr><td>{{ $asset->loaded }}</td><td>{{ $asset->kondisi ?? '—' }}</td><td>{{ $asset->status ?? '—' }}</td></tr></tbody>
        </table></div>
        <p>Hanya catatan terbaru tersedia. Kondisi tahun sebelumnya belum dapat dibandingkan.</p>
    </details>
    <details>
        <summary>Anggaran Tercatat</summary>
        <strong>{{ $budget }}</strong><p>Nilai anggaran dari {{ $type === 'transportasi' ? 'anggaran_pembangunan_rupiah' : 'anggaran_rupiah' }}. Realisasi belanja belum tersedia.</p>
    </details>
    <section><h2>Riwayat Perubahan Data Aset</h2><p>Log perubahan nilai sebelum dan sesudah pembaruan belum tersedia.</p></section>
    <small>Usia dihitung hingga tahun muat data. Tanda — berarti data tidak tersedia.</small>
</main>
@endsection
