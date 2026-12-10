<template>
  <div class="p-8">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ type === 'company' ? 'Реестр: юридические лица' : 'Реестр: физические лица' }}</h1>
        <p class="mt-0.5 text-sm text-gray-400">{{ data?.meta.total ?? 0 }} записей</p>
      </div>
      <div class="flex gap-2">
        <UButton variant="outline" icon="i-lucide-file-down" :loading="exporting" @click="exportXlsx">Excel</UButton>
        <UButton variant="outline" icon="i-lucide-file-up" to="/registry/import">Импорт</UButton>
        <UButton icon="i-lucide-plus" :to="`${base}/new`">Добавить</UButton>
      </div>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2">
      <UInput v-model="q" icon="i-lucide-search" :placeholder="type === 'company' ? 'Название, ИНН, № свидетельства' : 'ФИО, № свидетельства'" class="w-72" />
      <USelect v-model="status" :items="statusItems" class="w-48" />
      <USelect v-model="sort" :items="sortItems" class="w-52" />
      <UCheckbox v-model="expiring" label="Истекают в ближайшие 30 дней" />
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
      <div v-if="pending && !rows.length" class="flex justify-center py-20"><UIcon name="i-lucide-loader-2" class="h-6 w-6 animate-spin text-gray-300" /></div>
      <table v-else class="w-full text-sm">
        <thead class="border-b border-gray-100 dark:border-gray-800">
          <tr class="text-left text-xs uppercase tracking-wide text-gray-400">
            <th class="px-5 py-3 font-medium">{{ type === 'company' ? 'Компания' : 'Физлицо' }}</th>
            <th class="px-5 py-3 font-medium">Свидетельство</th>
            <th class="px-5 py-3 font-medium">{{ type === 'company' ? 'ИНН / отрасль' : 'Специализация' }}</th>
            <th class="px-5 py-3 font-medium">Статус</th>
            <th class="px-5 py-3 font-medium">Срок</th>
            <th class="px-5 py-3 font-medium text-center">На сайте</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
          <tr v-for="m in rows" :key="m.id" class="cursor-pointer transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/50" @click="navigateTo(`${base}/${m.id}`)">
            <td class="px-5 py-3">
              <div class="flex items-center gap-3">
                <div class="grid h-9 w-14 shrink-0 place-items-center overflow-hidden bg-white ring-1 ring-gray-200" :class="type === 'person' ? 'w-9 rounded-full' : 'rounded-md p-1'">
                  <img v-if="m.image" :src="m.image" alt="" class="max-h-full max-w-full object-contain" :class="type === 'person' ? 'h-full w-full object-cover' : ''" />
                  <span v-else class="text-xs font-bold text-gray-400">{{ initials(m.name.ru) }}</span>
                </div>
                <span class="font-medium text-gray-900 dark:text-white">{{ m.name.ru }}</span>
              </div>
            </td>
            <td class="px-5 py-3 font-mono text-xs text-gray-500">{{ m.certificate_number }}</td>
            <td class="px-5 py-3 text-gray-500">
              <template v-if="type === 'company'">{{ m.inn }} · {{ dicts.label('industry', m.industry) }}</template>
              <template v-else>{{ dicts.label('specialization', m.specialization) }}<UBadge v-if="!m.has_consent" color="error" variant="soft" size="xs" class="ml-2">нет согласия</UBadge></template>
            </td>
            <td class="px-5 py-3"><UBadge :color="statusMeta(m.effective_status).color" variant="soft" size="sm">{{ statusMeta(m.effective_status).label }}</UBadge></td>
            <td class="px-5 py-3 tabular-nums" :class="soon(m.expires_at) ? 'font-semibold text-amber-600' : 'text-gray-500'">{{ fmtDate(m.expires_at) }}</td>
            <td class="px-5 py-3 text-center">
              <UIcon v-if="m.is_public" name="i-lucide-eye" class="h-4 w-4 text-green-500" />
              <UIcon v-else name="i-lucide-eye-off" class="h-4 w-4 text-gray-300" />
            </td>
          </tr>
          <tr v-if="!rows.length"><td colspan="6" class="px-5 py-12 text-center text-gray-400">Нет записей</td></tr>
        </tbody>
      </table>
    </div>

    <div v-if="(data?.meta.last_page ?? 1) > 1" class="mt-4 flex justify-center">
      <UPagination v-model:page="page" :total="data?.meta.total ?? 0" :items-per-page="50" />
    </div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{ type: 'company' | 'person' }>()
const { apiFetch } = useApi()
const dicts = useRegistryDicts()
const route = useRoute()
const base = props.type === 'company' ? '/registry/companies' : '/registry/people'

const q = ref('')
const status = ref<string>((route.query.status as string) || 'all')
const sort = ref('updated')
const expiring = ref(route.query.expiring === '30')
const page = ref(1)
const statusItems = [{ value: 'all', label: 'Все статусы' }, ...REGISTRY_STATUSES.map(s => ({ value: s.value, label: s.label }))]
const sortItems = [{ value: 'updated', label: 'Недавно изменённые' }, { value: 'name', label: 'По названию' }, { value: 'expires', label: 'По сроку действия' }]

const debouncedQ = ref('')
let t: ReturnType<typeof setTimeout> | undefined
watch(q, v => { clearTimeout(t); t = setTimeout(() => { debouncedQ.value = v; page.value = 1 }, 300) })
watch([status, sort, expiring], () => { page.value = 1 })

const { data, pending } = await useAsyncData(`admin-registry-${props.type}`, () => apiFetch<{ data: any[]; meta: { total: number; last_page: number } }>('/admin/registry/members', {
  query: {
    type: props.type, q: debouncedQ.value || undefined, status: status.value === 'all' ? undefined : status.value,
    sort: sort.value, expiring: expiring.value ? 30 : undefined, page: page.value,
  },
}), { watch: [debouncedQ, status, sort, expiring, page] })
const rows = computed(() => data.value?.data ?? [])

const download = useRegistryDownload()
const exporting = ref(false)
async function exportXlsx() {
  exporting.value = true
  try {
    const st = status.value === 'all' ? '' : `&status=${status.value}`
    await download(`/admin/registry/export?type=${props.type}${st}`, `reestr-${props.type === 'company' ? 'yurlica' : 'fizlica'}-${new Date().toISOString().slice(0, 10)}.xlsx`)
  } finally {
    exporting.value = false
  }
}

const initials = (s: string) => s.replace(/["«»]/g, ' ').replace(/\b(ООО|АО|MChJ|LLC)\b/g, ' ').split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase()
const soon = (d?: string | null) => !!d && new Date(d).getTime() - Date.now() < 30 * 86400_000 && new Date(d).getTime() >= Date.now() - 86400_000
</script>
