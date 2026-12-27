@php
    $open = $cases->where('status','!=','Selesai');
    $categories = $cases->groupBy('title');
    $rates = $companies->groupBy('sector')->map(function($g) use ($cases) {
        $n = $g->sum('permanent')+$g->sum('contract');
        return $n ? round(1000*$cases->whereIn('company',$g->pluck('company'))->count()/$n,2) : null;
    })->filter(fn($v)=>$v!==null);
@endphp
@include('Ketenagakerjaan.cards',['cards'=>[
    ['Kasus Dilaporkan',$cases->count(),$period],
    ['Kasus Selesai',$percent($completed->count(),$cases->count()),$completed->count().' laporan'],
    ['Belum Selesai',$open->count(),'termasuk eskalasi'],
    ['Eskalasi Pengadilan',$cases->where('status','Eskalasi Pengadilan')->count(),'kasus'],
    ['Kasus per 1.000 Pekerja',$workers ? round(1000*$cases->count()/$workers,2) : '—',$workers.' pekerja tercatat']
]])
<div class="tk-grid">
@include('Ketenagakerjaan.trend',['sources'=>$categories->map(fn($items)=>[$items,null])])
@include('Ketenagakerjaan.matrix',['heading'=>'Kategori Kasus menurut Status','caption'=>'Laporan per kategori · warna relatif per kolom','axis'=>'Kategori','columns'=>$all['cases']->pluck('status')->unique(),'matrix'=>$categories->map(fn($group)=>$group->countBy('status'))])
@include('Ketenagakerjaan.bars',['heading'=>'Median Usia Kasus Terbuka','caption'=>'Hari sejak laporan hingga tanggal muat. Durasi penyelesaian belum tersedia.','series'=>$open->whereNotNull('date')->groupBy('title')->map(fn($g)=>$g->median(fn($r)=>\App\Services\KetenagakerjaanQueryService::days($r->date,$cutoff)))->sortDesc()])
@include('Ketenagakerjaan.bars',['heading'=>'Kasus per 1.000 Pekerja menurut Sektor','caption'=>'Lima tertinggi · termasuk perusahaan tanpa kasus','series'=>$rates->sortDesc()->take(5)])
</div>
@include('Ketenagakerjaan.matrix',['heading'=>'Kasus menurut Sektor Perusahaan','caption'=>'Alamat perusahaan belum dapat dipetakan ke kabupaten/kota.','axis'=>'Sektor','columns'=>$all['cases']->pluck('status')->unique(),'matrix'=>$cases->groupBy('sector')->map(fn($group)=>$group->countBy('status'))])
