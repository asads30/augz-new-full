<template>
  <article class="group flex flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white transition hover:-translate-y-0.5 hover:shadow-md">
    <NuxtLink :to="to" class="relative block aspect-[16/9] overflow-hidden bg-gray-900" @click="emit('open')">
      <img v-if="event.image" :src="event.image" :alt="lt(event.title)" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" :class="event.is_past ? 'grayscale-[40%]' : ''" />
      <div v-else class="absolute inset-0 bg-linear-to-br from-gray-900 via-gray-800 to-(--theme-color)/60" />
      <!-- дата -->
      <div class="absolute left-4 top-4 rounded-xl bg-white/95 px-3 py-2 text-center shadow-sm">
        <div class="text-2xl font-black leading-none text-gray-900">{{ d.day }}</div>
        <div class="mt-0.5 text-[11px] font-bold uppercase tracking-wide text-(--theme-color)">{{ d.month }}</div>
      </div>
      <span class="absolute right-4 top-4 rounded-full bg-gray-950/70 px-3 py-1 text-xs font-semibold text-white backdrop-blur">{{ typeLabel(event.type) }}</span>
    </NuxtLink>

    <div class="flex flex-1 flex-col p-5 md:p-6">
      <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px] text-gray-500">
        <span class="inline-flex items-center gap-1.5"><Icon name="heroicons:clock" class="h-4 w-4" />{{ d.weekday }}, {{ d.time }}</span>
        <span class="inline-flex items-center gap-1.5"><Icon :name="formatIcon(event.format)" class="h-4 w-4" />{{ formatLabel(event.format) }}</span>
      </div>
      <h3 class="mt-3 text-lg font-bold leading-snug text-gray-900">
        <NuxtLink :to="to" class="hover:text-(--theme-color)" @click="emit('open')">{{ lt(event.title) }}</NuxtLink>
      </h3>
      <p v-if="lt(event.summary)" class="mt-2 line-clamp-3 text-[15px] leading-relaxed text-gray-600">{{ lt(event.summary) }}</p>

      <div class="mt-auto flex flex-wrap items-center justify-between gap-3 pt-5">
        <div class="text-sm">
          <span class="font-bold text-gray-900">{{ price(event.price) }}</span>
          <span v-if="!event.is_past && event.spots_left !== null" class="ml-2 text-gray-500">· {{ event.registration === 'full' ? t('events_page.full') : t('events_page.spots_left', { n: event.spots_left }) }}</span>
        </div>
        <a v-if="event.is_past && event.recording_url" :href="event.recording_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-sm font-semibold text-(--theme-color) hover:underline">
          <Icon name="heroicons:play-circle" class="h-5 w-5" />{{ t('events_page.recording') }}
        </a>
        <NuxtLink v-else-if="event.registration === 'open'" :to="{ path: to, hash: '#register' }" class="inline-flex items-center gap-1.5 rounded-lg bg-(--theme-color) px-4 py-2 text-sm font-semibold text-white transition hover:brightness-110" @click="emit('open')">
          {{ t('events_page.register') }}
        </NuxtLink>
        <NuxtLink v-else :to="to" class="text-sm font-semibold text-gray-700 hover:text-(--theme-color)" @click="emit('open')">{{ t('events_page.details') }} →</NuxtLink>
      </div>
    </div>
  </article>
</template>

<script setup lang="ts">
import type { EventItem } from '~/composables/useEvents'

const props = defineProps<{ event: EventItem }>()
const emit = defineEmits<{ open: [] }>()
const { t } = useI18n()
const localePath = useLocalePath()
const { parts, price, typeLabel, formatLabel, formatIcon, tx: lt } = useEventFormat()

const to = computed(() => localePath(`/events/${props.event.slug}`))
const d = computed(() => parts(props.event.starts_at))
</script>
