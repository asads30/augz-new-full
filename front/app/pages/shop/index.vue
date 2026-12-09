<template>
  <div>
    <!-- Каталог -->
    <!-- Каталог сразу под меню, без большой шапки -->
    <section id="catalog" class="bg-gray-50 pt-6 pb-16 md:pt-8 md:pb-24">
      <div class="container mx-auto px-4">
        <nav class="flex items-center gap-2 text-xs text-gray-400 mb-3">
          <NuxtLink :to="localePath('/')" class="hover:text-gray-900 transition-colors">{{ t('nav.home') }}</NuxtLink>
          <span>/</span>
          <span class="text-gray-600">{{ t('shop.nav') }}</span>
        </nav>
        <div class="mb-5 md:mb-7 flex items-end justify-between gap-4">
          <h1 class="text-3xl md:text-4xl font-black uppercase tracking-tight">{{ t('shop.nav') }}</h1>
          <span class="pb-1 text-sm text-gray-400 tabular-nums">{{ t('shop.items_count', { n: products.length }) }}</span>
        </div>
        <p class="-mt-3 mb-6 max-w-2xl text-sm leading-relaxed text-gray-500">{{ t(mode === 'online' ? 'shop.subtitle' : 'shop.subtitle_req') }}</p>
        <div v-if="pending" class="py-20 flex justify-center">
          <Icon name="heroicons:arrow-path" class="w-5 h-5 animate-spin text-gray-300" />
        </div>
        <!-- Комплекты со скидкой -->
        <div v-if="!pending && bundles.length" class="mb-10">
          <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
            <h2 class="text-xl md:text-2xl font-black uppercase tracking-tight">{{ t('shop.bundles_title') }}</h2>
            <p class="text-xs text-gray-500">{{ t('shop.bundles_sub') }}</p>
          </div>
          <div class="grid gap-3 md:gap-5 md:grid-cols-2 xl:grid-cols-3">
            <ShopBundleCard v-for="b in bundles" :key="b.id" :bundle="b" :products="products" />
          </div>
        </div>
        <div v-if="!pending" class="grid grid-cols-2 gap-3 md:gap-5 lg:grid-cols-3 xl:grid-cols-4">
          <ShopProductCard v-for="(p, i) in products" :key="p.id" :product="p" :index="i" @open="openProduct(p)" />
        </div>
      </div>
    </section>

    <ShopFaq />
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
import type { Quote, ShopProduct, ShopSettings } from '~/composables/useShop'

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
// акции — в общее состояние для корзины и окна товара
const shopPromo = useShopPromo()
const mode = useShopMode()
watch(settings, (v) => {
  shopPromo.value = v?.promo ?? null
  mode.value = v?.payment_mode === 'online' ? 'online' : 'request'
}, { immediate: true })
// комплекты, у которых все товары есть в каталоге
const bundles = computed(() => (settings.value?.promo?.bundles ?? []).filter(b => b.items.every(it => products.value.some(p => p.slug === it.slug))))

const lines = computed(() => cart.resolve(products.value))
const count = computed(() => lines.value.reduce((s, l) => s + l.qty, 0))
// сумма с акциями — общий расчёт из корзины
const shopQuote = useState<Quote | null>('shop-quote', () => null)
const total = computed(() => shopQuote.value?.total ?? lines.value.reduce((s, l) => s + l.qty * l.variant.price, 0))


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
  description: () => t(mode.value === 'online' ? 'shop.seo_desc' : 'shop.seo_desc_req'),
  ogType: 'website',
  ogSiteName: 'АУГЗ',
  ogTitle: () => t('shop.seo_title'),
  ogDescription: () => t(mode.value === 'online' ? 'shop.seo_desc' : 'shop.seo_desc_req'),
  ogImage: () => products.value[0]?.images[0] ?? `${siteUrl}/og-default.jpeg`,
  // магазин ещё не запущен (SHOP_PUBLIC=false) — не индексировать
  robots: () => (settings.value?.public === false ? 'noindex, nofollow' : undefined),
})
useHead(() => ({
  link: [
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
