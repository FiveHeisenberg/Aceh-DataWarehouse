{{-- Header halaman + navigasi modul Dinas Kebudayaan dan Pariwisata (Disbudpar) Aceh.
     Parameter: $judul, $deskripsi; opsional $daftarTahun & $tahun (filter tahun), $labelTahun --}}
<div class="ds-hero">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div style="position:relative;z-index:1">
            <div class="ds-eyebrow"><i class="bi bi-compass me-1"></i> Dinas Kebudayaan dan Pariwisata Aceh &middot; Aceh Data Warehouse</div>
            <h1>{{ $judul }}</h1>
            <p>{{ $deskripsi }}</p>
            <div class="ds-gold-line"></div>
        </div>
        <div class="ds-hero-side">
            @if (isset($daftarTahun) && $daftarTahun->isNotEmpty())
                <form method="GET">
                    @foreach (request()->except('tahun') as $k => $v)
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endforeach
                    <label class="form-label d-block">{{ $labelTahun ?? 'Tahun' }}</label>
                    <select name="tahun" class="form-select" onchange="this.form.submit()">
                        @foreach ($daftarTahun as $t)
                            <option value="{{ $t }}" @selected($t == $tahun)>{{ $t }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
            <div class="ds-meta"><i class="bi bi-database me-1"></i> Sumber: Aceh Data Warehouse &middot; diperbarui {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
        </div>
    </div>
</div>

<nav class="ds-tabs">
    @foreach ([
        'pariwisata.ringkasan' => ['bi-grid-1x2-fill', 'Ringkasan'],
        'pariwisata.kunjungan' => ['bi-airplane-fill', 'Kunjungan & Pemasaran'],
        'pariwisata.destinasi' => ['bi-geo-alt-fill', 'Destinasi & Akomodasi'],
        'pariwisata.kebudayaan' => ['bi-bank', 'Kebudayaan'],
        'pariwisata.ekraf' => ['bi-palette-fill', 'Ekonomi Kreatif'],
    ] as $rute => [$ikon, $teks])
        <a href="{{ route($rute) }}" class="{{ request()->routeIs($rute) ? 'active' : '' }}"><i class="bi {{ $ikon }}"></i> {{ $teks }}</a>
    @endforeach
</nav>
