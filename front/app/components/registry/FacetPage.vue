<template>
  <div>
    <RegistryHero active="companies" :crumb="name" :title="t(`registry.facet_${kind}_title`, { name })" :lead="t(`registry.facet_${kind}_lead`, { name, n: count })" />
    <RegistryMemberList type="company" :fixed="{ [kind]: code }" />
    <div class="container mx-auto px-4 pb-6">
      <NuxtLink :to="localePath('/members/companies')" class="text-sm font-semibold text-(--theme-color) hover:underline">← {{ t('registry.all_companies') }}</NuxtLink>
    </div>
    <RegistryFacetLinks :kind="kind" :current="code" />
  </div>
</template>

<script setup lang="ts">
// Индексируемая страница отрасли / региона: тот же реестр юрлиц с закреплённым фильтром и своими SEO-текстами
const props = defineProps<{ kind: 'industry' | 'region' }>()
const { t } = useI18n()
const route = useRoute()
const localePath = useLocalePath()
const l10n = useL10n()
const { data: meta } = await useRegistryMeta()

const code = String(route.params.code)
const item = meta.value?.dictionaries[props.kind]?.find(d => d.code === code)
if (!item) throw createError({ statusCode: 404, statusMessage: 'Not found', fatal: true })

const name = computed(() => l10n(item.name))
const count = computed(() => meta.value?.facets?.[props.kind]?.[code] ?? 0)
const title = computed(() => t(`registry.facet_seo_${props.kind}_title`, { name: name.value }))
const description = computed(() => t(`registry.facet_seo_${props.kind}_desc`, { name: name.value, n: count.value }))
useSeoMeta({
  title: () => title.value,
  description: () => description.value,
  ogTitle: () => title.value,
  ogDescription: () => description.value,
  // пустая страница — не индексировать (тонкий контент)
  robots: () => (count.value > 0 ? undefined : 'noindex, follow'),
})
useRegistryBreadcrumbs([
  { name: t('registry.tab_companies'), path: '/members/companies' },
  { name: name.value, path: `/members/companies/${props.kind}/${code}` },
])
</script>
