const { chromium } = require('playwright');

(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();
  
  const consoleErrors = [];
  page.on('console', msg => { if (msg.type() === 'error') consoleErrors.push(msg.text()); });
  page.on('pageerror', err => consoleErrors.push(err.message));

  // Login first
  console.log('Logging in...');
  await page.goto('http://127.0.0.1:8125/', { waitUntil: 'networkidle', timeout: 30000 });
  await page.waitForTimeout(1000);
  await page.fill('#username', 'admin');
  await page.fill('#password', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL('**/index', { timeout: 10000 });
  console.log('Logged in successfully');
  
  // Verify session by checking a protected page
  await page.goto('http://127.0.0.1:8125/index', { waitUntil: 'networkidle', timeout: 10000 });
  await page.waitForTimeout(1000);
  const isLoggedIn = await page.locator('text=Dashboard').count() > 0 || 
                     await page.locator('text=index').count() > 0 ||
                     await page.url().includes('index');
  console.log(`Session verified: ${isLoggedIn}`);

  const pages = [
    { path: '/Perencanaan/evaluasi-pembangunan', name: 'evaluasi-pembangunan' },
    { path: '/Perencanaan/program-kegiatan', name: 'program-kegiatan' },
    { path: '/Perencanaan/target-realisasi', name: 'target-realisasi' },
  ];

  for (const p of pages) {
    console.log(`\n=== Testing ${p.name} ===`);
    await page.goto(`http://127.0.0.1:8125${p.path}`, { waitUntil: 'networkidle', timeout: 30000 });
    await page.waitForTimeout(3000);

    // Check all chart containers have SVG rendered
    const chartContainers = await page.locator('[id^="chart"]').all();
    console.log(`Found ${chartContainers.length} chart containers`);
    for (const container of chartContainers) {
      const id = await container.getAttribute('id');
      const svgCount = await container.locator('.apexcharts-svg').count();
      console.log(`  ${id}: ${svgCount} SVG(s)`);
    }

    // No horizontal overflow
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    console.log(`  Horizontal overflow: ${overflow}`);

    // Console errors
    console.log(`  Console errors: ${consoleErrors.length}`);
    if (consoleErrors.length > 0) console.log('   ', consoleErrors);

    // Screenshot
    await page.screenshot({ path: `test-screenshots/${p.name}.png`, fullPage: true });
  }

  // Test modal for Kendala Lapangan
  console.log(`\n=== Testing modal Kendala Lapangan ===`);
  await page.goto('http://127.0.0.1:8125/Perencanaan/target-realisasi', { waitUntil: 'networkidle', timeout: 30000 });
  await page.waitForTimeout(3000);

  const donutEl = page.locator('#chartAnomaliKendala');
  const donutVisible = await donutEl.isVisible();
  console.log(`Donut visible: ${donutVisible}`);

  // Click the slice for "Kendala Lapangan" - find by data label in legend
  const legendItems = donutEl.locator('.apexcharts-legend-series');
  const count = await legendItems.count();
  console.log(`Legend items: ${count}`);
  
  let clicked = false;
  for (let i = 0; i < count; i++) {
    const item = legendItems.nth(i);
    const text = await item.textContent();
    if (text && text.includes('Kendala Lapangan')) {
      await item.click();
      clicked = true;
      break;
    }
  }
  
  // If not found in legend, try clicking the pie slice directly
  if (!clicked) {
    const slices = donutEl.locator('.apexcharts-pie-area');
    const sliceCount = await slices.count();
    console.log(`Pie slices: ${sliceCount}`);
    for (let i = 0; i < sliceCount; i++) {
      const slice = slices.nth(i);
      await slice.click();
      await page.waitForTimeout(500);
      const modalTitle = await page.locator('#prcDrillTitleText').textContent();
      if (modalTitle && modalTitle.includes('Kendala Lapangan')) {
        clicked = true;
        break;
      }
      await page.locator('.prc-drill-close').click();
      await page.waitForTimeout(200);
    }
  }

  console.log(`  Clicked Kendala Lapangan: ${clicked}`);

  if (clicked) {
    await page.waitForSelector('.prc-drill-card.is-open', { timeout: 5000 });
    const rows = page.locator('#prcDrillTbody tr');
    const rowCount = await rows.count();
    console.log(`  Modal rows: ${rowCount}`);
    
    const emptyCell = await page.locator('#prcDrillTbody td[colspan]').count();
    if (emptyCell > 0) {
      const emptyText = await page.locator('#prcDrillTbody td[colspan]').textContent();
      console.log(`  Empty text: ${emptyText}`);
    }
    
    const dataRows = await page.locator('#prcDrillTbody tr').filter({ hasNot: page.locator('td[colspan]') }).count();
    console.log(`  Data rows: ${dataRows}`);
    
    await page.screenshot({ path: 'test-screenshots/modal-kendala.png', fullPage: true });
  }

  await browser.close();
  console.log('\n=== All tests completed ===');
})();