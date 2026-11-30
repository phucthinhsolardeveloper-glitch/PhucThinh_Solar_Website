import type { PublicCatalogPricing } from './contracts/public-catalog.ts'
import type { PublicProductMerchant } from './contracts/public-product-detail.ts'

/**
 * schema.org Offer for a product page, or null when no public price is shown. The shop sells new equipment only.
 * Availability is optional for Product and merchant listing snippets, so it is stated only when staff verified it in
 * Admin (the field the verified Merchant feed uses); a price alone does not prove the item ships now.
 */
export function productOfferNode(pricing: PublicCatalogPricing | null | undefined, merchant: PublicProductMerchant | undefined, canonicalUrl: string, siteOrigin: string): Record<string, unknown> | null {
  if (pricing?.mode !== 'price') return null
  const price = pricing.salePrice ?? pricing.regularPrice
  if (!price) return null
  return {
    '@type': 'Offer',
    url: canonicalUrl,
    priceCurrency: pricing.currency,
    price,
    itemCondition: 'https://schema.org/NewCondition',
    ...(merchant?.availability === 'in_stock' ? { availability: 'https://schema.org/InStock' } : {}),
    seller: { '@id': `${siteOrigin}/#organization` },
  }
}

/**
 * Google rejects a Product snippet that has none of offers, review or aggregateRating. A quote-only product without
 * approved reviews therefore publishes no Product node at all rather than an invalid one or an invented price.
 * https://developers.google.com/search/docs/appearance/structured-data/product-snippet
 */
export function isProductSnippetEligible(node: Record<string, unknown>): boolean {
  return Boolean(node.offers || node.aggregateRating)
}

/** schema.org AggregateRating, or null when there is no published review to rate (count 0 or no average). */
export function productAggregateRatingNode(reviews: { total: number; average: number } | null | undefined): Record<string, unknown> | null {
  if (!reviews || !Number.isFinite(reviews.total) || reviews.total <= 0) return null
  if (!Number.isFinite(reviews.average) || reviews.average <= 0) return null
  return { '@type': 'AggregateRating', ratingValue: reviews.average, reviewCount: reviews.total }
}

/** Manufacturer identifiers that passed the backend GTIN/MPN checks; nothing is derived from the internal SKU. */
export function productIdentifierFields(merchant: PublicProductMerchant | undefined): Record<string, string> {
  const fields: Record<string, string> = {}
  if (merchant?.gtin) fields.gtin = merchant.gtin
  if (merchant?.mpn) fields.mpn = merchant.mpn
  return fields
}
