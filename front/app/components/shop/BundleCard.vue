<template>
  <article class="relative flex flex-col overflow-hidden rounded-2xl border border-orange-100 bg-white shadow-xs">
    <span class="absolute right-3 top-3 z-10 rounded-full bg-(--theme-color) px-2.5 py-1 text-xs font-black text-white">−{{ bundle.percent }}%</span>

    <!-- состав: обложки/фото вещей комплекта -->
    <div class="flex items-end justify-center gap-2 bg-orange-50/60 px-4 pt-6 pb-4">
      <img
        v-for="(c, i) in parts"
        :key="c.product.id"
        :src="shopThumb(c.sel.image.value)"
        :alt="c.product.title[lang]"
        loading="lazy"
        class="w-auto min-w-0 rounded-lg bg-white shadow-md"
        :class="[parts.length > 3 ? 'h-20 md:h-24 max-w-[23%]' : 'h-28 md:h-32 max-w-[30%]', c.product.kind === 'book' ? 'object-contain' : 'object-cover aspect-square', i % 2 ? 'translate-y-1' : '-translate-y-1']"
      />
    </div>

    <div class="flex flex-1 flex-col p-4 md:p-5">
      <h3 class="text-base md:text-lg font-black leading-tight text-gray-900">{{ bundle.title[lang] || bundle.title.ru }}</h3>
      <p class="mt-1 text-xs leading-snug text-gray-500">{{ bundle.description[lang] || bundle.description.ru }}</p>

      <!-- выбор языка книги / размера / дизайна для каждой вещи -->
      <ul class="mt-4 grid gap-3">
        <li v-for="c in parts" :key="c.product.id" class="grid gap-1.5">
          <span class="text-xs font-semibold text-gray-700">{{ c.product.title[lang] || c.product.title.ru }}</span>
          <ShopVariantPicker v-if="hasChoice(c)" :product="c.product" :sel="c.sel" :lock-format="!!c.format" />
        </li>
      </ul>

      <div class="mt-auto pt-4">
        <p v-if="timed" class="mb-1.5 inline-flex items-center gap-1 text-[11px] font-medium text-gray-500"><Icon name="heroicons:clock" class="w-3.5 h-3.5 shrink-0" /> {{ t('shop.lead_time') }}</p>
        <div class="mb-2 flex flex-wrap items-baseline gap-x-2">
          <span class="text-xl font-black tracking-tight text-gray-900 tabular-nums">{{ money(total) }}</span>
          <span class="text-sm text-gray-400 line-through tabular-nums">{{ money(full) }}</span>
          <span class="text-xs font-semibold text-green-600">{{ t('shop.bundle_save', { sum: money(full - total) }) }}</span>
        </div>
        <button
          type="button"
          class="w-full h-11 inline-flex items-center justify-center gap-2 rounded-full font-semibold transition-all active:scale-[0.98] cursor-pointer disabled:opacity-40"
          :class="inCart ? 'bg-gray-900 text-white hover:bg-black' : 'bg-(--theme-color) text-white hover:opacity-90'"
          :disabled="!available"
          @click="inCart ? cart.openCheckout() : addAll()"
        >
          <template v-if="inCart"><Icon name="heroicons:credit-card" class="w-4 h-4" /> {{ t('shop.checkout') }} <Icon name="heroicons:arrow-right" class="w-4 h-4" /></template>
          <template v-else><Icon name="heroicons:gift" class="w-4 h-4" /> {{ t('shop.bundle_add') }}</template>
        </button>
      </div>
    </div>
  </article>
</template>

<script setup lang="ts">
import type { ShopBundle, ShopProduct } from '~/composables/useShop'

const props = defineProps<{ bundle: ShopBundle; products: ShopProduct[] }>()
const { t, locale } = useI18n()
const lang = computed(() => locale.value as 'ru' | 'uz' | 'en')
const money = useShopMoney()
const cart = useShopCart()

// вещи комплекта с собственным выбором варианта
const parts = props.bundle.items
  .map((it) => {
    const product = props.products.find(p => p.slug === it.slug)
    if (!product) return null
    const sel = useVariantSelection(product)
    if (it.format) sel.format.value = it.format
    return { product, sel, format: it.format }
  })
  .filter(Boolean) as { product: ShopProduct; sel: ReturnType<typeof useVariantSelection>; format?: string }[]

const hasChoice = (c: (typeof parts)[number]) =>
  c.product.kind === 'book' ? c.sel.languages.value.length > 1 : c.product.variants.length > 1

const timed = computed(() => parts.some(c => c.product.kind !== 'book'))
const available = computed(() => parts.length === props.bundle.items.length && parts.every(c => c.sel.variant.value.in_stock))
const full = computed(() => parts.reduce((s, c) => s + c.sel.variant.value.price, 0))
const total = computed(() => parts.reduce((s, c) => s + discounted(c.sel.variant.value.price, props.bundle.percent), 0))
const inCart = computed(() => parts.every(c => cart.lineOf(c.sel.variant.value.id)))

function addAll() {
  for (const c of parts) {
    if (!cart.lineOf(c.sel.variant.value.id)) cart.add(c.product, c.sel.variant.value, 1)
  }
  ecom('add_to_cart', parts.map(c => gaItem(c.product, c.sel.variant.value)), { promotion_id: props.bundle.id })
}
</script>
