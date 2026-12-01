<template>
  <div class="p-8">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Заказы магазина</h1>
        <p class="text-sm text-gray-400 mt-0.5">{{ data?.total ?? 0 }} заказов</p>
      </div>
      <UButton icon="i-lucide-phone-incoming" to="/shop/orders/new">Заказ по звонку</UButton>
    </div>

    <div class="flex flex-wrap gap-1.5 mb-4">
      <UButton size="xs" :variant="!status ? 'solid' : 'soft'" color="neutral" @click="status = ''">Все</UButton>
      <UButton v-for="(s, k) in SHOP_STATUS" :key="k" size="xs" :variant="status === k ? 'solid' : 'soft'" :color="s.color" @click="status = k; page = 1">
        {{ s.label }} <span v-if="data?.counts?.[k]" class="opacity-60 tabular-nums">{{ data.counts[k] }}</span>
      </UButton>
    </div>

    <div class="flex flex-wrap items-center gap-3 mb-4">
      <UInput v-model="q" icon="i-lucide-search" placeholder="Телефон или № заказа" class="w-72" @update:model-value="page = 1" />
      <div class="ml-auto flex flex-wrap items-center gap-2 text-sm">
        <span class="text-gray-400">Excel за период:</span>
        <UInput v-model="from" type="date" />
        <UInput v-model="to" type="date" />
        <UButton variant="outline" icon="i-lucide-download" :loading="exporting" @click="exportXlsx">Выгрузить</UButton>
      </div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-x-auto">
      <table class="w-full min-w-[900px] text-sm">
        <thead class="border-b border-gray-100 dark:border-gray-800">
          <tr class="text-left text-gray-400 text-xs uppercase tracking-wide">
            <th class="px-5 py-3 font-medium w-16">№</th>
            <th class="px-5 py-3 font-medium">Статус</th>
            <th class="px-5 py-3 font-medium">Состав</th>
            <th class="px-5 py-3 font-medium">Сумма</th>
            <th class="px-5 py-3 font-medium">Телефон</th>
            <th class="px-5 py-3 font-medium">Источник</th>
            <th class="px-5 py-3 font-medium">Менеджер</th>
            <th class="px-5 py-3 font-medium">Создан</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
          <tr v-for="o in data?.data ?? []" :key="o.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer" @click="navigateTo(`/shop/orders/${o.id}`)">
            <td class="px-5 py-3 font-bold tabular-nums">{{ o.id }}</td>
            <td class="px-5 py-3"><UBadge :color="SHOP_STATUS[o.status]?.color" variant="soft">{{ SHOP_STATUS[o.status]?.label }}</UBadge></td>
            <td class="px-5 py-3 max-w-xs"><span class="line-clamp-2">{{ o.items.map((i: any) => `${i.title}${i.variant_label ? ` (${i.variant_label})` : ''}${i.qty > 1 ? ` ×${i.qty}` : ''}`).join(', ') }}</span></td>
            <td class="px-5 py-3 font-semibold whitespace-nowrap tabular-nums">{{ shopSum(o.total) }}</td>
            <td class="px-5 py-3 whitespace-nowrap tabular-nums">{{ shopPhone(o.phone) }}</td>
            <td class="px-5 py-3 text-xs text-gray-400">{{ o.source === 'manager' ? 'менеджер' : (o.utm?.utm_source ?? 'сайт') }}</td>
            <td class="px-5 py-3 text-xs">{{ o.manager?.name ?? '—' }}</td>
            <td class="px-5 py-3 text-xs text-gray-400 whitespace-nowrap">{{ shopDate(o.created_at) }}</td>
          </tr>
          <tr v-if="!pending && !(data?.data ?? []).length"><td colspan="8" class="px-5 py-12 text-center text-gray-400">Заказов нет</td></tr>
        </tbody>
      </table>
    </div>

    <div v-if="(data?.last_page ?? 1) > 1" class="mt-4 flex items-center gap-3 text-sm">
      <UButton size="sm" variant="outline" icon="i-lucide-chevron-left" :disabled="page === 1" @click="page--" />
      <span class="tabular-nums">{{ page }} / {{ data?.last_page }}</span>
      <UButton size="sm" variant="outline" icon="i-lucide-chevron-right" :disabled="page >= (data?.last_page ?? 1)" @click="page++" />
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const { apiFetch } = useApi()
const status = ref('')
const q = ref('')
const page = ref(1)
const today = new Date().toLocaleDateString('sv-SE')
const from = ref(new Date(Date.now() - 30 * 86400_000).toLocaleDateString('sv-SE'))
const to = ref(today)
const exporting = ref(false)

const { data, pending, refresh } = await useAsyncData('shop-orders', () => {
  const p = new URLSearchParams({ page: String(page.value) })
  if (status.value) p.set('status', status.value)
  if (q.value.trim()) p.set('q', q.value.trim())
  return apiFetch<any>(`/admin/shop/orders?${p}`)
}, { watch: [status, q, page] })

let timer: ReturnType<typeof setInterval>
onMounted(() => (timer = setInterval(refresh, 20000)))
onBeforeUnmount(() => clearInterval(timer))

async function exportXlsx() {
  exporting.value = true
  try {
    const blob = await apiFetch<Blob>(`/admin/shop/orders/export?from=${from.value}&to=${to.value}`, { responseType: 'blob' })
    const a = document.createElement('a')
    a.href = URL.createObjectURL(blob)
    a.download = `shop_orders_${from.value}_${to.value}.xlsx`
    a.click()
  } finally {
    exporting.value = false
  }
}
</script>
