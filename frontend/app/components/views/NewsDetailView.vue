<script setup lang="ts">
import { isPublicNewsDetailPayload } from '#shared/contracts/public-news-detail'
import type { PublicSitePayload } from '#shared/contracts/public-site'
import { isPublicSitePayload } from '#shared/contracts/public-site'
import { editorialPublicResponseStatus, editorialPublicRouteRobots } from '#shared/editorial-public-route'
import NewsCta from '~/components/news/NewsCta.vue'
import NewsDetailProducts from '~/components/news-detail/NewsDetailProducts.vue'
import NewsReadingProgress from '~/components/news-detail/NewsReadingProgress.vue'
import { canonicalPublicOrigin, canonicalPublicUrl } from '#shared/public-seo'
import { newsAuthorNode } from '#shared/news-structured-data'

const route = useRoute()
const config = useRuntimeConfig()
const fallbackSite: PublicSitePayload = { schemaVersion: 1, brand: { name: 'Phúc Thịnh Solar', hotline: '' }, productCategories: [] }
const { data: siteData } = await useFetch<unknown>('/_api/site', { default: () => fallbackSite })
const slug = computed(() => typeof route.params.slug === 'string' ? route.params.slug : '')
const { data, error } = await useAsyncData('news-detail', () => $fetch('/_api/news-detail', { query: { slug: slug.value } }), { watch: [slug] })
const payload = computed(() => isPublicNewsDetailPayload(data.value) ? data.value : null)
const errorStatus = (error.value as { statusCode?: unknown } | null)?.statusCode
const responseStatus = editorialPublicResponseStatus(true, errorStatus, !payload.value)
if (import.meta.server && responseStatus) setResponseStatus(responseStatus, responseStatus === 404 ? 'Not Found' : 'Bad Gateway')
const site = computed(() => isPublicSitePayload(siteData.value) ? siteData.value : fallbackSite)
const links = usePublicLinks()
const pageKeywords = computed(() => payload.value?.article.seo.keywords || '')

useSeoMeta({
  title: () => payload.value?.article.seo.title || 'Kiến thức',
  description: () => payload.value?.article.seo.description || '',
  robots: computed(() => editorialPublicRouteRobots(true, config.public.newsDetailPublicRouteIndexable, !!payload.value && !error.value)),
})
useHead({ meta: computed(() => pageKeywords.value ? [{ name: 'keywords', content: pageKeywords.value }] : []) })
usePublicSocialMeta({
  enabled: computed(() => !!payload.value && !error.value),
  title: computed(() => payload.value?.article.seo.title || 'Kiến thức'),
  description: computed(() => payload.value?.article.seo.description || ''),
  canonicalPath: computed(() => payload.value?.article.seo.canonical || route.path),
  image: computed(() => payload.value?.article.cover),
  type: 'article',
})
const articleJsonLd = computed(() => {
  const article = payload.value?.article
  if (!article) return null
  const siteOrigin = canonicalPublicOrigin(config.public.canonicalSiteOrigin)
  if (!siteOrigin) return null
  const url = canonicalPublicUrl(siteOrigin, article.seo.canonical)
  if (!url) return null
  const image = article.cover ? canonicalPublicUrl(config.public.canonicalSiteOrigin, article.cover) : null
  const node: Record<string, unknown> = {
    '@context': 'https://schema.org',
    '@type': 'NewsArticle',
    mainEntityOfPage: { '@type': 'WebPage', '@id': url },
    headline: article.title,
    url,
    author: newsAuthorNode(article.author.name, site.value.brand.name, siteOrigin, [fallbackSite.brand.name]),
    publisher: { '@type': 'Organization', '@id': `${siteOrigin}/#organization`, name: 'Phúc Thịnh Solar' },
  }
  if (image) node.image = [image]
  if (article.datePublished) node.datePublished = article.datePublished
  if (article.dateModified) node.dateModified = article.dateModified
  if (article.seo.description || article.description) node.description = article.seo.description || article.description
  return node
})
useHead({
  script: computed(() => articleJsonLd.value ? [{
    type: 'application/ld+json',
    innerHTML: JSON.stringify(articleJsonLd.value).replace(/</g, '\\u003c'),
  }] : []),
})
</script>

<template>
  <div class="text-navy-800">

    <div class="bg-slate-50/80">
      <div class="pts-container">
        <SiteBreadcrumb :items="[{ label: 'Kiến thức', to: links.generic('/tin-tuc/') }, ...(payload?.article.category && 'name' in payload.article.category ? [{ label: payload.article.category.name, to: links.generic(payload.article.category.url) }] : []), ...(payload ? [{ label: sentenceCase(payload.article.title) }] : [])]" />
      </div>
    </div>

    <main class="pts-container py-8 nav:py-16">

      <div v-if="error || !payload" class="min-h-[45vh] py-16">
        <h1 class="mb-3 text-3xl font-black tracking-tight">{{ responseStatus === 404 ? 'Không tìm thấy bài viết' : 'Không thể tải bài viết' }}</h1>
        <p class="mb-4 text-slate-500">{{ 'Nội dung bài viết hiện không khả dụng.' }}</p>
        <a class="font-bold text-gold-700" :href="links.generic('/tin-tuc/')">Quay lại Kiến thức →</a>
      </div>

      <template v-else>
        <NewsReadingProgress target="#news-article-body" />
        <div id="news-article-body"><NewsDetailArticle :article="payload.article" /></div>
        <div class="mx-auto w-full max-w-[1280px]"><NewsDetailProducts :article="payload.article" /></div>
        <NewsDetailRelated :items="payload.related" />
        <NewsCta v-if="payload.cta" :cta="payload.cta" :phone-label="payload.cta.hotline?.label || 'Gọi ngay hotline'" />
      </template>
    </main>

  </div>
</template>
