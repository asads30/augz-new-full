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

        <p class="text-sm sm:text-base leading-relaxed text-gray-700 max-w-sm md:max-w-md">
          {{ lt(hero?.subtitle) }}
        </p>

        <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
          <UiButton class="w-full sm:w-auto" @click="scrollTo(hero?.btn_primary?.href ?? '#about')">
            {{ lt(hero?.btn_primary?.label) }}
          </UiButton>
          <UiButton class="w-full sm:w-auto hidden md:block" variant="outlined" @click="scrollTo(hero?.btn_secondary?.href ?? '/services')">
            {{ lt(hero?.btn_secondary?.label) }}
          </UiButton>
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

function scrollTo(href: string) {
  document.querySelector(href)?.scrollIntoView({ behavior: 'smooth' })
}
</script>
