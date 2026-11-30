<script setup lang="ts">
import type { PublicCatalogProduct } from '#shared/contracts/public-catalog'

const props = withDefaults(defineProps<{ products: PublicCatalogProduct[]; layout?: 'grid' | 'rail' }>(), { layout: 'grid' })
const links = usePublicLinks()
const railRef = ref<HTMLElement | null>(null)
const failedImages = ref<Set<number>>(new Set())
const failedThumbnailImages = ref<Set<number>>(new Set())
const oversizedProductImages: Record<string, string> = {
  '/upload/product/t-bat-tsys-d53-2-4295.png': '/assets/images/site-visuals/media-fallbacks/brand-tbat-tsys-d53.webp',
}

function productImage(src: string): string {
  return oversizedProductImages[src] || src
}

function productImageSrc(product: PublicCatalogProduct): string {
  const original = productImage(product.media[0] || '')
  if (!original.startsWith('/upload/product/') || failedThumbnailImages.value.has(product.id)) return original
  return thumbUrl(original, 640, 640)
}

function productImageSrcSet(product: PublicCatalogProduct): string | undefined {
  const original = productImage(product.media[0] || '')
  if (!original.startsWith('/upload/product/') || failedThumbnailImages.value.has(product.id)) return undefined
  return [320, 480, 640].map((width) => `${thumbUrl(original, width, width)} ${width}w`).join(', ')
}

// A rail is a secondary list far down the page: its pictures must not compete with the main one. In the grid the
// first cards are on screen at once.
function isLeadCard(index: number): boolean {
  return props.layout === 'grid' && index < 4
}

// Phone widths are the card's real width (two columns less the page padding and gap), so a 1.75x screen takes 320px
// instead of 480px. The grid keeps two columns up to 820px.
const cardSizes = computed(() => props.layout === 'rail'
  ? '(min-width: 1024px) 25vw, (min-width: 768px) 33vw, calc(50vw - 40px)'
  : '(min-width: 1024px) 25vw, (min-width: 821px) 33vw, calc(50vw - 27px)')

function scrollRail(direction: -1 | 1) {
  const rail = railRef.value
  if (!rail) return
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  rail.scrollBy({ left: direction * Math.max(rail.clientWidth * 0.82, 240), behavior: reducedMotion ? 'auto' : 'smooth' })
}

function markImageFailed(productId: number) {
  const next = new Set(failedImages.value)
  next.add(productId)
  failedImages.value = next
}

function markImageError(product: PublicCatalogProduct) {
  if (!failedThumbnailImages.value.has(product.id) && product.media[0]?.startsWith('/upload/product/')) {
    failedThumbnailImages.value = new Set(failedThumbnailImages.value).add(product.id)
    return
  }
  markImageFailed(product.id)
}

// Per-card add-to-cart state, kept local to this grid (not the shared
// useShopCart `loading`/`error` state, which is a single global flag -
// reusing it here would make every card show "Đang thêm…" at once).
const { mutate } = useShopCart()
const { celebrate } = useCartFeedback()
const { openConsultation } = useStorefrontModal()
const addingIds = ref<Set<number>>(new Set())
const addedIds = ref<Set<number>>(new Set())
const cartErrors = ref<Map<number, string>>(new Map())

const addedTimers = new Map<number, ReturnType<typeof setTimeout>>()
onBeforeUnmount(() => { for (const timer of addedTimers.values()) clearTimeout(timer) })

async function addToCart(product: PublicCatalogProduct, trigger?: EventTarget | null) {
  const card = trigger instanceof HTMLElement ? trigger.closest('article') : null
  addingIds.value = new Set(addingIds.value).add(product.id)
  const nextErrors = new Map(cartErrors.value)
  nextErrors.delete(product.id)
  cartErrors.value = nextErrors
  try {
    await mutate({ action: 'add', productId: product.id, quantity: 1 })
    addedIds.value = new Set(addedIds.value).add(product.id)
    celebrate({ name: product.name, image: productImageSrc(product), quantity: 1, from: card?.querySelector('img') })
    // The button confirms for 2s, then returns to its normal label.
    clearTimeout(addedTimers.get(product.id))
    addedTimers.set(product.id, setTimeout(() => {
      const next = new Set(addedIds.value)
      next.delete(product.id)
      addedIds.value = next
    }, 2000))
  } catch (reason) {
    const message = reason instanceof Error ? reason.message : 'Không thể thêm vào giỏ hàng.'
    const errors = new Map(cartErrors.value)
    errors.set(product.id, message)
    cartErrors.value = errors
  } finally {
    const next = new Set(addingIds.value)
    next.delete(product.id)
    addingIds.value = next
  }
}

/**
 * Định dạng tiền kiểu Việt Nam: 1.234.000đ
 * dùng number_format($price, 0, ',', '.') + hậu tố "đ" — dấu CHẤM phân cách
 * nghìn, không có phần thập phân. 'vi-VN' của Intl cho đúng kết quả đó vì
 * locale này dùng dấu chấm làm thousands separator.
 */
function formatMoney(value: number): string {
  return `${new Intl.NumberFormat('vi-VN').format(value)}đ`
}

/** Công suất hiển thị dạng "650W" — bỏ số 0 thừa, không phần thập phân khi là số nguyên. */
function formatPower(watts: number): string {
  return `${Number.isInteger(watts) ? watts : watts.toFixed(1)}W`
}

function quickSpecText(product: PublicCatalogProduct): string {
  if (product.quickSpecs?.length) return product.quickSpecs.join(' · ')
  return product.powerWatts ? formatPower(product.powerWatts) : ''
}

function productHref(product: PublicCatalogProduct) {
  return links.product(product.slug)
}

function discountPercent(product: PublicCatalogProduct): number | null {
  const pricing = product.pricing
  if (pricing?.mode === 'price' && pricing.regularPrice && pricing.salePrice && pricing.salePrice < pricing.regularPrice) {
    return Math.round(((pricing.regularPrice - pricing.salePrice) / pricing.regularPrice) * 100)
  }
  return null
}

// Compare: a toggle on each card; the floating tray opens the table.
const compare = useProductCompare()
const mounted = ref(false)
onMounted(() => { mounted.value = true })
const fullId = ref<number | null>(null)
let fullTimer: ReturnType<typeof setTimeout> | undefined
function toggleCompare(product: PublicCatalogProduct) {
  if (compare.toggle({ id: product.id, name: product.name, image: product.media[0] || '' })) return
  fullId.value = product.id
  clearTimeout(fullTimer)
  fullTimer = setTimeout(() => { fullId.value = null }, 2200)
}
onBeforeUnmount(() => clearTimeout(fullTimer))
</script>

<template>
  <!--
    Lưới đo từ ảnh production 2026-10-26 (danh mục tấm pin, 1920px): 4 cột rộng
    đúng 337px, mép trái 447/800/1153/1506 -> khoảng cách ngang 16px, tổng lưới
    1396px. Nút trong thẻ cao 40px.

    DTO có powerWatts +
    pricing giờ có thật, lấy từ publicProductPricesVisible() và status
    'baogia' — cùng logic trang chi tiết sản phẩm. Khi pricing.mode = 'quote'
    (tắt hiển thị giá công khai, hoặc sản phẩm cố ý ẩn giá) thì hiện "Liên hệ
    để nhận báo giá" như trước — không suy luận hay bịa giá.
  -->
  <div v-if="products.length" class="relative min-w-0">
    <div v-if="props.layout === 'rail' && products.length > 2" class="mb-3 flex justify-end gap-2 max-tb:hidden" role="group" aria-label="Điều hướng sản phẩm liên quan">
      <UButton
        type="button"
        color="neutral"
        variant="outline"
        size="lg"
        square
        icon="i-lucide-chevron-left"
        aria-label="Sản phẩm trước"
        class="public-neutral-button size-11 justify-center rounded-chip text-navy-800"
        @click="scrollRail(-1)"
      />
      <UButton
        type="button"
        color="neutral"
        variant="outline"
        size="lg"
        square
        icon="i-lucide-chevron-right"
        aria-label="Sản phẩm tiếp theo"
        class="public-neutral-button size-11 justify-center rounded-chip text-navy-800"
        @click="scrollRail(1)"
      />
    </div>
    <div
      ref="railRef"
      tabindex="0"
      :aria-label="props.layout === 'rail' ? 'Danh sách sản phẩm liên quan, có thể cuộn ngang' : undefined"
      :class="props.layout === 'rail' ? 'catalog-product-grid-rail' : 'grid grid-cols-2 gap-4 max-ph:gap-3 tb:grid-cols-3 nav:grid-cols-4'"
    >
      <article
      v-for="(product, productIndex) in products"
      :key="product.id"
      class="group relative flex h-full min-w-0 flex-col [container-type:inline-size]"
      :class="props.layout === 'rail' ? 'snap-start' : ''"
    >
      <NuxtLink
        :to="productHref(product)"
        class="pts-panel-sheen relative grid aspect-square place-items-center overflow-hidden rounded-chip bg-slate-50/80 no-underline"
      >
        <span
          v-if="discountPercent(product)"
          class="absolute top-2.5 left-2.5 z-10 rounded-chip bg-red-600 px-2 py-0.5 text-xs font-black tracking-tight text-white shadow-xs"
        >
          -{{ discountPercent(product) }}%
        </span>
        <span
          v-if="product.featured"
          class="absolute top-2.5 right-2.5 z-10 rounded-chip bg-gold-500 px-2 py-0.5 text-xs font-black tracking-tight text-navy-950 shadow-xs"
        >
          Nổi bật
        </span>
        <img
          v-if="product.media[0] && !failedImages.has(product.id)"
          :src="productImageSrc(product)"
          :srcset="productImageSrcSet(product)"
          :alt="product.name"
          class="h-full w-full object-contain transition-transform duration-300 group-hover:scale-[1.03] motion-reduce:transform-none motion-reduce:transition-none"
          :loading="isLeadCard(productIndex) ? 'eager' : 'lazy'"
          :fetchpriority="isLeadCard(productIndex) ? 'high' : 'auto'"
          decoding="async"
          width="640"
          height="640"
          :sizes="cardSizes"
          @error="markImageError(product)"
        >
        <span v-else class="p-4 text-center text-sm text-slate-500">Chưa có hình ảnh</span>
        <img
          v-if="product.promoFrame"
          :src="product.promoFrame"
          alt=""
          aria-hidden="true"
          class="pointer-events-none absolute inset-0 z-[5] h-full w-full object-contain"
          loading="lazy"
          decoding="async"
          width="640"
          height="640"
        >
        <span v-if="product.powerWatts" class="absolute bottom-2 left-2 z-10 rounded-sm bg-navy-950 px-2 py-0.5 text-[13px] font-extrabold tabular-nums text-gold-300 tb:hidden">{{ formatPower(product.powerWatts) }}</span>

      </NuxtLink>
      <!-- Pick for comparison straight from the list, without opening each product. -->
      <button
        v-if="mounted"
        type="button"
        class="card-compare"
        :class="{ 'is-on': compare.has(product.id), 'is-full': fullId === product.id }"
        :aria-pressed="compare.has(product.id)"
        :aria-label="compare.has(product.id) ? `Bỏ ${product.name} khỏi so sánh` : `So sánh ${product.name}`"
        @click="toggleCompare(product)"
      >
        <UIcon :name="compare.has(product.id) ? 'i-lucide-check' : 'i-lucide-git-compare-arrows'" class="size-4" aria-hidden="true" />
        <span class="card-compare__label">{{ fullId === product.id ? `Tối đa ${COMPARE_MAX}` : compare.has(product.id) ? 'Đang so sánh' : 'So sánh' }}</span>
      </button>

      <h3 class="mt-3 mb-1.5 min-h-[42px] line-clamp-2 [overflow-wrap:anywhere] text-[15px] font-bold leading-[1.4] text-navy-800 max-ph:min-h-[2.8em] max-ph:text-sm">
        <NuxtLink
          :to="productHref(product)"
          class="text-inherit no-underline transition-colors group-hover:text-gold-700 focus-visible:underline"
        >
          {{ product.name }}
        </NuxtLink>
      </h3>
      <p class="mb-1 min-h-5 text-xs leading-5 text-slate-500">{{ quickSpecText(product) }}</p>

      <p v-if="product.pricing?.mode === 'price'" class="m-0 flex flex-wrap items-baseline gap-2 text-base font-extrabold text-red-600 max-tb:mt-auto max-tb:min-h-11 max-tb:content-center max-tb:pr-12">
        <template v-if="product.pricing.salePrice && product.pricing.regularPrice && product.pricing.salePrice < product.pricing.regularPrice">
          {{ formatMoney(product.pricing.salePrice) }}
          <span class="text-xs font-normal text-slate-400 line-through">{{ formatMoney(product.pricing.regularPrice) }}</span>
        </template>
        <template v-else>
          {{ formatMoney(product.pricing.salePrice ?? product.pricing.regularPrice ?? 0) }}
        </template>
      </p>
      <p v-else-if="product.pricing?.mode !== 'quote'" class="m-0 text-[13px] font-medium text-slate-500">Liên hệ để nhận báo giá</p>

      <div class="mt-auto grid gap-1.5 pt-3 max-tb:contents">
        <UButton
          v-if="product.pricing?.mode === 'quote'"
          type="button"
          color="primary"
          size="md"
          class="min-h-11 w-full justify-center whitespace-nowrap rounded-btn bg-hdr-gold px-3 text-[13px] font-extrabold text-navy-950 shadow-xs transition-colors duration-150 hover:bg-hdr-gold-hover active:scale-[0.98] max-tb:mt-auto"
          :aria-label="`Liên hệ để nhận báo giá ${product.name}`"
          @click="openConsultation(product.name)"
        >
          <span class="max-[640px]:hidden">Liên hệ để nhận báo giá</span>
          <span class="hidden max-[640px]:inline">Liên hệ báo giá</span>
        </UButton>
        <UButton
          v-else-if="product.pricing?.mode === 'price'"
          type="button"
          color="primary"
          size="md"
          :loading="addingIds.has(product.id)"
          class="max-tb:absolute max-tb:bottom-0 max-tb:right-0 max-tb:size-11 max-tb:min-h-0 max-tb:rounded-full max-tb:p-0 min-h-11 w-full justify-center gap-2 rounded-btn bg-hdr-gold px-3 text-[13px] font-extrabold text-navy-950 shadow-xs transition-colors duration-150 hover:bg-hdr-gold-hover active:scale-[0.98]"
          :disabled="addingIds.has(product.id)"
          @click="addToCart(product, $event.currentTarget)"
        >
          <span v-if="addingIds.has(product.id)" class="max-tb:sr-only">Đang thêm…</span>
          <span v-else-if="addedIds.has(product.id)" class="grid-added"><UIcon name="i-lucide-check" class="size-4" aria-hidden="true" /><span class="max-tb:sr-only">Đã thêm</span></span>
          <template v-else><UIcon name="i-lucide-shopping-cart" class="size-4 max-tb:size-5" aria-hidden="true" /><span class="max-tb:sr-only">Thêm giỏ hàng</span></template>
        </UButton>
        <NuxtLink
          :to="productHref(product)"
          class="inline-flex min-h-9 items-center justify-center gap-1.5 text-sm font-bold text-navy-800 max-tb:hidden no-underline transition-colors hover:text-gold-700 focus-visible:rounded-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gold-600"
        >
          Xem chi tiết <UIcon name="i-lucide-arrow-right" class="size-4" aria-hidden="true" />
        </NuxtLink>
        <div class="min-h-5 pt-0.5 max-tb:min-h-0 max-tb:pt-0">
          <p v-if="cartErrors.has(product.id)" class="m-0 text-sm font-semibold leading-5 text-red-700" role="alert">{{ cartErrors.get(product.id) }}</p>
        </div>
      </div>
    </article>
    </div>
  </div>

  <div v-else class="flex flex-col items-start justify-between gap-4 pts-note p-6 sm:flex-row sm:items-center" role="status">
    <div>
      <p class="m-0 font-bold text-navy-900">Chưa có sản phẩm trong danh mục này.</p>
      <p class="m-0 mt-1 text-sm text-slate-600">Bạn có thể thử bỏ bớt tiêu chí lọc hoặc liên hệ kỹ thuật viên để được giới thiệu mã tương đương.</p>
    </div>
    <button
      type="button"
      class="inline-flex min-h-10 shrink-0 cursor-pointer items-center gap-1.5 rounded-btn bg-gold-500 px-4 py-2 text-xs font-extrabold text-navy-950 transition-colors hover:bg-gold-400"
      @click="openConsultation('Tư vấn mã sản phẩm tương đương')"
    >
      <span>Nhận tư vấn mã tương đương</span>
      <span aria-hidden="true">→</span>
    </button>
  </div>
</template>

<style scoped>
.card-compare { position: absolute; top: calc(100cqw - 44px); right: 8px; z-index: 4; display: inline-flex; min-height: 36px; align-items: center; gap: 6px; padding: 0 10px; border: 1px solid rgb(10 34 81 / 14%); border-radius: 999px; background: rgb(255 255 255 / 94%); color: var(--color-navy-800); font-size: 12.5px; font-weight: 800; cursor: pointer; opacity: 0; transition: opacity .2s ease, border-color .2s ease, background-color .2s ease; }
.group:hover .card-compare, .card-compare:focus-visible, .card-compare.is-on, .card-compare.is-full { opacity: 1; }
.card-compare:hover { border-color: var(--color-gold-500); }
.card-compare.is-on { border-color: transparent; background: var(--pts-gold-gradient, var(--color-gold-500)); color: var(--color-navy-950); }
.card-compare.is-full { border-color: #f59e0b; color: #92400e; }
/* Touch screens have no hover: the toggle stays visible as a compact icon. */
@media (hover: none), (max-width: 820px) { .card-compare { opacity: 1; width: 44px; min-height: 44px; justify-content: center; padding: 0; } .card-compare__label { display: none; } .card-compare.is-full { width: auto; padding: 0 10px; } .card-compare.is-full .card-compare__label { display: inline; } }
@media (prefers-reduced-motion: reduce) { .card-compare { transition: none; } }
.grid-added { display: inline-flex; align-items: center; gap: 6px; animation: grid-added-in 0.35s cubic-bezier(0.34, 1.56, 0.64, 1); }
@keyframes grid-added-in { from { opacity: 0; transform: translateY(5px) scale(0.95); } }
@media (prefers-reduced-motion: reduce) { .grid-added { animation: none; } }
.catalog-product-grid-rail {
  display: grid;
  grid-auto-columns: calc((100% - 16px) / 2);
  grid-auto-flow: column;
  grid-template-rows: minmax(0, 1fr);
  gap: 16px;
  overflow-x: auto;
  padding-bottom: 12px;
  scroll-snap-type: x mandatory;
  scrollbar-width: none;
  -ms-overflow-style: none;
}

.catalog-product-grid-rail::-webkit-scrollbar {
  display: none;
}

@media (min-width: 821px) {
  .catalog-product-grid-rail {
    grid-auto-columns: calc((100% - 32px) / 3);
  }
}

@media (min-width: 1321px) {
  .catalog-product-grid-rail {
    grid-auto-columns: calc((100% - 48px) / 4);
  }
}
/* Phones: swipe with a peek of the next card; the arrows above are hidden because a thumb does not need them. */
@media (max-width: 820px) {
  .catalog-product-grid-rail { grid-auto-columns: min(44%, 220px); gap: 12px; margin-inline: -16px; padding-inline: 16px; scroll-padding-inline: 16px; scroll-snap-type: x proximity; }
}
@media (max-width: 359px) {
  .catalog-product-grid-rail { margin-inline: -12px; padding-inline: 12px; scroll-padding-inline: 12px; }
}
</style>
