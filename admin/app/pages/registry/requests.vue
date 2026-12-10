<template>
  <div class="p-8">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Реестр: заявки на исправление</h1>
        <p class="mt-0.5 text-sm text-gray-400">Сообщения «Сообщить об ошибке» и запросы на удаление с сайта · новых: {{ data?.new ?? 0 }}</p>
      </div>
      <USelect v-model="status" :items="statusItems" class="w-48" />
    </div>

    <div class="grid gap-3">
      <div v-if="pending && !rows.length" class="flex justify-center py-20"><UIcon name="i-lucide-loader-2" class="h-6 w-6 animate-spin text-gray-300" /></div>
      <article v-for="r in rows" :key="r.id" class="rounded-2xl border bg-white p-5 dark:bg-gray-900" :class="r.status === 'new' ? 'border-primary-300 dark:border-primary-800' : 'border-gray-200 dark:border-gray-800'">
        <div class="flex flex-wrap items-center gap-2">
          <UBadge :color="r.kind === 'removal' ? 'error' : 'warning'" variant="soft" size="sm">{{ r.kind === 'removal' ? 'Удаление данных' : 'Ошибка в данных' }}</UBadge>
          <UBadge :color="stat[r.status].color" variant="subtle" size="sm">{{ stat[r.status].label }}</UBadge>
          <NuxtLink v-if="r.member" :to="`/registry/${r.member.type === 'company' ? 'companies' : 'people'}/${r.member.id}`" class="font-semibold text-gray-900 hover:text-primary-600 dark:text-white">{{ r.member.name.ru }} <span class="font-mono text-xs font-normal text-gray-400">{{ r.member.certificate_number }}</span></NuxtLink>
          <NuxtLink v-else-if="r.partner" :to="`/registry/partners/${r.partner.id}`" class="font-semibold text-gray-900 hover:text-primary-600 dark:text-white">Партнёр: {{ r.partner.name.ru }}</NuxtLink>
          <span v-else class="text-gray-400">запись удалена</span>
          <span class="ml-auto text-xs text-gray-400">{{ new Date(r.created_at).toLocaleString('ru-RU') }}</span>
        </div>
        <p class="mt-3 whitespace-pre-line text-sm text-gray-700 dark:text-gray-200">{{ r.message }}</p>
        <p v-if="r.contact" class="mt-1 text-xs text-gray-500">Контакт: {{ r.contact }}</p>
        <div class="mt-4 flex flex-wrap items-end gap-2">
          <UInput v-model="notes[r.id]" placeholder="Комментарий (виден только в админке)" class="min-w-64 flex-1" />
          <UButton size="sm" color="success" variant="soft" icon="i-lucide-check" :loading="busy === r.id" @click="setStatus(r, 'accepted')">Исправлено</UButton>
          <UButton size="sm" color="neutral" variant="soft" icon="i-lucide-x" :loading="busy === r.id" @click="setStatus(r, 'rejected')">Отклонить</UButton>
          <UButton v-if="r.status !== 'new'" size="sm" variant="ghost" @click="setStatus(r, 'new')">Вернуть в новые</UButton>
        </div>
        <p v-if="r.handler" class="mt-2 text-xs text-gray-400">Обработал: {{ r.handler.name }}</p>
      </article>
      <p v-if="!pending && !rows.length" class="py-16 text-center text-gray-400">Заявок нет</p>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const { apiFetch } = useApi()
const status = ref('new')
const statusItems = [{ value: 'all', label: 'Все' }, { value: 'new', label: 'Новые' }, { value: 'accepted', label: 'Исправлено' }, { value: 'rejected', label: 'Отклонено' }]
const stat: Record<string, { label: string; color: any }> = { new: { label: 'Новая', color: 'primary' }, accepted: { label: 'Исправлено', color: 'success' }, rejected: { label: 'Отклонено', color: 'neutral' } }
const { data, pending, refresh } = await useAsyncData('admin-registry-requests', () => apiFetch<{ data: any[]; new: number }>('/admin/registry/requests', { query: { status: status.value === 'all' ? undefined : status.value } }), { watch: [status] })
const rows = computed(() => data.value?.data ?? [])
const notes = reactive<Record<number, string>>({})
watch(rows, r => r.forEach(x => { if (notes[x.id] === undefined) notes[x.id] = x.admin_note ?? '' }), { immediate: true })
const busy = ref<number | null>(null)
async function setStatus(r: any, s: string) {
  busy.value = r.id
  try {
    await apiFetch(`/admin/registry/requests/${r.id}`, { method: 'PUT', body: { status: s, admin_note: notes[r.id] || null } })
    await refresh()
  } finally {
    busy.value = null
  }
}
</script>
