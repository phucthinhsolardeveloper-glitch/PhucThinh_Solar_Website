import test from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { canonicalPublicUrl } from '../shared/public-seo.ts'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('order lookup posts code and phone straight to the API with the form token, and keeps nothing', () => {
  const page = read('app/components/order/OrderLookupPage.vue')
  assert.match(page, /\$fetch<unknown>\('\/api\/v1\/order-lookup'/)
  assert.match(page, /csrfToken: meta\.csrfToken, code: code\.value, phone: phone\.value/)
  assert.doesNotMatch(page, /localStorage|sessionStorage|pushDataLayer|gtag/)
  assert.match(page, /route\.query\.ma/)
})

test('the thank-you page and the lookup share one transfer card', () => {
  for (const file of ['OrderThanksPage.vue', 'OrderLookupPage.vue']) assert.match(read(`app/components/order/${file}`), /<OrderTransferCard /)
  assert.match(read('app/components/order/OrderTransferCard.vue'), /<slot \/>/)
})

test('the lookup path is reserved so no product or post can take it', () => {
  assert.match(read('shared/public-route-gate.ts'), /'tra-cuu-don-hang'/)
})

test('order lookup uses the trusted absolute canonical without order code or phone', () => {
  const page = read('app/components/order/OrderLookupPage.vue')
  assert.match(page, /const PATH = '\/tra-cuu-don-hang\/'/)
  assert.match(page, /usePublicSocialMeta\(\{ title, description, canonicalPath: PATH \}\)/)
  assert.doesNotMatch(page, /rel: 'canonical', href: PATH/)
  assert.equal(canonicalPublicUrl('https://phucthinhsolar.com', '/tra-cuu-don-hang/'), 'https://phucthinhsolar.com/tra-cuu-don-hang/')
  assert.equal(canonicalPublicUrl('https://evil.example', '/tra-cuu-don-hang/'), null)
})

test('the lookup page answers 404 unless the Admin switch is on', () => {
  const page = read('app/components/order/OrderLookupPage.vue')
  assert.match(page, /useFetch<unknown>\('\/_api\/order-lookup'\)/)
  assert.match(page, /!status\.value\.enabled\) throw createError\(\{ statusCode: 404/)
  assert.match(page, /isPublicOrderLookupStatus\(status\.value\)\) throw createError\(\{ statusCode: 502/)
  assert.match(read('server/routes/_api/order-lookup.get.ts'), /endpoint: '\/api\/v1\/order-lookup'/)
})
