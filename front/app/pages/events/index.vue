<template>
  <div>
    <!-- Hero -->
    <section class="relative flex min-h-[280px] items-end overflow-hidden bg-gray-950 md:min-h-[360px]">
      <div class="absolute inset-0 bg-linear-to-br from-gray-950/95 via-gray-950/80 to-gray-900/70" />
      <div class="relative container mx-auto px-4 pb-12 pt-24 md:pb-16 md:pt-28">
        <nav class="mb-5 flex items-center gap-2 text-xs text-white/50">
          <NuxtLink :to="localePath('/')" class="transition-colors hover:text-white">{{ t('nav.home') }}</NuxtLink>
          <span>/</span>
          <span class="text-white/80">{{ t('events_page.heading_1') }}</span>
        </nav>
        <span class="mb-3 block text-[10px] font-bold uppercase tracking-widest text-(--theme-color)">{{ t('events_page.badge') }}</span>
        <h1 class="text-3xl font-black uppercase leading-[1.05] tracking-tight sm:text-5xl md:text-6xl">
          <span class="block text-white">{{ t('events_page.heading_1') }}</span>
          <span class="mt-1 block text-(--theme-color)">{{ t('events_page.heading_2') }}</span>
        </h1>
        <p class="mt-4 max-w-xl text-sm leading-relaxed text-white/60 md:text-base">{{ t('events_page.subtitle') }}</p>
      </div>
    </section>

    <section class="section bg-gray-50">
      <div class="container mx-auto px-4">
        <div class="mb-8 flex gap-2" role="tablist">
          <button v-for="tb in tabs" :key="tb.id" type="button" role="tab" :aria-selected="tab === tb.id"
            class="cursor-pointer rounded-full px-5 py-2 text-sm font-semibold transition"
            :class="tab === tb.id ? 'bg-gray-900 text-white shadow-sm' : 'bg-white text-gray-600 hover:text-gray-900'"
            @click="setTab(tb.id)">
            {{ tb.label }}<span v-if="tb.count" class="ml-1.5 opacity-60">{{ tb.count }}</span>
          </button>
        </div>

        <div v-if="list.length" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          <EventsEventCard v-for="e in list" :key="e.id" :event="e" />
        </div>

        <!-- пусто -->
        <div v-else-if="tab === 'upcoming'" class="mx-auto max-w-xl rounded-2xl border border-gray-100 bg-white p-10 text-center">
          <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-orange-50 text-(--theme-color)">
            <Icon name="heroicons:calendar-days" class="h-7 w-7" />
          </span>
          <h2 class="mt-5 text-xl font-bold text-gray-900">{{ t('events_page.empty_title') }}</h2>
          <p class="mt-2 text-[15px] text-gray-600">{{ t('events_page.empty_text') }}</p>
          <a v-if="tg" :href="tg" target="_blank" rel="noopener" class="mt-6 inline-flex items-center gap-2 rounded-lg bg-(--theme-color) px-6 py-3 font-semibold text-white transition hover:brightness-110">
            <Icon name="simple-icons:telegram" class="h-4 w-4" />{{ t('events_page.empty_btn') }}
          </a>
        </div>
        <p v-else class="py-10 text-center text-gray-500">{{ t('events_page.past_empty') }}</p>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import type { EventItem } from '~/composables/useEvents'

const { t } = useI18n()
const localePath = useLocalePath()
const route = useRoute()
const router = useRouter()
const config = useRuntimeConfig()
const settings = useSettings()

const [{ data: upcoming }, { data: past }] = await Promise.all([
  useFetch<{ data: EventItem[] }>(`${config.public.apiBase}/events`, { key: 'events-upcoming', query: { scope: 'upcoming' } }),
  useFetch<{ data: EventItem[] }>(`${config.public.apiBase}/events`, { key: 'events-past', query: { scope: 'past', limit: 30 } }),
])

const up = computed(() => upcoming.value?.data ?? [])
const done = computed(() => past.value?.data ?? [])
// ?tab=past — ссылка прямо на прошедшие; если предстоящих нет, а прошедшие есть — показываем их
const tab = computed<'upcoming' | 'past'>(() => route.query.tab === 'past' || (route.query.tab !== 'upcoming' && !up.value.length && done.value.length) ? 'past' : 'upcoming')
const list = computed(() => tab.value === 'past' ? done.value : up.value)
const tabs = computed(() => [
  { id: 'upcoming' as const, label: t('events_page.upcoming'), count: up.value.length },
  { id: 'past' as const, label: t('events_page.past'), count: done.value.length },
])
const setTab = (id: 'upcoming' | 'past') => router.replace({ query: { ...route.query, tab: id } })

const tg = computed(() => ((settings.value?.socials ?? []) as any[]).find(s => s.id === 'telegram' || /t\.me\//.test(s.url ?? ''))?.url ?? null)

usePageSeo('events')
</script>
