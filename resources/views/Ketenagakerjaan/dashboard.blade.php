@extends('Ketenagakerjaan.frame')
@php
    $market = $origin === 'informasi-pasar-kerja';
    $training = $origin === 'pelatihan-penempatan';
    $completed = $cases->where('status','Selesai');
    $graduates = $entries->where('status','Lulus')->pluck('person')->unique();
    $placed = $all['placements']->pluck('person')->unique();
    $overlap = $graduates->intersect($placed)->count();
    $period = $year ?: 'Semua tahun';
    $quota = $jobs->sum('quota');
    $questions = [
        ['Berapa kuota lowongan yang tercatat dan berapa yang terisi?', $quota, 'kursi dalam '.$jobs->count().' lowongan', $valid->count().' penempatan bertanggal valid'],
        ['Berapa lulusan BLK yang juga memiliki catatan penempatan?', $percent($overlap,$graduates->count()), 'lulusan memiliki catatan penempatan', $overlap.' dari '.$graduates->count().' orang · urutan waktu belum terverifikasi'],
        ['Berapa kasus hubungan industrial yang sudah selesai?', $percent($completed->count(),$cases->count()), 'kasus berstatus selesai', $completed->count().' dari '.$cases->count().' laporan · '.$cases->where('status','Eskalasi Pengadilan')->count().' eskalasi pengadilan'],
    ];
    [$question,$value,$answer,$note] = $questions[$market ? 0 : ($training ? 1 : 2)];
@endphp
@section('lead')
<section class="tk-hero">
    <small>PERTANYAAN UTAMA &nbsp; · &nbsp; {{ $period }}</small>
    <h2>{{ $question }}</h2>
    <div><strong>{{ $value }}</strong> {{ $answer }} <span>{{ $note }}</span></div>
</section>
<form class="tk-form">
    <label>Periode <select name="tahun"><option value="">Semua tahun</option>
        @foreach($years as $y)<option @selected($y == $year)>{{ $y }}</option>@endforeach
    </select></label>
    <label>Bandingkan dengan <select name="banding"><option value="">Tanpa pembanding</option>
        @foreach($years as $y)<option @selected($y == request('banding'))>{{ $y }}</option>@endforeach
    </select></label>
    @if($market || $training)
    <label>Domisili <select name="wilayah"><option value="">Semua wilayah</option>
        @foreach($regions as $r)<option @selected($region === $r)>{{ $r }}</option>@endforeach
    </select></label>
    @endif
    <button>Terapkan</button><a href="{{ route('tenaga.'.$origin) }}">Atur ulang</a>
</form>
<small>{{ $market ? 'Tahun pembukaan lowongan dan penerimaan kerja. Pencari kerja memakai data terakhir. Domisili hanya menyaring orang dan penempatan, kuota tetap lintas wilayah.' : ($training ? 'Tahun pelaksanaan program dan tahun pendaftaran peserta. Domisili hanya menyaring peserta. Riwayat penempatan mencakup semua tahun.' : 'Tahun laporan kasus. Jumlah pekerja memakai data terakhir.') }}</small>
@endsection
@section('panels')
@if($comparison)
<section class="tk-panel"><h2>Perbandingan Periode</h2>
<small>Jumlah catatan menurut tanggal masing-masing. Nol berarti tidak ada catatan yang cocok. Rentang tahun dapat berbeda dan mencakup jadwal mendatang.</small>
<div class="tk-scroll"><table>
<tr><th>Indikator</th><th>{{ $year }}</th><th>{{ request('banding') }}</th><th>Selisih</th></tr>
@foreach($comparison[$year] as $key=>$amount)
<tr><td>{{ $key }}</td><td>{{ $amount }}</td><td>{{ $comparison[request('banding')][$key] }}</td><td>{{ sprintf('%+d',$amount-$comparison[request('banding')][$key]) }}</td></tr>
@endforeach
</table></div></section>
@elseif(request('banding'))
<p class="tk-warning">Pilih dua tahun berbeda untuk membandingkan periode.</p>
@endif
<div class="tk-call"><div><h2>Telusuri {{ $market ? 'lowongan' : ($training ? 'program pelatihan' : 'kasus hubungan industrial') }}</h2>
<small>{{ $market || $training ? 'Lihat ringkasan domisili dan catatan terkait.' : 'Lokasi kasus belum tersedia. Telusuri laporan lintas wilayah.' }}</small></div>
<a class="tk-btn" href="{{ route('tenaga.daftar',$browse + ['daftar'=>($region || (!$market && !$training)) ? 1 : 0,'jenis'=>$market?'lowongan':($training?'pelatihan':'kasus')]) }}">Lihat Daftar Catatan ›</a></div>
@include('Ketenagakerjaan.'.$origin)
<section class="tk-panel"><h2>Kualitas dan Sumber Data</h2>
<div class="tk-scroll"><table><thead><tr><th>Sumber</th><th>Baris</th><th>Terakhir dimuat</th><th>Cakupan seluruh data</th></tr></thead>
<tbody>
@foreach($loads as $load)
<tr><td>{{ $load->source }}</td><td>{{ $load->total }}</td><td>{{ $load->loaded }}</td><td>{{ match ($load->source) {
    'dim_pencaker'=>'Tanggal registrasi tidak tersedia',
    'dim_perusahaan'=>'Lokasi kerja belum terpetakan',
    'dim_lowongan','fact_lowongan'=>'Kuota dan ID dari raw_data.raw_tb_lowongan · ekstraksi '.$all['jobs']->max('extracted'),
    'dim_pelatihan'=>'Termasuk program terjadwal',
    'fact_penempatan'=>$all['placements']->where('valid',false)->count().' di luar rentang lowongan atau tanpa lowongan yang sudah dibuka',
    'fact_peserta_pelatihan'=>$all['entries']->whereNotIn('program',$all['programs']->keys())->count().' tanpa program yang cocok',
    'fact_kasus_hi'=>'Tanggal penyelesaian tidak tersedia',
} }}</td></tr>
@endforeach
</tbody></table></div>
<details><summary>Definisi KPI dan batasan</summary>
<p>Kuota dihitung sekali per lowongan yang sudah dibuka saat ekstraksi. Pengisian menghitung penempatan antara tanggal buka dan tutup. Durasi memakai median selisih hari.</p>
<p>Kelulusan dihitung per pendaftaran dengan hasil akhir. Keterkaitan penempatan dihitung per orang tanpa menyimpulkan dampak pelatihan. Rasio kasus menggunakan pekerja tetap dan kontrak di semua perusahaan tercatat, termasuk yang tanpa kasus. Tanda — berarti ukuran tidak tersedia.</p></details>
</section>
@endsection
