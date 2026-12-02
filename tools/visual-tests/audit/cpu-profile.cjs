#!/usr/bin/env node
// Self time per script and function while a route loads (4x CPU slowdown, phone viewport). Lab only.
//   AUDIT_BASE=http://127.0.0.1:3100 AUDIT_ROUTE=/danh-muc-san-pham/den-nlmt/ node audit/cpu-profile.cjs
const { chromium } = require('playwright');
const base = process.env.AUDIT_BASE || 'http://localhost:3100';
const route = process.env.AUDIT_ROUTE || '/';
(async () => {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, locale: 'vi-VN' });
  await ctx.route(/cdn\.gtranslate\.net/, (r) => r.abort());
  const page = await ctx.newPage();
  await page.addInitScript(() => { try { sessionStorage.setItem('pts-popup-campaign', 'current'); } catch {} });
  const cdp = await ctx.newCDPSession(page);
  await cdp.send('Emulation.setCPUThrottlingRate', { rate: 4 });
  await cdp.send('Profiler.enable'); await cdp.send('Profiler.setSamplingInterval', { interval: 500 }); await cdp.send('Profiler.start');
  await page.goto(base + route, { waitUntil: 'load' });
  await page.waitForTimeout(3500);
  const { profile } = await cdp.send('Profiler.stop');
  const self = new Map(); const byUrl = new Map();
  const dt = profile.timeDeltas; const nodes = new Map(profile.nodes.map((n) => [n.id, n]));
  profile.samples.forEach((id, i) => { const n = nodes.get(id); const t = (dt[i] || 0) / 1000; const f = n.callFrame; const url = f.url.split('/').pop().slice(0, 30) || '(native)'; const key = `${f.functionName || '(anon)'} ${url}:${f.lineNumber}`; self.set(key, (self.get(key) || 0) + t); byUrl.set(url, (byUrl.get(url) || 0) + t); });
  const top = (m, k) => [...m.entries()].sort((a, b) => b[1] - a[1]).slice(0, k).map(([a, b]) => `${Math.round(b)}ms ${a}`);
  console.log(route, '\nBY FILE\n' + top(byUrl, 8).join('\n') + '\nBY FUNCTION\n' + top(self, 14).join('\n'));
  await browser.close();
})();
