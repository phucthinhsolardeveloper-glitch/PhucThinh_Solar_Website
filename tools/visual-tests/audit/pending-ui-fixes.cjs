#!/usr/bin/env node
// Checks two shipped-but-unreleased fixes on a running site, read only:
//  1. search suggestion tiles stay inside their cell on a phone;
//  2. the catalog banner photo plays its settle animation on page load only, not when the category changes.
//   AUDIT_BASE=http://127.0.0.1:3100 node audit/pending-ui-fixes.cjs
const { chromium } = require('playwright');
const base = process.env.AUDIT_BASE || 'http://localhost:3100';
(async () => {
  const browser = await chromium.launch();
  const out = {};
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, locale: 'vi-VN' });
  await ctx.route(/cdn\.gtranslate\.net/, (r) => r.abort());
  const phone = await ctx.newPage();
  await phone.addInitScript(() => { try { sessionStorage.setItem('pts-popup-campaign', 'current'); } catch {} });
  await phone.goto(base + '/', { waitUntil: 'load' });
  await phone.waitForTimeout(1500);
  await phone.locator('header button[aria-label*="m"]').filter({ has: phone.locator('svg, span') }).first().evaluate(() => {}).catch(() => {});
  const trigger = phone.getByRole('button', { name: /tìm/i }).first();
  if (await trigger.count()) { await trigger.click().catch(() => {}); await phone.waitForTimeout(900); }
  out.search = await phone.evaluate(() => {
    const tiles = [...document.querySelectorAll('.sug-tiles > li')];
    const over = tiles.filter((li) => { const r = li.firstElementChild.getBoundingClientRect(); const c = li.getBoundingClientRect(); return r.right > c.right + 1 || r.left < c.left - 1 || r.right > innerWidth + 1; }).length;
    return { tiles: tiles.length, overflowing: over, pageScrollsSideways: document.documentElement.scrollWidth > innerWidth + 1 };
  });
  await ctx.close();

  const desk = await browser.newContext({ viewport: { width: 1440, height: 900 }, locale: 'vi-VN' });
  await desk.route(/cdn\.gtranslate\.net/, (r) => r.abort());
  const page = await desk.newPage();
  await page.addInitScript(() => { try { sessionStorage.setItem('pts-popup-campaign', 'current'); } catch {} });
  await page.goto(base + '/danh-muc-san-pham/den-nlmt/', { waitUntil: 'load' });
  await page.waitForTimeout(2200);
  const attr = () => page.evaluate(() => [...document.querySelectorAll('.masthead-photo')].map((e) => ({ settleAnimation: getComputedStyle(e).animationName !== 'none' })));
  await page.evaluate(() => { window.__reloadProbe = 1; window.__starts = 0; document.addEventListener('animationstart', (e) => { if (e.target.classList?.contains('masthead-photo')) window.__starts += 1; }, true); });
  out.onLoad = await attr();
  const hrefs = await page.$$eval('a[href^="/danh-muc-san-pham/"]', (a) => [...new Set(a.map((x) => x.getAttribute('href')))].filter((h) => /^\/danh-muc-san-pham\/[^/?]+\/?$/.test(h)).slice(0, 4));
  out.categories = hrefs;
  for (const h of hrefs.slice(0, 2)) { await page.evaluate((x) => document.querySelector(`a[href="${x}"]`)?.click(), h); await page.waitForTimeout(1800); }
  out.afterCategoryChange = await page.evaluate(() => ({ samePageNoReload: window.__reloadProbe === 1, settleAnimationsStartedAfterChange: window.__starts, url: location.pathname }));
  console.log(JSON.stringify(out, null, 1));
  await browser.close();
})();
