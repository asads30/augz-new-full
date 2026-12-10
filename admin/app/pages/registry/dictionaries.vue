<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Реестр: справочники</h1>
      <p class="mt-0.5 text-sm text-gray-400">Значения фильтров и полей. Код не меняется после создания; используемое значение можно только выключить.</p>
    </div>

    <div class="grid gap-5 lg:grid-cols-[220px_minmax(0,1fr)]">
      <nav class="grid h-fit gap-1">
        <button v-for="(label, k) in DICT_KINDS" :key="k" type="button" class="rounded-lg px-3 py-2 text-left text-sm transition" :class="kind === k ? 'bg-primary-50 font-semibold text-primary-700 dark:bg-primary-950 dark:text-primary-300' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'" @click="kind = String(k)">
          {{ label }} <span class="text-xs text-gray-400">{{ count(String(k)) }}</span>
        </button>
      </nav>

      <div class="min-w-0 overflow-x-auto rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <table class="w-full text-sm">
          <thead class="border-b border-gray-100 dark:border-gray-800">
            <tr class="text-left text-xs uppercase tracking-wide text-gray-400">
              <th class="px-4 py-3 font-medium">Код</th><th class="px-4 py-3 font-medium">RU</th><th class="px-4 py-3 font-medium">UZ</th><th class="px-4 py-3 font-medium">EN</th>
              <th class="w-20 px-4 py-3 font-medium">Порядок</th><th class="px-4 py-3 font-medium">Вкл.</th><th />
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
            <tr v-for="row in rows" :key="row.id ?? 'new'">
              <td class="px-4 py-2"><UInput v-if="!row.id" v-model="row.code" size="sm" placeholder="latin_code" class="w-32" /><span v-else class="font-mono text-xs text-gray-500">{{ row.code }}</span></td>
              <td class="px-4 py-2"><UInput v-model="row.name.ru" size="sm" class="w-full min-w-40" :disabled="!canEdit" /></td>
              <td class="px-4 py-2"><UInput v-model="row.name.uz" size="sm" class="w-full min-w-40" :disabled="!canEdit" /></td>
              <td class="px-4 py-2"><UInput v-model="row.name.en" size="sm" class="w-full min-w-40" :disabled="!canEdit" /></td>
              <td class="px-4 py-2"><UInput v-model.number="row.sort_order" type="number" size="sm" class="w-20" :disabled="!canEdit" /></td>
              <td class="px-4 py-2"><USwitch v-model="row.is_active" :disabled="!canEdit" /></td>
              <td class="whitespace-nowrap px-4 py-2 text-right">
                <template v-if="canEdit">
                  <UButton size="xs" variant="soft" icon="i-lucide-save" :loading="busy === (row.id ?? 'new')" @click="save(row)" />
                  <UButton v-if="row.id" size="xs" color="error" variant="ghost" icon="i-lucide-trash-2" class="ml-1" @click="remove(row)" />
                </template>
              </td>
            </tr>
          </tbody>
        </table>
        <div v-if="canEdit" class="border-t border-gray-100 p-3 dark:border-gray-800">
          <UButton size="sm" variant="outline" icon="i-lucide-plus" :disabled="rows.some(r => !r.id)" @click="addRow">Значение</UButton>
        </div>
        <p v-else class="border-t border-gray-100 p-3 text-xs text-gray-400 dark:border-gray-800">Справочники меняет только администратор.</p>
        <p v-if="err" class="px-4 pb-3 text-sm text-red-500">{{ err }}</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const { apiFetch } = useApi()
const role = useShopRole()
const canEdit = computed(() => role.value === 'admin')
const dicts = useRegistryDicts()
await dicts.ready
const kind = ref('region')
const err = ref('')
const busy = ref<number | 'new' | null>(null)
const local = ref<any[]>([])
watch(() => dicts.data.value, d => { local.value = (d?.data ?? []).map(r => ({ ...r, name: { uz: '', en: '', ...r.name } })) }, { immediate: true })
const rows = computed(() => local.value.filter(r => r.kind === kind.value))
const count = (k: string) => local.value.filter(r => r.kind === k && r.id).length

function addRow() {
  const max = Math.max(0, ...rows.value.map(r => r.sort_order ?? 0))
  local.value.push({ id: null, kind: kind.value, code: '', name: { ru: '', uz: '', en: '' }, sort_order: max + 10, is_active: true })
}
async function save(row: any) {
  err.value = ''
  busy.value = row.id ?? 'new'
  try {
    const body = { kind: row.kind, code: row.code, name: row.name, sort_order: row.sort_order ?? 0, is_active: row.is_active }
    await apiFetch(row.id ? `/admin/registry/dictionaries/${row.id}` : '/admin/registry/dictionaries', { method: row.id ? 'PUT' : 'POST', body })
    await dicts.refresh()
    useToast().add({ title: 'Сохранено', color: 'success' })
  } catch (x: any) {
    err.value = apiError(x)
  } finally {
    busy.value = null
  }
}
async function remove(row: any) {
  if (!confirm(`Удалить «${row.name.ru}»?`)) return
  err.value = ''
  try {
    await apiFetch(`/admin/registry/dictionaries/${row.id}`, { method: 'DELETE' })
    await dicts.refresh()
  } catch (x: any) {
    err.value = apiError(x)
  }
}
</script>
