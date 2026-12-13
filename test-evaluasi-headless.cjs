const { chromium } = require('playwright');

const BASE = 'http://127.0.0.1:8126';

(async () => {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: 1280, height: 800 } });

    const consoleErrors = [];
    page.on('console', msg => { if (msg.type() === 'error') consoleErrors.push(msg.text()); });
    page.on('pageerror', err => consoleErrors.push(err.message));

    // --- Login ---
    console.log('Login...');
    await page.goto(`${BASE}/`, { waitUntil: 'networkidle', timeout: 30000 });
    await page.fill('#username', 'admin');
    await page.fill('#password', 'password');
    await page.click('button[type="submit"]');
    await page.waitForURL('**/index', { timeout: 15000 });
    console.log('  OK');

    // --- Buka halaman evaluasi ---
    await page.goto(`${BASE}/Perencanaan/evaluasi-pembangunan`, { waitUntil: 'networkidle', timeout: 30000 });
    await page.waitForTimeout(2500);

    const results = {};

    // --- Chart render check ---
    const ids = ['chartPredikatEvaluasi', 'chartRankingSkpa', 'chartTindakLanjut'];
    results.charts = {};
    for (const id of ids) {
        const n = await page.locator(`#${id} .apexcharts-svg`).count();
        results.charts[id] = n;
    }
    console.log('Charts:', results.charts);

    // --- Tinggi kartu peta vs kartu donut (harus sejajar) ---
    results.heights = await page.evaluate(() => {
        const mapCard = document.querySelector('.prc-map-card');
        const donutChart = document.getElementById('chartPredikatEvaluasi');
        const donutCard = donutChart ? donutChart.closest('.prc-card') : null;
        return {
            map: mapCard ? Math.round(mapCard.getBoundingClientRect().height) : null,
            donut: donutCard ? Math.round(donutCard.getBoundingClientRect().height) : null,
        };
    });
    results.heightsOk = results.heights.map && results.heights.donut
        && Math.abs(results.heights.map - results.heights.donut) <= 60;
    console.log('Card heights:', results.heights, '=> aligned:', results.heightsOk);

    // --- 1. Modal hidden sebelum diklik ---
    const modalDisplay = await page.locator('#prcDrillModal').evaluate(el => getComputedStyle(el).display);
    results.modalHiddenBefore = modalDisplay === 'none';
    console.log('Modal hidden before click:', modalDisplay, '=>', results.modalHiddenBefore);

    // --- 2. Fullscreen map ---
    const expandBtn = page.locator('[data-map-expand="petaPerencanaan"]');
    await expandBtn.click();
    await page.waitForTimeout(500);
    const box = await page.locator('#petaPerencanaan').boundingBox();
    const isFullscreen = await page.locator('.prc-map-card').evaluate(el => el.classList.contains('is-fullscreen'));
    results.fullscreen = { active: isFullscreen, width: box && Math.round(box.width), height: box && Math.round(box.height) };
    results.fullscreenOk = !!box && box.width > 800 && box.height > 450;
    console.log('Fullscreen:', results.fullscreen, '=>', results.fullscreenOk);

    // tutup fullscreen (klik tombol lagi)
    await page.locator('[data-map-expand="petaPerencanaan"]').click();
    await page.waitForTimeout(400);
    const afterClose = await page.locator('#petaPerencanaan').boundingBox();
    results.fullscreenClosed = await page.locator('.prc-map-card').evaluate(el => !el.classList.contains('is-fullscreen'));
    console.log('Fullscreen closed:', results.fullscreenClosed, 'box:', afterClose && Math.round(afterClose.width) + 'x' + Math.round(afterClose.height));

    // --- 3. Klik irisan Donut -> modal terisi ---
    await page.evaluate(() => {
        const el = document.querySelector('#chartPredikatEvaluasi .apexcharts-pie-area');
        if (el) el.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, view: window }));
    });
    await page.waitForTimeout(500);
    const modalOpen = await page.locator('#prcDrillModal').evaluate(el => el.classList.contains('is-open'));
    const titleText = await page.locator('#prcDrillTitleText').textContent();
    const rowCount = await page.locator('#prcDrillTbody tr').count();
    const emptyCell = await page.locator('#prcDrillTbody td[colspan]').count();
    results.drill = { modalOpen, title: titleText, rows: rowCount, emptyCell };
    results.drillOk = modalOpen && emptyCell === 0 && rowCount > 0;
    console.log('Drill donut:', results.drill, '=>', results.drillOk);

    // tutup modal (jika terbuka)
    if (await page.locator('#prcDrillModal').evaluate(el => el.classList.contains('is-open'))) {
        await page.locator('.prc-drill-close').click();
        await page.waitForTimeout(300);
    }

    // --- 3a. Klik baris rincian di panel kanan -> modal terisi ---
    await page.locator('#predikatList .prc-donut-row').first().click();
    await page.waitForTimeout(500);
    const rowOpen = await page.locator('#prcDrillModal').evaluate(el => el.classList.contains('is-open'));
    const rowRows = await page.locator('#prcDrillTbody tr').count();
    const rowEmpty = await page.locator('#prcDrillTbody td[colspan]').count();
    results.rowDrill = { modalOpen: rowOpen, rows: rowRows, emptyCell: rowEmpty };
    results.rowDrillOk = rowOpen && rowEmpty === 0 && rowRows > 0;
    console.log('Drill baris rincian:', results.rowDrill, '=>', results.rowDrillOk);
    if (await page.locator('#prcDrillModal').evaluate(el => el.classList.contains('is-open'))) {
        await page.locator('.prc-drill-close').click();
        await page.waitForTimeout(200);
    }

    // --- 3b. Klik batang Status Tindak Lanjut -> modal terisi ---
    await page.evaluate(() => {
        const el = document.querySelector('#chartTindakLanjut .apexcharts-bar-area');
        if (el) el.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, view: window }));
    });
    await page.waitForTimeout(500);
    const tlOpen = await page.locator('#prcDrillModal').evaluate(el => el.classList.contains('is-open'));
    const tlRows = await page.locator('#prcDrillTbody tr').count();
    const tlEmpty = await page.locator('#prcDrillTbody td[colspan]').count();
    results.tindak = { modalOpen: tlOpen, rows: tlRows, emptyCell: tlEmpty };
    results.tindakOk = tlOpen && tlEmpty === 0 && tlRows > 0;
    console.log('Drill tindak lanjut:', results.tindak, '=>', results.tindakOk);
    if (await page.locator('#prcDrillModal').evaluate(el => el.classList.contains('is-open'))) {
        await page.locator('.prc-drill-close').click();
        await page.waitForTimeout(200);
    }

    // --- 3c. Tabel rekapitulasi SKPA & filter pill ---
    results.rekap = await page.evaluate(() => {
        const body = document.getElementById('rekapSkpaBody');
        const rows = body ? body.querySelectorAll('tr') : [];
        const first = rows[0];
        return {
            rows: rows.length,
            perhatian: document.querySelectorAll('#rekapSkpaBody tr[data-perhatian="1"]').length,
            firstCells: first ? first.querySelectorAll('td').length : 0,
        };
    });
    console.log('Rekap SKPA:', results.rekap);

    await page.locator('[data-rekap-filter="perhatian"]').click();
    await page.waitForTimeout(350);
    results.rekapFilter = await page.evaluate(() => {
        const rows = Array.from(document.querySelectorAll('#rekapSkpaBody tr'));
        return {
            total: rows.length,
            visible: rows.filter(r => r.style.display !== 'none').length,
            active: document.querySelector('[data-rekap-filter="perhatian"]').classList.contains('is-active'),
        };
    });
    console.log('Filter Perlu Perhatian:', results.rekapFilter);

    await page.locator('[data-rekap-filter="semua"]').click();
    await page.waitForTimeout(350);
    const rekapAll = await page.evaluate(() => {
        const rows = Array.from(document.querySelectorAll('#rekapSkpaBody tr'));
        return {
            visible: rows.filter(r => r.style.display !== 'none').length,
            active: document.querySelector('[data-rekap-filter="semua"]').classList.contains('is-active'),
        };
    });
    results.rekapOk = results.rekap.rows >= 9 && results.rekap.rows <= 12
        && results.rekap.firstCells === 6
        && results.rekapFilter.visible === results.rekap.perhatian
        && results.rekapFilter.active
        && rekapAll.visible === results.rekap.rows
        && rekapAll.active;
    console.log('Filter Semua SKPA:', rekapAll, '=>', results.rekapOk);

    // --- 4. Overflow & console error ---
    results.overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
    results.consoleErrors = consoleErrors;
    console.log('Overflow:', results.overflow);
    console.log('Console errors:', consoleErrors.length, consoleErrors);

    await page.screenshot({ path: 'test-screenshots/evaluasi-after-fix.png', fullPage: true });

    // --- Ringkasan ---
    const allOk = Object.values(results.charts).every(v => v > 0)
        && results.heightsOk
        && results.modalHiddenBefore
        && results.fullscreenOk
        && results.fullscreenClosed
        && results.drillOk
        && results.rowDrillOk
        && results.tindakOk
        && results.rekapOk
        && !results.overflow
        && consoleErrors.length === 0;

    console.log('\n=== RESULT:', allOk ? 'PASS' : 'FAIL', '===');

    await browser.close();
    process.exit(allOk ? 0 : 1);
})();
