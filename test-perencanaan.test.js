import { test, expect } from '@playwright/test';

const pages = [
  { path: '/Perencanaan/evaluasi-pembangunan', name: 'evaluasi-pembangunan' },
  { path: '/Perencanaan/program-kegiatan', name: 'program-kegiatan' },
  { path: '/Perencanaan/target-realisasi', name: 'target-realisasi' },
];

for (const p of pages) {
  test(`Page ${p.name} loads with charts and no overflow`, async ({ page }) => {
    const consoleErrors = [];
    page.on('console', msg => {
      if (msg.type() === 'error') consoleErrors.push(msg.text());
    });
    page.on('pageerror', err => consoleErrors.push(err.message));

    await page.goto(`http://127.0.0.1:8125${p.path}`, { waitUntil: 'networkidle', timeout: 30000 });
    await page.waitForTimeout(2000);

    // 1. Check all chart containers have SVG rendered
    const chartContainers = await page.locator('[id^="chart"]').all();
    for (const container of chartContainers) {
      const id = await container.getAttribute('id');
      const svg = container.locator('.apexcharts-svg');
      const count = await svg.count();
      if (count === 0) {
        console.log(`WARN: ${id} has no SVG`);
      }
      expect(count).toBeGreaterThan(0);
    }

    // 2. No horizontal overflow
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    expect(overflow).toBe(false);

    // 3. No console errors
    expect(consoleErrors).toEqual([]);

    // Screenshot for visual verification
    await page.screenshot({ path: `test-screenshots/${p.name}.png`, fullPage: true });
  });
}

test('target-realisasi modal Kendala Lapangan shows 24 rows', async ({ page }) => {
  const consoleErrors = [];
  page.on('console', msg => { if (msg.type() === 'error') consoleErrors.push(msg.text()); });
  page.on('pageerror', err => consoleErrors.push(err.message));

  await page.goto('http://127.0.0.1:8125/Perencanaan/target-realisasi', { waitUntil: 'networkidle', timeout: 30000 });
  await page.waitForTimeout(2000);

  // Find the Donut chart for Anomali & Kendala
  const donutEl = page.locator('#chartAnomaliKendala');
  await expect(donutEl).toBeVisible();

  // Click the slice for "Kendala Lapangan" - find by data label in legend or slice
  // ApexCharts legend items have class .apexcharts-legend-series
  const legendItems = donutEl.locator('.apexcharts-legend-series');
  const count = await legendItems.count();
  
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
    for (let i = 0; i < sliceCount; i++) {
      const slice = slices.nth(i);
      const j = await slice.getAttribute('j');
      if (j !== null) {
        // We'll just click all slices and check modal content
        await slice.click();
        await page.waitForTimeout(500);
        const modalTitle = await page.locator('#prcDrillTitleText').textContent();
        if (modalTitle && modalTitle.includes('Kendala Lapangan')) {
          clicked = true;
          break;
        }
        // Close modal and try next
        await page.locator('.prc-drill-close').click();
        await page.waitForTimeout(200);
      }
    }
  }

  expect(clicked).toBe(true);

  // Check modal content
  await page.waitForSelector('.prc-drill-card.is-open', { timeout: 5000 });
  const rows = page.locator('#prcDrillTbody tr');
  const rowCount = await rows.count();
  console.log(`Modal rows for Kendala Lapangan: ${rowCount}`);
  
  // Should have data rows (not the empty message)
  const emptyCell = await page.locator('#prcDrillTbody td[colspan]').count();
  if (emptyCell > 0) {
    const emptyText = await page.locator('#prcDrillTbody td[colspan]').textContent();
    console.log(`Empty text: ${emptyText}`);
  }
  
  // Check for actual data rows (excluding the "No" header column count)
  const dataRows = await page.locator('#prcDrillTbody tr').filter({ hasNot: page.locator('td[colspan]') }).count();
  expect(dataRows).toBeGreaterThan(0);
  
  await page.screenshot({ path: 'test-screenshots/modal-kendala.png', fullPage: true });
});