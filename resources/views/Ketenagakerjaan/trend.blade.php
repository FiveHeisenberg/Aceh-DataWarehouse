@php
    $quarter = fn($date)=>substr($date,0,4).' T'.ceil((int)substr($date,5,2)/3);
    $lines = collect($sources)->map(fn($spec)=>$spec[0]->whereNotNull('date')->groupBy(fn($r)=>$quarter($r->date))->map(fn($group)=>$spec[1] ? $group->sum($spec[1]) : $group->count()));
    $ticks = $lines->flatMap(fn($line)=>$line->keys())->unique()->sort()->values();
    $datasets = $lines->map(fn($line,$label)=>['label'=>$label,'data'=>$ticks->map(fn($tick)=>$line->get($tick))])->values();
@endphp
<section class="tk-panel"><h2>{{ $market ? 'Kuota Dibuka dan Penempatan' : 'Kasus Dilaporkan' }} per Triwulan</h2>
<small>Triwulan dengan catatan · periode terakhir dapat belum lengkap</small>
@if($ticks->count())<div style="height:270px"><canvas id="tk-trend"></canvas></div>
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('tk-trend'),{
    type: @js($market?'line':'bar'),
    data:{labels:@js($ticks),datasets:@js($datasets).map((d,i)=>{
        const color=['#2b4c7e','#148577','#8360ae','#c5799b'][i%4];
        return {...d,backgroundColor:color,borderColor:color,pointRadius:5};
    })},
    options:{maintainAspectRatio:false,scales:{x:{stacked:@js(!$market)},y:{stacked:@js(!$market),beginAtZero:true}},plugins:{legend:{position:'bottom'}}}
});
</script>
@endpush
@else<p>Belum ada data.</p>@endif</section>
