@php
    $participants = $entries->pluck('person')->unique();
    $non = $people->keys()->diff($all['entries']->pluck('person'));
    $final = $entries->whereIn('status',['Lulus','Tidak Lulus']);
    $future = $all['programs']->where('status','Terjadwal')->keys();
    $linked = $entries->whereIn('program',$all['programs']->keys());
    $statuses = $entries->countBy('status');
@endphp
@include('Ketenagakerjaan.cards',['cards'=>[
    ['Program Pelatihan',$programs->count(),$programs->where('status','Terjadwal')->count().' terjadwal'],
    ['Peserta',$participants->count(),$entries->count().' pendaftaran'],
    ['Tingkat Kelulusan',$percent($final->where('status','Lulus')->count(),$final->count()),'dari hasil akhir tercatat'],
    ['Lulusan dengan Penempatan',$percent($overlap,$graduates->count()),'semua tanggal penerimaan'],
    ['Kapasitas',$programs->sum('quota'),'kursi termasuk jadwal mendatang']
]])
<p class="tk-warning">{{ $entries->where('status','Lulus')->whereIn('program',$future)->count() }} catatan lulus terkait program mendatang. Tanggal kelulusan tidak tersedia. Penempatan dapat mendahului pelatihan.</p>
<div class="tk-grid">
@include('Ketenagakerjaan.bars',['heading'=>'Pencari Kerja, Pelatihan dan Penempatan','caption'=>'Orang unik · pencari kerja memakai data terakhir','series'=>collect(['Pencari kerja'=>$people->count(),'Peserta'=>$participants->count(),'Lulus'=>$graduates->count(),'Juga ditempatkan'=>$overlap])])
<section class="tk-panel"><h2>Penempatan Lulusan dan Bukan Peserta</h2><small>Riwayat penerimaan seluruh periode</small>
<table><tr><th>Kelompok</th><th>Orang</th><th>Penempatan</th></tr>
@foreach(['Lulusan'=>$graduates,'Tanpa riwayat pelatihan'=>$non] as $name=>$group)
<tr><td>{{ $name }}</td><td>{{ $group->count() }}</td><td>{{ $percent($group->intersect($placed)->count(),$group->count()) }}</td></tr>
@endforeach</table></section>
@include('Ketenagakerjaan.bars',['heading'=>'Kapasitas menurut Kejuruan','caption'=>'Kursi · tahun pelaksanaan','series'=>$programs->groupBy('sector')->map->sum('quota')->sortDesc()])
@include('Ketenagakerjaan.bars',['heading'=>'Pendaftaran menurut Kejuruan','caption'=>'Tahun daftar · program terhubung','series'=>$linked->countBy(fn($r)=>$all['programs'][$r->program]->sector)->sortDesc()])
@include('Ketenagakerjaan.bars',['heading'=>'Pendaftaran menurut Domisili','caption'=>'Lima wilayah terbanyak','series'=>$entries->countBy('region')->sortDesc()->take(5)])
@include('Ketenagakerjaan.bars',['heading'=>'Pengisian Kuota menurut Kejuruan','caption'=>'Persen · seluruh pendaftaran pada program terpilih, lintas domisili','series'=>$programs->groupBy('sector',true)->map(fn($g)=>round(100*$all['entries']->whereIn('program',$g->keys())->count()/max(1,$g->sum('quota')),1))])
</div>
<section class="tk-panel"><h2>Status Peserta Pelatihan</h2><div class="tk-stack">
@foreach($statuses as $status=>$n)<div style="width:{{ 100*$n/$entries->count() }}%" title="{{ $status }} · {{ $n }}"></div>@endforeach
</div><div class="tk-meta">@foreach($statuses as $status=>$n)<span>{{ $status }} · {{ $n }} ({{ $percent($n,$entries->count()) }})</span>@endforeach</div></section>
