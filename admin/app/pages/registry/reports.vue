<template>
  <div class="p-8">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Реестр: отчёты</h1>
      <UButton variant="outline" icon="i-lucide-file-down" :loading="exporting" @click="exportXlsx">Скачать в Excel</UButton>
    </div>
    <div v-if="!data" class="flex justify-center py-20"><UIcon name="i-lucide-loader-2" class="h-6 w-6 animate-spin text-gray-300" /></div>
    <div v-else class="grid gap-5">
      <div class="grid gap-5 md:grid-cols-2">
        <section v-for="t in (['company', 'person'] as const)" :key="t" class="card">
          <h2 class="card-title">{{ t === 'company' ? 'Юридические лица' : 'Физические лица' }} по статусам</h2>
          <ul class="grid gap-2">
            <li v-for="s in REGISTRY_STATUSES" :key="s.value" class="flex items-center justify-between">
              <UBadge :color="s.color" variant="soft">{{ s.label }}</UBadge>
              <NuxtLink :to="`/registry/${t === 'company' ? 'companies' : 'people'}?status=${s.value}`" class="text-lg font-bold tabular-nums hover:text-primary-600">{{ data.by_status?.[t]?.[s.value] ?? 0 }}</NuxtLink>
            </li>
          </ul>
        </section>
      </div>

      <div class="grid gap-5 md:grid-cols-2">
        <section class="card">
          <h2 class="card-title">Действующие юрлица по отраслям</h2>
          <Bars :rows="data.by_industry.map((r: any) => ({ label: lbl('industry', r.code), n: r.n }))" />
        </section>
        <section class="card">
          <h2 class="card-title">Действующие члены по регионам</h2>
          <Bars :rows="regions" />
        </section>
      </div>

      <section class="card">
        <h2 class="card-title">Истекают в ближайшие 30 дней — продлите или свяжитесь</h2>
        <table class="w-full text-sm">
          <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
            <tr v-for="m in data.expiring_members" :key="m.id">
              <td class="py-2"><NuxtLink :to="`/registry/${m.type === 'company' ? 'companies' : 'people'}/${m.id}`" class="font-medium hover:text-primary-600">{{ m.name.ru }}</NuxtLink></td>
              <td class="py-2 font-mono text-xs text-gray-500">{{ m.certificate_number }}</td>
              <td class="py-2 font-semibold tabular-nums text-amber-600">{{ fmtDate(m.expires_at) }}</td>
              <td class="py-2 text-gray-500">{{ [m.contact_person?.name, m.contact_person?.phone].filter(Boolean).join(', ') || '—' }}</td>
            </tr>
            <tr v-if="!data.expiring_members.length"><td class="py-4 text-gray-400">Нет</td></tr>
          </tbody>
        </table>
      </section>

      <section v-if="data.expiring_documents?.length" class="card">
        <h2 class="card-title">Документы партнёров истекают в ближайшие 30 дней</h2>
        <ul class="grid gap-1 text-sm">
          <li v-for="d in data.expiring_documents" :key="d.id">
            <NuxtLink :to="`/registry/partners/${d.partner?.id}`" class="font-medium hover:text-primary-600">{{ d.partner?.name?.ru }}</NuxtLink>
            — {{ lbl('document_kind', d.kind) }} {{ d.number ? `№ ${d.number}` : '' }}, до <b class="text-amber-600">{{ fmtDate(d.valid_until) }}</b>
          </li>
        </ul>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const { apiFetch } = useApi()
const { data } = await useAsyncData('admin-registry-reports', () => apiFetch<any>('/admin/registry/reports'))
const download = useRegistryDownload()
const exporting = ref(false)
async function exportXlsx() {
  exporting.value = true
  try {
    await download('/admin/registry/reports/export', `reestr-otchety-${new Date().toISOString().slice(0, 10)}.xlsx`)
  } finally {
    exporting.value = false
  }
}
const lbl = (kind: string, code: string) => data.value?.dictionaries?.[kind]?.[code]?.ru ?? code
const regions = computed(() => {
  const acc: Record<string, number> = {}
  for (const r of data.value?.by_region ?? []) acc[r.code] = (acc[r.code] ?? 0) + Number(r.n)
  return Object.entries(acc).sort((a, b) => b[1] - a[1]).map(([code, n]) => ({ label: lbl('region', code), n }))
})

const Bars = defineComponent({
  props: { rows: { type: Array as PropType<{ label: string; n: number }[]>, required: true } },
  setup(p) {
    return () => {
      const max = Math.max(1, ...p.rows.map(r => Number(r.n)))
      if (!p.rows.length) return h('p', { class: 'text-sm text-gray-400' }, 'Нет данных')
      return h('ul', { class: 'grid gap-2' }, p.rows.map(r => h('li', { class: 'grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 text-sm' }, [
        h('span', { class: 'truncate' }, r.label),
        h('span', { class: 'font-semibold tabular-nums' }, String(r.n)),
        h('div', { class: 'col-span-2 h-1.5 rounded-full bg-gray-100 dark:bg-gray-800' }, [h('div', { class: 'h-full rounded-full bg-primary-500', style: { width: `${(Number(r.n) / max) * 100}%` } })]),
      ])))
    }
  },
})
</script>

<style scoped>
@reference "~/assets/css/main.css";
.card { @apply rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900; }
.card-title { @apply mb-3 text-xs font-bold uppercase tracking-wide text-gray-400; }
</style>
