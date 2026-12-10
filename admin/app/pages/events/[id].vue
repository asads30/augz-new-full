<template>
  <div class="p-8">
    <NuxtLink to="/events" class="text-sm text-gray-500 hover:text-gray-900 dark:hover:text-white">← Все мероприятия</NuxtLink>

    <div v-if="ev" class="mt-3 mb-6 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ ev.title?.ru }}</h1>
        <p class="text-sm text-gray-400 mt-1">
          {{ fmtTashkent(ev.starts_at) }} (Ташкент) ·
          записей: <b class="text-gray-700 dark:text-gray-200">{{ ev.registrations_count }}</b><template v-if="ev.capacity"> из {{ ev.capacity }}</template>
          <template v-if="ev.is_past"> · прошло</template>
        </p>
      </div>
      <div class="flex gap-2">
        <UButton variant="outline" icon="i-lucide-external-link" :to="`${siteUrl}/events/${ev.slug}`" target="_blank">На сайте</UButton>
        <UButton icon="i-lucide-download" :loading="exporting" :disabled="!rows.length" @click="exportCsv">Скачать для Excel</UButton>
      </div>
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
      <UButton v-for="f in filters" :key="f.value" size="xs" :variant="filter === f.value ? 'solid' : 'outline'" color="neutral" @click="filter = f.value">
        {{ f.label }} <span class="opacity-60">{{ count(f.value) }}</span>
      </UButton>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
      <div v-if="pending" class="flex items-center justify-center py-20">
        <UIcon name="i-lucide-loader-2" class="w-6 h-6 animate-spin text-gray-300" />
      </div>
      <table v-else class="w-full text-sm">
        <thead class="border-b border-gray-100 dark:border-gray-800">
          <tr class="text-left text-gray-400 text-xs uppercase tracking-wide">
            <th class="px-5 py-3 font-medium w-36">Записался</th>
            <th class="px-5 py-3 font-medium">Участник</th>
            <th class="px-5 py-3 font-medium">Контакты</th>
            <th class="px-5 py-3 font-medium w-48">Статус</th>
            <th class="px-5 py-3 font-medium w-12"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
          <tr v-for="r in shown" :key="r.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
            <td class="px-5 py-3 text-gray-500 whitespace-nowrap">{{ fmtTashkent(r.created_at) }}</td>
            <td class="px-5 py-3">
              <p class="font-medium text-gray-900 dark:text-white">{{ r.name }}</p>
              <p v-if="r.organization" class="text-xs text-gray-400">{{ r.organization }}</p>
            </td>
            <td class="px-5 py-3">
              <a :href="`tel:${r.phone.replace(/[^\d+]/g, '')}`" class="text-primary-600 hover:underline whitespace-nowrap">{{ r.phone }}</a>
              <p v-if="r.email" class="text-xs"><a :href="`mailto:${r.email}`" class="text-gray-500 hover:underline">{{ r.email }}</a></p>
              <p class="text-[11px] uppercase text-gray-300">{{ r.locale }}</p>
            </td>
            <td class="px-5 py-3">
              <USelect :model-value="r.status" :items="statusItems" size="xs" class="w-40" @update:model-value="setStatus(r, $event)" />
            </td>
            <td class="px-5 py-3 text-right">
              <UButton size="xs" variant="ghost" color="error" icon="i-lucide-trash-2" @click="remove(r)" />
            </td>
          </tr>
          <tr v-if="!shown.length">
            <td colspan="5" class="px-5 py-12 text-center text-gray-400">{{ rows.length ? 'Нет записей с таким статусом' : 'Пока никто не записался' }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="mt-4 text-xs text-gray-400">
      Данные участников нужны только для проведения мероприятия: через 6 месяцев после него записи удаляются автоматически.
      Выгрузку храните у себя не дольше, чем нужно.
    </p>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })

const route = useRoute()
const { apiFetch } = useApi()
const config = useRuntimeConfig()
const token = useCookie('admin_token')
const toast = useToast()
const siteUrl = String(config.public.siteUrl).replace(/\/$/, '')
const id = Number(route.params.id)

const { data, pending, refresh } = await useAsyncData(`admin-event-${id}`, () => apiFetch<{ event: { data?: any } & any; data: any[] }>(`/admin/events/${id}/registrations`))
const ev = computed(() => data.value?.event?.data ?? data.value?.event ?? null)
const rows = computed(() => data.value?.data ?? [])

const statusItems = REG_STATUSES.map(s => ({ label: s.label, value: s.value }))
const filters = [{ label: 'Все', value: 'all' }, ...statusItems]
const filter = ref('all')
const count = (v: string) => v === 'all' ? rows.value.length : rows.value.filter(r => r.status === v).length
const shown = computed(() => filter.value === 'all' ? rows.value : rows.value.filter(r => r.status === filter.value))

async function setStatus(r: any, status: string) {
  const prev = r.status
  r.status = status
  try {
    await apiFetch(`/admin/event-registrations/${r.id}`, { method: 'PATCH', body: { status } })
  } catch {
    r.status = prev
    toast.add({ title: 'Не удалось сменить статус', color: 'error' })
  }
}

async function remove(r: any) {
  if (!confirm(`Удалить запись «${r.name}»? Это нельзя отменить.`)) return
  await apiFetch(`/admin/event-registrations/${r.id}`, { method: 'DELETE' })
  await refresh()
}

// выгрузка идёт с токеном, поэтому через fetch → blob, а не обычной ссылкой
const exporting = ref(false)
async function exportCsv() {
  exporting.value = true
  try {
    const blob = await $fetch<Blob>(`${config.public.apiBase}/admin/events/${id}/registrations.csv`, {
      headers: { Authorization: `Bearer ${token.value}` },
      responseType: 'blob',
    })
    const a = document.createElement('a')
    a.href = URL.createObjectURL(blob)
    a.download = `registrations-${ev.value?.slug ?? id}.csv`
    a.click()
    URL.revokeObjectURL(a.href)
  } catch {
    toast.add({ title: 'Не удалось выгрузить', color: 'error' })
  } finally {
    exporting.value = false
  }
}
</script>
