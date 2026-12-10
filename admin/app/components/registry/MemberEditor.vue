<template>
  <div class="p-8">
    <div class="mb-6 flex flex-wrap items-center gap-3">
      <UButton variant="ghost" icon="i-lucide-arrow-left" :to="base" />
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ isNew ? (isCompany ? 'Новое юрлицо' : 'Новое физлицо') : form.name.ru }}</h1>
        <p v-if="!isNew" class="font-mono text-xs text-gray-400">{{ member?.certificate_number }}</p>
      </div>
      <div class="ml-auto flex items-center gap-2">
        <UButton v-if="member?.is_public" variant="ghost" icon="i-lucide-external-link" :to="siteLink" target="_blank">На сайте</UButton>
        <UButton v-if="member?.effective_status === 'active'" variant="ghost" icon="i-lucide-award" :to="`/registry/certificate/${member.id}`">Свидетельство</UButton>
        <UButton v-if="!isNew" color="error" variant="ghost" icon="i-lucide-trash-2" @click="remove">Удалить</UButton>
        <UButton :loading="saving" icon="i-lucide-save" @click="save">Сохранить</UButton>
      </div>
    </div>
    <UAlert v-if="err" color="error" variant="soft" :title="err" class="mb-4" />
    <UAlert v-if="isNew" color="info" variant="soft" class="mb-4" title="Номер свидетельства присвоится автоматически, запись создаётся черновиком. Опубликовать — кнопкой «Сменить статус» → «Действующий»." />

    <div class="grid gap-5 xl:grid-cols-[1fr_380px]">
      <div class="grid h-fit gap-5">
        <!-- Основное -->
        <section class="card">
          <h2 class="card-title">{{ isCompany ? 'Компания' : 'Физическое лицо' }}</h2>
          <LangTabs v-model="lang" class="mb-4" />
          <div class="grid gap-3 sm:grid-cols-2">
            <UFormField :label="isCompany ? 'Полное название' : 'ФИО'" :required="lang === 'ru'" class="sm:col-span-2" :hint="lang === 'uz' ? 'латиницей' : undefined">
              <UInput v-model="form.name[lang]" class="w-full" :placeholder="lang !== 'ru' ? form.name.ru : (isCompany ? 'ООО «Название»' : 'Фамилия Имя Отчество')" />
            </UFormField>
            <UFormField v-if="isCompany" label="Короткое название" hint="для логотипа-заглушки и сортировки" class="sm:col-span-2">
              <UInput v-model="form.short_name[lang]" class="w-full" :placeholder="lang !== 'ru' ? form.short_name.ru : 'Название'" />
            </UFormField>
          </div>

          <div v-if="isCompany" class="mt-4 grid gap-3 sm:grid-cols-3">
            <UFormField label="Форма" required><UInput v-model="form.legal_form" class="w-full" placeholder="ООО" /></UFormField>
            <UFormField label="ИНН (СТИР)" required><UInput v-model="form.inn" class="w-full" maxlength="9" placeholder="9 цифр" @update:model-value="(v: string) => (form.inn = String(v).replace(/\D/g, '').slice(0, 9))" /></UFormField>
            <UFormField label="ОКЭД"><UInput v-model="form.okved" class="w-full" /></UFormField>
            <UFormField label="Основная отрасль" required><USelect v-model="form.industry" :items="dicts.options('industry')" class="w-full" /></UFormField>
            <UFormField label="Доп. отрасли (до 3)" class="sm:col-span-2"><USelectMenu v-model="form.industries_extra" :items="dicts.options('industry')" value-key="value" multiple class="w-full" /></UFormField>
            <UFormField label="Регион" required><USelect v-model="form.region" :items="dicts.options('region')" class="w-full" /></UFormField>
            <UFormField label="Юридический адрес" required class="sm:col-span-2"><UInput v-model="form.legal_address" class="w-full" /></UFormField>
            <UFormField label="Год основания"><UInput v-model.number="form.founded_year" type="number" class="w-full" /></UFormField>
            <UFormField label="Сотрудников"><USelect v-model="form.employees" :items="dicts.options('employees')" class="w-full" placeholder="—" /></UFormField>
            <div />
            <UFormField label="Руководитель (ФИО)"><UInput v-model="form.head_name" class="w-full" /></UFormField>
            <UFormField label="Должность"><UInput v-model="form.head_position" class="w-full" /></UFormField>
            <UCheckbox v-model="form.head_public" label="Публиковать руководителя (есть согласие компании)" class="self-end pb-2" />
          </div>
          <div v-else class="mt-4 grid gap-3 sm:grid-cols-3">
            <UFormField label="Специализация" required><USelect v-model="form.specialization" :items="dicts.options('specialization')" class="w-full" /></UFormField>
            <UFormField label="Регион" required><USelect v-model="form.region" :items="dicts.options('region')" class="w-full" /></UFormField>
            <UFormField label="Опыт в закупках, лет"><UInput v-model.number="form.experience_years" type="number" min="0" class="w-full" /></UFormField>
            <UFormField label="Место работы" class="sm:col-span-2" hint="если компания — член, выберите её ниже">
              <UInput v-model="form.workplace" class="w-full" />
            </UFormField>
            <UFormField label="Должность"><UInput v-model="form.position" class="w-full" /></UFormField>
            <UFormField label="Ссылка на карточку компании-члена" class="sm:col-span-3">
              <USelectMenu v-model="form.workplace_member_id" v-model:search-term="companySearch" :items="companyItems" value-key="value" ignore-filter placeholder="Найти компанию в реестре…" class="w-full" />
            </UFormField>
          </div>
        </section>

        <!-- О деятельности -->
        <section class="card">
          <h2 class="card-title">{{ isCompany ? 'О деятельности' : 'О себе' }}</h2>
          <UFormField :label="`${isCompany ? 'Описание' : 'О себе'} (${lang.toUpperCase()}), до ${isCompany ? 1000 : 500} знаков`">
            <UTextarea v-model="form.description[lang]" :rows="5" :maxlength="isCompany ? 1000 : 500" class="w-full" :placeholder="lang !== 'ru' ? form.description.ru : ''" />
          </UFormField>
          <div v-if="isCompany" class="mt-4 grid gap-3">
            <UFormField label="Товары и услуги (теги, Enter — добавить)"><UInputTags v-model="form.products" class="w-full" /></UFormField>
            <div class="grid gap-3 sm:grid-cols-2">
              <UFormField label="Роль в закупках"><USelectMenu v-model="form.procurement_roles" :items="dicts.options('procurement_role')" value-key="value" multiple class="w-full" /></UFormField>
              <UFormField label="Площадки"><USelectMenu v-model="form.platforms" :items="dicts.options('platform')" value-key="value" multiple class="w-full" /></UFormField>
            </div>
          </div>
        </section>

        <!-- Сертификаты -->
        <section class="card">
          <h2 class="card-title">Сертификаты {{ isCompany ? 'и лицензии' : '' }}</h2>
          <ul class="grid gap-2">
            <li v-for="(c, i) in form.certificates" :key="i" class="grid items-center gap-2 rounded-xl bg-gray-50 p-3 dark:bg-gray-800" :class="isCompany ? 'md:grid-cols-[1fr_160px_160px_auto]' : 'md:grid-cols-[170px_1fr_1fr_90px_auto]'">
              <USelect v-if="!isCompany" v-model="c.code" :items="[{ value: '', label: 'Другой' }, ...dicts.options('person_certificate')]" @update:model-value="(v: string) => { if (v && !c.name) c.name = dicts.label('person_certificate', v) }" />
              <UInput v-model="c.name" placeholder="Название" />
              <UInput v-if="isCompany" v-model="c.number" placeholder="Номер" />
              <UInput v-if="isCompany" v-model="c.valid_until" type="date" />
              <UInput v-if="!isCompany" v-model="c.issuer" placeholder="Кем выдан" />
              <UInput v-if="!isCompany" v-model.number="c.year" type="number" placeholder="Год" />
              <UButton size="xs" color="error" variant="ghost" icon="i-lucide-x" @click="form.certificates.splice(i, 1)" />
            </li>
          </ul>
          <UButton class="mt-3" size="sm" variant="outline" icon="i-lucide-plus" @click="form.certificates.push({ code: '', name: '', number: '', issuer: '', year: null, valid_until: '' })">Сертификат</UButton>
        </section>

        <!-- Контакты -->
        <section class="card">
          <h2 class="card-title">{{ isCompany ? 'Публичные контакты' : 'Рабочие контакты (публикуются только по согласию)' }}</h2>
          <div class="grid gap-3 sm:grid-cols-2">
            <UFormField v-if="isCompany" label="Официальный телефон"><UInput v-model="form.contacts.phone" class="w-full" /></UFormField>
            <UFormField label="E-mail"><UInput v-model="form.contacts.email" type="email" class="w-full" /></UFormField>
            <UFormField v-if="isCompany" label="Сайт"><UInput v-model="form.contacts.website" class="w-full" placeholder="https://" /></UFormField>
            <UFormField label="Telegram"><UInput v-model="form.contacts.telegram" class="w-full" placeholder="@username" /></UFormField>
            <UFormField v-if="!isCompany" label="LinkedIn"><UInput v-model="form.contacts.linkedin" class="w-full" placeholder="https://linkedin.com/in/…" /></UFormField>
          </div>
        </section>

        <!-- Служебное -->
        <section class="card border-amber-200 dark:border-amber-900">
          <h2 class="card-title flex items-center gap-2"><UIcon name="i-lucide-lock" class="h-3.5 w-3.5" />Служебное — на сайте не показывается</h2>
          <div v-if="!isCompany" class="mb-4 grid gap-3 sm:grid-cols-2">
            <UFormField label="ПИНФЛ" :required="isNew" hint="хранится зашифрованным"><UInput v-model="form.pinfl" class="w-full font-mono" maxlength="14" @update:model-value="(v: string) => (form.pinfl = String(v).replace(/\D/g, '').slice(0, 14))" /></UFormField>
            <UFormField label="Личный телефон" :required="isNew" hint="зашифрован"><UInput v-model="form.personal_phone" class="w-full" /></UFormField>
          </div>
          <div class="grid gap-3 sm:grid-cols-3">
            <UFormField label="Контактное лицо для ассоциации" :required="isCompany"><UInput v-model="form.contact_person.name" class="w-full" /></UFormField>
            <UFormField label="Его телефон" :required="isCompany"><UInput v-model="form.contact_person.phone" class="w-full" /></UFormField>
            <UFormField label="Его e-mail" hint="сюда — напоминания о сроке"><UInput v-model="form.contact_person.email" type="email" class="w-full" /></UFormField>
          </div>
          <h3 class="mb-2 mt-5 text-sm font-semibold">Оплата взносов</h3>
          <ul class="grid gap-2">
            <li v-for="(f, i) in form.fees" :key="i" class="grid items-center gap-2 md:grid-cols-[160px_160px_1fr_auto]">
              <UInput v-model="f.date" type="date" />
              <UInput v-model.number="f.amount" type="number" placeholder="Сумма, сум" />
              <UInput v-model="f.period" placeholder="Период, напр. 2026–2027" />
              <UButton size="xs" color="error" variant="ghost" icon="i-lucide-x" @click="form.fees.splice(i, 1)" />
            </li>
          </ul>
          <UButton class="mt-2" size="sm" variant="outline" icon="i-lucide-plus" @click="form.fees.push({ date: today(), amount: null, period: '' })">Платёж</UButton>
          <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <UFormField label="Договор (номер, дата)"><UInput v-model="form.contract" class="w-full" /></UFormField>
          </div>
          <UFormField label="Заметки" class="mt-3"><UTextarea v-model="form.notes" :rows="3" class="w-full" /></UFormField>
        </section>
      </div>

      <!-- Правая колонка -->
      <div class="grid h-fit gap-5">
        <section class="card">
          <h2 class="card-title">Членство</h2>
          <div v-if="member" class="mb-4 rounded-xl bg-gray-50 p-3 dark:bg-gray-800">
            <div class="flex items-center justify-between gap-2">
              <UBadge :color="statusMeta(member.effective_status).color" variant="soft">{{ statusMeta(member.effective_status).label }}</UBadge>
              <UButton size="xs" variant="outline" icon="i-lucide-refresh-cw" @click="openStatus">Сменить статус</UButton>
            </div>
            <p v-if="member.status_reason" class="mt-2 text-xs text-gray-500">Причина: {{ member.status_reason }}</p>
            <p v-if="!member.is_public" class="mt-2 text-xs text-amber-600">{{ publicHint }}</p>
          </div>
          <div class="grid gap-3">
            <UFormField label="Тип членства" required><USelect v-model="form.membership_type" :items="dicts.options('membership_type')" class="w-full" /></UFormField>
            <div class="grid grid-cols-2 gap-3">
              <UFormField label="Дата вступления" required><UInput v-model="form.joined_at" type="date" class="w-full" /></UFormField>
              <UFormField label="Действует до" required><UInput v-model="form.expires_at" type="date" class="w-full" /></UFormField>
            </div>
            <UButton size="xs" variant="link" class="justify-self-start px-0" @click="plusYear">+12 месяцев от даты вступления</UButton>
            <UCheckbox v-model="form.council_member" label="Член Совета ассоциации" />
          </div>
        </section>

        <RegistryImageField v-model="form.image" :kind="isCompany ? 'logo' : 'photo'" :alt="form.short_name?.ru || form.name.ru" />

        <section class="card">
          <h2 class="card-title">Согласие на публикацию{{ isCompany ? '' : ' и обработку ПД' }}</h2>
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm" :class="form.consent_file ? 'text-green-600' : 'text-amber-600'">{{ form.consent_file ? '✓ Файл загружен' : 'Файл не загружен' }}</span>
            <UButton v-if="form.consent_file && member?.consent_file === form.consent_file" size="xs" variant="ghost" icon="i-lucide-file-search" @click="download(`/admin/registry/members/${member.id}/consent`)">Открыть</UButton>
            <label class="ml-auto inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium dark:border-gray-700">
              <UIcon :name="busy === 'consent' ? 'i-lucide-loader-2' : 'i-lucide-upload'" class="h-3.5 w-3.5" :class="busy === 'consent' ? 'animate-spin' : ''" />
              {{ form.consent_file ? 'Заменить' : 'Загрузить' }} (PDF / фото)
              <input type="file" accept="application/pdf,image/jpeg,image/png" class="hidden" @change="uploadConsent" />
            </label>
          </div>
          <UFormField label="Дата согласия" class="mt-3"><UInput v-model="form.consent_date" type="date" class="w-full" /></UFormField>
          <template v-if="!isCompany">
            <p class="mt-4 mb-2 text-xs font-semibold text-gray-500">Публиковать на сайте (ФИО, специализация и статус — всегда):</p>
            <div class="grid gap-1.5">
              <UCheckbox v-for="f in consentFieldItems" :key="f.value" :model-value="form.consent_fields.includes(f.value)" :label="f.label" @update:model-value="(v: boolean | 'indeterminate') => toggleConsent(f.value, v === true)" />
              <UCheckbox v-model="form.consent_indexing" label="Разрешена индексация поисковиками" class="mt-2" />
            </div>
          </template>
        </section>

        <section v-if="history.length" class="card">
          <h2 class="card-title">История изменений</h2>
          <ol class="grid max-h-96 gap-3 overflow-y-auto text-xs">
            <li v-for="h in history" :key="h.id" class="border-l-2 border-gray-200 pl-3 dark:border-gray-700">
              <p class="text-gray-400">{{ new Date(h.created_at).toLocaleString('ru-RU') }} · {{ h.user?.name ?? 'система' }}</p>
              <p class="font-semibold text-gray-700 dark:text-gray-200">{{ actionLabel[h.action] ?? h.action }}<span v-if="h.changes"> — {{ Object.keys(h.changes).map(k => fieldLabel[k] ?? k).join(', ') }}</span></p>
              <p v-if="h.action === 'status' && h.changes?.status" class="text-gray-500">{{ statusMeta(h.changes.status[0]).label }} → {{ statusMeta(h.changes.status[1]).label }}</p>
              <p v-if="h.comment" class="text-gray-500">{{ h.comment }}</p>
            </li>
          </ol>
        </section>
      </div>
    </div>

    <!-- Смена статуса -->
    <UModal v-model:open="statusOpen" title="Смена статуса" description="Причина обязательна и видна только в админке.">
      <template #body>
        <div class="grid gap-3">
          <UFormField label="Новый статус"><USelect v-model="statusForm.status" :items="REGISTRY_STATUSES.map(s => ({ value: s.value, label: s.label }))" class="w-full" /></UFormField>
          <UFormField v-if="statusForm.status === 'active'" label="Действует до" hint="при восстановлении / оплате взноса — продлите срок"><UInput v-model="statusForm.expires_at" type="date" class="w-full" /></UFormField>
          <UFormField label="Причина" required><UTextarea v-model="statusForm.reason" :rows="3" class="w-full" placeholder="Например: взнос оплачен 10.12.2026, п/п № 15" /></UFormField>
          <p v-if="statusErr" class="text-sm text-red-500">{{ statusErr }}</p>
        </div>
      </template>
      <template #footer>
        <div class="flex w-full justify-end gap-2">
          <UButton variant="outline" @click="statusOpen = false">Отмена</UButton>
          <UButton :loading="statusSaving" @click="saveStatus">Применить</UButton>
        </div>
      </template>
    </UModal>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{ type: 'company' | 'person'; id: string }>()
const { apiFetch } = useApi()
const dicts = useRegistryDicts()
const upload = useRegistryUpload()
const download = useRegistryDownload()
const siteUrl = String(useRuntimeConfig().public.siteUrl).replace(/\/$/, '')

const isCompany = props.type === 'company'
const isNew = props.id === 'new'
const base = isCompany ? '/registry/companies' : '/registry/people'
const lang = ref<'ru' | 'uz' | 'en'>('ru')
const saving = ref(false)
const err = ref('')
const busy = ref('')
const today = () => new Date().toISOString().slice(0, 10)

const blank = () => ({
  membership_type: 'full', joined_at: today(), expires_at: '', council_member: false,
  name: { ru: '', uz: '', en: '' }, short_name: { ru: '', uz: '', en: '' }, image: null as string | null, region: undefined as string | undefined,
  description: { ru: '', uz: '', en: '' }, certificates: [] as any[], contacts: {} as Record<string, string>,
  contact_person: { name: '', phone: '', email: '' }, fees: [] as any[], contract: '', notes: '', consent_file: null as string | null, consent_date: '',
  legal_form: 'ООО', inn: '', industry: undefined as string | undefined, industries_extra: [] as string[], okved: '', legal_address: '', founded_year: null as number | null,
  employees: undefined as string | undefined, head_name: '', head_position: '', head_public: false, products: [] as string[], procurement_roles: [] as string[], platforms: [] as string[],
  specialization: undefined as string | undefined, workplace: '', position: '', workplace_member_id: null as number | null, experience_years: null as number | null,
  pinfl: '', personal_phone: '', consent_fields: [] as string[], consent_indexing: false,
})
const form = reactive<any>(blank())
const member = ref<any>(null)
const history = ref<any[]>([])

function fill(m: any) {
  member.value = m
  const b = blank()
  for (const k of Object.keys(b)) {
    const v = m[k]
    if (v === null || v === undefined) continue
    ;(form as any)[k] = typeof (b as any)[k] === 'object' && !Array.isArray((b as any)[k]) && (b as any)[k] !== null ? { ...(b as any)[k], ...v } : v
  }
  form.certificates = (m.certificates ?? []).map((c: any) => ({ code: '', name: '', number: '', issuer: '', year: null, valid_until: '', ...c }))
}
async function loadHistory() {
  if (isNew) return
  history.value = (await apiFetch<{ data: any[] }>(`/admin/registry/members/${props.id}/history`)).data
}
if (!isNew) {
  fill(await apiFetch<any>(`/admin/registry/members/${props.id}`))
  await loadHistory()
}

// поиск компании-члена для места работы физлица
const companySearch = ref('')
const companyOptions = ref<{ value: number; label: string }[]>([])
watch(companySearch, async (q) => {
  if (q.length < 2) return
  const r = await apiFetch<{ data: any[] }>('/admin/registry/members/lookup-companies', { query: { q } })
  companyOptions.value = r.data.map(c => ({ value: c.id, label: `${c.name.ru} · ${c.inn ?? ''}` }))
})
const companyItems = computed(() => {
  const list = [{ value: null as any, label: '— не член ассоциации —' }, ...companyOptions.value]
  if (form.workplace_member_id && !list.some(x => x.value === form.workplace_member_id)) list.push({ value: form.workplace_member_id, label: `Компания #${form.workplace_member_id}` })
  return list
})

const consentFieldItems = [
  { value: 'photo', label: 'Фото' },
  { value: 'workplace', label: 'Место работы и должность' },
  { value: 'contacts', label: 'Рабочие контакты' },
]
function toggleConsent(f: string, on: boolean) {
  form.consent_fields = on ? [...new Set([...form.consent_fields, f])] : form.consent_fields.filter((x: string) => x !== f)
}

function plusYear() {
  if (!form.joined_at) return
  const d = new Date(form.joined_at)
  d.setFullYear(d.getFullYear() + 1)
  d.setDate(d.getDate() - 1)
  form.expires_at = d.toISOString().slice(0, 10)
}

const publicHint = computed(() => {
  const m = member.value
  if (!m) return ''
  if (!isCompany && !m.has_consent) return 'Не на сайте: нет загруженного согласия'
  if (['draft', 'excluded'].includes(m.effective_status)) return 'Не на сайте: статус «' + statusMeta(m.effective_status).label + '»'
  return ''
})
const siteLink = computed(() => `${siteUrl}/members/${isCompany ? 'companies' : 'people'}/${member.value?.slug}`)

async function uploadConsent(e: Event) {
  const f = (e.target as HTMLInputElement).files?.[0]
  if (!f) return
  busy.value = 'consent'
  try {
    form.consent_file = (await upload<{ path: string }>('/admin/registry/upload/consent', f)).path
    if (!form.consent_date) form.consent_date = today()
  } catch (x: any) {
    err.value = apiError(x, 'Ошибка загрузки')
  } finally {
    busy.value = ''
    ;(e.target as HTMLInputElement).value = ''
  }
}

function payload() {
  const clean = (o: Record<string, any>) => Object.fromEntries(Object.entries(o).filter(([, v]) => v !== '' && v !== null && v !== undefined))
  const body: any = {
    ...form, type: props.type,
    contacts: clean(form.contacts), contact_person: clean(form.contact_person),
    certificates: form.certificates.filter((c: any) => c.name).map((c: any) => clean(c)),
    fees: form.fees.filter((f: any) => f.date && f.amount !== null && f.amount !== ''),
    consent_date: form.consent_date || null, founded_year: form.founded_year || null, experience_years: form.experience_years ?? null,
  }
  if (!body.pinfl) delete body.pinfl
  if (!body.personal_phone) delete body.personal_phone
  return body
}

async function save() {
  err.value = ''
  saving.value = true
  try {
    const res = await apiFetch<any>(isNew ? '/admin/registry/members' : `/admin/registry/members/${props.id}`, { method: isNew ? 'POST' : 'PUT', body: payload() })
    if (isNew) return navigateTo(`${base}/${res.id}`)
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
  if (!confirm('Удалить запись из реестра? Это нельзя отменить. Обычно достаточно статуса «Исключён».')) return
  await apiFetch(`/admin/registry/members/${props.id}`, { method: 'DELETE' })
  await navigateTo(base)
}

// смена статуса
const statusOpen = ref(false)
const statusSaving = ref(false)
const statusErr = ref('')
const statusForm = reactive({ status: 'active', reason: '', expires_at: '' })
function openStatus() {
  Object.assign(statusForm, { status: member.value?.status === 'active' ? 'suspended' : 'active', reason: '', expires_at: form.expires_at })
  statusErr.value = ''
  statusOpen.value = true
}
async function saveStatus() {
  statusSaving.value = true
  statusErr.value = ''
  try {
    const res = await apiFetch<any>(`/admin/registry/members/${props.id}/status`, { method: 'POST', body: { ...statusForm, expires_at: statusForm.status === 'active' ? statusForm.expires_at || null : null } })
    fill(res)
    await loadHistory()
    statusOpen.value = false
  } catch (x: any) {
    statusErr.value = apiError(x)
  } finally {
    statusSaving.value = false
  }
}

const actionLabel: Record<string, string> = { created: 'Создана запись', updated: 'Изменены поля', status: 'Смена статуса', deleted: 'Удалена' }
const fieldLabel: Record<string, string> = {
  name: 'название', short_name: 'короткое название', image: 'логотип/фото', region: 'регион', description: 'описание', certificates: 'сертификаты',
  contacts: 'контакты', contact_person: 'контактное лицо', fees: 'взносы', notes: 'заметки', consent_file: 'файл согласия', consent_fields: 'поля согласия',
  consent_indexing: 'индексация', inn: 'ИНН', industry: 'отрасль', industries_extra: 'доп. отрасли', expires_at: 'срок', joined_at: 'дата вступления',
  membership_type: 'тип членства', status: 'статус', specialization: 'специализация', workplace: 'место работы', legal_address: 'адрес', slug: 'адрес карточки',
}
</script>

<style scoped>
@reference "~/assets/css/main.css";
.card { @apply rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900; }
.card-title { @apply mb-3 text-xs font-bold uppercase tracking-wide text-gray-400; }
</style>
