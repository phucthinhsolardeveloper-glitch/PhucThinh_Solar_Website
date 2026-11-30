import { test } from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { isProductSnippetEligible, productAggregateRatingNode, productIdentifierFields, productOfferNode } from '../shared/product-structured-data.ts'

const origin = 'https://phucthinhsolar.com'
const url = `${origin}/san-pham/den-a`
const priced = { mode: 'price', currency: 'VND', regularPrice: 1200000, salePrice: 990000 }

test('a priced product keeps its Offer and price but states no availability until it is verified', () => {
  const offer = productOfferNode(priced, undefined, url, origin)
  assert.deepEqual(offer, {
    '@type': 'Offer', url, priceCurrency: 'VND', price: 990000,
    itemCondition: 'https://schema.org/NewCondition', seller: { '@id': `${origin}/#organization` },
  })
  assert.equal('availability' in offer, false)
  assert.equal('availability' in productOfferNode(priced, {}, url, origin), false)
})

test('Admin-verified availability becomes InStock, matching the verified Merchant feed', () => {
  assert.equal(productOfferNode(priced, { availability: 'in_stock' }, url, origin).availability, 'https://schema.org/InStock')
  assert.equal(productOfferNode({ ...priced, salePrice: null }, { availability: 'in_stock' }, url, origin).price, 1200000)
})

test('quote-only or unpriced products get no Offer at all', () => {
  assert.equal(productOfferNode({ mode: 'quote', currency: 'VND', regularPrice: null, salePrice: null }, { availability: 'in_stock' }, url, origin), null)
  assert.equal(productOfferNode({ mode: 'price', currency: 'VND', regularPrice: null, salePrice: null }, undefined, url, origin), null)
  assert.equal(productOfferNode(null, undefined, url, origin), null)
})

test('only validated manufacturer identifiers reach the Product node', () => {
  assert.deepEqual(productIdentifierFields(undefined), {})
  assert.deepEqual(productIdentifierFields({ availability: 'in_stock' }), {})
  assert.deepEqual(productIdentifierFields({ gtin: '042100005264', mpn: 'MPN-22' }), { gtin: '042100005264', mpn: 'MPN-22' })
})

test('a Product node is published only with a real offer or approved reviews', () => {
  const base = { '@type': 'Product', name: 'Đèn A', sku: 'A', image: [`${origin}/a.jpg`] }
  assert.equal(isProductSnippetEligible(base), false)
  assert.equal(isProductSnippetEligible({ ...base, gtin: '042100005264' }), false)
  assert.equal(isProductSnippetEligible({ ...base, offers: productOfferNode(priced, undefined, url, origin) }), true)
  assert.equal(isProductSnippetEligible({ ...base, aggregateRating: { '@type': 'AggregateRating', ratingValue: 5, reviewCount: 1 } }), true)
})

test('the product page filters its Product node through the eligibility rule', () => {
  const source = readFileSync(new URL('../app/composables/useProductDetailData.ts', import.meta.url), 'utf8')
  assert.match(source, /isProductSnippetEligible\(productNode\) \? \[productNode\] : \[\]/)
})

test('no AggregateRating is stated for a product with zero reviews or no average', () => {
  assert.equal(productAggregateRatingNode({ total: 0, average: 0 }), null)
  assert.equal(productAggregateRatingNode({ total: 0, average: 4.5 }), null)
  assert.equal(productAggregateRatingNode({ total: 3, average: 0 }), null)
  assert.equal(productAggregateRatingNode(undefined), null)
  assert.equal(productAggregateRatingNode(null), null)
  assert.deepEqual(productAggregateRatingNode({ total: 3, average: 4.7 }), { '@type': 'AggregateRating', ratingValue: 4.7, reviewCount: 3 })
})

test('the product page builds its rating only through the shared guard', () => {
  const source = readFileSync(new URL('../app/composables/useProductDetailData.ts', import.meta.url), 'utf8')
  assert.match(source, /productAggregateRatingNode\(extras\.value\?\.reviews\)/)
  assert.equal(source.match(/'AggregateRating'/g), null)
})

test('zero rating does not make an unpriced Product eligible', () => {
  const rating = productAggregateRatingNode({ total: 3, average: 0 })
  assert.equal(isProductSnippetEligible({ aggregateRating: rating }), false)
  assert.equal(isProductSnippetEligible({ aggregateRating: productAggregateRatingNode({ total: 3, average: 4.7 }) }), true)
  assert.equal(isProductSnippetEligible({ aggregateRating: rating, offers: productOfferNode(priced, undefined, url, origin) }), true)
})
