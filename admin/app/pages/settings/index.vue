<template>
  <div class="p-8 max-w-4xl">
    <div class="flex items-center justify-between mb-8">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Настройки</h1>
        <p class="text-sm text-gray-400 mt-0.5">Глобальные контакты, адрес, часы работы, соцсети и отделы</p>
      </div>
      <UButton :loading="saving" @click="save">Сохранить</UButton>
    </div>

    <p v-if="saveError" class="mb-4 text-sm text-red-500 bg-red-50 rounded-xl px-4 py-2">{{ saveError }}</p>
    <p v-if="saved" class="mb-4 text-sm text-green-600 bg-green-50 rounded-xl px-4 py-2">Сохранено успешно</p>

    <div v-if="pending" class="flex items-center justify-center py-20">
      <UIcon name="i-lucide-loader-2" class="w-6 h-6 animate-spin text-gray-300" />
    </div>

    <template v-else>

      <!-- ── LOGO ── -->
      <section class="mb-8">
        <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-4 flex items-center gap-2">
          <UIcon name="i-lucide-type" class="w-3.5 h-3.5" /> Подпись логотипа
        </h2>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 flex flex-col gap-4">
          <UFormField label="Подпись (RU)">
            <UInput v-model="form.logo_desc.ru" class="w-full" placeholder="Ассоциация участников государственных закупок (АУГЗ)" />
          </UFormField>
          <UFormField label="Подпись (UZ)">
            <UInput v-model="form.logo_desc.uz" class="w-full" placeholder="Davlat zakazlarining ishtrokchilari assotsiatsiyasi" />
          </UFormField>
          <UFormField label="Подпись (EN)">
            <UInput v-model="form.logo_desc.en" class="w-full" placeholder="Association of Participants in Government Procurements (AUGZ)" />
          </UFormField>
        </div>
      </section>

      <!-- ── CONTACTS ── -->
      <section class="mb-8">
        <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-4 flex items-center gap-2">
          <UIcon name="i-lucide-phone" class="w-3.5 h-3.5" /> Основные контакты
        </h2>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
          <UFormField label="Телефон (горячая линия)">
            <UInput v-model="form.contacts.phone" class="w-full" placeholder="+998 55 503 12 21" />
          </UFormField>
          <UFormField label="Email">
            <UInput v-model="form.contacts.email" class="w-full" placeholder="info@augz.uz" />
          </UFormField>
          <UFormField label="Telegram (handle)">
            <UInput v-model="form.contacts.telegram" class="w-full" placeholder="@uzbtender" />
          </UFormField>
          <UFormField label="Telegram URL">
            <UInput v-model="form.contacts.telegram_url" class="w-full" placeholder="https://t.me/uzbtender" />
          </UFormField>
        </div>
      </section>

      <!-- ── ADDRESS ── -->
      <section class="mb-8">
        <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-4 flex items-center gap-2">
          <UIcon name="i-lucide-map-pin" class="w-3.5 h-3.5" /> Адрес офиса
        </h2>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
          <UFormField label="Полный адрес" class="sm:col-span-2">
            <UInput v-model="form.address.text" class="w-full" placeholder="г. Ташкент, Мирабадский район, ул. Нукуса, 89" />
          </UFormField>
          <UFormField label="Почтовый индекс">
            <UInput v-model="form.address.zip" class="w-full" placeholder="100000" />
          </UFormField>
          <UFormField label="Ссылка на Яндекс карты">
            <UInput v-model="form.address.maps_url" class="w-full" placeholder="https://yandex.uz/maps/..." />
          </UFormField>
          <UFormField label="Координаты офиса" class="sm:col-span-2">
            <UInput
              v-model="coordsInput"
              class="w-full"
              placeholder="41.298600, 69.275700  —  вставьте из Google / Яндекс карт"
              @blur="parseCoords"
            />
            <template #hint>
              <span v-if="coordsError" class="text-red-500 text-xs">{{ coordsError }}</span>
              <span v-else-if="form.address.lat" class="text-gray-400 text-xs">
                lat {{ form.address.lat }}, lng {{ form.address.lng }}
              </span>
              <span v-else class="text-gray-400 text-xs">Скопируйте координаты из Google Maps («Копировать координаты») или Яндекс Карт</span>
            </template>
          </UFormField>
        </div>
      </section>

      <!-- ── HOURS ── -->
      <section class="mb-8">
        <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-4 flex items-center gap-2">
          <UIcon name="i-lucide-clock" class="w-3.5 h-3.5" /> Часы работы
        </h2>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 grid grid-cols-1 sm:grid-cols-3 gap-5">
          <UFormField label="Рабочие дни">
            <UInput v-model="form.hours.days" class="w-full" placeholder="Пн–Пт" />
          </UFormField>
          <UFormField label="Начало">
            <UInput v-model="form.hours.from" class="w-full" placeholder="09:00" />
          </UFormField>
          <UFormField label="Конец">
            <UInput v-model="form.hours.to" class="w-full" placeholder="18:00" />
          </UFormField>
        </div>
      </section>

      <!-- ── ANALYTICS ── -->
      <section class="mb-8">
        <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-4 flex items-center gap-2">
          <UIcon name="i-lucide-chart-line" class="w-3.5 h-3.5" /> Аналитика
        </h2>
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6 flex flex-col gap-5">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <UFormField label="Яндекс Метрика — номер счётчика" :error="analyticsErrors.ym_id || undefined" help="Цифры, например 98765432. metrika.yandex.ru → счётчик → Настройка">
              <UInput v-model="form.analytics.ym_id" class="w-full" placeholder="98765432" inputmode="numeric" />
            </UFormField>
            <UFormField label="Google Analytics 4 — идентификатор потока" :error="analyticsErrors.ga4_id || undefined" help="Начинается с G-. analytics.google.com → Администратор → Потоки данных">
              <UInput v-model="form.analytics.ga4_id" class="w-full" placeholder="G-XXXXXXXXXX" />
            </UFormField>
          </div>
          <details class="text-sm">
            <summary class="cursor-pointer text-gray-500">Google Tag Manager (не обязательно)</summary>
            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-5">
              <UFormField label="GTM — ID контейнера" :error="analyticsErrors.gtm_id || undefined" help="GTM-XXXXXXX. Нужен, только если теги настраиваются в GTM; тогда GA4 и Метрику выше не заполняйте, чтобы не считать дважды">
                <UInput v-model="form.analytics.gtm_id" class="w-full" placeholder="GTM-XXXXXXX" />
              </UFormField>
            </div>
          </details>
          <p class="text-xs text-gray-500 leading-relaxed">
            Счётчики начинают работать на сайте сразу после сохранения.
            Цели для Метрики и ключевые события для GA4 — идентификаторы:
            <code>complaint_submit</code>, <code>membership_submit</code>, <code>lead_submit</code>, <code>question_submit</code>,
            <code>shop_request</code>, <code>purchase</code>, <code>callback_request</code>, <code>event_register</code>, <code>phone_click</code>, <code>telegram_click</code>, <code>cta_click</code>.
            Вебвизор выключен: он записывает ввод в формы, а это персональные данные.
          </p>
        </div>
      </section>

      <!-- ── SOCIALS ── -->
      <section class="mb-8">
        <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-4 flex items-center gap-2">
          <UIcon name="i-lucide-share-2" class="w-3.5 h-3.5" /> Социальные сети
        </h2>
        <div class="flex flex-col gap-3">
          <div
            v-for="(social, i) in form.socials"
            :key="social.id"
            class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 grid grid-cols-1 sm:grid-cols-[1fr_1fr_1fr_auto] gap-4 items-end"
          >
            <UFormField :label="`${social.name} — Название`">
              <UInput v-model="form.socials[i].name" class="w-full" />
            </UFormField>
            <UFormField label="Handle / подпись">
              <UInput v-model="form.socials[i].handle" class="w-full" placeholder="@uzbtender" />
            </UFormField>
            <UFormField label="URL">
              <UInput v-model="form.socials[i].url" class="w-full" placeholder="https://..." />
            </UFormField>
            <UButton
              color="error"
              variant="ghost"
              icon="i-lucide-trash-2"
              size="sm"
              @click="removeSocial(i)"
            />
          </div>

          <button
            type="button"
            class="flex items-center gap-2 text-sm font-semibold text-gray-400 hover:text-gray-700 dark:hover:text-white transition-colors px-1 py-2"
            @click="addSocial"
          >
            <UIcon name="i-lucide-plus-circle" class="w-4 h-4" />
            Добавить соцсеть
          </button>
        </div>
      </section>

      <!-- ── DEPARTMENTS ── -->
      <section class="mb-8">
        <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-4 flex items-center gap-2">
          <UIcon name="i-lucide-building-2" class="w-3.5 h-3.5" /> Отделы АУГЗ
        </h2>

        <div class="flex flex-col gap-3">
          <div
            v-for="(dept, i) in form.departments"
            :key="i"
            class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5"
          >
            <div class="flex items-center justify-between mb-4">
              <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                {{ dept.name.ru || `Отдел ${i + 1}` }}
              </span>
              <UButton color="error" variant="ghost" icon="i-lucide-trash-2" size="xs" @click="removeDept(i)" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
              <!-- Name -->
              <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Название отдела</p>
                <div class="flex flex-col gap-1.5">
                  <UInput v-model="form.departments[i].name.ru" size="sm" placeholder="RU: Членство" />
                  <UInput v-model="form.departments[i].name.uz" size="sm" placeholder="UZ: A'zolik" />
                  <UInput v-model="form.departments[i].name.en" size="sm" placeholder="EN: Membership" />
                </div>
              </div>
              <!-- Description -->
              <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Описание</p>
                <div class="flex flex-col gap-1.5">
                  <UInput v-model="form.departments[i].desc.ru" size="sm" placeholder="RU: Вступление, тарифы" />
                  <UInput v-model="form.departments[i].desc.uz" size="sm" placeholder="UZ: Kirish, tariflar" />
                  <UInput v-model="form.departments[i].desc.en" size="sm" placeholder="EN: Membership, rates" />
                </div>
              </div>
              <!-- Responsible -->
              <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-1.5">Ответственный</p>
                <div class="flex flex-col gap-1.5">
                  <UInput v-model="form.departments[i].responsible.ru" size="sm" placeholder="RU: Абидов Марат" />
                  <UInput v-model="form.departments[i].responsible.uz" size="sm" placeholder="UZ: Abidov Marat" />
                  <UInput v-model="form.departments[i].responsible.en" size="sm" placeholder="EN: Abidov Marat" />
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <UFormField label="Телефон">
                <UInput v-model="form.departments[i].phone" size="sm" class="w-full" placeholder="+998 55 503 12 21" />
              </UFormField>
              <UFormField label="Email">
                <UInput v-model="form.departments[i].email" size="sm" class="w-full" placeholder="info@augz.uz" />
              </UFormField>
            </div>
          </div>

          <div v-if="!form.departments.length" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 px-5 py-8 text-center text-gray-400 text-sm">
            Нет отделов
          </div>

          <button
            type="button"
            class="flex items-center gap-2 text-sm font-semibold text-gray-400 hover:text-gray-700 dark:hover:text-white transition-colors px-1 py-2"
            @click="addDept"
          >
            <UIcon name="i-lucide-plus-circle" class="w-4 h-4" />
            Добавить отдел
          </button>
        </div>
      </section>

      <!-- bottom save -->
      <div class="flex justify-end">
        <UButton :loading="saving" size="lg" @click="save">Сохранить настройки</UButton>
      </div>

    </template>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })

const { apiFetch } = useApi()

const pending     = ref(true)
const saving      = ref(false)
const saveError   = ref('')
const saved       = ref(false)
const coordsInput = ref('')
const coordsError = ref('')

interface Social {
  id: string; name: string; handle: string; url: string; icon: string
}
interface I18nField { ru: string; uz: string; en: string }
interface Department {
  name: I18nField; desc: I18nField; responsible: I18nField; phone: string; email: string
}

const form = reactive({
  logo_desc: {
    ru: 'Ассоциация участников государственных закупок (АУГЗ)',
    uz: 'Davlat zakazlarining ishtrokchilari assotsiatsiyasi',
    en: 'Association of Participants in Government Procurements (AUGZ)',
  },
  contacts: { phone: '', email: '', telegram: '', telegram_url: '' },
  address:  { text: '', zip: '', maps_url: '', lat: 0, lng: 0 },
  hours:    { days: '', from: '', to: '' },
  socials:  [] as Social[],
  departments: [] as Department[],
  analytics: { ym_id: '', ga4_id: '', gtm_id: '' },
})

// тот же формат проверяет сайт перед подключением счётчика (front/app/plugins/analytics.client.ts)
const ANALYTICS_RE = { ym_id: /^\d{5,12}$/, ga4_id: /^G-[A-Z0-9]{4,16}$/, gtm_id: /^GTM-[A-Z0-9]{4,12}$/ } as const
const analyticsErrors = reactive({ ym_id: '', ga4_id: '', gtm_id: '' })
function validateAnalytics() {
  let ok = true
  for (const key of Object.keys(ANALYTICS_RE) as (keyof typeof ANALYTICS_RE)[]) {
    const v = String(form.analytics[key] ?? '').trim()
    form.analytics[key] = key === 'ym_id' ? v : v.toUpperCase()
    analyticsErrors[key] = v && !ANALYTICS_RE[key].test(form.analytics[key]) ? 'Неверный формат' : ''
    if (analyticsErrors[key]) ok = false
  }
  return ok
}

// Parses "lat, lng" from Google Maps / Yandex / plain coordinates
function parseCoords() {
  coordsError.value = ''
  const raw = coordsInput.value.trim()
  if (!raw) return

  // Match two decimal numbers separated by comma or whitespace
  const match = raw.match(/(-?\d{1,3}[.,]\d+)[,\s]+(-?\d{1,3}[.,]\d+)/)
  if (!match) {
    coordsError.value = 'Не удалось распознать координаты. Пример: 41.298600, 69.275700'
    return
  }
  const lat = parseFloat(match[1].replace(',', '.'))
  const lng = parseFloat(match[2].replace(',', '.'))
  if (isNaN(lat) || isNaN(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
    coordsError.value = 'Координаты вне допустимого диапазона'
    return
  }
  form.address.lat = lat
  form.address.lng = lng
  coordsInput.value = `${lat}, ${lng}`
}

function toI18n(val: any): I18nField {
  if (val && typeof val === 'object' && 'ru' in val) return val as I18nField
  const str = typeof val === 'string' ? val : ''
  return { ru: str, uz: '', en: '' }
}

onMounted(async () => {
  try {
    const data = await apiFetch<any>('/admin/settings')
    if (data?.logo_desc)   Object.assign(form.logo_desc, data.logo_desc)
    if (data?.contacts)    Object.assign(form.contacts, data.contacts)
    if (data?.address)     Object.assign(form.address, data.address)
    if (data?.hours)       Object.assign(form.hours, data.hours)
    if (data?.socials)     form.socials = data.socials
    if (data?.analytics)   Object.assign(form.analytics, data.analytics)
    if (data?.departments) {
      form.departments = data.departments.map((d: any) => ({
        ...d,
        name:        toI18n(d.name),
        desc:        toI18n(d.desc),
        responsible: toI18n(d.responsible),
      }))
    }
    // Populate coords display
    if (data?.address?.lat) coordsInput.value = `${data.address.lat}, ${data.address.lng}`
  } finally {
    pending.value = false
  }
})

function addSocial() {
  form.socials.push({ id: `social_${Date.now()}`, name: '', handle: '', url: '', icon: 'mdi:link' })
}
function removeSocial(i: number) { form.socials.splice(i, 1) }

const emptyI18n = (): I18nField => ({ ru: '', uz: '', en: '' })

function addDept() {
  form.departments.push({ name: emptyI18n(), desc: emptyI18n(), responsible: emptyI18n(), phone: '', email: '' })
}
function removeDept(i: number) { form.departments.splice(i, 1) }

async function save() {
  parseCoords()
  if (coordsError.value) return
  if (!validateAnalytics()) {
    saveError.value = 'Проверьте поля в разделе «Аналитика»'
    return
  }
  saving.value = true
  saveError.value = ''
  saved.value = false
  try {
    await apiFetch('/admin/settings', { method: 'PUT', body: { content: { ...form } } })
    saved.value = true
    setTimeout(() => { saved.value = false }, 3000)
  } catch (e: any) {
    saveError.value = e?.data?.message ?? 'Ошибка сохранения'
  } finally {
    saving.value = false
  }
}
</script>
