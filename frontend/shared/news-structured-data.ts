const normalizeName = (value: string): string => value.normalize('NFC').trim().replace(/\s+/g, ' ').toLocaleLowerCase('vi')

/**
 * schema.org author for an article. An author named like the brand/site is the company itself, so it is an
 * Organization pointing at the site's organization node; any other name stays a Person.
 */
export function newsAuthorNode(authorName: string, brandName: string, siteOrigin: string, brandAliases: readonly string[] = []): Record<string, unknown> {
  const name = authorName.trim()
  const organizationNames = [brandName, ...brandAliases].map(normalizeName).filter(Boolean)
  if (name && organizationNames.includes(normalizeName(name))) {
    return { '@type': 'Organization', '@id': `${siteOrigin}/#organization`, name }
  }
  return { '@type': 'Person', name }
}

const ISO_DATE = /^\d{4}-\d{2}-\d{2}$/

/** The "Cập nhật" date to show: only when the modified day is strictly after the published day; otherwise null. */
export function newsUpdatedDate(datePublished: string | null | undefined, dateModified: string | null | undefined): string | null {
  if (!datePublished || !dateModified || !ISO_DATE.test(datePublished) || !ISO_DATE.test(dateModified)) return null
  return dateModified > datePublished ? dateModified : null
}
