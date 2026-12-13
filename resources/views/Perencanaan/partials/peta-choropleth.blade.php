{{--
    Partial: peta choropleth Perencanaan (Leaflet + GeoJSON 23 kab/kota Aceh).

    Kartu tunggal `.prc-card` — judul, subjudul, badge, dan tombol perbesar
    berada dalam satu header (tanpa card-in-card). Samakan dengan kartu peta
    di SDA & Lingkungan > Kualitas Air & Udara.

    Pemakaian dari view Perencanaan:

        @include('Perencanaan.partials.peta-choropleth', [
            'skorPerKabupaten' => $skorPerKabupaten,
            'judul'    => 'Sebaran Skor Evaluasi per Kabupaten/Kota',
            'subtitle' => 'Rata-rata skor capaian kinerja',
            'mapId'    => 'petaPerencanaan',
            'tahun'    => $tahun,
        ])
--}}
@php
    $skorPerKabupaten = $skorPerKabupaten ?? [];
    $judul = $judul ?? 'Peta Sebaran Skor Kabupaten/Kota';
    $subtitle = $subtitle ?? 'Skor gabungan capaian indikator perencanaan';
    $mapId = $mapId ?? 'petaPerencanaan';
    $dataId = $mapId . '-data';
    $tahun = $tahun ?? 2026;
    $kabupatenTerisi = collect($skorPerKabupaten)->filter(fn ($row) => is_numeric($row['skor'] ?? null))->count();
@endphp

@once
    @push('styles')
        <style>
            .prc-map-title {
                font-weight: 700;
                font-size: 1.15rem;
                color: #0f172a;
                margin: 0;
            }
            .prc-map-sub {
                font-size: .8rem;
                color: #94a3b8;
                margin: .15rem 0 0;
            }
            .prc-map-legend {
                background: rgba(255, 255, 255, .95);
                border: 1px solid #e5e7eb;
                border-radius: .5rem;
                padding: .5rem .65rem;
                box-shadow: 0 1px 3px rgba(0, 0, 0, .1);
                font-size: .7rem;
                line-height: 1.6;
                color: #334155;
            }
            .prc-map-legend-title {
                font-weight: 700;
                font-size: .68rem;
                text-transform: uppercase;
                letter-spacing: .03em;
                color: #64748b;
                margin-bottom: .3rem;
            }
            .prc-map-legend-row {
                display: flex;
                align-items: center;
                gap: .375rem;
            }
            .prc-map-swatch {
                display: inline-block;
                width: .65rem;
                height: .65rem;
                border-radius: 2px;
            }
        </style>
    @endpush
@endonce

<div class="prc-card prc-map-card p-3 h-100">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
        <div>
            <h6 class="prc-map-title">{{ $judul }}</h6>
            <p class="prc-map-sub">{{ $subtitle }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="prc-note">{{ $tahun }} &middot; {{ $kabupatenTerisi }} dari 23 kabupaten/kota</span>
            @if ($kabupatenTerisi > 0)
                <button type="button" class="prc-expand-btn" data-map-expand="{{ $mapId }}"
                        title="Perbesar peta" aria-label="Perbesar peta">
                    <i class="bi bi-arrows-fullscreen"></i>
                </button>
            @endif
        </div>
    </div>

    <div class="prc-map-wrap">
        <div id="{{ $mapId }}"
             class="prc-map"
             data-prc-map
             data-geojson="{{ asset('js/Penduduk/aceh-kabupaten.geojson') }}"
             data-source="{{ $dataId }}"></div>

        <div class="prc-map-legend" style="position: absolute; right: 12px; bottom: 12px; z-index: 10;">
            <div class="prc-map-legend-title">Skor Evaluasi</div>
            <div class="prc-map-legend-row">
                <span class="prc-map-swatch" style="background:#0D7A5F"></span>
                <span>Sangat Tinggi</span>
            </div>
            <div class="prc-map-legend-row">
                <span class="prc-map-swatch" style="background:#2A9D8F"></span>
                <span>Tinggi</span>
            </div>
            <div class="prc-map-legend-row">
                <span class="prc-map-swatch" style="background:#F59E0B"></span>
                <span>Sedang</span>
            </div>
            <div class="prc-map-legend-row">
                <span class="prc-map-swatch" style="background:#E06D53"></span>
                <span>Rendah</span>
            </div>
            <div class="prc-map-legend-row">
                <span class="prc-map-swatch" style="background:#CBD5E1"></span>
                <span>Tanpa data</span>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="{{ $dataId }}">{!! json_encode($skorPerKabupaten, JSON_UNESCAPED_UNICODE) !!}</script>

@once
    @push('scripts')
        <script src="{{ asset('js/Perencanaan/perencanaan-map.js') }}"></script>
    @endpush
@endonce
