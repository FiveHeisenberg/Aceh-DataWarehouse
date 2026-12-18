@extends('Ketenagakerjaan.frame')
@section('panels')
<section class="tk-panel">
@if(!request()->boolean('daftar'))
<div class="tk-between"><h2>Catatan per Wilayah</h2><a class="tk-btn" href="{{ route('tenaga.daftar',['asal'=>$origin,'tahun'=>$year,'banding'=>request('banding'),'daftar'=>1]) }}">Lihat semua catatan ›</a></div>
<small>Domisili terakhir · pencari kerja seluruh periode · penerimaan dan pendaftaran {{ $year ?: 'semua tahun' }}. Lokasi kerja, program dan kasus belum tersedia.</small>
<form class="tk-form">
<input type="hidden" name="banding" value="{{ request('banding') }}"><input type="hidden" name="asal" value="{{ $origin }}"><input type="hidden" name="tahun" value="{{ $year }}">
<input type="search" name="q" placeholder="Cari kabupaten/kota" aria-label="Cari wilayah" value="{{ request('q') }}">
<label><input type="checkbox" name="isi" value="1" @checked(request()->boolean('isi'))> Hanya wilayah dengan catatan</label>
<select name="urut" aria-label="Urutkan">@foreach(['pencari'=>'Pencari kerja','penempatan'=>'Penempatan','pelatihan'=>'Pendaftaran BLK','nama'=>'Nama'] as $k=>$name)<option value="{{ $k }}" @selected(request('urut')===$k)>{{ $name }}</option>@endforeach</select>
<button>Terapkan</button></form>
<div class="tk-scroll"><table><tr><th>Wilayah</th><th>Pencari kerja</th><th>Penempatan</th><th>Pendaftaran BLK</th></tr>
@forelse($summary as $row)
<tr><td><a href="{{ route('tenaga.daftar',['asal'=>$origin,'tahun'=>$year,'banding'=>request('banding'),'wilayah'=>$row['nama'],'daftar'=>1]) }}">{{ $row['nama'] }} ›</a></td><td>{{ $row['pencari'] }}</td><td>{{ $row['penempatan'] }}</td><td>{{ $row['pelatihan'] }}</td></tr>
@empty<tr><td colspan="4">Wilayah tidak ditemukan.</td></tr>@endforelse
</table></div>
@else
<div class="tk-between"><h2>{{ $region ?: 'Semua wilayah' }} · {{ $year ?: 'Semua tahun' }}</h2><a href="{{ route('tenaga.daftar',['asal'=>$origin,'tahun'=>$year,'banding'=>request('banding')]) }}">‹ Semua wilayah</a></div>
@if($region)
<p>{{ $people->count() }} pencari kerja · {{ $placements->count() }} penempatan · {{ $entries->count() }} pendaftaran BLK</p>
<small>Daftar menampilkan lowongan dan program yang dapat ditautkan ke penduduk wilayah ini. Lokasi kegiatan tidak tersedia. Tanggal penempatan dapat mendahului pembukaan.</small>
@endif
<form class="tk-form">
@foreach($browse+['daftar'=>1] as $key=>$value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
<input type="search" name="q" placeholder="Cari catatan atau perusahaan" aria-label="Cari catatan" value="{{ request('q') }}">
<select name="jenis" aria-label="Jenis catatan"><option value="">Semua jenis</option>
@foreach($types as $key=>$label)@continue($region && $key==='kasus')
<option value="{{ $key }}" @selected(request('jenis')===$key)>{{ $label }}</option>@endforeach</select>
<select name="status" aria-label="Status"><option value="">Semua status</option>
@foreach($statuses as $status)<option @selected(request('status')===$status)>{{ $status }}</option>@endforeach</select>
<button>Terapkan</button><a href="{{ route('tenaga.daftar',$browse+['daftar'=>1]) }}">Atur ulang</a></form>
<b>{{ $records->count() }} catatan</b>
<div class="tk-scroll"><table><tr><th>Catatan</th><th>Jenis</th><th>Sektor / Kejuruan</th><th>Tanggal</th><th>Status</th></tr>
@forelse($records as $r)
<tr><td><a href="{{ route('tenaga.detail',['type'=>$r->type,'id'=>$r->id]+request()->only('asal','tahun','banding','wilayah','q','jenis','status')) }}">{{ $r->title }} #{{ $r->id }} ›</a><small>{{ $r->employer ?? '' }}</small></td><td>{{ $types[$r->type] }}</td><td>{{ $r->sector }}</td><td>{{ $r->date }}</td><td>{{ $r->status }}</td></tr>
@empty<tr><td colspan="5">Tidak ada catatan terkait untuk pilihan ini.</td></tr>@endforelse
</table></div>
@endif
</section>
@endsection
