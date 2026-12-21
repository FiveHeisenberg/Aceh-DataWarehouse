<style>
    /* ===== Perencanaan — Visual-First Executive Dashboard ===== */
    /* Typography & spacing konsisten dengan SDA & Ekonomi Pangan */

    .prc-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: .75rem;
    }

    .prc-card-title {
        font-weight: 700;
        font-size: 1.15rem;
        color: #0f172a;
        margin: 0;
    }

    .prc-card-sub {
        font-size: .8rem;
        color: #94a3b8;
        margin-top: .15rem;
    }

    .prc-kpi {
        border: 1px solid #e9edf1;
        border-radius: .75rem;
        padding: .75rem 1rem .8rem;
        background: #fff;
        height: 100%;
    }

    .prc-note {
        font-size: .75rem;
        font-weight: 600;
        color: #94a3b8;
        white-space: nowrap;
    }

    /* Card dengan isi chart yang mengisi tinggi kartu (hindari ruang kosong) */
    .prc-card-flex {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
    }

    /* Donut split: kanvas kiri + daftar rincian kanan */
    .prc-donut-split {
        display: grid;
        grid-template-columns: 1.05fr 1fr;
        align-items: center;
        gap: 16px;
        width: 100%;
    }

    .prc-donut-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-width: 0;
    }

    .prc-donut-row {
        cursor: pointer;
        border-radius: 6px;
        padding: 4px 6px;
        transition: background .15s;
    }
    .prc-donut-row:hover,
    .prc-donut-row:focus-visible {
        background: #f1f5f9;
        outline: none;
    }

    .prc-donut-row-head {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: .8rem;
        line-height: 1.2;
    }

    .prc-donut-dot {
        width: 10px;
        height: 10px;
        border-radius: 999px;
        flex: 0 0 auto;
    }

    .prc-donut-name {
        color: #0f172a;
        font-weight: 600;
        white-space: nowrap;
    }

    .prc-donut-count {
        margin-left: auto;
        font-size: .74rem;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
    }

    .prc-donut-pct {
        font-size: .72rem;
        color: #64748b;
        min-width: 46px;
        text-align: right;
        white-space: nowrap;
    }

    .prc-donut-track {
        height: 5px;
        border-radius: 99px;
        background: #eef2f6;
        overflow: hidden;
        margin-top: 4px;
    }

    .prc-donut-fill {
        height: 100%;
        border-radius: 99px;
        transition: width .3s;
    }

    /* Insight strip ringkas di bawah donut */
    .prc-insight-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 10px 24px;
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        padding: 10px 14px;
    }

    .prc-insight-item {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px 8px;
        font-size: .78rem;
        min-width: 0;
    }
    .prc-insight-dot {
        width: 9px;
        height: 9px;
        border-radius: 999px;
        flex: 0 0 auto;
    }
    .prc-insight-label {
        font-weight: 700;
        color: #0f172a;
    }
    .prc-insight-value {
        font-weight: 700;
        color: #0E7C6B;
    }
    .prc-insight-hint {
        font-size: .7rem;
        color: #94a3b8;
    }

    @media (max-width: 991.98px) {
        .prc-donut-split {
            grid-template-columns: 1fr;
        }
    }

    /* Rekapitulasi kinerja per SKPA */
    .prc-rekap-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 10px;
    }

    .prc-filter-pills {
        display: inline-flex;
        gap: 4px;
        background: #f1f5f9;
        border-radius: 999px;
        padding: 3px;
    }

    .prc-filter-pills .prc-pill {
        background: transparent;
        color: #475569;
        padding: .3rem .8rem;
        font-weight: 600;
        font-size: .76rem;
        box-shadow: none;
    }
    .prc-filter-pills .prc-pill:hover { color: #0f172a; }
    .prc-filter-pills .prc-pill.is-active {
        background: #0E7C6B;
        color: #fff;
        box-shadow: 0 1px 2px rgba(14, 124, 107, .35);
    }
    .prc-filter-pills .prc-pill.is-active:hover { color: #fff; }

    .prc-table-wrap { overflow-x: auto; }

    .prc-rekap-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: .82rem;
    }
    .prc-rekap-table thead th {
        background: #f8fafc;
        border-bottom: 1px solid #e9edf1;
        color: #64748b;
        font-size: .66rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        padding: 8px 10px;
        white-space: nowrap;
    }
    .prc-rekap-table thead th:first-child { border-top-left-radius: 8px; }
    .prc-rekap-table thead th:last-child { border-top-right-radius: 8px; }
    .prc-rekap-table tbody td {
        border-bottom: 1px solid #f1f5f9;
        padding: 9px 10px;
        vertical-align: middle;
        color: #334155;
    }
    .prc-rekap-table tbody tr:last-child td { border-bottom: none; }
    .prc-rekap-table tbody tr:hover { background: #f8fafc; }

    .prc-rekap-nama {
        color: #0f172a;
        font-weight: 600;
        line-height: 1.3;
    }
    .prc-rekap-bidang {
        color: #94a3b8;
        font-size: .7rem;
        line-height: 1.3;
    }
    .prc-rekap-jumlah {
        display: inline-block;
        min-width: 26px;
        padding: 2px 8px;
        border-radius: 999px;
        background: #eef2f6;
        color: #334155;
        font-size: .74rem;
        font-weight: 700;
    }
    .prc-rekap-pagu {
        color: #0f172a;
        font-weight: 700;
        white-space: nowrap;
    }
    .prc-rekap-skor {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .prc-rekap-skor-val {
        color: #0f172a;
        font-weight: 700;
        min-width: 40px;
    }
    .prc-rekap-track {
        flex: 1;
        height: 5px;
        border-radius: 99px;
        background: #eef2f6;
        overflow: hidden;
    }
    .prc-rekap-fill {
        height: 100%;
        border-radius: 99px;
        transition: width .3s;
    }
    .prc-badge-tindak {
        background: #eef2f6;
        color: #475569;
    }

    /* Portfolio table additions */
    .prc-rekap-table thead th {
        background: #f8fafc;
        border-bottom: 1px solid #e9edf1;
        color: #64748b;
        font-size: .66rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        padding: 8px 10px;
        white-space: nowrap;
    }

    .prc-kpi .kpi-label {
        font-size: .72rem;
        font-weight: 600;
        color: #111827;
        text-transform: none;
        letter-spacing: .01em;
    }

    .prc-kpi .kpi-value {
        font-size: 1.7rem;
        font-weight: 800;
        line-height: 1.2;
        color: #0f172a;
    }

    .prc-kpi .kpi-sub {
        font-size: .72rem;
        color: #64748b;
        margin-top: .15rem;
    }

    .prc-chart {
        min-height: 300px;
    }

    .prc-chart-sm {
        min-height: 240px;
    }

    .prc-chart-lg {
        min-height: 380px;
    }

    .prc-empty {
        border: 1px dashed #cbd5e1;
        border-radius: .5rem;
        background: #f8fafc;
        color: #64748b;
        font-size: .85rem;
        padding: 1.5rem;
        text-align: center;
    }

    .prc-pill {
        border: none;
        border-radius: 999px;
        padding: .35rem .85rem;
        font-size: .8rem;
        font-weight: 700;
        color: #fff;
        transition: opacity .2s, filter .2s;
        display: inline-flex;
        align-items: center;
        gap: .3rem;
    }

    .prc-pill svg { width: 14px; height: 14px; stroke: #fff; fill: none; stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
    .prc-pill.off { opacity: .4; filter: grayscale(.4); }
    .prc-pill.off svg { visibility: hidden; }

    .prc-badge {
        display: inline-block;
        padding: .15rem .55rem;
        border-radius: 999px;
        font-size: .7rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .prc-status {
        display: inline-block;
        padding: .15rem .55rem;
        border-radius: 999px;
        font-size: .7rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .prc-status-berjalan { background: #d1fae5; color: #065f46; }
    .prc-status-terkendala { background: #fdecec; color: #c0503b; }
    .prc-status-belum { background: #eef2f6; color: #64748b; }
    .prc-status-selesai { background: #d1fae5; color: #065f46; }

    .sec-title {
        font-weight: 700;
        font-size: 1.35rem;
        color: #0f172a;
        margin: 1.5rem 0 .75rem;
    }

    /* Map legend */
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

    /* Expand map button */
    .prc-expand-btn {
        width: 30px;
        height: 30px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
        border-radius: .5rem;
        background: #fff;
        color: #475569;
        font-size: 14px;
        line-height: 1;
        transition: background .15s, color .15s;
    }
    .prc-expand-btn:hover { background: #f1f5f9; color: #0f172a; }

    /* Map container — clean, contained, no overflow */
    #petaPerencanaan {
        height: 330px;
        border-radius: .625rem;
        background: #edf3f1;
        overflow: hidden;
        position: relative;
        z-index: 1;
    }
    .prc-map-wrap { position: relative; }

    /* Drill-down modal — hidden by default, only shows on .is-open */
    .prc-drill-card {
        position: fixed;
        inset: 0;
        z-index: 9999;
        background: rgba(15, 23, 42, .5);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
    }
    .prc-drill-card.is-open { display: flex; }

    .prc-drill-card-inner {
        background: #fff;
        border-radius: .75rem;
        box-shadow: 0 24px 70px rgba(15, 23, 42, .45);
        width: 100%;
        max-width: 820px;
        max-height: 80vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .prc-drill-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: .75rem 1rem;
        border-bottom: 1px solid #e5e7eb;
    }
    .prc-drill-title { font-weight: 700; font-size: 1rem; color: #0f172a; margin: 0; }
    .prc-drill-badge {
        display: inline-block;
        padding: .15rem .55rem;
        border-radius: 999px;
        font-size: .7rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .prc-drill-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        line-height: 1;
        color: #94a3b8;
        cursor: pointer;
    }
    .prc-drill-close:hover { color: #0f172a; }
    .prc-drill-body { padding: 1rem; overflow: auto; max-height: calc(80vh - 60px); }
    .prc-drill-search {
        width: 100%;
        padding: .5rem .75rem;
        border: 1px solid #e5e7eb;
        border-radius: .5rem;
        font-size: .8rem;
        margin-bottom: .75rem;
    }
    .prc-drill-search:focus { outline: none; border-color: #0d7a5f; box-shadow: 0 0 0 2px rgba(13, 122, 95, .15); }
    .prc-drill-table-wrap { overflow-x: auto; }
    .prc-drill-table-wrap table { width: 100%; border-collapse: collapse; font-size: .8rem; }
    .prc-drill-table-wrap th, .prc-drill-table-wrap td { padding: .5rem .75rem; text-align: left; border-bottom: 1px solid #eef1f4; }
    .prc-drill-table-wrap th { background: #f8fafc; font-weight: 600; color: #475569; }
    .prc-drill-count { margin-top: .5rem; font-size: .75rem; color: #94a3b8; }

    /* Mode peta diperbesar (fullscreen di dalam halaman) */
    .prc-map-card.is-fullscreen {
        position: fixed;
        inset: 0;
        z-index: 9998;
        background: #ffffff;
        display: flex;
        flex-direction: column;
        padding: 16px;
        margin: 0;
        border-radius: 0;
    }
    .prc-map-card.is-fullscreen .prc-map-wrap {
        flex: 1 1 auto;
        display: flex;
        min-height: 0;
    }
    .prc-map-card.is-fullscreen .prc-map {
        flex: 1 1 auto;
        width: 100%;
        height: calc(100vh - 80px) !important;
        min-height: 500px;
        border-radius: .5rem;
    }
    body.prc-map-lock { overflow: hidden; }

    /* Grid overflow prevention */
    .row.g-3 > [class*="col-"], .row.g-4 > [class*="col-"], .row.g-5 > [class*="col-"] {
        min-width: 0;
    }
    .prc-card { min-width: 0; }

    /* Filter pills container */
    .prc-filter-pills {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
    }
    .prc-filter-label {
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .04em;
        color: #94a3b8;
        text-transform: uppercase;
        margin-right: .25rem;
    }

    /* Scrollable tables */
    .prc-scroll {
        max-height: 55vh;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #c3c8d0 transparent;
    }
    .prc-scroll::-webkit-scrollbar { width: 8px; }
    .prc-scroll::-webkit-scrollbar-thumb { background: #c3c8d0; border-radius: 8px; }
</style>