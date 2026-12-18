<section class="tk-panel"><h2>{{ $heading }}</h2><small>{{ $caption ?? '' }}</small>
@forelse($series as $label=>$amount)
<div class="tk-bar"><span>{{ $label ?: 'Lainnya' }}</span><div><div style="width:{{ 100*$amount/max(1,$series->max()) }}%"></div></div><b>{{ $amount }}</b></div>
@empty <p>Belum ada data untuk pilihan ini.</p>
@endforelse
</section>
