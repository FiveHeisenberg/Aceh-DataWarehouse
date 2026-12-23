{{-- Panel temuan utama. Parameter: $insight = [[ikon, warna, teks HTML], ...] --}}
@if (! empty($insight))
<div class="ds-card ds-insight mb-3">
    <div class="ds-card-head">
        <div>
            <h2 class="ds-card-title"><i class="bi bi-lightbulb-fill" style="color:#d4a017"></i> Temuan Utama</h2>
            <div class="ds-card-sub">Dihitung otomatis dari data yang tampil di halaman ini</div>
        </div>
    </div>
    <ul>
        @foreach ($insight as [$ikon, $warna, $teks])
            <li><i class="bi {{ $ikon }}" style="background: {{ $warna }}"></i><span>{!! $teks !!}</span></li>
        @endforeach
    </ul>
</div>
@endif
