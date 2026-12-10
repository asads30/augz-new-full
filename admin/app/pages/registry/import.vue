<template>
  <div class="p-8">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Реестр: импорт из Excel</h1>
      <p class="mt-0.5 text-sm text-gray-400">Сначала файл проверяется без записи — увидите ошибки по строкам. Загружаются только строки без ошибок.</p>
    </div>

    <div class="grid gap-5 xl:grid-cols-[380px_1fr]">
      <section class="card grid h-fit gap-4">
        <div>
          <p class="mb-2 text-sm font-semibold">1. Кого загружаем</p>
          <div class="flex gap-1 rounded-xl bg-gray-100 p-1 dark:bg-gray-800">
            <button v-for="t in types" :key="t.value" type="button" class="flex-1 rounded-lg px-3 py-2 text-sm font-semibold transition" :class="type === t.value ? 'bg-white shadow-sm dark:bg-gray-700' : 'text-gray-400'" @click="setType(t.value)">{{ t.label }}</button>
          </div>
        </div>
        <div>
          <p class="mb-2 text-sm font-semibold">2. Шаблон</p>
          <UButton variant="outline" icon="i-lucide-file-spreadsheet" :loading="tplBusy" @click="downloadTemplate">Скачать шаблон Excel</UButton>
          <p class="mt-1.5 text-xs text-gray-400">В шаблоне — лист «Справочники» (допустимые значения) и «Как заполнять».</p>
        </div>
        <div>
          <p class="mb-2 text-sm font-semibold">3. Файл</p>
          <label class="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed border-gray-200 p-4 text-sm hover:border-primary-400 dark:border-gray-700">
            <UIcon name="i-lucide-upload" class="h-5 w-5 text-gray-400" />
            <span class="min-w-0 truncate">{{ file ? file.name : 'Выберите .xlsx (до 5 МБ, до 3000 строк)' }}</span>
            <input type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" class="hidden" @change="onFile" />
          </label>
        </div>
        <UCheckbox v-model="updateExisting" :label="type === 'company' ? 'Обновлять существующие (тот же ИНН или номер)' : 'Обновлять существующих (тот же ПИНФЛ или номер)'" description="Пустые ячейки данные не стирают" />
        <div class="flex flex-wrap gap-2">
          <UButton icon="i-lucide-search-check" :disabled="!file" :loading="busy === 'check'" @click="send('check')">Проверить</UButton>
          <UButton v-if="result?.mode === 'check' && ready > 0" color="success" icon="i-lucide-database" :loading="busy === 'run'" @click="send('run')">Загрузить {{ ready }} {{ plural(ready) }}</UButton>
        </div>
        <UAlert v-if="err" color="error" variant="soft" :title="err" />
        <UAlert v-if="result?.mode === 'run'" color="success" variant="soft" :title="`Загружено: новых ${result.summary.create}, обновлено ${result.summary.update}`" :description="result.summary.error ? `Строк с ошибками пропущено: ${result.summary.error}` : undefined" />
      </section>

      <section v-if="result" class="card min-w-0">
        <div class="mb-4 flex flex-wrap items-center gap-2">
          <h2 class="card-title !mb-0">{{ result.mode === 'check' ? 'Проверка (ничего не записано)' : 'Результат загрузки' }}</h2>
          <UBadge color="success" variant="soft">новых {{ result.summary.create }}</UBadge>
          <UBadge color="info" variant="soft">обновить {{ result.summary.update }}</UBadge>
          <UBadge color="neutral" variant="soft">пропуск {{ result.summary.skip }}</UBadge>
          <UBadge color="error" variant="soft">ошибок {{ result.summary.error }}</UBadge>
          <UCheckbox v-model="onlyProblems" label="Только ошибки и предупреждения" class="ml-auto" />
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="border-b border-gray-100 dark:border-gray-800">
              <tr class="text-left text-xs uppercase tracking-wide text-gray-400">
                <th class="w-16 py-2 pr-3 font-medium">Строка</th><th class="py-2 pr-3 font-medium">Название</th><th class="py-2 pr-3 font-medium">Свидетельство</th><th class="py-2 pr-3 font-medium">Итог</th><th class="py-2 font-medium">Замечания</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
              <tr v-for="r in shownRows" :key="r.line" :class="r.action === 'error' ? 'bg-red-50/50 dark:bg-red-950/20' : ''">
                <td class="py-2 pr-3 tabular-nums text-gray-400">{{ r.line }}</td>
                <td class="py-2 pr-3">
                  <NuxtLink v-if="r.id" :to="`/registry/${type === 'company' ? 'companies' : 'people'}/${r.id}`" class="font-medium hover:text-primary-600">{{ r.name }}</NuxtLink>
                  <span v-else class="font-medium">{{ r.name }}</span>
                </td>
                <td class="py-2 pr-3 font-mono text-xs text-gray-500">{{ r.certificate_number ?? '—' }}</td>
                <td class="py-2 pr-3"><UBadge :color="actions[r.action].color" variant="subtle" size="sm">{{ actions[r.action].label }}</UBadge></td>
                <td class="py-2 text-xs">
                  <p v-for="e in r.errors" :key="e" class="text-red-600">{{ e }}</p>
                  <p v-for="w in r.warnings" :key="w" class="text-amber-600">{{ w }}</p>
                </td>
              </tr>
              <tr v-if="!shownRows.length"><td colspan="5" class="py-8 text-center text-gray-400">Замечаний нет</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const config = useRuntimeConfig()
const token = useCookie('admin_token')
const download = useRegistryDownload()

const types = [{ value: 'company', label: 'Юридические лица' }, { value: 'person', label: 'Физические лица' }] as const
const type = ref<'company' | 'person'>('company')
const file = ref<File | null>(null)
const updateExisting = ref(false)
const busy = ref<'' | 'check' | 'run'>('')
const tplBusy = ref(false)
const err = ref('')
const result = ref<any>(null)
const onlyProblems = ref(false)

const actions: Record<string, { label: string; color: any }> = {
  create: { label: 'новая', color: 'success' }, update: { label: 'обновить', color: 'info' },
  skip: { label: 'пропуск', color: 'neutral' }, error: { label: 'ошибка', color: 'error' },
}
const ready = computed(() => (result.value?.summary.create ?? 0) + (result.value?.summary.update ?? 0))
const shownRows = computed(() => (result.value?.rows ?? []).filter((r: any) => !onlyProblems.value || r.errors.length || r.warnings.length))
const plural = (n: number) => (n % 10 === 1 && n % 100 !== 11 ? 'запись' : [2, 3, 4].includes(n % 10) && ![12, 13, 14].includes(n % 100) ? 'записи' : 'записей')

function setType(t: 'company' | 'person') {
  type.value = t
  result.value = null
}
function onFile(e: Event) {
  const input = e.target as HTMLInputElement
  file.value = input.files?.[0] ?? null
  result.value = null
  err.value = ''
  input.value = ''
}
async function downloadTemplate() {
  tplBusy.value = true
  try {
    await download(`/admin/registry/import/template?type=${type.value}`, type.value === 'company' ? 'reestr-yurlica-shablon.xlsx' : 'reestr-fizlica-shablon.xlsx')
  } finally {
    tplBusy.value = false
  }
}
async function send(mode: 'check' | 'run') {
  if (!file.value) return
  if (mode === 'run' && !confirm(`Записать в реестр ${ready.value} ${plural(ready.value)}?`)) return
  busy.value = mode
  err.value = ''
  const fd = new FormData()
  fd.append('file', file.value)
  fd.append('type', type.value)
  fd.append('mode', mode)
  fd.append('update_existing', updateExisting.value ? '1' : '0')
  try {
    result.value = await $fetch(`${config.public.apiBase}/admin/registry/import`, { method: 'POST', body: fd, headers: { Authorization: `Bearer ${token.value}`, Accept: 'application/json' } })
    onlyProblems.value = result.value.summary.error > 0
  } catch (x: any) {
    err.value = apiError(x, 'Ошибка импорта')
    result.value = null
  } finally {
    busy.value = ''
  }
}
watch(updateExisting, () => { if (result.value?.mode === 'check') result.value = null })
</script>

<style scoped>
@reference "~/assets/css/main.css";
.card { @apply rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900; }
.card-title { @apply mb-3 text-xs font-bold uppercase tracking-wide text-gray-400; }
</style>
