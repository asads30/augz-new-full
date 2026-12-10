<template>
  <NuxtLink :to="to" class="group flex flex-col gap-4 rounded-2xl border border-gray-100 bg-white p-4 shadow-xs transition hover:-translate-y-0.5 hover:border-(--theme-color)/40 hover:shadow-md">
    <div class="flex items-start justify-between gap-3">
      <RegistryLogoPlate :src="item.logo" :alt="l10n(item.short_name) || l10n(item.name)" size="list" />
      <RegistryStatusBadge :status="item.status" />
    </div>
    <div class="flex flex-1 flex-col gap-1.5">
      <h3 class="font-bold leading-snug text-gray-900 group-hover:text-(--theme-color) transition-colors">{{ l10n(item.name) }}</h3>
      <p class="text-xs text-gray-500 tabular-nums">{{ t('registry.inn') }} {{ item.inn }}</p>
      <p class="text-sm text-gray-600">
        <span v-if="item.industry">{{ l10n(item.industry.name) }}</span>
        <span v-if="item.industry && item.region"> · </span>
        <span v-if="item.region">{{ l10n(item.region.name) }}</span>
      </p>
    </div>
    <p v-if="item.joined_at" class="border-t border-gray-100 pt-3 text-xs text-gray-400">{{ t('registry.since', { year: item.joined_at.slice(0, 4) }) }}</p>
  </NuxtLink>
</template>

<script setup lang="ts">
import type { MemberListItem } from '~/composables/useRegistry'

const props = defineProps<{ item: MemberListItem; back?: string }>()
const { t } = useI18n()
const localePath = useLocalePath()
const l10n = useL10n()
const to = computed(() => localePath(`/members/companies/${props.item.slug}`) + (props.back ? `?back=${encodeURIComponent(props.back)}` : ''))
</script>
