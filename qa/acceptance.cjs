const { chromium, firefox } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const base = 'http://127.0.0.1:18083';
const output = process.env.QA_OUTPUT;
const axe = fs.readFileSync(require.resolve('axe-core'), 'utf8');
const routes = ['', '/about', '/contact', '/privacy', '/remote-support',
  '/computer-support', '/computer-support/assist', '/computer-support/recovery',
  '/computer-support/repair-services'];
const widths = [320, 390, 1440];
const records = [];

async function check(result, name, test) {
  try {
    await test();
    result.checks.push({ name, pass: true });
  } catch (error) {
    result.checks.push({ name, pass: false, error: String(error.message) });
  }
}

async function accessibility(page) {
  await page.evaluate(axe);
  const violations = await page.evaluate(async () => (await axe.run({
    runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] }
  })).violations.map(v => ({
    id: v.id, impact: v.impact, targets: v.nodes.map(n => n.target)
  })));
  assert.equal(violations.length, 0, JSON.stringify(violations));
}

async function layout(page) {
  const size = await page.evaluate(() => ({
    scroll: document.documentElement.scrollWidth,
    viewport: document.documentElement.clientWidth
  }));
  assert.ok(size.scroll <= size.viewport + 1, JSON.stringify(size));
  assert.equal(await page.locator('h1:visible').count(), 1);
  assert.equal(await page.locator('main#main').count(), 1);
}

async function images(page) {
  const broken = await page.locator('img').evaluateAll(async imgs => {
    for (const img of imgs) {
      img.loading = 'eager';
      try { await img.decode(); } catch {}
    }
    return imgs.filter(i => !i.complete || i.naturalWidth === 0)
      .map(i => i.getAttribute('src'));
  });
  assert.equal(broken.length, 0, JSON.stringify(broken));
}

async function navigation(page, width) {
  await page.keyboard.press('Tab');
  assert.equal(await page.evaluate(() => document.activeElement.matches('.skip-link')), true);
  const selector = width < 1100 ? '.snav-mobile > summary' : '.snav-dropdown > summary';
  const trigger = page.locator(selector).first();
  await trigger.focus();
  await page.keyboard.press('Enter');
  assert.equal(await trigger.evaluate(e => e.parentElement.open), true);
  assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1));
  await accessibility(page);
}

async function openPage(page, result, lang) {
  const response = await page.goto(base + result.route, { waitUntil: 'load' });
  assert.equal(response.status(), 200);
  assert.equal(await page.locator('html').getAttribute('lang'), lang);
}

async function screenshot(page, result, lang, suffix) {
  const filename = [result.engine, result.width, lang, suffix ? 'contact' : 'home'].join('-') + '.png';
  await page.screenshot({ path: path.join(output, filename), fullPage: true });
}

async function inspect(context, device, lang, suffix) {
  const page = await context.newPage();
  const result = { ...device, route: '/' + lang + suffix, checks: [] };
  records.push(result);
  try {
    await check(result, 'HTTP and language', () => openPage(page, result, lang));
    await check(result, 'layout', () => layout(page));
    await check(result, 'images', () => images(page));
    await check(result, 'WCAG automated', () => accessibility(page));
    if (!suffix || suffix === '/contact') {
      await check(result, 'screenshot', () => screenshot(page, result, lang, suffix));
    }
    if (!suffix) await check(result, 'keyboard navigation open', () => navigation(page, device.width));
  } finally {
    await page.close();
  }
}

async function runViewport(browser, device) {
  const context = await browser.newContext({
    viewport: { width: device.width, height: 900 }, serviceWorkers: 'block'
  });
  await context.route('**/*', route =>
    new URL(route.request().url()).origin === base ? route.continue() : route.abort());
  try {
    for (const lang of ['en', 'nl']) {
      for (const suffix of routes) await inspect(context, device, lang, suffix);
    }
  } finally {
    await context.close();
  }
}

async function runBrowser(engine, type) {
  const browser = await type.launch();
  try {
    for (const width of widths) await runViewport(browser, { engine, width });
  } finally {
    await browser.close();
  }
}

function report() {
  fs.writeFileSync(path.join(output, 'results.json'), JSON.stringify(records, null, 2));
  const failed = records.flatMap(r => r.checks.filter(c => !c.pass).map(c => ({ ...r, checks: [c] })));
  console.log(JSON.stringify({ cases: records.length, failures: failed }, null, 2));
  if (failed.length || records.length !== 108) process.exitCode = 1;
}

async function main() {
  fs.mkdirSync(output, { recursive: true });
  try {
    await runBrowser('chromium', chromium);
    await runBrowser('firefox', firefox);
  } finally {
    report();
  }
}
main().catch(error => { console.error(error); process.exitCode = 1; });
