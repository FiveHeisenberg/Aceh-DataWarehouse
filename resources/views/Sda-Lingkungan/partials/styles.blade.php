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
</style>
