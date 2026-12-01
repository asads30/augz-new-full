<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white">«Перезвоните мне»</h1>
      <p class="text-sm text-gray-400 mt-0.5">Заявки со страницы магазина. Также приходят в Telegram-группу менеджеров.</p>
    </div>
    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-x-auto">
      <table class="w-full text-sm">
        <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
          <tr v-for="c in list" :key="c.id" :class="c.handled ? 'text-gray-400' : ''">
            <td class="px-5 py-3 font-semibold">{{ c.name }}</td>
            <td class="px-5 py-3 tabular-nums"><a class="text-primary-600" :href="`tel:${c.phone}`">{{ shopPhone(c.phone) }}</a></td>
            <td class="px-5 py-3 text-xs">{{ c.utm?.utm_source ?? '—' }}</td>
            <td class="px-5 py-3 text-xs">{{ shopDate(c.created_at) }}</td>
            <td class="px-5 py-3 text-right">
              <span v-if="c.handled" class="text-xs">✓ обработано</span>
              <UButton v-else size="xs" variant="outline" @click="handled(c.id)">Обработано</UButton>
            </td>
          </tr>
          <tr v-if="!list.length"><td class="px-5 py-12 text-center text-gray-400">Заявок нет</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const { apiFetch } = useApi()
const { data, refresh } = await useAsyncData('shop-callbacks', () => apiFetch<{ data: any[] }>('/admin/shop/callbacks'))
const list = computed(() => data.value?.data ?? [])
async function handled(id: number) {
  await apiFetch(`/admin/shop/callbacks/${id}/handled`, { method: 'POST' })
  refresh()
}
</script>
