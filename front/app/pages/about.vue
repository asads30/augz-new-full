<template>
  <div>
    <AboutHero />
  </div>
</template>

<script setup lang="ts">
import type { AboutPageContent } from '~/composables/usePageContent'

const config = useRuntimeConfig()
const aboutContent = useAboutPageContent()

const { data } = await useFetch<{ slug: string; content: AboutPageContent }>(
  `${config.public.apiBase}/page/about`,
  { key: 'about-page', server: true },
)

if (data.value?.content) {
  aboutContent.value = data.value.content
}

const { t } = useI18n()

useSeoMeta({
  title: () => t('meta.about.title'),
  description: () => t('meta.about.description'),
  ogTitle: () => t('meta.about.title'),
  ogDescription: () => t('meta.about.description'),
  ogImage: '/og-default.jpg',
  ogType: 'website',
  twitterCard: 'summary_large_image',
  twitterTitle: () => t('meta.about.title'),
  twitterDescription: () => t('meta.about.description'),
})
</script>
