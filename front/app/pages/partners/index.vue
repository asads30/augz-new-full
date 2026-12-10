<template>
  <div>
    <RegistryHero active="partners" :lead="t('registry.partners_lead')" />

    <section class="bg-gray-50 pb-16 md:pb-24">
      <div class="container mx-auto px-4 pt-6 md:pt-8">
        <div class="flex flex-col gap-3 rounded-2xl border border-gray-100 bg-white p-3 shadow-xs md:p-4">
          <div class="relative">
            <Icon name="heroicons:magnifying-glass" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
            <input v-model="search" type="search" :placeholder="t('registry.partner_search')" :aria-label="t('registry.partner_search')"
              class="w-full rounded-xl border border-gray-200 bg-gray-50 py-2.5 pl-10 pr-4 text-sm focus:border-(--theme-color) focus:outline-none" />
          </div>
          <div class="-mx-3 flex gap-2 overflow-x-auto px-3 scrollbar-none md:mx-0 md:flex-wrap md:px-0" role="tablist">
            <button v-for="tab in tabs" :key="tab.code" type="button" role="tab" :aria-selected="type === tab.code"
              class="shrink-0 whitespace-nowrap rounded-full px-4 py-1.5 text-sm font-semibold transition cursor-pointer"
              :class="type === tab.code ? 'bg-gray-900 text-white' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-900'"
              @click="type = tab.code">
              {{ tab.label }} <span class="tabular-nums opacity-60">{{ tab.count }}</span>
            </button>
          </div>
        </div>

        <div v-if="pending" class="flex justify-center py-20"><Icon name="heroicons:arrow-path" class="h-5 w-5 animate-spin text-gray-300" /></div>
        <p v-else-if="!filtered.length" class="mt-6 rounded-2xl border border-dashed border-gray-200 bg-white px-6 py-16 text-center text-gray-500">{{ t('registry.empty') }}</p>
        <ul v-else class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4 xl:grid-cols-5">
          <li v-for="p in filtered" :key="p.slug">
            <NuxtLink :to="localePath(`/partners/${p.slug}`)" class="group flex h-full flex-col gap-3 rounded-2xl border border-gray-100 bg-white p-3 shadow-xs transition hover:-translate-y-0.5 hover:border-(--theme-color)/40 hover:shadow-md md:p-4">
              <RegistryLogoPlate :src="p.logo" :alt="l10n(p.name)" size="partner" class="ring-0" />
              <div class="flex flex-1 flex-col gap-1">
                <h2 class="text-sm font-bold leading-snug text-gray-900 group-hover:text-(--theme-color)">{{ l10n(p.name) }}</h2>
                <p class="text-xs text-gray-500">
                  <template v-if="p.status === 'expired'">{{ t('registry.cooperation_years', { years: yearsText(p.years) }) }}</template>
                  <template v-else-if="p.latest">{{ l10n(p.latest.kind?.name) }} · {{ p.latest.year }}</template>
                </p>
              </div>
            </NuxtLink>
          </li>
        </ul>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import type { PartnerListItem } from '~/composables/useRegistry'

const { t } = useI18n()
const l10n = useL10n()
const localePath = useLocalePath()
const api = useRegistryApi()
const { data: meta } = await useRegistryMeta()
const { data, pending } = await useAsyncData('registry-partners', () => $fetch<{ data: PartnerListItem[] }>(`${api}/partners`))
const all = computed(() => data.value?.data ?? [])

const type = ref('all')
const search = ref('')
const tabs = computed(() => [
  { code: 'all', label: t('registry.all'), count: all.value.length },
  ...(meta.value?.dictionaries.partner_type ?? [])
    .map(d => ({ code: d.code, label: l10n(d.name), count: all.value.filter(p => p.partner_type?.code === d.code).length }))
    .filter(x => x.count > 0),
])
const filtered = computed(() => {
  const q = search.value.trim().toLowerCase()
  return all.value.filter(p => (type.value === 'all' || p.partner_type?.code === type.value)
    && (!q || Object.values(p.name).some(v => String(v ?? '').toLowerCase().includes(q))))
})
const yearsText = (y: number[]) => (y.length === 2 && y[0] !== y[1] ? `${y[0]}–${y[1]}` : String(y[0] ?? ''))

usePageSeo('partners')
useRegistryBreadcrumbs([{ name: t('registry.tab_partners'), path: '/partners' }])
</script>
