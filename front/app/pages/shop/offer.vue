<template>
  <div>
    <section class="relative overflow-hidden bg-gray-950 min-h-[220px] flex items-end">
      <div class="relative container mx-auto px-4 pb-10 pt-20">
        <nav class="flex items-center gap-2 text-xs text-white/50 mb-5">
          <NuxtLink :to="localePath('/')" class="hover:text-white">{{ t('nav.home') }}</NuxtLink><span>/</span>
          <NuxtLink :to="localePath('/shop')" class="hover:text-white">{{ t('shop.nav') }}</NuxtLink><span>/</span>
          <span class="text-white/80">{{ t('shop.offer') }}</span>
        </nav>
        <h1 class="text-3xl sm:text-5xl font-black uppercase tracking-tight text-white">{{ t('shop.offer') }}</h1>
      </div>
    </section>
    <section class="section bg-gray-50">
      <div class="container mx-auto px-4">
        <div class="max-w-3xl rounded-2xl border border-gray-100 bg-white p-6 md:p-10 text-sm md:text-base leading-relaxed text-gray-700 whitespace-pre-line">
          {{ text || t('shop.offer_placeholder') }}
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import type { ShopSettings } from '~/composables/useShop'

const { t, locale } = useI18n()
const localePath = useLocalePath()
const { base } = useShopApi()
const { data } = await useAsyncData('shop-settings', () => $fetch<ShopSettings>(`${base}/settings`))
const text = computed(() => data.value?.offer_text?.[locale.value as 'ru'] || data.value?.offer_text?.ru || '')
useSeoMeta({ title: () => `${t('shop.offer')} — ${t('shop.nav')}`, robots: 'noindex, follow' })
</script>
