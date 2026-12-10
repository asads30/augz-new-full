<template>
  <div class="p-8">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Реестр: партнёры</h1>
        <p class="mt-0.5 text-sm text-gray-400">Перетащите строки, чтобы задать порядок на сайте и в ленте на главной</p>
      </div>
      <UButton icon="i-lucide-plus" to="/registry/partners/new">Добавить партнёра</UButton>
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
      <div v-if="pending && !list.length" class="flex justify-center py-20"><UIcon name="i-lucide-loader-2" class="h-6 w-6 animate-spin text-gray-300" /></div>
      <ul v-else class="divide-y divide-gray-50 dark:divide-gray-800">
        <li
          v-for="(p, i) in list" :key="p.id" draggable="true"
          class="flex items-center gap-4 px-4 py-3 transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/50"
          :class="{ 'opacity-40': dragIndex === i, 'bg-primary-50 dark:bg-primary-950': overIndex === i && dragIndex !== i }"
          @dragstart="dragIndex = i" @dragover.prevent="overIndex = i" @dragend="drop"
        >
          <UIcon name="i-lucide-grip-vertical" class="h-4 w-4 shrink-0 cursor-grab text-gray-300" />
          <div class="grid h-11 w-20 shrink-0 place-items-center rounded-md bg-white p-1.5 ring-1 ring-gray-200">
            <img v-if="p.logo" :src="p.logo" alt="" class="max-h-full max-w-full object-contain" />
          </div>
          <NuxtLink :to="`/registry/partners/${p.id}`" class="min-w-0 flex-1">
            <p class="truncate font-medium text-gray-900 hover:text-primary-600 dark:text-white">{{ p.name.ru }}</p>
            <p class="text-xs text-gray-400">{{ dicts.label('partner_type', p.partner_type) }} · {{ p.country }} · документов: {{ p.documents.length }}</p>
          </NuxtLink>
          <UBadge :color="coop[p.cooperation_status]?.color ?? 'neutral'" variant="soft" size="sm">{{ coop[p.cooperation_status]?.label ?? p.cooperation_status }}</UBadge>
          <span :title="p.show_on_home ? 'В ленте на главной' : 'Не в ленте на главной'" class="inline-flex"><UIcon name="i-lucide-house" class="h-4 w-4" :class="p.show_on_home ? 'text-primary-500' : 'text-gray-200'" /></span>
          <span :title="p.is_public ? 'Показывается на сайте' : 'Скрыт на сайте'" class="inline-flex"><UIcon :name="p.is_public ? 'i-lucide-eye' : 'i-lucide-eye-off'" class="h-4 w-4" :class="p.is_public ? 'text-green-500' : 'text-gray-300'" /></span>
        </li>
        <li v-if="!list.length" class="px-5 py-12 text-center text-gray-400">Партнёров пока нет</li>
      </ul>
    </div>
    <p v-if="savedOrder" class="mt-2 text-xs text-green-600">Порядок сохранён</p>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const { apiFetch } = useApi()
const dicts = useRegistryDicts()
const { data, pending } = await useAsyncData('admin-registry-partners', () => apiFetch<{ data: any[] }>('/admin/registry/partners'))
const list = ref<any[]>([])
watch(data, d => { list.value = [...(d?.data ?? [])] }, { immediate: true })

const coop: Record<string, { label: string; color: any }> = {
  active: { label: 'Действует', color: 'success' },
  expired: { label: 'Истёк', color: 'warning' },
  terminated: { label: 'Расторгнут', color: 'error' },
}

const dragIndex = ref<number | null>(null)
const overIndex = ref<number | null>(null)
const savedOrder = ref(false)
async function drop() {
  const from = dragIndex.value, to = overIndex.value
  dragIndex.value = overIndex.value = null
  if (from === null || to === null || from === to) return
  const [moved] = list.value.splice(from, 1)
  list.value.splice(to, 0, moved)
  await apiFetch('/admin/registry/partners/reorder', { method: 'POST', body: { ids: list.value.map(p => p.id) } })
  savedOrder.value = true
  setTimeout(() => (savedOrder.value = false), 2000)
}
</script>
