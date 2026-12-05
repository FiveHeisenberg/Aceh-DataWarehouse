<style>
    .sda-card {
        border: 1px solid #e9edf1;
        border-radius: 12px;
        background: #fff;
    }

    .sda-kpi {
        border: 1px solid #e9edf1;
        border-radius: 12px;
        background: #fff;
        padding: 1rem 1.1rem;
        height: 100%;
    }

    .sda-kpi .kpi-label {
        font-size: .74rem;
        font-weight: 700;
        letter-spacing: .02em;
        text-transform: uppercase;
        color: #64748b;
    }

    .sda-kpi .kpi-value {
        font-size: 1.5rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
    }

    .sda-kpi .kpi-sub {
        font-size: .75rem;
        color: #94a3b8;
    }

    .sda-kpi .kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }

    .sda-chart {
        min-height: 300px;
    }

    .sda-scroll {
        max-height: 320px;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #c3c8d0 transparent;
    }

    .sda-scroll::-webkit-scrollbar { width: 8px; }
    .sda-scroll::-webkit-scrollbar-thumb { background: #c3c8d0; border-radius: 8px; }

    .sda-table th { font-size: .7rem; white-space: nowrap; text-transform: uppercase; letter-spacing: .02em; color: #64748b; }
    .sda-table td { font-size: .78rem; vertical-align: middle; }

    .sda-badge {
        display: inline-block;
        padding: .15rem .55rem;
        border-radius: 999px;
        font-size: .68rem;
        font-weight: 700;
        white-space: nowrap;
    }

    #petaSda,
    #petaTimbulan { height: 400px; border-radius: .5rem; background: #f8fafc; z-index: 1; }

    .sda-map-legend {
        background: rgba(255, 255, 255, .95);
        border: 1px solid #e5e7eb;
        border-radius: .5rem;
        padding: .5rem .65rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .1);
        font-size: .7rem;
        line-height: 1.6;
        color: #334155;
    }
    .sda-map-legend-title {
        font-weight: 700;
        font-size: .66rem;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #64748b;
        margin-bottom: .2rem;
    }
    .sda-map-legend-swatch {
        display: inline-block;
        width: .65rem;
        height: .65rem;
        border-radius: 2px;
        margin-right: .35rem;
    }

    /* Marker pin peta stasiun (bentuk tear-drop seperti referensi) */
    .sda-pin-marker {
        background: none;
        border: none;
    }
    .sda-pin-marker svg {
        display: block;
        filter: drop-shadow(0 2px 3px rgba(0, 0, 0, .35));
    }

    /* Tombol perbesar peta */
    .sda-expand-btn {
        width: 30px;
        height: 30px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #fff;
        color: #475569;
        font-size: 14px;
        line-height: 1;
        transition: background .15s, color .15s;
    }
    .sda-expand-btn:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    /* Mode peta diperbesar (fullscreen di dalam halaman) */
    .sda-card.sda-card-expanded {
        position: fixed;
        inset: 14px;
        z-index: 1310;
        display: flex;
        flex-direction: column;
        height: auto;
        max-height: none;
        margin: 0;
        box-shadow: 0 24px 70px rgba(15, 23, 42, .45);
    }
    .sda-card.sda-card-expanded #petaSda,
    .sda-card.sda-card-expanded #petaTimbulan {
        flex: 1 1 auto;
        height: auto !important;
        min-height: 0;
    }
    .sda-map-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, .55);
        z-index: 1300;
    }
    body.sda-map-lock {
        overflow: hidden;
    }
    @media (max-width: 575.98px) {
        .sda-card.sda-card-expanded { inset: 6px; }
    }

    .sda-empty {
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        background: #f8fafc;
        color: #64748b;
        font-size: .82rem;
        padding: 1.25rem;
        text-align: center;
    }

    .sda-note { font-size: .72rem; color: #94a3b8; }

    /* Filter cepat marker peta stasiun */
    .sda-map-filters {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
    }
    .sda-filter-btn {
        border: 0;
        background: transparent;
        color: #64748b;
        font-size: .72rem;
        font-weight: 600;
        line-height: 1;
        padding: 6px 10px;
        border-radius: 6px;
        transition: background .15s, color .15s, box-shadow .15s;
        white-space: nowrap;
    }
    .sda-filter-btn:hover { color: #0f172a; }
    .sda-filter-btn.is-active {
        background: #ffffff;
        color: #0e7c6b;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .12);
    }

    /* Rekap per wilayah — sama dengan komponen "Produksi Padi Per Wilayah"
       pada halaman Ekonomi Pangan > Pertanian. */
    .sec-title { font-weight: 700; font-size: 1.35rem; margin: 1.5rem 0 .75rem; }
    .prod-panel { background: #fafafa; border-radius: .5rem; padding: .35rem 1.25rem .6rem; }
    .tbl-prod { margin-bottom: 0; --bs-table-bg: transparent; }
    .tbl-prod thead th { font-weight: 700; font-size: .95rem; color: #111827; border-bottom: 1px solid #e5e7eb; padding: .9rem .5rem; }
    .tbl-prod tbody td { font-size: .95rem; color: #1f2937; border-bottom: 1px solid #ececec; padding: .85rem .5rem; }
    .tbl-prod tbody tr:last-child td { border-bottom: 0; }
    .tbl-prod th.num, .tbl-prod td.num { text-align: right; }

    /* =================================================================
       Drill-down modal (self-contained, tanpa Bootstrap JS).
       Dipakai oleh seluruh Donut Chart di modul SDA & Lingkungan.
       ================================================================= */
    #sdaDrillModal {
        position: fixed;
        inset: 0;
        z-index: 10050;
        background: rgba(15, 23, 42, 0.55);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    #sdaDrillModal.is-open { display: flex; }
    #sdaDrillModal .sda-drill-card {
        background: #fff;
        border-radius: 12px;
        width: 100%;
        max-width: 880px;
        max-height: 85vh;
        display: flex;
        flex-direction: column;
        box-shadow: 0 24px 70px rgba(15, 23, 42, 0.45);
        animation: sdaDrillIn 0.15s ease-out;
    }
    @keyframes sdaDrillIn {
        from { opacity: 0; transform: translateY(-10px) scale(0.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    #sdaDrillModal .sda-drill-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #eef1f4;
    }
    #sdaDrillModal .sda-drill-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        min-width: 0;
    }
    #sdaDrillModal .sda-drill-badge {
        font-size: 0.7rem;
        padding: 0.25rem 0.6rem;
        border-radius: 999px;
        font-weight: 700;
        color: #fff;
        white-space: nowrap;
    }
    #sdaDrillModal .sda-drill-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        line-height: 1;
        color: #64748b;
        cursor: pointer;
        padding: 0.25rem;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        flex: 0 0 auto;
        transition: background 0.15s, color 0.15s;
    }
    #sdaDrillModal .sda-drill-close:hover { background: #f1f5f9; color: #0f172a; }
    #sdaDrillModal .sda-drill-body { padding: 1rem 1.25rem; overflow-y: auto; flex: 1; }
    #sdaDrillModal .sda-drill-search {
        width: 100%;
        padding: 0.5rem 0.75rem;
        font-size: 0.85rem;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        margin-bottom: 0.75rem;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    #sdaDrillModal .sda-drill-search:focus {
        outline: none;
        border-color: #0e7c6b;
        box-shadow: 0 0 0 3px rgba(14, 124, 107, 0.15);
    }
    #sdaDrillModal .sda-drill-table-wrap { max-height: 55vh; overflow: auto; }
    #sdaDrillModal table { width: 100%; margin-bottom: 0; border-collapse: collapse; }
    #sdaDrillModal th {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.02em;
        color: #64748b;
        font-weight: 700;
        background: #f8fafc;
        border-bottom: 1px solid #eef1f4;
        white-space: nowrap;
        padding: 0.5rem;
        text-align: left;
        position: sticky;
        top: 0;
        z-index: 1;
    }
    #sdaDrillModal td {
        font-size: 0.8rem;
        color: #1f2937;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        padding: 0.5rem;
    }
    #sdaDrillModal tbody tr:hover td { background: #f8fafc; }
    #sdaDrillModal .sda-drill-count { font-size: 0.75rem; color: #94a3b8; margin-top: 0.5rem; }

    /* Cursor pointer untuk seluruh donut chart yang bisa diklik. */
    #chartStatusMutuAir .apexcharts-pie-area,
    #chartStatusMutuAir .apexcharts-legend-series,
    #chartStatusMutuUdara .apexcharts-pie-area,
    #chartStatusMutuUdara .apexcharts-legend-series,
    #chartKomposisiSampah .apexcharts-pie-area,
    #chartKomposisiSampah .apexcharts-legend-series,
    #chartStatusBidang .apexcharts-pie-area,
    #chartStatusBidang .apexcharts-legend-series,
    #chartDokumen .apexcharts-pie-area,
    #chartDokumen .apexcharts-legend-series,
    #chartProporsiLahan .apexcharts-pie-area,
    #chartProporsiLahan .apexcharts-legend-series {
        cursor: pointer;
    }
</style>
