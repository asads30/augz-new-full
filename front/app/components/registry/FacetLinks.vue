<template>
  <!-- Перелинковка: отрасли и регионы, где есть действующие компании (страницы /members/companies/{kind}/{code}) -->
  <section v-if="groups.some(g => g.items.length)" class="container mx-auto px-4 pb-12">
    <div class="grid gap-8 md:grid-cols-2">
      <nav v-for="g in groups" v-show="g.items.length" :key="g.kind" :aria-label="g.title">
        <h2 class="mb-3 text-xs font-bold uppercase tracking-widest text-gray-400">{{ g.title }}</h2>
        <ul class="flex flex-wrap gap-2">
          <li v-for="it in g.items" :key="it.code">
            <NuxtLink
              :to="localePath(`/members/companies/${g.kind}/${it.code}`)"
              class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm transition-colors"
              :class="it.code === current && g.kind === kind ? 'border-(--theme-color) bg-(--theme-color) text-white' : 'border-gray-200 text-gray-700 hover:border-(--theme-color) hover:text-(--theme-color)'"
            >
              {{ l10n(it.name) }} <span class="tabular-nums opacity-60">{{ it.n }}</span>
            </NuxtLink>
          </li>
        </ul>
      </nav>
    </div>
  </section>
</template>

<script setup lang="ts">
const props = defineProps<{ kind?: 'industry' | 'region'; current?: string }>()
const { t } = useI18n()
const localePath = useLocalePath()
const l10n = useL10n()
const { data: meta } = await useRegistryMeta()

const groups = computed(() => (['industry', 'region'] as const).map((kind) => {
  const counts = meta.value?.facets?.[kind] ?? {}
  const dict = meta.value?.dictionaries[kind] ?? []
  const items = Object.entries(counts)
    .map(([code, n]) => ({ code, n, name: dict.find(d => d.code === code)?.name }))
    .filter(it => it.name)
  return { kind, title: t(kind === 'industry' ? 'registry.by_industry' : 'registry.by_region'), items }
}))
</script>
