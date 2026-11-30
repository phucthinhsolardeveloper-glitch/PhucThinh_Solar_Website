// Rendered box, chosen candidate and natural width of the pictures above the fold, per device profile; also the LCP element.
//   node audit/responsive-images.cjs http://127.0.0.1:3100
const { chromium } = require('playwright');
const base = process.argv[2] || 'http://127.0.0.1:3100';
const routes = ['/', '/danh-muc-san-pham/den-nang-luong-mat-troi/', '/san-pham/tam-pin-nang-luong-mat-troi-sharp-550w-mono-nu-jd-550-l', '/dai-ly/'];
const profiles = [[360, 800, 3], [412, 823, 1.75], [390, 844, 3], [1440, 900, 1], [1440, 900, 2]];
(async () => {
  const browser = await chromium.launch();
  for (const route of routes) for (const [width, height, dpr] of profiles) {
    const context = await browser.newContext({ viewport: { width, height }, deviceScaleFactor: dpr, isMobile: width < 800, hasTouch: width < 800 });
    const page = await context.newPage();
    await page.route(/googletagmanager|google-analytics|gtranslate|\/api\/v1\/track|doubleclick/, (r) => r.abort());
    const requested = [];
    page.on('request', (r) => { if (/\/(thumbs|upload)\//.test(r.url())) requested.push(new URL(r.url()).pathname); });
    await page.addInitScript(() => { new PerformanceObserver((l) => { for (const e of l.getEntries()) window.__lcp = { tag: e.element?.tagName, cls: String(e.element?.className || '').slice(0, 60), url: e.url } }).observe({ type: 'largest-contentful-paint', buffered: true }); });
    await page.goto(base + route, { waitUntil: 'load' }); await page.waitForTimeout(3500);
    const data = await page.evaluate(() => ({ lcp: window.__lcp, overflow: document.documentElement.scrollWidth - innerWidth, images: [...document.images].filter((i) => i.currentSrc).filter((i) => { const r = i.getBoundingClientRect(); return r.width > 80 && r.top < innerHeight && r.bottom > 0 && r.right > 0 && r.left < innerWidth && getComputedStyle(i).opacity !== '0' }).slice(0, 4).map((i) => ({ w: Math.round(i.getBoundingClientRect().width), h: Math.round(i.getBoundingClientRect().height), natural: i.naturalWidth, src: new URL(i.currentSrc).pathname.slice(0, 90) })) }));
    const main = requested.filter((u) => /sharp|jd-550|\/product\//i.test(u));
    console.log(JSON.stringify({ route: route.slice(0, 30), vp: `${width}@${dpr}`, ...data, productRequests: route.includes('/san-pham/tam') ? main : undefined }));
    await context.close();
  }
  await browser.close();
})();
