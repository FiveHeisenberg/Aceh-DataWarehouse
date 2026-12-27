@extends('Ketenagakerjaan.frame')
@section('lead')
<a href="{{ route('tenaga.daftar',request()->only('asal','tahun','banding','wilayah','q','jenis','status')+['daftar'=>1]) }}">‹ Kembali ke Daftar Catatan</a>
@endsection
@section('panels')
@php
    $timeline = [];
    $r = $record;
    if ($type==='lowongan') {
        $related = $all['placements']->where('job',$r->id);
        $filled = $related->where('valid',true);
        $timeline = ['Dibuka'=>$r->date,'Penempatan pertama'=>$filled->min('date'),'Penempatan terakhir'=>$filled->max('date'),'Tanggal tutup'=>$r->closing];
        $cards = [['Kuota',$r->quota,'orang'],['Terisi',$filled->count(),$percent($filled->count(),$r->quota)],['Sisa kuota',max(0,$r->quota-$filled->count()),'orang'],['Median mengisi',$filled->median('days'),'hari dari pembukaan'],['Pekerja',$company ? $company->permanent+$company->contract : null,'di perusahaan']];
    } elseif ($type==='pelatihan') {
        $related = $all['entries']->where('program',$r->program);
        $timeline = ['Pendaftaran pertama'=>$related->min('date'),'Pendaftaran terakhir'=>$related->max('date'),'Pelaksanaan'=>$r->date];
        $cards = [['Kuota',$r->quota,'kursi'],['Pendaftaran',$related->count(),'catatan'],['Peserta',$related->unique('person')->count(),'orang'],['Lulus',$related->where('status','Lulus')->count(),'status tercatat'],['Tidak lulus',$related->where('status','Tidak Lulus')->count(),'status tercatat']];
    } else {
        $timeline = ['Dilaporkan'=>$r->date,'Status terakhir · '.$r->status=>$cutoff];
        $related = $all['cases']->where('company',$r->company);
        $cards = [['Laporan',$related->count(),'di perusahaan'],['Selesai',$related->where('status','Selesai')->count(),'di perusahaan'],['Mediasi',$related->where('status','Proses Mediasi')->count(),'di perusahaan'],['Pengadilan',$related->where('status','Eskalasi Pengadilan')->count(),'di perusahaan'],['Pekerja',$company ? $company->contract+$company->permanent : null,'orang']];
    }
@endphp
<div class="tk-grid">
<section class="tk-panel"><h2>{{ $r->title }} #{{ $r->id }}</h2><div class="tk-meta"><b>{{ $types[$type] }}</b><span>{{ $r->sector }}</span><span class="warn">{{ $r->status }}</span></div>
<p>{{ $company?->employer }} {{ isset($r->education) ? ' · Syarat pendidikan '.$r->education : '' }}</p>
<small>Ringkasan seluruh catatan terkait, lintas tahun dan domisili.</small></section>
<section class="tk-panel"><h2>Garis Waktu {{ $types[$type] }}</h2>
<div class="tk-time">@foreach(collect($timeline)->filter()->sort() as $event=>$date)<div>{{ $event }}<small>{{ $date }}</small></div>@endforeach</div></section>
</div>
@include('Ketenagakerjaan.cards')
@if($type==='lowongan')
<details open class="tk-panel"><summary>Penempatan</summary>
<small>{{ $related->count()-$filled->count() }} catatan di luar rentang tanggal dikecualikan. Nomor baris hanya berlaku pada daftar ini.</small>
<div class="tk-scroll"><table><tr><th>No.</th><th>Pendidikan</th><th>Kontrak</th><th>Diterima</th><th>Hari dari buka</th></tr>
@forelse($filled as $item)
<tr><td>{{ $loop->iteration }}</td><td>{{ $all['people']->get($item->person)?->education }}</td><td>{{ $item->contract }}</td><td>{{ $item->date }}</td><td>{{ $item->days }}</td></tr>
@empty<tr><td colspan="5">Belum ada penempatan dengan tanggal valid.</td></tr>@endforelse
</table></div></details>
@elseif($type==='pelatihan')
@include('Ketenagakerjaan.bars',['heading'=>'Status Pendaftaran','caption'=>'Tanggal lulus belum tersedia. Status dapat mendahului jadwal.','series'=>$related->countBy('status')])
@else
@include('Ketenagakerjaan.bars',['heading'=>'Kategori Laporan di Perusahaan','caption'=>'Tanggal penyelesaian belum tersedia.','series'=>$related->countBy('title')])
@endif
<details open class="tk-panel"><summary>Atribut {{ $types[$type] }}</summary><table>
@foreach(['title'=>'Catatan','sector'=>'Sektor / Kejuruan','quota'=>'Kuota','education'=>'Syarat pendidikan','date'=>'Tanggal','closing'=>'Tanggal tutup','status'=>'Status'] as $field=>$label)
@if(isset($r->$field))<tr><th>{{ $label }}</th><td>{{ $r->$field }}</td></tr>@endif
@endforeach</table></details>
@if($company)
<details class="tk-panel"><summary>Perusahaan · {{ $company->employer }}</summary>
<p>{{ $company->sector }} · {{ $company->permanent }} pekerja tetap · {{ $company->contract }} pekerja kontrak · Status BPJS {{ $company->bpjs }}</p></details>
@endif
@endsection
