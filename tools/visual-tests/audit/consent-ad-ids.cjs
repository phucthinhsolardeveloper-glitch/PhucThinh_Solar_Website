#!/usr/bin/env node
// Ad landing, cookie refusal or acceptance, then a product consultation: a refusal must leave no ad click id on the
// device or in the lead. The form POST and reCAPTCHA are stubbed, so no lead is created.
//
//   AUDIT_BASE=http://127.0.0.1:3100 node audit/consent-ad-ids.cjs
const { chromium } = require('playwright');
const base = process.env.AUDIT_BASE || 'http://127.0.0.1:3100';
const product = process.env.AUDIT_PRODUCT || '/san-pham/tam-pin-nang-luong-mat-troi-sharp-550w-mono-nu-jd-550-l';
if (!['localhost', '127.0.0.1'].includes(new URL(base).hostname)) { console.error('Local addresses only.'); process.exit(2); }
(async () => { const b = await chromium.launch(); let failed = 0
  for (const [button, keep] of [['Từ chối', false], ['Đồng ý', true]]) {
    const c = await b.newContext({ viewport: { width: 1440, height: 900 } }); const p = await c.newPage(); let sent
    await c.route(/googletagmanager|google-analytics|gtranslate|google\.com|api\/v1\/track/, (r) => r.abort())
    await p.route('**/api/v1/lead-form', async (r) => { sent = r.request().postDataJSON(); await r.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ ok: true, message: 'Đã nhận thử' }) }) })
    await p.route('**/recaptcha/api.js*', (r) => r.fulfill({ contentType: 'application/javascript', body: 'window.grecaptcha={ready:(f)=>f(),execute:async()=>"stub"}' }))
    const saved = () => p.evaluate(() => JSON.parse(localStorage.getItem('pts-lead-campaign') || 'null')?.campaign ?? null)
    await p.goto(base + '/?utm_source=google&gclid=TEST1', { waitUntil: 'networkidle' }); const first = await saved()
    await p.getByRole('region', { name: 'Thông báo cookie' }).getByRole('button', { name: button }).click(); const chosen = await saved()
    await p.goto(base + product + '?fbclid=TEST2&utm_source=fb', { waitUntil: 'networkidle' }); const later = await saved()
    await p.getByRole('button', { name: 'Nhận tư vấn', exact: true }).first().click(); const d = p.getByRole('dialog')
    await d.locator('input[name=fullname]').fill('Khach kiem thu'); await d.locator('input[name=phone]').fill('0912345678'); await d.getByRole('button', { name: 'Gửi yêu cầu tư vấn' }).click(); await p.waitForTimeout(2500)
    const source = sent?.data?.source_url; const ok = first.includes('gclid') && chosen.includes('gclid') === keep && later.includes('fbclid') === keep && !!source && source.includes('fbclid') === keep && source.includes('utm_source=fb')
    if (!ok) failed++; console.log(button, JSON.stringify({ first, chosen, later, source, ok })); await c.close()
  }
  await b.close(); process.exit(failed) })()
