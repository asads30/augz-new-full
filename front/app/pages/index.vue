<template>
  <Hero />
  <SectionAbout />
  <HomeServices />
  <HomeComplaint />
  <SectionNews />
  <HomeEvents />
  <HomeMembership />
  <SectionStats />
  <HomeShop />
  <HomeFaq />
  <HomeTelegram />
  <SectionPartners />
</template>

<script setup lang="ts">
import type { HomePageContent } from '~/composables/usePageContent'

const config = useRuntimeConfig()
const pageContent = usePageContent()

const { data } = await useFetch<{ slug: string; content: HomePageContent }>(
  `${config.public.apiBase}/page/home`,
  { key: 'home-page', server: true },
)

if (data.value?.content) {
  pageContent.value = data.value.content
}

usePageSeo('home')
</script>
