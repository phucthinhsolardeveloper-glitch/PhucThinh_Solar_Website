import { test } from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { leadCampaignFromUrl, leadSourceFromUrl, withoutRefusedClickIds } from '../shared/lead-source.ts'

test('keeps the page and safe campaign codes while dropping personal query data', () => {
  assert.equal(leadSourceFromUrl('https://phucthinhsolar.com/san-pham/den-nlmt/?utm_source=google&utm_campaign=november-2026&email=a%40b.vn#form'),
    '/san-pham/den-nlmt/?utm_source=google&utm_campaign=november-2026')
  assert.equal(leadSourceFromUrl('https://phucthinhsolar.com/tin-tuc/?utm_source=a%40b.vn&phone=0912345678'), '/tin-tuc/')
  assert.equal(leadCampaignFromUrl('https://phucthinhsolar.com/?utm_source=google&utm_medium=cpc'), 'utm_source=google&utm_medium=cpc')
  assert.equal(leadSourceFromUrl('https://phucthinhsolar.com/san-pham/den-nlmt/', 'utm_source=google&utm_campaign=solar-2026&email=x%40y.vn'),
    '/san-pham/den-nlmt/?utm_source=google&utm_campaign=solar-2026')
})

test('does not attach private or invalid routes to a lead', () => {
  assert.equal(leadSourceFromUrl('https://phucthinhsolar.com/admin/users'), '')
  assert.equal(leadSourceFromUrl('javascript:alert(1)'), '')
  assert.equal(leadSourceFromUrl('https://phucthinhsolar.com/san-pham/%2E%2E/'), '')
})

test('keeps Google and Facebook ad click ids (Google first), within 255 characters', () => {
  const gclid = 'Cj0KCQiA' + 'x'.repeat(80)
  assert.equal(leadSourceFromUrl(`https://phucthinhsolar.com/lien-he/?fbclid=FB_1&utm_source=google&gclid=${gclid}`),
    `/lien-he/?gclid=${gclid}&utm_source=google&fbclid=FB_1`)
  const long = 'y'.repeat(190)
  const source = leadSourceFromUrl(`https://phucthinhsolar.com/lien-he/?gclid=${long}&fbclid=${long}`)
  assert.equal(source, `/lien-he/?gclid=${long}`)
  assert.ok(source.length <= 255)
  assert.equal(leadSourceFromUrl('https://phucthinhsolar.com/?gclid=bad%20value'), '/')
})

test('ad clicks are remembered 30 days on the device and analytics never carries what the visitor typed', () => {
  const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
  assert.match(read('app/plugins/lead-attribution.client.ts'), /localStorage\.setItem\(LEAD_CAMPAIGN_KEY/)
  assert.match(read('app/utils/leadCampaign.ts'), /LEAD_CAMPAIGN_DAYS \* 86_400_000/)
  const lead = read('app/composables/useLeadForm.ts')
  assert.match(lead, /pushDataLayer\('generate_lead', \{ form_kind: kind, form_source: formSource, page_path:/)
  assert.doesNotMatch(read('app/composables/useDataLayer.ts').replace(/^\s*\/\/.*$/gm, ''), /phone|email|fullname/i)
  assert.match(read('app/plugins/contact-clicks.client.ts'), /click_call/)
  assert.match(read('app/plugins/contact-clicks.client.ts'), /click_zalo/)
  for (const [file, event] of [['app/pages/san-pham/[slug].vue', 'view_item'], ['app/composables/useShopCart.ts', 'add_to_cart'], ['app/pages/thanh-toan.vue', 'begin_checkout'], ['app/components/order/OrderThanksPage.vue', "pushDataLayer('purchase'"]]) {
    assert.ok(read(file).includes(event), `${file} sends ${event}`)
  }
})

test('a refusal removes ad click ids from the saved campaign and the lead source, keeping utm names', () => {
  const campaign = 'gclid=G1&gbraid=B1&wbraid=W1&utm_source=google&fbclid=F1'
  assert.equal(withoutRefusedClickIds(campaign, 'denied'), 'utm_source=google')
  assert.equal(withoutRefusedClickIds('gclid=G1', 'denied'), '')
  assert.equal(withoutRefusedClickIds(`/lien-he/?${campaign}`, 'denied'), '/lien-he/?utm_source=google')
  assert.equal(withoutRefusedClickIds('/lien-he/?gclid=G1', 'denied'), '/lien-he/')
  assert.equal(withoutRefusedClickIds('/lien-he/', 'denied'), '/lien-he/')
  for (const consent of ['granted', '']) assert.equal(withoutRefusedClickIds(`/lien-he/?${campaign}`, consent), `/lien-he/?${campaign}`)
})

test('capture, refusal and lead sending all apply the visitor choice', () => {
  const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
  assert.match(read('app/plugins/lead-attribution.client.ts'), /forgetRefusedClickIds\(\)\n\s+const campaign = withoutRefusedClickIds\(/)
  assert.match(read('app/utils/leadCampaign.ts'), /withoutRefusedClickIds\(saved\.campaign, deviceConsent\(\)\)/)
  assert.match(read('app/composables/useLeadForm.ts'), /withoutRefusedClickIds\(leadSourceFromUrl\(/)
  assert.match(read('app/components/CookieNotice.vue'), /localStorage\.setItem\(STORAGE_KEY, value\)[\s\S]*forgetRefusedClickIds\(\)/)
})
