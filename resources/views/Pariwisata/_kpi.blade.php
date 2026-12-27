{{-- Kartu KPI. Parameter: $ikon, $warna, $warnaBg, $label, $nilai, $ket, opsional $persen (0-100) --}}
<div class="ds-kpi" style="--c: {{ $warna }}; --cb: {{ $warnaBg }}">
    <div class="ds-ico"><i class="bi {{ $ikon }}"></i></div>
    <div class="ds-body">
        <div class="ds-lbl">{{ $label }}</div>
        <div class="ds-val">{{ $nilai }}</div>
        <div class="ds-sub">{!! $ket !!}</div>
        @isset($persen)
            <div class="ds-prog"><span style="width: {{ max(0, min(100, (float) $persen)) }}%"></span></div>
        @endisset
    </div>
</div>
