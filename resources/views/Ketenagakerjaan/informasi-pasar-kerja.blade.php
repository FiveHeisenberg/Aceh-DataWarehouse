@php
    $sectors = $jobs->groupBy('sector');
    $matrix = $sectors->map(fn($group)=>$group->groupBy('education')->map->sum('quota'));
    $fill = $sectors->map(fn($group)=>$group->sum('quota') ? round(100*$valid->whereIn('job',$group->pluck('id'))->count()/$group->sum('quota'),1) : 0);
    $timing = $valid->groupBy(fn($r)=>$jobs[$r->job]->sector)->map->median('days');
    $distribution = $regions->mapWithKeys(fn($r)=>[$r=>[$people->where('region',$r)->count(),$placements->where('region',$r)->count()]]);
@endphp
@include('Ketenagakerjaan.cards',['cards'=>[
    ['Lowongan Dibuka',$jobs->count(),$period],
    ['Kuota Dibuka',$quota,'kursi · lintas wilayah'],
    ['Penempatan',$placements->count(),'catatan penerimaan'],
    ['Pencari Kerja',$people->count(),'orang · data terakhir'],
    ['Pengisian Kuota',$percent($valid->count(),$quota),$valid->count().' valid · kohort pembukaan'],
]])
<p class="tk-warning">Hanya {{ $all['placements']->where('valid',true)->count() }} dari {{ $all['placements']->count() }} penempatan memiliki tanggal yang sesuai dengan periode lowongan. Pengisian dan median hanya memakai catatan tersebut.</p>
<div class="tk-grid">
@include('Ketenagakerjaan.trend',['sources'=>['Kuota dibuka'=>[$jobs,'quota'],'Penempatan'=>[$placements,null]]])
<section class="tk-panel"><h2>Perbandingan Tahunan</h2><small>Seluruh wilayah · tahun tanggal kejadian</small>
<table><tr><th>Tahun</th><th>Lowongan</th><th>Kuota</th><th>Penempatan</th></tr>
@foreach($years as $y)
@php
    $inYear = fn($r)=>str_starts_with($r->date ?? '',$y);
    $annual = $all['jobs']->filter($inYear);
    $accepted = $all['placements']->filter($inYear);
@endphp
@if($annual->count() || $accepted->count())
<tr><td>{{ $y }}</td><td>{{ $annual->count() ?: '—' }}</td><td>{{ $annual->sum('quota') ?: '—' }}</td><td>{{ $accepted->count() ?: '—' }}</td></tr>
@endif
@endforeach</table></section>
</div>
<section class="tk-panel" id="tk-map-panel"><div class="tk-between"><h2>Peta Pasar Kerja</h2>
<button type="button" id="tk-expand">Perluas peta</button></div>
<div class="tk-form"><select id="tk-indicator" aria-label="Indikator peta"><option>Pencari kerja</option><option>Penempatan</option></select>
<button type="button" id="tk-reset">Atur ulang peta</button></div>
<div class="tk-grid"><div id="tk-map"></div><div><h2>Domisili terbanyak</h2><div id="tk-rank"></div><small>Semakin gelap, semakin banyak catatan. Abu-abu menandakan wilayah tanpa catatan pada pilihan ini. Pilih wilayah untuk melihat ringkasan.</small></div></div></section>
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/tenaga-map.js') }}"></script>
<script>laborMap(@js($distribution),@js(asset('aceh-regencies.json')),@js(route('tenaga.daftar',['asal'=>$origin,'tahun'=>$year,'daftar'=>1])))</script>
@endpush
<div class="tk-grid">
@include('Ketenagakerjaan.bars',['heading'=>'Pencari Kerja menurut Pendidikan','caption'=>'Orang · data terakhir','series'=>$people->countBy('education')->sortDesc()])
@include('Ketenagakerjaan.bars',['heading'=>'Kuota menurut Pendidikan','caption'=>'Kursi · '.$period,'series'=>$jobs->groupBy('education')->map->sum('quota')->sortDesc()])
@include('Ketenagakerjaan.bars',['heading'=>'Pengisian Kuota menurut Sektor','caption'=>'Persen · tanggal valid','series'=>$fill->sortDesc()])
@include('Ketenagakerjaan.bars',['heading'=>'Median Waktu Mengisi per Sektor','caption'=>'Hari dari pembukaan · tanggal valid','series'=>$timing->sortDesc()])
@include('Ketenagakerjaan.bars',['heading'=>'Keahlian Utama','caption'=>'Sepuluh terbanyak','series'=>$people->countBy('skill')->sortDesc()->take(10)])
@include('Ketenagakerjaan.bars',['heading'=>'Penempatan menurut Kontrak','series'=>$placements->countBy('contract')])
</div>
@include('Ketenagakerjaan.matrix',['heading'=>'Kuota menurut Sektor dan Pendidikan','caption'=>'Warna menunjukkan perbandingan dalam tiap kolom.','axis'=>'Sektor','columns'=>$jobs->pluck('education')->unique()])
