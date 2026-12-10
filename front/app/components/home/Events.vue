<template>
  <!-- показывается, только когда есть предстоящие мероприятия -->
  <section v-if="list.length" class="section bg-white" aria-labelledby="home-events-heading">
    <div class="container mx-auto px-4">
      <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
          <span class="text-xs font-bold uppercase tracking-widest text-(--theme-color)">{{ t('events_page.home_label') }}</span>
          <h2 id="home-events-heading" class="mt-2 text-3xl font-black uppercase leading-none tracking-tight md:text-4xl">{{ t('events_page.home_title') }}</h2>
        </div>
        <NuxtLink :to="localePath('/events')" class="inline-flex items-center gap-1.5 text-sm font-semibold text-gray-700 hover:text-(--theme-color)" @click="cta('/events')">
          {{ t('events_page.home_all') }} <Icon name="heroicons:arrow-right" class="h-4 w-4" />
        </NuxtLink>
      </div>
      <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <EventsEventCard v-for="e in list" :key="e.id" :event="e" @open="cta(`/events/${e.slug}`)" />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { EventItem } from '~/composables/useEvents'

const { t } = useI18n()
const localePath = useLocalePath()
const config = useRuntimeConfig()
const { data } = await useFetch<{ data: EventItem[] }>(`${config.public.apiBase}/events`, { key: 'home-events', query: { scope: 'upcoming', limit: 3 } })
const list = computed(() => data.value?.data ?? [])
const cta = (target: string) => track('cta_click', { location: 'home_events', target })
</script>
