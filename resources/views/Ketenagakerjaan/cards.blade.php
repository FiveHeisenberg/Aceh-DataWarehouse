<div class="tk-cards">
@foreach($cards as [$label,$value,$desc])
<section class="tk-panel"><i class="bi bi-{{ ['box','buildings','check-circle','people','graph-up'][$loop->index % 5] }}"></i>
<span>{{ $label }}</span><strong>{{ $value ?? '—' }}</strong><small>{{ $desc }}</small></section>
@endforeach
</div>
