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

usePageSeo('about')
</script>
