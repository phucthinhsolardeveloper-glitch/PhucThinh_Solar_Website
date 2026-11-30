import { test } from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { newsAuthorNode, newsUpdatedDate } from '../shared/news-structured-data.ts'

const origin = 'https://phucthinhsolar.com'
const brand = 'Phúc Thịnh Solar'

test('an article signed with the brand name is authored by the Organization, not a Person', () => {
  assert.deepEqual(newsAuthorNode('Phúc Thịnh Solar', brand, origin), { '@type': 'Organization', '@id': `${origin}/#organization`, name: 'Phúc Thịnh Solar' })
  // Spacing, case and Unicode composition of the stored name do not turn the brand into a person.
  assert.equal(newsAuthorNode('  phúc   thịnh SOLAR ', brand, origin)['@type'], 'Organization')
  assert.equal(newsAuthorNode('Phúc Thịnh Solar', brand, origin)['@type'], 'Organization')
})

test('an article signed by a real person keeps a Person author', () => {
  assert.deepEqual(newsAuthorNode('Mai Anh Tuấn', brand, origin), { '@type': 'Person', name: 'Mai Anh Tuấn' })
  assert.equal(newsAuthorNode('Phúc Thịnh', brand, origin)['@type'], 'Person')
  assert.equal(newsAuthorNode('Phúc Thịnh Solar', '', origin)['@type'], 'Person')
})

test('the updated date shows only when the article changed on a later day than it was published', () => {
  assert.equal(newsUpdatedDate('2026-11-01', '2026-11-20'), '2026-11-20')
  assert.equal(newsUpdatedDate('2026-11-01', '2026-11-01'), null)
  assert.equal(newsUpdatedDate('2026-11-20', '2026-11-01'), null)
  assert.equal(newsUpdatedDate('', '2026-11-20'), null)
  assert.equal(newsUpdatedDate('2026-11-01', ''), null)
  assert.equal(newsUpdatedDate('2026-11-01', 'not-a-date'), null)
})

test('the article page uses the shared author rule and the meta line shows the updated date from the payload', () => {
  const view = readFileSync(new URL('../app/components/views/NewsDetailView.vue', import.meta.url), 'utf8')
  assert.match(view, /author: newsAuthorNode\(article\.author\.name,/)
  assert.doesNotMatch(view, /author: \{ '@type': 'Person'/)
  const article = readFileSync(new URL('../app/components/news-detail/NewsDetailArticle.vue', import.meta.url), 'utf8')
  assert.match(article, /newsUpdatedDate\(props\.article\.datePublished, props\.article\.dateModified\)/)
  assert.match(article, /<span v-if="updatedDate">Cập nhật <time :datetime="updatedDate">/)
})

test('a short company byline still matches when Admin stores the full legal entity name', () => {
  const legalName = 'CÔNG TY TNHH CÔNG NGHỆ - THƯƠNG MẠI VÀ DỊCH VỤ PHÚC THỊNH SOLAR'
  assert.equal(newsAuthorNode(brand, legalName, origin, [brand])['@type'], 'Organization')
  assert.equal(newsAuthorNode(legalName, legalName, origin, [brand])['@type'], 'Organization')
  assert.equal(newsAuthorNode('Mai Anh Tuấn', legalName, origin, [brand])['@type'], 'Person')
  assert.equal(newsAuthorNode('Phúc Thịnh', legalName, origin, [brand])['@type'], 'Person')
})
