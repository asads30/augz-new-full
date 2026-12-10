<template>
  <section v-if="cards.length" class="section bg-white" aria-labelledby="home-services-heading">
    <div class="container mx-auto px-4">
      <div class="mb-8 flex flex-col gap-4 md:mb-12 md:flex-row md:items-end md:justify-between">
        <div class="max-w-2xl">
          <span class="text-xs font-bold uppercase tracking-widest text-(--theme-color)">{{ t('landing.services_label') }}</span>
          <h2 id="home-services-heading" class="mt-2 text-3xl font-black uppercase leading-none tracking-tight md:text-4xl">{{ t('landing.services_title') }}</h2>
          <p class="mt-4 text-base leading-relaxed text-gray-500 md:text-lg">{{ t('landing.services_sub') }}</p>
        </div>
        <NuxtLink :to="localePath('/services')" @click="cta('/services')" class="inline-flex shrink-0 items-center gap-2 font-semibold text-(--theme-color) hover:underline">
          {{ t('landing.services_all') }} <Icon name="heroicons:arrow-right" class="h-4 w-4" />
        </NuxtLink>
      </div>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <NuxtLink
          v-for="c in cards"
          :key="c.category"
          :to="{ path: localePath('/services'), hash: `#${c.section}` }"
          @click="cta(`/services#${c.section}`)"
          class="group flex flex-col rounded-2xl border border-gray-100 bg-gray-50 p-6 transition-all duration-300 hover:-translate-y-0.5 hover:border-(--theme-color)/30 hover:bg-white hover:shadow-lg md:p-7"
        >
          <span class="grid h-12 w-12 place-items-center rounded-xl bg-orange-50 text-(--theme-color) transition-colors group-hover:bg-(--theme-color) group-hover:text-white">
            <Icon :name="c.icon" class="h-6 w-6" />
          </span>
          <h3 class="mt-5 text-lg font-bold text-gray-900 md:text-xl">{{ c.label }}</h3>
          <ul class="mt-3 flex flex-1 flex-col gap-2">
            <li v-for="s in c.items" :key="s" class="flex gap-2 text-[15px] leading-snug text-gray-600">
              <Icon name="heroicons:check" class="mt-0.5 h-4 w-4 shrink-0 text-(--theme-color)" />
              <span>{{ s }}</span>
            </li>
          </ul>
          <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-(--theme-color)">
            <template v-if="c.more">{{ t('landing.services_more', { n: c.more }) }} · </template>{{ t('news.read_more') }}
            <Icon name="heroicons:arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" />
          </span>
        </NuxtLink>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
interface Service { id: number; category: string; title: { ru: string; uz?: string; en?: string }; sort_order: number }

const { t } = useI18n()
const lt = useLocaleText()
const localePath = useLocalePath()
const cta = (target: string) => track('cta_click', { location: 'home_services', target })
const config = useRuntimeConfig()

// четыре основных направления; категории и якоря — как на странице /services
const CATS = [
  { category: 'Консалтинг', key: 'services_page.cat_consulting', section: 'consulting', icon: 'heroicons:light-bulb' },
  { category: 'Сопровождение', key: 'services_page.cat_support', section: 'support', icon: 'heroicons:shield-check' },
  { category: 'Аналитика', key: 'services_page.cat_analytics', section: 'analytics', icon: 'heroicons:chart-bar' },
  { category: 'Цифровые продукты', key: 'services_page.cat_digital', section: 'digital-products', icon: 'heroicons:cpu-chip' },
]

const { data } = await useFetch<{ data: Service[] }>(`${config.public.apiBase}/services`, { key: 'home-services' })

const cards = computed(() => {
  const all = [...(data.value?.data ?? [])].sort((a, b) => a.sort_order - b.sort_order)
  return CATS.map((c) => {
    const list = all.filter(s => s.category === c.category)
    return { ...c, label: t(c.key), items: list.slice(0, 3).map(s => lt(s.title as any)), more: Math.max(0, list.length - 3) }
  }).filter(c => c.items.length)
})
</script>
