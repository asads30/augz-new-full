<template>
  <NuxtLink :to="to" class="group flex flex-col items-center gap-3 rounded-2xl border border-gray-100 bg-white p-4 text-center shadow-xs transition hover:-translate-y-0.5 hover:border-(--theme-color)/40 hover:shadow-md md:p-5">
    <RegistryLogoPlate :src="item.photo" :alt="l10n(item.name)" size="avatar" round class="!w-20 !h-20 md:!w-[120px] md:!h-[120px]" />
    <div class="flex flex-1 flex-col items-center gap-1">
      <h3 class="font-bold leading-snug text-gray-900 group-hover:text-(--theme-color) transition-colors">{{ l10n(item.name) }}</h3>
      <p v-if="item.specialization" class="text-sm text-gray-600">{{ l10n(item.specialization.name) }}</p>
      <p v-if="item.region" class="text-xs text-gray-400">{{ l10n(item.region.name) }}</p>
    </div>
    <div v-if="item.certificates?.length" class="flex flex-wrap justify-center gap-1">
      <span v-for="(c, i) in item.certificates.slice(0, 3)" :key="i" class="rounded-md bg-orange-50 px-2 py-0.5 text-[11px] font-semibold text-(--theme-color)">{{ c.name }}</span>
    </div>
    <RegistryStatusBadge :status="item.status" />
  </NuxtLink>
</template>

<script setup lang="ts">
import type { MemberListItem } from '~/composables/useRegistry'

const props = defineProps<{ item: MemberListItem; back?: string }>()
const localePath = useLocalePath()
const l10n = useL10n()
const to = computed(() => localePath(`/members/people/${props.item.slug}`) + (props.back ? `?back=${encodeURIComponent(props.back)}` : ''))
</script>
