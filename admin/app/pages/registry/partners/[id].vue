<template>
  <div class="p-8">
    <div class="mb-6 flex flex-wrap items-center gap-3">
      <UButton variant="ghost" icon="i-lucide-arrow-left" to="/registry/partners" />
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ isNew ? 'Новый партнёр' : form.name.ru }}</h1>
      <div class="ml-auto flex items-center gap-2">
        <UButton v-if="partner?.is_public" variant="ghost" icon="i-lucide-external-link" :to="`${siteUrl}/partners/${partner.slug}`" target="_blank">На сайте</UButton>
        <UButton v-if="!isNew" color="error" variant="ghost" icon="i-lucide-trash-2" @click="remove">Удалить</UButton>
        <UButton :loading="saving" icon="i-lucide-save" @click="save">Сохранить</UButton>
      </div>
    </div>
    <UAlert v-if="err" color="error" variant="soft" :title="err" class="mb-4" />

    <div class="grid gap-5 xl:grid-cols-[1fr_380px]">
      <div class="grid h-fit gap-5">
        <section class="card">
          <h2 class="card-title">Организация</h2>
          <LangTabs v-model="lang" class="mb-4" />
          <div class="grid gap-3 sm:grid-cols-2">
            <UFormField label="Название" :required="lang === 'ru'" class="sm:col-span-2"><UInput v-model="form.name[lang]" class="w-full" :placeholder="lang !== 'ru' ? form.name.ru : ''" /></UFormField>
            <UFormField :label="`О партнёре (${lang.toUpperCase()}), до 500 знаков`" class="sm:col-span-2"><UTextarea v-model="form.about[lang]" :rows="4" maxlength="500" class="w-full" :placeholder="lang !== 'ru' ? form.about.ru : ''" /></UFormField>
            <UFormField label="Тип" required><USelect v-model="form.partner_type" :items="dicts.options('partner_type')" class="w-full" /></UFormField>
            <UFormField label="Страна" required><UInput v-model="form.country" class="w-full" /></UFormField>
            <UFormField label="Сайт" class="sm:col-span-2"><UInput v-model="form.website" class="w-full" placeholder="https://" /></UFormField>
          </div>
        </section>

        <section class="card">
          <h2 class="card-title">Документы о сотрудничестве</h2>
          <ul class="grid gap-3">
            <li v-for="(d, i) in form.documents" :key="d._key" class="rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-800/60">
              <div class="mb-3 flex items-center gap-2">
                <UBadge v-if="d.id" :color="docStatus(d).color" variant="soft" size="sm">{{ docStatus(d).label }}</UBadge>
                <span class="text-xs text-gray-400">Документ {{ i + 1 }}</span>
                <UButton class="ml-auto" size="xs" color="error" variant="ghost" icon="i-lucide-x" :disabled="form.documents.length === 1" @click="form.documents.splice(i, 1)" />
              </div>
              <div class="grid gap-3 sm:grid-cols-4">
                <UFormField label="Вид" required><USelect v-model="d.kind" :items="dicts.options('document_kind')" class="w-full" /></UFormField>
                <UFormField label="Номер"><UInput v-model="d.number" class="w-full" /></UFormField>
                <UFormField label="Подписан" required><UInput v-model="d.signed_at" type="date" class="w-full" /></UFormField>
                <UFormField label="Действует до" hint="пусто — бессрочно"><UInput v-model="d.valid_until" type="date" class="w-full" /></UFormField>
                <UFormField :label="`Предмет (${lang.toUpperCase()})`" :required="lang === 'ru'" class="sm:col-span-4"><UInput v-model="d.subject[lang]" class="w-full" :placeholder="lang !== 'ru' ? d.subject.ru : 'Обмен информацией, совместные мероприятия…'" /></UFormField>
                <UFormField label="Ссылка на новость о подписании" class="sm:col-span-2"><UInput v-model="d.news_url" class="w-full" placeholder="https://dxu.uz/news/…" /></UFormField>
                <UFormField label="Фото подписания (URL)" class="sm:col-span-2"><UInput v-model="d.photo" class="w-full" /></UFormField>
              </div>
              <div class="mt-3 flex flex-wrap items-center gap-4 text-sm">
                <span :class="d.scan_path ? 'text-green-600' : 'text-gray-400'">{{ d.scan_path ? '✓ Скан загружен' : 'Скана нет' }}</span>
                <UButton v-if="d.id && d.has_scan && d.scan_path === d._origScan" size="xs" variant="ghost" icon="i-lucide-file-search" @click="download(`/admin/registry/documents/${d.id}/scan`)">Открыть</UButton>
                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium dark:border-gray-700 dark:bg-gray-900">
                  <UIcon :name="busy === i ? 'i-lucide-loader-2' : 'i-lucide-upload'" class="h-3.5 w-3.5" :class="busy === i ? 'animate-spin' : ''" />
                  {{ d.scan_path ? 'Заменить скан' : 'Загрузить скан (PDF)' }}
                  <input type="file" accept="application/pdf,image/jpeg,image/png" class="hidden" @change="uploadScan($event, d, i)" />
                </label>
                <UCheckbox v-model="d.scan_public" label="Скан доступен на сайте" :disabled="!d.scan_path" />
                <UCheckbox v-model="d.terminated" label="Расторгнут" class="ml-auto" />
              </div>
            </li>
          </ul>
          <UButton class="mt-3" size="sm" variant="outline" icon="i-lucide-plus" @click="form.documents.push(blankDoc())">Документ</UButton>
        </section>

        <section class="card border-amber-200 dark:border-amber-900">
          <h2 class="card-title flex items-center gap-2"><UIcon name="i-lucide-lock" class="h-3.5 w-3.5" />Служебное</h2>
          <div class="grid gap-3 sm:grid-cols-3">
            <UFormField label="Ответственный у партнёра"><UInput v-model="form.responsible.name" class="w-full" /></UFormField>
            <UFormField label="Телефон"><UInput v-model="form.responsible.phone" class="w-full" /></UFormField>
            <UFormField label="E-mail"><UInput v-model="form.responsible.email" class="w-full" /></UFormField>
          </div>
          <UFormField label="Заметки" class="mt-3"><UTextarea v-model="form.notes" :rows="3" class="w-full" /></UFormField>
        </section>
      </div>

      <div class="grid h-fit gap-5">
        <RegistryImageField v-model="form.logo" kind="partner" :alt="form.name.ru" required />
        <section class="card grid gap-2">
          <h2 class="card-title">Показ</h2>
          <UCheckbox v-model="form.is_published" label="Опубликован на сайте" />
          <UCheckbox v-model="form.show_on_home" label="В ленте партнёров на главной" />
          <p class="mt-1 text-xs text-gray-400">Партнёр не показывается без логотипа и если все документы расторгнуты.</p>
        </section>
        <section v-if="history.length" class="card">
          <h2 class="card-title">История</h2>
          <ol class="grid max-h-80 gap-2 overflow-y-auto text-xs">
            <li v-for="h in history" :key="h.id" class="border-l-2 border-gray-200 pl-3 dark:border-gray-700">
              <p class="text-gray-400">{{ new Date(h.created_at).toLocaleString('ru-RU') }} · {{ h.user?.name ?? 'система' }}</p>
              <p class="font-semibold">{{ h.action === 'created' ? 'Создан' : h.action === 'deleted' ? 'Удалён' : 'Изменён' }}<span v-if="h.changes" class="font-normal text-gray-500"> — {{ Object.keys(h.changes).join(', ') }}</span></p>
            </li>
          </ol>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const route = useRoute()
const id = String(route.params.id)
const isNew = id === 'new'
const { apiFetch } = useApi()
const dicts = useRegistryDicts()
const upload = useRegistryUpload()
const download = useRegistryDownload()
const siteUrl = String(useRuntimeConfig().public.siteUrl).replace(/\/$/, '')

const lang = ref<'ru' | 'uz' | 'en'>('ru')
const saving = ref(false)
const err = ref('')
const busy = ref<number | null>(null)
let keySeq = 0
const blankDoc = (d: any = {}) => ({
  _key: ++keySeq, id: null, kind: 'memorandum', number: '', signed_at: '', valid_until: '', subject: { ru: '', uz: '', en: '' },
  terminated: false, photo: '', news_url: '', scan_path: null, scan_public: false, has_scan: false, ...d,
  _origScan: d.scan_path ?? null,
})
const form = reactive<any>({
  name: { ru: '', uz: '', en: '' }, about: { ru: '', uz: '', en: '' }, logo: null, partner_type: undefined, country: 'Узбекистан',
  website: '', is_published: true, show_on_home: true, responsible: { name: '', phone: '', email: '' }, notes: '', documents: [blankDoc()],
})
const partner = ref<any>(null)
const history = ref<any[]>([])

function fill(p: any) {
  partner.value = p
  Object.assign(form, {
    name: { ru: '', uz: '', en: '', ...p.name }, about: { ru: '', uz: '', en: '', ...(p.about ?? {}) }, logo: p.logo, partner_type: p.partner_type,
    country: p.country, website: p.website ?? '', is_published: p.is_published, show_on_home: p.show_on_home,
    responsible: { name: '', phone: '', email: '', ...(p.responsible ?? {}) }, notes: p.notes ?? '',
    documents: p.documents.map((d: any) => blankDoc({ ...d, subject: { ru: '', uz: '', en: '', ...d.subject }, valid_until: d.valid_until ?? '', number: d.number ?? '', photo: d.photo ?? '', news_url: d.news_url ?? '' })),
  })
}
async function loadHistory() {
  if (!isNew) history.value = (await apiFetch<{ data: any[] }>(`/admin/registry/partners/${id}/history`)).data
}
if (!isNew) {
  fill(await apiFetch<any>(`/admin/registry/partners/${id}`))
  await loadHistory()
}

function docStatus(d: any) {
  if (d.terminated) return { label: 'Расторгнут', color: 'error' as const }
  if (d.valid_until && new Date(d.valid_until) < new Date(new Date().toDateString())) return { label: 'Истёк', color: 'warning' as const }
  return { label: 'Действует', color: 'success' as const }
}

async function uploadScan(e: Event, d: any, i: number) {
  const input = e.target as HTMLInputElement
  const f = input.files?.[0]
  if (!f) return
  busy.value = i
  try {
    d.scan_path = (await upload<{ path: string }>('/admin/registry/upload/scan', f)).path
  } catch (x: any) {
    err.value = apiError(x, 'Ошибка загрузки')
  } finally {
    busy.value = null
    input.value = ''
  }
}

async function save() {
  err.value = ''
  saving.value = true
  try {
    const body = {
      ...form,
      website: form.website || null,
      documents: form.documents.map(({ _key, _origScan, has_scan, status, ...d }: any) => ({
        ...d, valid_until: d.valid_until || null, number: d.number || null, photo: d.photo || null, news_url: d.news_url || null,
      })),
    }
    const res = await apiFetch<any>(isNew ? '/admin/registry/partners' : `/admin/registry/partners/${id}`, { method: isNew ? 'POST' : 'PUT', body })
    if (isNew) return navigateTo(`/registry/partners/${res.id}`)
    fill(res)
    await loadHistory()
    useToast().add({ title: 'Сохранено', color: 'success' })
  } catch (x: any) {
    err.value = apiError(x)
  } finally {
    saving.value = false
  }
}
async function remove() {
  if (!confirm('Удалить партнёра вместе с документами? Обычно достаточно снять галочку «Опубликован».')) return
  await apiFetch(`/admin/registry/partners/${id}`, { method: 'DELETE' })
  await navigateTo('/registry/partners')
}
</script>

<style scoped>
@reference "~/assets/css/main.css";
.card { @apply rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900; }
.card-title { @apply mb-3 text-xs font-bold uppercase tracking-wide text-gray-400; }
</style>
