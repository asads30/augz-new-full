<template>
  <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap" :class="cls">
    <span class="h-1.5 w-1.5 rounded-full" :class="dot" />
    {{ t(`registry.status_${status}`) }}
  </span>
</template>

<script setup lang="ts">
const props = defineProps<{ status: 'active' | 'expired' | 'suspended' }>()
const { t } = useI18n()
const cls = computed(() => ({
  active: 'bg-green-50 text-green-700 ring-1 ring-green-200',
  expired: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
  suspended: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
}[props.status] ?? 'bg-gray-100 text-gray-600'))
const dot = computed(() => (props.status === 'active' ? 'bg-green-500' : 'bg-amber-500'))
</script>
