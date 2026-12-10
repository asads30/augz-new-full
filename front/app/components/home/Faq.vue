<template>
  <section v-if="items.length" id="faq" class="section bg-gray-50" aria-labelledby="home-faq-heading">
    <div class="container mx-auto grid gap-10 px-4 lg:grid-cols-[1fr_1.6fr] lg:gap-16">
      <div class="lg:sticky lg:top-36 lg:self-start">
        <span class="text-xs font-bold uppercase tracking-widest text-(--theme-color)">{{ lt(faq?.label) || t('landing.faq_label') }}</span>
        <h2 id="home-faq-heading" class="mt-2 text-3xl font-black uppercase leading-none tracking-tight md:text-4xl">{{ lt(faq?.heading) || t('landing.faq_title') }}</h2>
        <p class="mt-5 text-base leading-relaxed text-gray-600 md:text-lg">{{ t('landing.faq_text') }}</p>
        <NuxtLink :to="localePath('/contacts')" @click="cta('/contacts')" class="mt-8 inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-7 py-3.5 text-base font-semibold text-gray-800 transition hover:border-(--theme-color) hover:text-(--theme-color)">
          {{ t('landing.faq_btn') }} <Icon name="heroicons:arrow-right" class="h-4 w-4" />
        </NuxtLink>
      </div>

      <!-- вопросы и ответы — из админки: Страницы → Главная → Вопросы и ответы -->
      <div class="divide-y divide-gray-100 rounded-2xl border border-gray-100 bg-white">
        <details v-for="(f, i) in items" :key="i" class="group p-5 md:p-6" :open="i === 0" @toggle="onToggle($event, i)">
          <summary class="flex cursor-pointer list-none items-start justify-between gap-4 [&::-webkit-details-marker]:hidden">
            <h3 class="text-base font-bold text-gray-900 md:text-lg">{{ f.q }}</h3>
            <Icon name="heroicons:chevron-down" class="mt-1 h-5 w-5 shrink-0 text-gray-400 transition-transform group-open:rotate-180" />
          </summary>
          <p class="mt-3 text-[15px] leading-relaxed text-gray-600">{{ f.a }}</p>
          <NuxtLink v-if="f.to" :to="f.to" @click="cta(f.link!)" class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-(--theme-color) hover:underline">
            {{ t('landing.faq_more') }} <Icon name="heroicons:arrow-right" class="h-3.5 w-3.5" />
          </NuxtLink>
        </details>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
// Видимые ответы + разметка FAQPage: их цитируют ИИ-ассистенты и понимает поиск.
const { t } = useI18n()
const localePath = useLocalePath()
const lt = useLocaleText()
const pageContent = usePageContent()
const settings = useSettings()

const faq = computed(() => pageContent.value?.faq)

// {phone}, {email}, {telegram} в ответах — из «Настроек», чтобы контакты не расходились
const fill = (s: string) => s
  .replace(/\{phone\}/g, settings.value?.contacts?.phone ?? '')
  .replace(/\{email\}/g, settings.value?.contacts?.email ?? '')
  .replace(/\{telegram\}/g, settings.value?.contacts?.telegram ?? '')

const toLink = (href?: string | null) => {
  const h = (href ?? '').trim()
  if (!h.startsWith('/')) return null
  const [path, hash] = h.split('#')
  return hash ? { path: localePath(path || '/'), hash: `#${hash}` } : localePath(h)
}

const items = computed(() => (faq.value?.items ?? [])
  .map(f => ({ q: lt(f.q).trim(), a: fill(lt(f.a)).trim(), link: f.link ?? null, to: toLink(f.link) }))
  .filter(f => f.q && f.a))

const cta = (target: string) => track('cta_click', { location: 'home_faq', target })
const onToggle = (e: Event, i: number) => {
  if ((e.target as HTMLDetailsElement).open && i > 0) track('faq_open', { question: i + 1 })
}

useHead(() => ({
  script: items.value.length
    ? [{
        key: 'ld-home-faq',
        type: 'application/ld+json',
        innerHTML: JSON.stringify({
          '@context': 'https://schema.org',
          '@type': 'FAQPage',
          mainEntity: items.value.map(f => ({ '@type': 'Question', name: f.q, acceptedAnswer: { '@type': 'Answer', text: f.a } })),
        }),
      }]
    : [],
}))
</script>
