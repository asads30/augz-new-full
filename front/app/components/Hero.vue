<template>
  <div
    class="relative overflow-hidden bg-white min-h-[520px] md:min-h-100 flex items-center"
    :style="heroImage ? `background: url('${heroImage}') no-repeat center / cover` : ''"
  >
    <!-- Static /img/hero.webp as background on desktop -->
    <div v-if="!heroImage" class="absolute inset-0 pointer-events-none select-none">
      <img src="/img/hero.webp" srcset="/img/hero-960.webp 960w, /img/hero.webp 1857w" sizes="(min-width: 768px) 100vw, 960px" width="1857" height="847" fetchpriority="high" decoding="async" alt="АУГЗ здание" class="w-full h-full object-cover object-right" />
    </div>

    <!-- Gradient overlay: full-width on mobile, left-side on desktop -->
    <div
      class="absolute inset-0 pointer-events-none"
      :class="heroImage
        ? 'bg-linear-to-r from-white via-white/80 to-transparent w-3/5'
        : 'bg-linear-to-r from-white via-white/90 md:via-white/80 to-transparent md:w-3/5'"
    />

    <div class="relative container mx-auto px-4 pb-10 pt-24 md:py-24">
      <div class="flex flex-col gap-y-4 md:gap-y-8 max-w-[75%] sm:max-w-[60%] md:max-w-2xl">

        <h1 class="text-3xl sm:text-5xl md:text-6xl leading-[1.1] flex flex-col gap-y-1.5 md:gap-y-3">
          <b>{{ lt(hero?.title_1) }}</b>
          <b class="text-(--theme-color)">{{ lt(hero?.title_2) }}</b>
          <b>{{ lt(hero?.title_3) }}</b>
        </h1>

        <p class="text-base md:text-lg leading-relaxed text-gray-700 max-w-sm md:max-w-lg">
          {{ lt(hero?.subtitle) }}
        </p>

        <!-- ссылки из админки (Страницы → Главная): путь /about или якорь #about -->
        <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
          <NuxtLink
            v-if="hero?.btn_primary"
            :to="target(hero.btn_primary.href, '/membership')"
            @click="cta(hero.btn_primary.href)"
            class="inline-flex items-center justify-center gap-2 rounded-lg border border-transparent bg-(--theme-color) px-7 py-3.5 text-base font-semibold text-white shadow-sm transition hover:border-(--theme-color) hover:bg-white hover:text-(--theme-color)"
          >
            {{ lt(hero.btn_primary.label) }}
            <Icon name="heroicons:arrow-right" class="h-4 w-4" />
          </NuxtLink>
          <NuxtLink
            v-if="hero?.btn_secondary"
            :to="target(hero.btn_secondary.href, '/report')"
            @click="cta(hero.btn_secondary.href)"
            class="inline-flex items-center justify-center rounded-lg border border-(--theme-color) bg-white/70 px-7 py-3.5 text-base font-semibold text-(--theme-color) backdrop-blur-sm transition hover:bg-(--theme-color) hover:text-white"
          >
            {{ lt(hero.btn_secondary.label) }}
          </NuxtLink>
        </div>

      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const pageContent = usePageContent()
const lt = useLocaleText()

const hero = computed(() => pageContent.value?.hero)
const heroImage = useVerifiedImage(() => hero.value?.image)

const localePath = useLocalePath()
const cta = (target?: string) => track('cta_click', { location: 'hero', target })
// было: querySelector('/about') — для путей кнопки молча не работали
const target = (href: string | undefined, fallback: string) => {
  const h = (href || fallback).trim()
  return h.startsWith('#') ? { hash: h } : localePath(h)
}
</script>
