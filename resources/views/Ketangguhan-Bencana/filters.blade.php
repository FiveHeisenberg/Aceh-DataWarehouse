@php
    $fields = [
        'tahun' => ['Tahun kejadian', 'Semua tahun'],
        'wilayah' => ['Kabupaten/Kota', 'Semua wilayah'],
        'jenis' => ['Jenis bencana', 'Semua jenis'],
        'keparahan' => ['Keparahan', 'Semua tingkat'],
        'status' => ['Status tanggap', 'Semua status'],
    ];
@endphp
<form class="disaster-filters" method="get" action="{{ url()->current() }}" aria-label="Filter kejadian">
    @foreach ($fields as $key => [$label, $placeholder])
        <label>{{ $label }}
            <select name="{{ $key }}">
                <option value="">{{ $placeholder }}</option>
                @foreach ($filters['options'][$key] as $option)
                    <option value="{{ $option }}" @selected(($filters['active'][$key] ?? '') === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>
        </label>
    @endforeach
    <button type="submit">Terapkan</button>
    <a href="{{ url()->current() }}">Atur ulang</a>
</form>
<div class="disaster-summary">
    <strong>{{ $filters['count'] }} kejadian</strong>
    <span>Data dimuat {{ $filters['posisi'] }}</span>
    @if ($filters['count'] && !request()->routeIs('ketangguhan-bencana.daftar-kejadian','ketangguhan-bencana.kejadian-dampak'))
        <a href="{{ route('ketangguhan-bencana.daftar-kejadian', $filters['active']) }}">Lihat daftar kejadian ›</a>
    @endif
</div>
