import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { isSizedSocialImage, canonicalPublicOrigin, canonicalPublicUrl, isPublicSeoIndexable, publicBreadcrumbStructuredData, publicSeoDescription, productSeoDescription, catalogSeoDescription, conciseSeoDescription, PUBLIC_CATALOG_ROOT_DESCRIPTION, publicSeoRobots, publicSeoTitle, publicSiteStructuredData, publicSocialImageUrl } from '../shared/public-seo.ts'
import { editorialPublicResponseStatus, editorialPublicRouteRobots } from '../shared/editorial-public-route.ts'

const frontendRoot = new URL('../', import.meta.url)
const read = (path) => readFileSync(new URL(path, frontendRoot), 'utf8')

test('canonical origin is taken only from the confirmed HTTPS site host', () => {
  assert.equal(canonicalPublicOrigin('https://phucthinhsolar.com'), 'https://phucthinhsolar.com')
  for (const origin of [
    'http://phucthinhsolar.com',
    'https://www.phucthinhsolar.com',
    'https://evil.example',
    'https://user@phucthinhsolar.com',
    'https://phucthinhsolar.com:8443',
    'https://phucthinhsolar.com/path',
    undefined,
  ]) assert.equal(canonicalPublicOrigin(origin), null)
})

test('canonical URL contains only a safe route path and never request-supplied origin/query', () => {
  assert.equal(canonicalPublicUrl('https://phucthinhsolar.com', '/giai-phap/solar/'), 'https://phucthinhsolar.com/giai-phap/solar/')
  for (const path of ['//evil.example/x', 'https://evil.example/x', '/a/../b', '/path?utm=1', '/path#hash', '/path\\evil', '']) {
    assert.equal(canonicalPublicUrl('https://phucthinhsolar.com', path), null)
  }
  assert.equal(canonicalPublicUrl('https://evil.example', '/safe/'), null)
})

test('social image uses an approved site URL at 1200x630 and falls back to the logo fitted on white', () => {
  assert.equal(publicSocialImageUrl('https://phucthinhsolar.com', '/upload/news/story.jpg'), 'https://phucthinhsolar.com/thumbs/1200x630x1/upload/news/story.jpg')
  assert.equal(publicSocialImageUrl('https://phucthinhsolar.com', '/upload/product/den.png'), 'https://phucthinhsolar.com/thumbs/1200x630x2/upload/product/den.png')
  assert.equal(publicSocialImageUrl('https://phucthinhsolar.com', '/assets/other/a.svg'), 'https://phucthinhsolar.com/assets/other/a.svg')
  assert.equal(publicSocialImageUrl('https://phucthinhsolar.com', ''), 'https://phucthinhsolar.com/thumbs/1200x630x2/upload/photo/logo-phucthinh-solar-wordmark-2026.png')
  assert.equal(isSizedSocialImage(publicSocialImageUrl('https://phucthinhsolar.com', '')), true)
  assert.equal(publicSocialImageUrl('https://phucthinhsolar.com', 'https://evil.example/image.jpg'), null)
})

test('public page titles add the PHP brand suffix once, including truncated legacy suffixes', () => {
  assert.equal(publicSeoTitle('Tin mới nhất'), 'Tin mới nhất | Phúc Thịnh Solar')
  // Too long with the suffix: the name alone, so search results do not cut the model code off.
  assert.equal(publicSeoTitle('Đèn Pha Năng Lượng Mặt Trời BLUE CARBON BCT-WR2.0 (100W)'), 'Đèn Pha Năng Lượng Mặt Trời BLUE CARBON BCT-WR2.0 (100W)')
  assert.equal(publicSeoTitle('  Tin mới nhất  '), 'Tin mới nhất | Phúc Thịnh Solar')
  assert.equal(publicSeoTitle('Tin mới nhất | Phúc Thịnh Solar'), 'Tin mới nhất | Phúc Thịnh Solar')
  assert.equal(publicSeoTitle('Tin mới nhất | Phúc Thịnh So'), 'Tin mới nhất | Phúc Thịnh So')
  assert.equal(publicSeoTitle('', 'Video'), 'Video | Phúc Thịnh Solar')
})

test('empty social descriptions use the PHP site-setting fallback instead of only the brand label', () => {
  assert.equal(publicSeoDescription('  Mô tả CMS  ', 'Tên doanh nghiệp'), 'Mô tả CMS')
  assert.equal(publicSeoDescription('', ' Tên doanh nghiệp '), 'Tên doanh nghiệp')
  assert.equal(publicSeoDescription('', ''), 'Phúc Thịnh Solar')
  assert.equal(publicSeoDescription(null, undefined), 'Phúc Thịnh Solar')
})

test('catalog and editorial category Open Graph descriptions use PHP empty-value fallback without changing page copy', () => {
  const catalog = read('app/components/catalog/CatalogPage.vue')
  const projects = read('app/components/projects/ProjectCategoryPage.vue')
  const solutions = read('app/components/solutions/SolutionCategoryPage.vue')
  for (const source of [projects, solutions]) {
    assert.match(source, /import \{[^\n]*publicSeoDescription[^\n]*\} from '#shared\/public-seo'/)
    assert.match(source, /const socialDescription = computed\(\(\) => publicSeoDescription\(/)
    assert.match(source, /usePublicSocialMeta\(\{[\s\S]*description: socialDescription/)
  }
  assert.match(catalog, /const socialDescription = metadataDescription/)
  assert.match(catalog, /usePublicSocialMeta\(\{[\s\S]*description: socialDescription/)
  assert.match(catalog, /useSeoMeta\(\{[\s\S]*description: metadataDescription/)
  assert.match(projects, /useSeoMeta\(\{[\s\S]*description: pageDescription/)
  assert.match(solutions, /useSeoMeta\(\{[\s\S]*description: pageDescription/)
})

test('breadcrumb JSON-LD mirrors the rendered route labels and rejects unsafe destinations', () => {
  const raw = publicBreadcrumbStructuredData('https://phucthinhsolar.com', '/tin-moi-nhat', [
    { label: 'Kiến thức', path: '/tin-tuc/' },
    { label: 'Tin mới nhất' },
  ])
  const data = JSON.parse(raw)
  assert.equal(data['@type'], 'BreadcrumbList')
  assert.deepEqual(data.itemListElement.map(({ name, item }) => [name, item]), [
    ['Trang chủ', 'https://phucthinhsolar.com/'],
    ['Kiến thức', 'https://phucthinhsolar.com/tin-tuc/'],
    ['Tin mới nhất', 'https://phucthinhsolar.com/tin-moi-nhat'],
  ])
  assert.equal(publicBreadcrumbStructuredData('https://phucthinhsolar.com', '/tin-moi-nhat', [{ label: 'X', path: 'https://evil.example/' }]), null)
  assert.ok(publicBreadcrumbStructuredData('https://phucthinhsolar.com', '/tin-moi-nhat', [{ label: '<script>' }]).includes('\\u003cscript>'))
})

test('breadcrumb JSON-LD omits an intermediate label when no public destination is known', () => {
  const raw = publicBreadcrumbStructuredData('https://phucthinhsolar.com', '/ho-tro/policy/', [
    { label: 'Chính sách & Hỗ trợ' },
    { label: 'Chính sách bảo hành' },
  ])
  const data = JSON.parse(raw)
  assert.deepEqual(data.itemListElement.map(({ name, item }) => [name, item]), [
    ['Trang chủ', 'https://phucthinhsolar.com/'],
    ['Chính sách bảo hành', 'https://phucthinhsolar.com/ho-tro/policy/'],
  ])
})

test('Organization and homepage WebSite JSON-LD use only the canonical host and public CMS fields', () => {
  const site = {
    schemaVersion: 1,
    brand: { name: 'CÔNG TY TNHH CÔNG NGHỆ - THƯƠNG MẠI VÀ DỊCH VỤ PHÚC THỊNH SOLAR', hotline: '0944 555 567', logo: '/upload/photo/logo.webp' },
    productCategories: [],
    footer: {
      companyName: '',
      contactText: { format: 'sanitized-html', html: '', sanitizedBy: 'pts_public_richtext', sanitizerVersion: 1 },
      policies: [],
      locations: [{ name: 'Trụ sở chính', address: 'Gia Lai', mapUrl: 'https://maps.app.goo.gl/abc' }, { name: 'Kho TP.HCM', address: '387 Trần Xuân Soạn', mapUrl: 'javascript:alert(1)' }],
      socialLinks: [{ label: 'Facebook', href: 'https://facebook.com/pts' }, { label: 'Google', href: 'https://google.com' }],
    },
  }
  const about = JSON.parse(publicSiteStructuredData('https://phucthinhsolar.com', '/gioi-thieu/', site))
  assert.deepEqual(about['@type'], ['Organization', 'LocalBusiness'])
  assert.equal(about.hasMap, 'https://maps.app.goo.gl/abc')
  assert.equal(about.image, 'https://phucthinhsolar.com/upload/photo/logo.webp')
  assert.deepEqual(about.department.map((branch) => [branch.name, branch.address.streetAddress, 'hasMap' in branch]), [['Phúc Thịnh Solar – Kho TP.HCM', '387 Trần Xuân Soạn', false]])
  assert.equal('openingHoursSpecification' in about, false)
  assert.equal(about['@id'], 'https://phucthinhsolar.com/#organization')
  assert.equal(about.legalName, 'CÔNG TY TNHH CÔNG NGHỆ - THƯƠNG MẠI VÀ DỊCH VỤ PHÚC THỊNH SOLAR')
  assert.equal(about.logo.url, 'https://phucthinhsolar.com/upload/photo/logo.webp')
  assert.equal(about.telephone, '0944 555 567')
  assert.deepEqual(about.sameAs, ['https://facebook.com/pts'])
  assert.equal(about.address.streetAddress, 'Gia Lai')
  assert.equal(about.address.addressRegion, 'Gia Lai')
  assert.equal('email' in about, false)

  const homeJson = publicSiteStructuredData('https://phucthinhsolar.com', '/', site)
  const home = JSON.parse(homeJson)
  assert.deepEqual(home['@graph'].map((node) => node['@type']), [['Organization', 'LocalBusiness'], 'WebSite'])
  assert.equal(home['@graph'][1].publisher['@id'], 'https://phucthinhsolar.com/#organization')
  assert.equal(publicSiteStructuredData('https://evil.example', '/', site), null)
  const dangerousCmsText = publicSiteStructuredData('https://phucthinhsolar.com', '/gioi-thieu/', {
    ...site,
    brand: { ...site.brand, hotline: '<script>alert(1)</script>' },
  })
  assert.doesNotMatch(dangerousCmsText, /<script>/)
  assert.match(dangerousCmsText, /\\u003cscript>/)
})

test('filtered and empty public route states cannot be indexable', () => {
  assert.equal(isPublicSeoIndexable(true, true, false), true)
  assert.equal(isPublicSeoIndexable(true, true, true), false)
  assert.equal(isPublicSeoIndexable(true, false, false), false)
  assert.equal(isPublicSeoIndexable(false, true, false), false)
  assert.equal(publicSeoRobots(true, true), 'index, follow')
  assert.equal(publicSeoRobots(true, true, true), 'noindex, nofollow, noarchive')
  assert.equal(publicSeoRobots(true, false), 'noindex, nofollow, noarchive')
})

test('legacy product aliases resolve to Nuxt canonical routes and do not duplicate page content', () => {
  const alias = read('app/pages/product/[slug].vue')
  const rootAlias = read('app/pages/product/index.vue')
  const aliasMiddleware = read('app/middleware/product-old-path-redirect.ts')
  const rootMiddleware = read('app/middleware/product-root-alias-public-route.ts')
  assert.match(alias, /middleware:\s*['"]product-old-path-redirect['"]/)
  assert.match(rootAlias, /middleware:\s*['"]product-root-alias-public-route['"]/)
  assert.match(aliasMiddleware, /_api\/public-route-resolve/)
  assert.doesNotMatch(aliasMiddleware, /PublicRouteEnabled|legacyProductDetailPublicPath|phpPublicRouteUrl/)
  assert.match(aliasMiddleware, /_api\/public-route-resolve/)
  assert.match(rootMiddleware, /navigateTo\(CATALOG_PUBLIC_PATH, \{ redirectCode: 301 \}\)/)
})

test('each renderable public content route wires the canonical and social metadata helper', () => {
  const owners = [
    'app/components/home/HomePageContent.vue',
    'app/pages/gioi-thieu.vue',
    'app/pages/giai-phap.vue',
    'app/components/views/SolutionDetailView.vue',
    'app/components/contact/ContactPageContent.vue',
    'app/components/dealer/DealerPageContent.vue',
    'app/components/catalog/CatalogPage.vue',
    'app/pages/san-pham/[slug].vue',
    'app/components/catalog/BrandDetailPage.vue',
    'app/components/catalog/SearchResultsPage.vue',
    'app/components/views/NewsView.vue',
    'app/components/views/NewsDetailView.vue',
    'app/components/views/ProjectsView.vue',
    'app/components/views/ProjectDetailView.vue',
    'app/components/views/GalleryView.vue',
    'app/components/views/GalleryDetailView.vue',
    'app/components/views/VideoView.vue',
    'app/components/views/PolicyView.vue',
  ]
  for (const path of owners) assert.match(read(path), /usePublicSocialMeta\(/, `${path} needs public metadata`)
})

test('product detail is an Open Graph product with a priced Offer from the shared builder and the category breadcrumb', () => {
  assert.match(read('app/pages/san-pham/[slug].vue'), /usePublicSocialMeta\([\s\S]*type: 'product'/)
  const schema = read('app/composables/useProductDetailData.ts')
  assert.match(schema, /productOfferNode\(pricing, p\.merchant, canonicalUrl, siteOrigin\)/)
  assert.match(schema, /productIdentifierFields\(p\.merchant\)/)
  // Stock is never asserted from a price alone.
  assert.doesNotMatch(schema, /InStock/)
  assert.match(schema, /payload\.value\?\.breadcrumbs/)
})

test('brand, policy and news-category pages never go out without a meta description', () => {
  assert.match(read('app/components/catalog/BrandDetailPage.vue'), /conciseSeoDescription\(`Sản phẩm \$\{data\.value\.brand\.name\}/)
  assert.match(read('app/components/views/PolicyView.vue'), /conciseSeoDescription\(data\.value\?\.content\.html\.replace/)
  assert.match(read('app/components/news/NewsCategoryPage.vue'), /conciseSeoDescription\(`Chuyên mục \$\{category\.value\.name\}/)
})

test('SEO image fallbacks use the Admin SEO photo before the shared logo fallback', () => {
  assert.match(read('app/pages/gioi-thieu.vue'), /image: computed\(\(\) => about\.value\?\.seo\?\.image \|\| undefined\)/)
  assert.match(read('app/components/contact/ContactPageContent.vue'), /image: computed\(\(\) => contact\.value\?\.seo\.image \|\| undefined\)/)
  assert.match(read('app/components/dealer/DealerPageContent.vue'), /image: computed\(\(\) => dealer\.value\?\.seo\?\.image \|\| undefined\)/)
  assert.match(read('app/components/views/VideoView.vue'), /image: computed\(\(\) => payload\.value\?\.seo\.image \|\| undefined\)/)
  assert.match(read('app/components/catalog/CatalogPage.vue'), /image: computed\(\(\) => catalogData\.value\?\.seo\.image \|\| \(route\.path === '\/thuong-hieu\/' \? undefined : catalogData\.value\?\.categoryHero\?\.image\)\)/)
  assert.match(read('app/components/views/ProjectsView.vue'), /image: computed\(\(\) => projects\.value\?\.seo\?\.image \|\| projects\.value\?\.featured\?\.image \|\| projects\.value\?\.projects\[0\]\?\.image \|\| undefined\)/)
  assert.match(read('app/components/views/NewsView.vue'), /image: computed\(\(\) => news\.value\?\.seo\?\.image \|\| undefined\)/)
  assert.match(read('app/components/views/SolutionDetailView.vue'), /image: computed\(\(\) => data\.value\?\.seo\?\.image \|\| data\.value\?\.solution\?\.image \|\| undefined\)/)
  assert.match(read('app/components/home/HomePageContent.vue'), /image: computed\(\(\) => home\.value\?\.seo\.image \|\| home\.value\?\.hero\?\.\[0\]\?\.image \|\| undefined\)/)
})

test('public editorial metadata hides filtered, empty, and failed pages from indexing', () => {
  assert.equal(editorialPublicRouteRobots(true, true, true, false), 'index, follow')
  assert.equal(editorialPublicRouteRobots(true, true, true, true), 'noindex, nofollow, noarchive')
  assert.equal(editorialPublicRouteRobots(true, true, false, false), 'noindex, nofollow, noarchive')
  assert.equal(editorialPublicResponseStatus(true, 404, true), 404)
  assert.equal(editorialPublicResponseStatus(true, undefined, true), 502)
  assert.equal(editorialPublicResponseStatus(false, undefined, true), undefined)
})

test('Nuxt uses the source-verified canonical host and the reusable metadata composable', () => {
  const config = read('nuxt.config.ts')
  const composable = read('app/composables/usePublicSocialMeta.ts')
  assert.match(config, /canonicalSiteOrigin:\s*'https:\/\/phucthinhsolar\.com'/)
  assert.match(composable, /rel:\s*'canonical'/)
  assert.match(composable, /ogTitle:/)
  assert.match(composable, /ogDescription:/)
  assert.match(composable, /ogUrl:/)
  assert.match(composable, /ogImage:/)
  assert.match(composable, /twitterCard:/)
})

test('shared public shell renders the canonical Organization schema from the PHP site DTO', () => {
  const header = read('app/components/SiteHeader.vue')
  assert.match(header, /publicSiteStructuredData\(config\.public\.canonicalSiteOrigin, route\.path, props\.site\)/)
  assert.match(header, /key: 'pts-public-organization-schema'/)
})

test('product meta description: explicit SEO, then sanitized summary, then name/category only', () => {
  assert.equal(productSeoDescription({ seo: '  Mô tả SEO riêng  ', summary: 'x', name: 'Đèn A' }), 'Mô tả SEO riêng')
  for (const blank of ['', '   ', '\n\t', null, undefined]) {
    assert.equal(productSeoDescription({ seo: blank, summary: 'Tóm tắt thật', name: 'Đèn A' }), 'Tóm tắt thật')
  }
  const html = productSeoDescription({ seo: ' ', summary: '<p>Đèn <strong>mạnh</strong>&nbsp;&amp; bền</p><script>alert(1)</script><br>Dùng ngoài trời</p>', name: 'Đèn A' })
  assert.equal(html, 'Đèn mạnh & bền Dùng ngoài trời')
  assert.doesNotMatch(html, /[<>]|&nbsp;|alert/)
  const fallback = productSeoDescription({ seo: '', summary: '<p> </p>', name: 'Đèn Pha 200W', category: 'Đèn NLMT' })
  assert.match(fallback, /Đèn Pha 200W/)
  assert.match(fallback, /Đèn NLMT/)
  assert.match(fallback, /Phúc Thịnh Solar/)
  assert.doesNotMatch(fallback, /\d+\s?(đ|VND|năm)|bảo hành|xuất xứ|chính hãng/i)
  assert.equal(productSeoDescription({ seo: '', summary: '', name: '' }), '')
})

test('meta descriptions are concise and cut at a word boundary', () => {
  const long = productSeoDescription({ summary: 'từ '.repeat(200) })
  assert.ok(long.length <= 160, String(long.length))
  assert.ok(long.endsWith('…'))
  assert.equal(conciseSeoDescription('ngắn gọn'), 'ngắn gọn')
})

test('catalog meta description names the real category and never repeats the generic text', () => {
  const a = catalogSeoDescription({ seo: '', categoryName: 'Đèn năng lượng mặt trời', total: 12 })
  const b = catalogSeoDescription({ seo: ' ', categoryName: 'Biến tần inverter', total: 5 })
  assert.match(a, /Đèn năng lượng mặt trời/)
  assert.match(a, /12 sản phẩm/)
  assert.match(b, /Biến tần inverter/)
  assert.notEqual(a, b)
  assert.ok(a.length <= 160 && b.length <= 160)
  assert.equal(catalogSeoDescription({ seo: '<p>Mô tả   riêng</p>', categoryName: 'Pin' }), 'Mô tả riêng')
  assert.doesNotMatch(catalogSeoDescription({ categoryName: 'Pin lưu trữ' }), /undefined|null|\{|\}|0 sản phẩm/)
})

test('a category description names its real product groups and brands, in whole parts within the limit', () => {
  const full = catalogSeoDescription({ categoryName: 'Đèn năng lượng mặt trời', total: 192, groups: ['Đèn Pha', 'Đèn Đường', 'Đèn Sân Vườn', 'Đèn UFO', 'Đèn Ốp Trần'], brands: ['BLUE CARBON', 'ORIANA', 'JINDIAN'] })
  assert.equal(full, 'Đèn năng lượng mặt trời: 192 sản phẩm gồm Đèn Pha, Đèn Đường, Đèn Sân Vườn, Đèn UFO. Thương hiệu BLUE CARBON, ORIANA, JINDIAN.')
  const short = catalogSeoDescription({ categoryName: 'Tấm pin năng lượng mặt trời', total: 19, groups: [], brands: ['LONGi', 'Canadian Solar'] })
  assert.equal(short, 'Tấm pin năng lượng mặt trời: 19 sản phẩm. Thương hiệu LONGi, Canadian Solar. Xem thông số, hỏi giá tại Phúc Thịnh Solar.')
  const long = catalogSeoDescription({ categoryName: 'Thiết bị và phụ kiện điện mặt trời '.repeat(3), total: 9, groups: ['Nhóm rất dài số một', 'Nhóm rất dài số hai'], brands: ['Thương hiệu dài'] })
  assert.ok(long.length <= 160, long)
  assert.equal(catalogSeoDescription({ seo: 'Mô tả riêng', categoryName: 'Pin', brands: ['A'] }), 'Mô tả riêng')
})

test('root /san-pham description is concise and topical even when the CMS sends the company intro', () => {
  const root = catalogSeoDescription({ seo: 'Ngọn cờ đầu '.repeat(40), categoryName: '' })
  assert.equal(root, PUBLIC_CATALOG_ROOT_DESCRIPTION)
  assert.ok(root.length <= 160)
  assert.match(root, /năng lượng mặt trời/)
})

test('product page and catalog feed one consistent description to meta, og and twitter', () => {
  const product = read('app/pages/san-pham/[slug].vue')
  assert.match(product, /productSeoDescription\(/)
  assert.doesNotMatch(product, /seo\.description \?\? ''/)
  assert.match(product, /useSeoMeta\(\{[\s\S]*description: productDescription/)
  assert.match(product, /usePublicSocialMeta\(\{[\s\S]*description: productDescription/)
  assert.doesNotMatch(read('app/components/catalog/CatalogPage.vue'), /Khám phá thiết bị chiếu sáng/)
})

test('GTM takes priority over standalone GA4, and shop events use the shared gtag queue', () => {
  const app = read('app/app.vue')
  assert.match(app, /const ga4Id = computed\(\(\) => onLiveSite && !gtmId\.value && \/\^G-\[A-Z0-9\]\{6,12\}\$\//)
  assert.match(app, /googletagmanager\.com\/gtag\/js\?id=\$\{ga4Id\.value\}/)
  assert.match(read('app/composables/useDataLayer.ts'), /dispatchGa4Event\(target/)
  assert.match(read('app/utils/ga4Event.ts'), /dataLayer\.push\(\{ event, \.\.\.params \}\)/)
  assert.match(read('shared/contracts/public-site.ts'), /value\.ga4Id !== undefined/)
})

test('a catalog canonical may carry one page number, nothing else', () => {
  assert.equal(canonicalPublicUrl('https://phucthinhsolar.com', '/danh-muc-san-pham/den-nlmt/?page=2'), 'https://phucthinhsolar.com/danh-muc-san-pham/den-nlmt/?page=2')
  assert.equal(canonicalPublicUrl('https://phucthinhsolar.com', '/danh-muc-san-pham/den-nlmt/?page=2&sort=price'), null)
  assert.equal(canonicalPublicUrl('https://phucthinhsolar.com', '/san-pham/?page=0'), null)
  assert.equal(canonicalPublicUrl('https://phucthinhsolar.com', '/san-pham/?q=<x>'), null)
})
