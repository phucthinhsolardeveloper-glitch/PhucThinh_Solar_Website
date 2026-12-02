#!/usr/bin/env node
// Lab profile of one or more routes: LCP (and its element), long-task total as a TBT proxy, script/total bytes, request count.
// 4x CPU slowdown, no network throttle. This is a lab measurement, not field data.
//   AUDIT_BASE=http://127.0.0.1:3100 AUDIT_ROUTES=/danh-muc-san-pham/den-nlmt/,/tim-kiem/?q=den node audit/perf-profile.cjs
const { chromium } = require('playwright');
const base = process.env.AUDIT_BASE || 'http://localhost:3100';
const routes = (process.env.AUDIT_ROUTES || '/danh-muc-san-pham/den-nlmt/,/san-pham/den-pha-nang-luong-mat-troi-blue-carbon-bct-wr20-100w,/tim-kiem/?q=den').split(',');
const runs = Number(process.env.AUDIT_RUNS || 3);
const median = (a) => a.slice().sort((x, y) => x - y)[Math.floor(a.length / 2)];
(async () => {
  const browser = await chromium.launch();
  for (const route of routes) {
    const rows = [];
    for (let i = 0; i < runs; i += 1) {
      const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, locale: 'vi-VN' });
      await ctx.route(/cdn\.gtranslate\.net/, (r) => r.abort());
      const page = await ctx.newPage();
      const bytes = { js: 0, all: 0, n: 0, jsFiles: {} };
      page.on('response', async (res) => { try { const len = Number(res.headers()['content-length'] || 0) || (await res.body()).length; bytes.all += len; bytes.n += 1; if (/javascript/.test(res.headers()['content-type'] || '')) { bytes.js += len; bytes.jsFiles[res.url().split('/').pop().slice(0, 40)] = len; } } catch {} });
      await page.addInitScript(() => { try { sessionStorage.setItem('pts-popup-campaign', 'current'); } catch {} window.__lt = []; window.__lcp = null;
        new PerformanceObserver((l) => { for (const e of l.getEntries()) window.__lt.push([e.startTime, e.duration]); }).observe({ type: 'longtask', buffered: true });
        new PerformanceObserver((l) => { const e = l.getEntries().at(-1); window.__lcp = { t: Math.round(e.startTime), el: e.element ? e.element.tagName + '.' + String(e.element.className).slice(0, 50) : null }; }).observe({ type: 'largest-contentful-paint', buffered: true }); });
      const cdp = await ctx.newCDPSession(page);
      await cdp.send('Emulation.setCPUThrottlingRate', { rate: 4 });
      await page.goto(base + route, { waitUntil: 'load' });
      await page.waitForTimeout(3500);
      const m = await page.evaluate(() => ({ lcp: window.__lcp, tbt: Math.round(window.__lt.reduce((a, [, d]) => a + Math.max(0, d - 50), 0)), tasks: window.__lt.length }));
      rows.push({ ...m, ...bytes });
      await ctx.close();
    }
    const top = Object.entries(rows[0].jsFiles).sort((a, b) => b[1] - a[1]).slice(0, 4).map(([k, v]) => `${k}:${Math.round(v / 1024)}K`).join(' ');
    console.log(route, JSON.stringify({ lcpMs: median(rows.map((r) => r.lcp?.t ?? 0)), lcpEl: rows[0].lcp?.el, tbtMs: median(rows.map((r) => r.tbt)), jsKB: Math.round(median(rows.map((r) => r.js)) / 1024), totalKB: Math.round(median(rows.map((r) => r.all)) / 1024), requests: median(rows.map((r) => r.n)) }), top);
  }
  await browser.close();
})();
