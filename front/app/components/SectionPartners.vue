<template>
  <section class="section bg-gray-100 border-y border-gray-200 overflow-hidden">
    <div class="container mx-auto px-4 mb-10 -mt-10">
      <p class="text-center text-xl font-bold text-(--theme-color) uppercase tracking-widest">
        {{ lt(partners?.heading) }}
      </p>
    </div>

    <div class="relative overflow-hidden" style="mask-image: linear-gradient(to right, transparent, black 10%, black 90%, transparent); -webkit-mask-image: linear-gradient(to right, transparent, black 10%, black 90%, transparent);">
      <div class="marquee-track">
        <div v-for="n in 4" :key="n" class="marquee-content" :aria-hidden="n > 1 ? 'true' : undefined">
          <template v-for="(logo, i) in logos" :key="i">
            <!-- партнёр из реестра: белая плашка 120×72, по клику — его карточка -->
            <NuxtLink v-if="logo.slug" :to="localePath(`/partners/${logo.slug}`)" :tabindex="n > 1 ? -1 : undefined" class="flex-shrink-0">
              <RegistryLogoPlate :src="logo.src" :alt="logo.alt" size="strip" class="ring-0" />
            </NuxtLink>
            <img v-else :src="logo.src" :alt="logo.alt" class="h-12 w-auto object-contain flex-shrink-0" />
          </template>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const pageContent = usePageContent()
const lt = useLocaleText()

const localePath = useLocalePath()
const l10n = useL10n()
const api = useRegistryApi()

const partners = computed(() => pageContent.value?.partners)
// лента берётся из реестра партнёров («Показывать на главной»); пока там пусто — ручной список из админки
const { data: registryPartners } = await useAsyncData('registry-partners-home',
  () => $fetch<{ data: { slug: string; name: any; logo: string }[] }>(`${api}/partners-home`).then(r => r.data).catch(() => []),
  { default: () => [] })
const logos = computed<{ src: string; alt: string; slug?: string }[]>(() => registryPartners.value.length
  ? registryPartners.value.map(p => ({ src: p.logo, alt: l10n(p.name), slug: p.slug }))
  : partners.value?.logos ?? [])
</script>

<style scoped>
@keyframes marquee {
  from { transform: translateX(0); }
  to   { transform: translateX(-25%); }
}

.marquee-track {
  display: flex;
  width: max-content;
  animation: marquee 22s linear infinite;
  will-change: transform;
}

.marquee-content {
  display: flex;
  align-items: center;
  gap: 5rem;
  padding-right: 5rem;
}
</style>
