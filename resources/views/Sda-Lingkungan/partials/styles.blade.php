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
    #petaTimbulan { height: 320px; border-radius: .5rem; background: #f8fafc; z-index: 1; }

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
</style>
