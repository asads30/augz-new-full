<template>
  <section v-if="items.length" class="section bg-gray-50" aria-labelledby="home-shop-heading">
    <div class="container mx-auto px-4">
      <div class="mb-8 flex flex-col gap-4 md:mb-12 md:flex-row md:items-end md:justify-between">
        <div class="max-w-2xl">
          <span class="text-xs font-bold uppercase tracking-widest text-(--theme-color)">{{ t('landing.books_label') }}</span>
          <h2 id="home-shop-heading" class="mt-2 text-3xl font-black uppercase leading-none tracking-tight md:text-4xl">{{ t('landing.books_title') }}</h2>
          <p class="mt-4 text-base leading-relaxed text-gray-500 md:text-lg">{{ t('landing.books_sub') }}</p>
        </div>
        <NuxtLink :to="localePath('/shop')" @click="cta('/shop')" class="inline-flex shrink-0 items-center gap-2 font-semibold text-(--theme-color) hover:underline">
          {{ t('landing.books_all') }} <Icon name="heroicons:arrow-right" class="h-4 w-4" />
        </NuxtLink>
      </div>

      <div class="grid grid-cols-2 gap-3 md:gap-5 lg:grid-cols-4">
        <NuxtLink
          v-for="p in items"
          :key="p.slug"
          :to="{ path: localePath('/shop'), hash: `#${p.slug}` }"
          @click="cta(`/shop#${p.slug}`)"
          class="group flex flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white transition-shadow hover:shadow-lg"
        >
          <div class="relative bg-gray-50">
            <img
              :src="shopThumb(p.image)"
              :alt="p.title"
              loading="lazy"
              decoding="async"
              class="aspect-[4/5] w-full transition-transform duration-500 group-hover:scale-[1.03]"
              :class="p.kind === 'book' ? 'object-contain p-5 drop-shadow-xl md:p-7' : 'object-cover'"
            />
            <span class="absolute left-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest text-gray-500 backdrop-blur">
              {{ t(`shop.kind_${p.kind}`) }}
            </span>
          </div>
          <div class="flex flex-1 flex-col gap-2 p-4 md:p-5">
            <h3 class="line-clamp-2 text-sm font-bold leading-snug text-gray-900 group-hover:text-(--theme-color) md:text-base">{{ p.title }}</h3>
            <p class="mt-auto text-base font-black text-gray-900 md:text-lg">{{ p.multi ? t('landing.books_from', { price: money(p.price) }) : money(p.price) }}</p>
          </div>
        </NuxtLink>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { ShopProduct, ShopSettings } from '~/composables/useShop'

const { t } = useI18n()
const lt = useLocaleText()
const localePath = useLocalePath()
const cta = (target: string) => track('cta_click', { location: 'home_shop', target })
const money = useShopMoney()
const { base } = useShopApi()

// те же ключи, что на /shop — при переходе в магазин данные не грузятся повторно
const { data: productsData } = await useAsyncData('shop-products', () => $fetch<{ data: ShopProduct[] }>(`${base}/products`))
const { data: settings } = await useAsyncData('shop-settings', () => $fetch<ShopSettings>(`${base}/settings`))

const ORDER = { book: 0, apparel: 1, merch: 2 } as const

const items = computed(() => {
  if (settings.value?.public === false) return [] // магазин скрыт (SHOP_PUBLIC=false)
  return [...(productsData.value?.data ?? [])]
    .sort((a, b) => ORDER[a.kind] - ORDER[b.kind])
    .slice(0, 4)
    .map((p) => {
      const prices = p.variants.map(v => v.price)
      const min = Math.min(...prices)
      return {
        slug: p.slug,
        kind: p.kind,
        title: lt(p.title),
        image: p.variants[0]?.image || p.images[0] || '', // как в карточке на /shop
        price: min,
        multi: prices.some(x => x !== min),
      }
    })
})
</script>
