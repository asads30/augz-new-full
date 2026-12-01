<template>
  <div>
    <!-- Hero — в стиле разделов сайта -->
    <section class="relative overflow-hidden bg-gray-950 min-h-[300px] md:min-h-[380px] flex items-end">
      <div class="absolute inset-0 bg-linear-to-br from-gray-950/95 via-gray-950/80 to-gray-900/70" />
      <div class="relative container mx-auto px-4 pb-10 md:pb-14 pt-20 md:pt-24 w-full">
        <nav class="flex items-center gap-2 text-xs text-white/50 mb-5">
          <NuxtLink :to="localePath('/')" class="hover:text-white transition-colors">{{ t('nav.home') }}</NuxtLink>
          <span>/</span>
          <span class="text-white/80">{{ t('shop.nav') }}</span>
        </nav>
        <span class="text-[10px] font-bold uppercase tracking-widest text-(--theme-color) mb-3 block">{{ t('shop.badge') }}</span>
        <h1 class="text-3xl sm:text-5xl md:text-6xl font-black uppercase leading-[1.05] tracking-tight">
          <span class="text-white block">{{ t('shop.heading_1') }}</span>
          <span class="text-(--theme-color) block mt-1">{{ t('shop.heading_2') }}</span>
        </h1>
        <p class="mt-4 text-xs md:text-sm leading-relaxed text-white/50 max-w-xl">{{ t('shop.subtitle') }}</p>
        <ul class="mt-7 flex flex-wrap gap-2">
          <li v-for="(f, i) in facts" :key="i" class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 text-xs font-semibold text-white/80">
            <Icon :name="f.icon" class="w-4 h-4 text-(--theme-color)" /> {{ f.text }}
          </li>
        </ul>
      </div>
      <div class="absolute right-10 bottom-10 opacity-10 hidden lg:block">
        <img src="~/assets/img/Logo.svg" alt="" class="h-20 brightness-0 invert" />
      </div>
    </section>

    <!-- Каталог -->
    <section id="catalog" class="section bg-gray-50">
      <div class="container mx-auto px-4">
        <div class="mb-6 md:mb-8 flex items-end justify-between gap-4">
          <h2 class="text-3xl md:text-4xl font-black uppercase tracking-tight">{{ t('shop.catalog') }}</h2>
          <span class="pb-1 text-sm text-gray-400 tabular-nums">{{ t('shop.items_count', { n: products.length }) }}</span>
        </div>
        <div v-if="pending" class="py-20 flex justify-center">
          <Icon name="heroicons:arrow-path" class="w-5 h-5 animate-spin text-gray-300" />
        </div>
        <div v-else class="grid grid-cols-2 gap-3 md:gap-5 lg:grid-cols-3 xl:grid-cols-4">
          <ShopProductCard v-for="(p, i) in products" :key="p.id" :product="p" :index="i" @open="openProduct(p)" />
        </div>
      </div>
    </section>

    <ShopContacts v-if="settings" :settings="settings" />

    <!-- Корзина: плавающая кнопка только на странице магазина -->
    <button
      type="button"
      class="fixed z-40 bottom-[max(16px,env(safe-area-inset-bottom))] right-4 md:right-8 md:bottom-8 inline-flex items-center gap-2 rounded-full bg-(--theme-color) pl-4 pr-3 h-14 text-white font-semibold shadow-[0_12px_30px_-10px_rgba(209,131,44,.8)] hover:opacity-95 cursor-pointer"
      :aria-label="`${t('shop.cart')}: ${count}`"
      @click="cart.open.value = true"
    >
      <Icon name="heroicons:shopping-bag" class="w-5 h-5" />
      <span class="hidden sm:inline">{{ t('shop.cart') }}</span>
      <span v-if="count" :key="cart.bump.value" class="shop-pop grid min-w-7 h-7 place-items-center rounded-full bg-white px-2 text-sm font-black text-(--theme-color) tabular-nums">{{ count }}</span>
      <span v-if="count" class="hidden sm:inline text-sm font-bold tabular-nums">{{ money(total) }}</span>
    </button>

    <ShopProductModal v-if="active" :product="active" @close="openProduct(null)" />
    <ShopCartDrawer :products="products" :delivery-text="settings?.delivery_text[locale as 'ru'] ?? ''" />
  </div>
</template>

<script setup lang="ts">
import type { ShopProduct, ShopSettings } from '~/composables/useShop'

const { t, locale } = useI18n()
const localePath = useLocalePath()
const config = useRuntimeConfig()
const siteUrl = config.public.siteUrl as string
const { base } = useShopApi()
const money = useShopMoney()
const cart = useShopCart()

const { data: productsData, pending } = await useAsyncData('shop-products', () => $fetch<{ data: ShopProduct[] }>(`${base}/products`))
const { data: settings } = await useAsyncData('shop-settings', () => $fetch<ShopSettings>(`${base}/settings`))
const products = computed(() => productsData.value?.data ?? [])

const lines = computed(() => cart.resolve(products.value))
const count = computed(() => lines.value.reduce((s, l) => s + l.qty, 0))
const total = computed(() => lines.value.reduce((s, l) => s + l.qty * l.variant.price, 0))

const facts = computed(() => [
  { icon: 'heroicons:qr-code', text: t('shop.f1') },
  { icon: 'heroicons:document-arrow-down', text: t('shop.f2') },
  { icon: 'heroicons:truck', text: t('shop.f3') },
])

// окно товара открывается по ссылке /shop#slug
const active = ref<ShopProduct | null>(null)
function openProduct(p: ShopProduct | null) {
  active.value = p
  if (import.meta.client) history.replaceState(history.state, '', p ? `#${p.slug}` : location.pathname + location.search)
}
onMounted(() => {
  ecom('view_item_list', products.value.map(p => gaItem(p, p.variants[0]!)))
  const slug = location.hash.slice(1)
  const p = products.value.find(x => x.slug === slug)
  if (p) active.value = p
})

const path = computed(() => (locale.value === 'ru' ? '/shop' : `/${locale.value}/shop`))
useSeoMeta({
  title: () => t('shop.seo_title'),
  description: () => t('shop.seo_desc'),
  ogType: 'website',
  ogSiteName: 'АУГЗ',
  ogTitle: () => t('shop.seo_title'),
  ogDescription: () => t('shop.seo_desc'),
  ogImage: () => products.value[0]?.images[0] ?? `${siteUrl}/og-default.jpeg`,
})
useHead(() => ({
  link: [
    { rel: 'canonical', href: `${siteUrl}${path.value}` },
    { rel: 'alternate', hreflang: 'ru', href: `${siteUrl}/shop` },
    { rel: 'alternate', hreflang: 'uz', href: `${siteUrl}/uz/shop` },
    { rel: 'alternate', hreflang: 'en', href: `${siteUrl}/en/shop` },
    { rel: 'alternate', hreflang: 'x-default', href: `${siteUrl}/shop` },
  ],
  script: [{
    type: 'application/ld+json',
    innerHTML: JSON.stringify([
      {
        '@context': 'https://schema.org',
        '@type': 'BreadcrumbList',
        itemListElement: [
          { '@type': 'ListItem', position: 1, name: t('nav.home'), item: siteUrl },
          { '@type': 'ListItem', position: 2, name: t('shop.nav'), item: `${siteUrl}${path.value}` },
        ],
      },
      {
        '@context': 'https://schema.org',
        '@type': 'ItemList',
        itemListElement: products.value.map((p, i) => ({
          '@type': 'ListItem',
          position: i + 1,
          item: {
            '@type': 'Product',
            name: p.title[locale.value as 'ru'] || p.title.ru,
            description: p.description[locale.value as 'ru'] || p.description.ru,
            image: p.images,
            url: `${siteUrl}${path.value}#${p.slug}`,
            brand: { '@type': 'Brand', name: 'АУГЗ' },
            offers: {
              '@type': 'AggregateOffer',
              priceCurrency: 'UZS',
              lowPrice: Math.min(...p.variants.map(v => v.price)),
              highPrice: Math.max(...p.variants.map(v => v.price)),
              offerCount: p.variants.length,
              availability: p.variants.some(v => v.in_stock) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            },
          },
        })),
      },
    ]),
  }],
}))
</script>
