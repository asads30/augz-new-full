<template>
  <Hero />
  <SectionAbout />
  <SectionNews />
  <SectionStats />
  <SectionPartners />
</template>

<script setup lang="ts">
import type { HomePageContent } from '~/composables/usePageContent'

const config = useRuntimeConfig()
const pageContent = usePageContent()
const { t, locale } = useI18n()

const { data } = await useFetch<{ slug: string; content: HomePageContent }>(
  `${config.public.apiBase}/page/home`,
  { key: 'home-page', server: true },
)

if (data.value?.content) {
  pageContent.value = data.value.content
}

const siteUrl = String(config.public.siteUrl || 'https://dxu.uz').replace(/\/+$/, '')
const ogLocale = computed(() => (
  { ru: 'ru_RU', uz: 'uz_UZ', en: 'en_US' } as Record<string, string>
)[locale.value] ?? 'ru_RU')
const ogImage = `${siteUrl}/og-default.jpg`

useSeoMeta({
  title: () => t('meta.home.title'),
  description: () => t('meta.home.description'),
  ogTitle: () => t('meta.home.title'),
  ogDescription: () => t('meta.home.description'),
  ogImage,
  ogImageWidth: 1200,
  ogImageHeight: 630,
  ogImageAlt: () => t('meta.home.og_image_alt'),
  ogType: 'website',
  ogLocale: () => ogLocale.value,
  twitterCard: 'summary_large_image',
  twitterTitle: () => t('meta.home.title'),
  twitterDescription: () => t('meta.home.description'),
  twitterImage: ogImage,
})
</script>
