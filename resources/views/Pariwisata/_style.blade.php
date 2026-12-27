{{-- Gaya bersama dashboard Pariwisata, Kebudayaan & Ekraf Aceh. Salinan gaya Dinsos/Fiskal + komponen pariwisata (pw-). --}}
<style>
    :root {
        --ds-navy: #0a3d62; --ds-teal: #0f766e; --ds-gold: #d4a017;
        --ds-ink: #0f172a; --ds-muted: #64748b; --ds-line: #e2e8f0;
    }
    .ds-wrap { padding: 1rem 1.25rem 2rem; }

    /* Header utama */
    .ds-hero { position: relative; overflow: hidden; border-radius: 1rem; color: #fff; padding: 1.5rem 1.75rem;
        background: linear-gradient(120deg, #072f4d 0%, #0a4b78 45%, #0f766e 100%); box-shadow: 0 10px 30px -12px rgba(10,61,98,.55); }
    .ds-hero::before, .ds-hero::after { content: ''; position: absolute; border-radius: 50%; background: rgba(255,255,255,.06); pointer-events: none; }
    .ds-hero::before { width: 320px; height: 320px; right: -80px; top: -140px; }
    .ds-hero::after { width: 200px; height: 200px; right: 180px; bottom: -120px; }
    .ds-hero .ds-eyebrow { font-size: .72rem; letter-spacing: .14em; text-transform: uppercase; opacity: .8; font-weight: 600; }
    .ds-hero h1 { font-size: 1.65rem; font-weight: 800; margin: .25rem 0 .35rem; letter-spacing: -.01em; color: #fff; }
    .ds-hero p { margin: 0; opacity: .88; font-size: .9rem; max-width: 760px; }
    .ds-hero .ds-gold-line { width: 56px; height: 4px; border-radius: 2px; background: var(--ds-gold); margin-top: .9rem; }
    .ds-hero .ds-hero-side { position: relative; z-index: 1; min-width: 220px; }
    .ds-hero .form-label { font-size: .72rem; font-weight: 600; opacity: .85; margin-bottom: .25rem; }
    .ds-hero .form-select { background-color: rgba(255,255,255,.14); color: #fff; border-color: rgba(255,255,255,.4); font-weight: 600;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23ffffff' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e"); }
    .ds-hero .form-select option { color: var(--ds-ink); }
    .ds-hero .ds-meta { font-size: .72rem; opacity: .8; margin-top: .5rem; }

    /* Navigasi antarhalaman */
    .ds-tabs { display: flex; flex-wrap: wrap; gap: .5rem; margin: 1rem 0 1.25rem; }
    .ds-tabs a { display: inline-flex; align-items: center; gap: .45rem; padding: .55rem 1rem; border-radius: 999px; font-size: .85rem;
        font-weight: 600; color: #334155; background: #fff; border: 1px solid var(--ds-line); text-decoration: none; transition: all .15s; }
    .ds-tabs a:hover { border-color: var(--ds-teal); color: var(--ds-teal); }
    .ds-tabs a.active { background: var(--ds-navy); border-color: var(--ds-navy); color: #fff; box-shadow: 0 4px 12px -4px rgba(10,61,98,.6); }

    /* Kartu KPI */
    .ds-kpi { position: relative; background: #fff; border: 1px solid var(--ds-line); border-radius: .9rem; padding: 1rem 1.1rem; height: 100%;
        display: flex; gap: .85rem; align-items: flex-start; overflow: hidden; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
    .ds-kpi::after { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--c, #0f766e); }
    .ds-kpi .ds-ico { flex: 0 0 44px; height: 44px; border-radius: .75rem; display: grid; place-items: center; font-size: 1.25rem;
        color: var(--c, #0f766e); background: var(--cb, #e0f2f1); }
    .ds-kpi .ds-body { min-width: 0; flex: 1; }
    .ds-kpi .ds-lbl { font-size: .68rem; font-weight: 700; letter-spacing: .04em; color: var(--ds-muted); text-transform: uppercase; }
    .ds-kpi .ds-val { font-size: 1.4rem; font-weight: 800; color: var(--ds-ink); line-height: 1.2; margin: .1rem 0; word-break: break-word; }
    .ds-kpi .ds-sub { font-size: .75rem; color: var(--ds-muted); }
    .ds-kpi .ds-prog { height: 6px; background: #eef2f7; border-radius: 99px; overflow: hidden; margin-top: .45rem; }
    .ds-kpi .ds-prog > span { display: block; height: 100%; background: var(--c, #0f766e); border-radius: 99px; }

    /* Kartu konten */
    .ds-card { background: #fff; border: 1px solid var(--ds-line); border-radius: .9rem; padding: 1.1rem 1.2rem; height: 100%;
        box-shadow: 0 1px 2px rgba(15,23,42,.04); }
    .ds-card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: .75rem; margin-bottom: .5rem; }
    .ds-card-title { font-size: 1rem; font-weight: 700; color: var(--ds-ink); margin: 0; display: flex; align-items: center; gap: .5rem; }
    .ds-card-title i { color: var(--ds-teal); }
    .ds-card-sub { font-size: .76rem; color: var(--ds-muted); margin-top: .15rem; }
    .ds-chip { display: inline-block; font-size: .72rem; font-weight: 700; padding: .25rem .65rem; border-radius: 999px;
        background: #e0f2f1; color: var(--ds-teal); white-space: nowrap; }
    .ds-chip.red { background: #fee2e2; color: #b91c1c; }
    .ds-chip.amber { background: #fef3c7; color: #b45309; }
    .ds-section { display: flex; align-items: center; gap: .6rem; margin: 1.75rem 0 .85rem; font-size: 1.05rem; font-weight: 800; color: var(--ds-navy); }
    .ds-section::before { content: ''; width: 5px; height: 1.2rem; border-radius: 3px; background: var(--ds-gold); }
    .ds-section small { font-weight: 500; color: var(--ds-muted); font-size: .78rem; }

    /* Temuan utama */
    .ds-insight { background: linear-gradient(180deg, #fffdf4, #fff 60%); border: 1px solid #f1e2ad; }
    .ds-insight ul { list-style: none; padding: 0; margin: 0; display: grid; gap: .7rem; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); }
    .ds-insight li { display: flex; gap: .65rem; align-items: flex-start; font-size: .86rem; color: #1e293b; line-height: 1.5; }
    .ds-insight li > i { flex: 0 0 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; font-size: .9rem; color: #fff; }

    /* Tabel */
    .ds-table thead th { font-size: .72rem; text-transform: uppercase; letter-spacing: .03em; color: var(--ds-muted);
        background: #f8fafc; border-bottom: 1px solid var(--ds-line); white-space: nowrap; }
    .ds-table tbody td { font-size: .86rem; vertical-align: middle; padding-top: .65rem; padding-bottom: .65rem; }
    .ds-rank { display: inline-grid; place-items: center; width: 26px; height: 26px; border-radius: 50%; font-size: .75rem; font-weight: 700;
        background: #eef2f7; color: #334155; }
    .ds-rank.top { background: var(--ds-navy); color: #fff; }
    .dw-bar { height: .5rem; background: #eef2f7; border-radius: 1rem; overflow: hidden; min-width: 80px; }
    .dw-bar > span { display: block; height: 100%; border-radius: 1rem; }
    .ds-note { font-size: .72rem; color: var(--ds-muted); }
    .ds-scroll { max-height: 520px; overflow-y: auto; }

    /* Arus APBA: pendapatan - belanja - pembiayaan */
    .fs-flow { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: .75rem; }
    .fs-flow-item { position: relative; border-radius: .8rem; padding: .9rem 1rem; background: var(--fb, #f1f5f9); border: 1px solid rgba(15,23,42,.06); }
    .fs-flow-item .fs-flow-lbl { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--fc, #334155); }
    .fs-flow-item .fs-flow-val { font-size: 1.15rem; font-weight: 800; color: var(--ds-ink); margin-top: .15rem; }
    .fs-flow-item .fs-flow-sub { font-size: .72rem; color: var(--ds-muted); }
    .fs-flow-op { position: absolute; left: -.7rem; top: 50%; transform: translateY(-50%); width: 1.3rem; height: 1.3rem; border-radius: 50%;
        background: #fff; border: 1px solid var(--ds-line); display: grid; place-items: center; font-size: .75rem; font-weight: 800; color: var(--ds-muted); }

    /* Batas rasio (mis. belanja pegawai maks 30%) */
    .fs-meter { position: relative; height: 14px; border-radius: 99px; background: #eef2f7; overflow: visible; margin: .6rem 0 1.4rem; }
    .fs-meter > span { display: block; height: 100%; border-radius: 99px; }
    .fs-meter .fs-limit { position: absolute; top: -5px; bottom: -5px; width: 3px; border-radius: 2px; background: #0f172a; }
    .fs-meter .fs-limit-lbl { position: absolute; top: 18px; transform: translateX(-50%); font-size: .68rem; font-weight: 700; color: #0f172a; white-space: nowrap; }

    /* Linimasa kebijakan Dana Otsus */
    .fs-timeline { display: flex; gap: .5rem; flex-wrap: wrap; }
    .fs-timeline .fs-phase { flex: 1 1 180px; border-radius: .8rem; padding: .85rem 1rem; color: #fff; }
    .fs-timeline .fs-phase b { display: block; font-size: 1.3rem; }
    .fs-timeline .fs-phase small { opacity: .9; }
    .fs-empty { padding: 2.5rem 1rem; text-align: center; color: var(--ds-muted); font-size: .9rem; }
    .fs-empty i { font-size: 2rem; display: block; margin-bottom: .5rem; color: #94a3b8; }

    /* ---- komponen khusus pariwisata ---- */
    .pw-note { display: flex; gap: .6rem; align-items: flex-start; background: #f0f9ff; border: 1px solid #bae6fd; color: #075985;
        border-radius: .8rem; padding: .75rem 1rem; font-size: .84rem; }
    .pw-note i { font-size: 1.1rem; }
    .pw-bidang { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: .75rem; }
    .pw-bidang a { display: block; text-decoration: none; border-radius: .9rem; padding: 1rem 1.1rem; color: #fff; position: relative; overflow: hidden; }
    .pw-bidang a::after { content: ''; position: absolute; width: 140px; height: 140px; border-radius: 50%; right: -40px; bottom: -60px; background: rgba(255,255,255,.1); }
    .pw-bidang .pw-b-ico { font-size: 1.5rem; opacity: .9; }
    .pw-bidang .pw-b-lbl { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; opacity: .85; margin-top: .35rem; }
    .pw-bidang .pw-b-val { font-size: 1.45rem; font-weight: 800; line-height: 1.2; }
    .pw-bidang .pw-b-sub { font-size: .78rem; opacity: .9; }
    .pw-bidang .pw-b-go { font-size: .76rem; font-weight: 700; margin-top: .6rem; display: inline-flex; gap: .3rem; align-items: center; }
</style>
