<template>
  <!-- Шапка реестра: крошки, заголовок, дата обновления и три вкладки со счётчиками -->
  <section class="bg-gray-950 text-white">
    <div class="container mx-auto px-4 pt-6 md:pt-8">
      <nav class="flex flex-wrap items-center gap-2 text-xs text-white/50 mb-4" :aria-label="t('nav.home')">
        <NuxtLink :to="localePath('/')" class="hover:text-white transition-colors">{{ t('nav.home') }}</NuxtLink>
        <span>/</span>
        <NuxtLink v-if="crumb" :to="localePath(tabPath)" class="hover:text-white transition-colors">{{ tabLabel }}</NuxtLink>
        <span v-if="crumb">/</span>
        <span class="text-white/80">{{ crumb || tabLabel }}</span>
      </nav>

      <div v-if="!crumb || title" class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between pb-6 md:pb-8">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-widest text-(--theme-color)">{{ t('registry.nav') }}</span>
          <h1 class="mt-2 text-3xl md:text-5xl font-black uppercase leading-[1.05] tracking-tight">
            {{ title ?? (active === 'partners' ? t('registry.partners_title') : t('registry.title')) }}
          </h1>
          <p v-if="lead" class="mt-3 max-w-2xl text-sm leading-relaxed text-white/60">{{ lead }}</p>
        </div>
        <div class="flex flex-col items-start gap-3 md:items-end">
          <span v-if="meta?.updated_at" class="text-xs text-white/40 tabular-nums">{{ t('registry.updated', { date: registryDate(meta.updated_at) }) }}</span>
          <NuxtLink v-if="active !== 'partners'" :to="localePath('/membership')">
            <UiButton>{{ t('registry.become_member') }}</UiButton>
          </NuxtLink>
        </div>
      </div>

      <div class="-mx-4 px-4 flex gap-1 overflow-x-auto scrollbar-none" role="tablist">
        <NuxtLink
          v-for="tab in tabs"
          :key="tab.id"
          :to="localePath(tab.path)"
          role="tab"
          :aria-selected="active === tab.id"
          class="shrink-0 rounded-t-xl px-4 py-3 text-sm font-semibold whitespace-nowrap transition-colors"
          :class="active === tab.id ? 'bg-gray-50 text-gray-900' : 'text-white/60 hover:text-white hover:bg-white/5'"
        >
          {{ tab.label }}
          <span class="ml-1 tabular-nums" :class="active === tab.id ? 'text-(--theme-color)' : 'text-white/40'">({{ tab.count ?? '…' }})</span>
        </NuxtLink>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
// title — свой заголовок H1 (страницы отраслей и регионов); crumb — последний пункт крошек
const props = defineProps<{ active: 'companies' | 'people' | 'partners'; crumb?: string; lead?: string; title?: string }>()
const { t } = useI18n()
const localePath = useLocalePath()
const { data: meta } = await useRegistryMeta()
// реестр ещё не запущен — все его страницы (шапка есть на каждой) закрыты от индексации
if (meta.value && meta.value.public === false) useSeoMeta({ robots: 'noindex, nofollow' }, { tagPriority: 'high' })

const tabs = computed(() => [
  { id: 'companies', path: '/members/companies', label: t('registry.tab_companies'), count: meta.value?.counts.companies },
  { id: 'people', path: '/members/people', label: t('registry.tab_people'), count: meta.value?.counts.people },
  { id: 'partners', path: '/partners', label: t('registry.tab_partners'), count: meta.value?.counts.partners },
])
const tabPath = computed(() => tabs.value.find(x => x.id === props.active)!.path)
const tabLabel = computed(() => tabs.value.find(x => x.id === props.active)!.label)
</script>
