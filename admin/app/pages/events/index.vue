<template>
  <div class="p-8">
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Мероприятия и вебинары</h1>
        <p class="text-sm text-gray-400 mt-0.5">{{ events.length }} шт. · время — по Ташкенту · раздел на сайте: <a :href="`${siteUrl}/events`" target="_blank" class="underline">/events</a></p>
      </div>
      <UButton icon="i-lucide-plus" @click="openCreate">Добавить</UButton>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
      <div v-if="pending" class="flex items-center justify-center py-20">
        <UIcon name="i-lucide-loader-2" class="w-6 h-6 animate-spin text-gray-300" />
      </div>
      <table v-else class="w-full text-sm">
        <thead class="border-b border-gray-100 dark:border-gray-800">
          <tr class="text-left text-gray-400 text-xs uppercase tracking-wide">
            <th class="px-5 py-3 font-medium w-40">Начало</th>
            <th class="px-5 py-3 font-medium">Название</th>
            <th class="px-5 py-3 font-medium w-40">Тип</th>
            <th class="px-5 py-3 font-medium w-36">Записи</th>
            <th class="px-5 py-3 font-medium w-28">На сайте</th>
            <th class="px-5 py-3 font-medium text-right">Действия</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50 dark:divide-gray-800">
          <tr v-for="item in events" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50" :class="item.is_past ? 'opacity-60' : ''">
            <td class="px-5 py-3 text-gray-600 dark:text-gray-300 whitespace-nowrap">{{ fmtTashkent(item.starts_at) }}</td>
            <td class="px-5 py-3 max-w-sm">
              <p class="font-medium text-gray-900 dark:text-white line-clamp-2">{{ item.title?.ru }}</p>
              <p class="text-xs text-gray-400">/events/{{ item.slug }}</p>
            </td>
            <td class="px-5 py-3">
              <UBadge variant="soft" color="neutral" size="xs">{{ label(EVENT_TYPES, item.type) }}</UBadge>
              <span class="ml-1 text-xs text-gray-400">{{ label(EVENT_FORMATS, item.format) }}</span>
            </td>
            <td class="px-5 py-3">
              <NuxtLink :to="`/events/${item.id}`" class="font-semibold text-primary-600 hover:underline">
                {{ item.registrations_count }}<span v-if="item.capacity" class="text-gray-400 font-normal"> / {{ item.capacity }}</span>
              </NuxtLink>
              <UBadge v-if="item.registrations_new" color="warning" variant="soft" size="xs" class="ml-1">+{{ item.registrations_new }} новых</UBadge>
            </td>
            <td class="px-5 py-3 text-xs">
              <span v-if="!item.is_active" class="text-gray-400">скрыто</span>
              <span v-else-if="item.is_past" class="text-gray-500">прошло</span>
              <span v-else-if="item.registration === 'open'" class="text-green-600">запись открыта</span>
              <span v-else class="text-amber-600">{{ { full: 'мест нет', closed: 'запись закрыта', disabled: 'без записи' }[item.registration as string] }}</span>
            </td>
            <td class="px-5 py-3">
              <div class="flex items-center justify-end gap-1">
                <UButton size="xs" variant="ghost" icon="i-lucide-users" :to="`/events/${item.id}`" title="Записавшиеся" />
                <UButton size="xs" variant="ghost" icon="i-lucide-external-link" :to="`${siteUrl}/events/${item.slug}`" target="_blank" title="Открыть на сайте" />
                <UButton size="xs" variant="ghost" icon="i-lucide-pencil" @click="openEdit(item)" />
                <UButton size="xs" variant="ghost" color="error" icon="i-lucide-trash-2" :loading="deleting === item.id" @click="deleteItem(item)" />
              </div>
            </td>
          </tr>
          <tr v-if="!events.length">
            <td colspan="6" class="px-5 py-12 text-center text-gray-400">Мероприятий пока нет — нажмите «Добавить»</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <USlideover v-model:open="slideOpen" :title="editItem ? 'Редактировать мероприятие' : 'Новое мероприятие'" side="right" class="w-full max-w-2xl">
    <template #body>
      <form class="flex flex-col gap-5 p-6" @submit.prevent="save">
        <UFormField label="Название" required>
          <I18nField v-model="form.title" />
        </UFormField>
        <UFormField label="Кратко (для карточки, 1–2 предложения)">
          <I18nField v-model="form.summary" textarea />
        </UFormField>

        <div class="grid grid-cols-2 gap-4">
          <UFormField label="Тип" required>
            <USelect v-model="form.type" :items="EVENT_TYPES" class="w-full" />
          </UFormField>
          <UFormField label="Формат" required>
            <USelect v-model="form.format" :items="EVENT_FORMATS" class="w-full" />
          </UFormField>
          <UFormField label="Начало (Ташкент)" required>
            <UInput v-model="form.starts_at" type="datetime-local" class="w-full" />
          </UFormField>
          <UFormField label="Окончание (Ташкент)">
            <UInput v-model="form.ends_at" type="datetime-local" class="w-full" />
          </UFormField>
        </div>

        <UFormField v-if="form.format !== 'online'" label="Место проведения (адрес)">
          <I18nField v-model="form.location" />
        </UFormField>
        <UFormField v-if="form.format !== 'offline'" label="Ссылка на трансляцию (Zoom, Meet, YouTube…)" help="На сайте не показывается — её получают только записавшиеся: на экране после записи и в письме.">
          <UInput v-model="form.online_url" class="w-full" placeholder="https://zoom.us/j/…" />
        </UFormField>

        <UFormField label="Описание" help="Абзацы разделяйте пустой строкой.">
          <I18nField v-model="form.description" textarea />
        </UFormField>

        <UFormField label="Обложка (16:9)">
          <ImageUpload v-model="form.image" />
        </UFormField>

        <div>
          <div class="flex items-center justify-between mb-2">
            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Спикеры</p>
            <UButton size="xs" variant="outline" icon="i-lucide-plus" @click="form.speakers.push({ name: '', role: { ru: '', uz: '', en: '' } })">Добавить</UButton>
          </div>
          <div class="space-y-3">
            <div v-for="(s, i) in form.speakers" :key="i" class="border border-gray-100 dark:border-gray-800 rounded-xl p-3 space-y-2">
              <div class="flex gap-2">
                <UInput v-model="s.name" class="flex-1" placeholder="Имя и фамилия" />
                <UButton size="xs" color="error" variant="ghost" icon="i-lucide-trash-2" @click="form.speakers.splice(i, 1)" />
              </div>
              <I18nField v-model="s.role" />
            </div>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <UFormField label="Цена, сум" help="Пусто — бесплатно">
            <UInput v-model="form.price" type="number" min="0" class="w-full" placeholder="бесплатно" />
          </UFormField>
          <UFormField label="Мест" help="Пусто — без ограничения">
            <UInput v-model="form.capacity" type="number" min="1" class="w-full" placeholder="без ограничения" />
          </UFormField>
        </div>

        <UCheckbox v-model="form.registration_enabled" label="Запись через сайт" />
        <UFormField v-if="form.registration_enabled" label="Запись до (Ташкент)" help="Пусто — до начала мероприятия">
          <UInput v-model="form.registration_deadline" type="datetime-local" class="w-full" />
        </UFormField>

        <UFormField label="Ссылка на запись (для прошедшего вебинара)" help="Покажется на сайте после окончания мероприятия.">
          <UInput v-model="form.recording_url" class="w-full" placeholder="https://youtube.com/…" />
        </UFormField>

        <UFormField label="Адрес страницы" help="Латиница и дефисы. Пусто — создастся из названия.">
          <UInput v-model="form.slug" class="w-full" placeholder="vebinar-po-zakupkam" />
        </UFormField>

        <UCheckbox v-model="form.is_active" label="Показывать на сайте" />

        <p v-if="saveError" class="text-sm text-red-500">{{ saveError }}</p>
      </form>
    </template>

    <template #footer>
      <div class="flex gap-3 p-4 border-t border-gray-100 dark:border-gray-800">
        <UButton type="button" :loading="saving" class="flex-1 justify-center" @click="save">{{ editItem ? 'Сохранить' : 'Создать' }}</UButton>
        <UButton variant="outline" @click="slideOpen = false">Отмена</UButton>
      </div>
    </template>
  </USlideover>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })

const { apiFetch } = useApi()
const siteUrl = String(useRuntimeConfig().public.siteUrl).replace(/\/$/, '')

const slideOpen = ref(false)
const editItem = ref<any>(null)
const deleting = ref<number | null>(null)
const saving = ref(false)
const saveError = ref('')

const i18n = () => ({ ru: '', uz: '', en: '' })
const label = (list: { label: string; value: string }[], v: string) => list.find(x => x.value === v)?.label ?? v

const defaultForm = () => ({
  title: i18n(), summary: i18n(), description: i18n(), location: i18n(),
  type: 'webinar', format: 'online',
  starts_at: '', ends_at: '', registration_deadline: '',
  online_url: '', recording_url: '', image: '',
  speakers: [] as { name: string; role: { ru: string; uz: string; en: string } }[],
  price: '' as string | number, capacity: '' as string | number,
  registration_enabled: true, is_active: true, slug: '',
})
const form = reactive(defaultForm())

const { data: raw, pending, refresh } = await useAsyncData('admin-events', () => apiFetch<{ data: any[] }>('/admin/events'))
const events = computed(() => raw.value?.data ?? [])

function openCreate() {
  editItem.value = null
  Object.assign(form, defaultForm())
  saveError.value = ''
  slideOpen.value = true
}

function openEdit(item: any) {
  editItem.value = item
  const tr = (v: any) => ({ ru: v?.ru ?? '', uz: v?.uz ?? '', en: v?.en ?? '' })
  Object.assign(form, {
    title: tr(item.title), summary: tr(item.summary), description: tr(item.description), location: tr(item.location),
    type: item.type, format: item.format,
    starts_at: toLocalInput(item.starts_at), ends_at: toLocalInput(item.ends_at), registration_deadline: toLocalInput(item.registration_deadline),
    online_url: item.online_url ?? '', recording_url: item.recording_url ?? '', image: item.image ?? '',
    speakers: (item.speakers ?? []).map((s: any) => ({ name: s.name ?? '', role: tr(s.role) })),
    price: item.price ?? '', capacity: item.capacity ?? '',
    registration_enabled: item.registration_enabled, is_active: item.is_active, slug: item.slug,
  })
  saveError.value = ''
  slideOpen.value = true
}

async function save() {
  saveError.value = ''
  if (!form.title.ru.trim()) { saveError.value = 'Нужно название на русском'; return }
  if (!form.starts_at) { saveError.value = 'Укажите дату и время начала'; return }
  saving.value = true
  try {
    const num = (v: string | number) => (v === '' || v === null ? null : Number(v))
    const body = {
      ...form,
      starts_at: fromLocalInput(form.starts_at),
      ends_at: fromLocalInput(form.ends_at),
      registration_deadline: form.registration_enabled ? fromLocalInput(form.registration_deadline) : null,
      location: form.format === 'online' ? null : form.location,
      online_url: form.format === 'offline' ? null : (form.online_url || null),
      recording_url: form.recording_url || null,
      image: form.image || null,
      price: num(form.price),
      capacity: num(form.capacity),
      slug: form.slug.trim() || null,
      speakers: form.speakers.filter(s => s.name.trim()),
    }
    if (editItem.value) await apiFetch(`/admin/events/${editItem.value.id}`, { method: 'PUT', body })
    else await apiFetch('/admin/events', { method: 'POST', body })
    slideOpen.value = false
    await refresh()
  } catch (e: any) {
    const errors = e?.data?.errors as Record<string, string[]> | undefined
    saveError.value = errors ? Object.values(errors).flat().join(' · ') : (e?.data?.message ?? 'Ошибка сохранения')
  } finally {
    saving.value = false
  }
}

async function deleteItem(item: any) {
  const n = item.registrations_count ? ` Вместе с ним удалятся ${item.registrations_count} записей участников.` : ''
  if (!confirm(`Удалить «${item.title?.ru}»?${n}`)) return
  deleting.value = item.id
  try {
    await apiFetch(`/admin/events/${item.id}`, { method: 'DELETE' })
    await refresh()
  } finally {
    deleting.value = null
  }
}
</script>
