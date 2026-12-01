<template>
  <div class="p-8">
    <div class="flex flex-wrap items-center gap-3 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Настройки магазина</h1>
        <p class="text-sm text-gray-400 mt-0.5">Контакты, самовывоз, доставка, оферта, PDF и тексты бота</p>
      </div>
      <div class="ml-auto flex items-center gap-3">
        <p v-if="msg" class="text-sm" :class="msgErr ? 'text-red-500' : 'text-green-600'">{{ msg }}</p>
        <UButton :loading="saving" @click="save">Сохранить</UButton>
      </div>
    </div>

    <div v-if="s" class="grid gap-5 xl:grid-cols-2">
      <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 grid gap-3">
        <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Контакты магазина</h2>
        <div class="grid gap-2 sm:grid-cols-2">
          <UInput v-model="s.phones[0]" placeholder="Телефон 1" />
          <UInput v-model="s.phones[1]" placeholder="Телефон 2" />
          <UInput v-model="s.telegram" placeholder="Telegram (username)" />
          <div class="flex items-center gap-2 text-sm">Часы <UInput v-model.number="s.work_hours.from" type="number" class="w-20" /> – <UInput v-model.number="s.work_hours.to" type="number" class="w-20" /></div>
        </div>
      </section>

      <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
        <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Интеграции (ключи — в .env сервера)</h2>
        <ul class="grid gap-1.5 text-sm">
          <li v-for="[k, label] in integrationRows" :key="k" class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full" :class="integ[k] ? 'bg-green-500' : 'bg-gray-300'" /> {{ label }} — {{ integ[k] ? 'подключено' : 'не настроено' }}
          </li>
        </ul>
        <p class="mt-3 text-xs leading-snug text-gray-400">Секретные ключи Click/Payme и токен бота не хранятся в базе и не уходят в браузер. Их меняет администратор сервера в back/.env (тест ↔ боевой: PAYME_TEST_MODE).</p>
        <UBadge v-if="integ.fake_pay" color="warning" variant="soft" class="mt-2">Включена тестовая оплата (SHOP_FAKE_PAY) — выключить на боевом</UBadge>
      </section>

      <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 grid gap-3">
        <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Самовывоз</h2>
        <I18nField v-model="s.pickup_address" />
        <div class="grid grid-cols-2 gap-2">
          <UInput v-model.number="s.pickup_lat" placeholder="Широта" />
          <UInput v-model.number="s.pickup_lng" placeholder="Долгота" />
        </div>
      </section>

      <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 grid gap-3">
        <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Условия доставки (на сайте)</h2>
        <I18nField v-model="s.delivery_text" textarea />
      </section>

      <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 grid gap-3 xl:col-span-2">
        <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Публичная оферта (нужна для Click и Payme)</h2>
        <LangTabs v-model="offerLang" />
        <UTextarea v-model="s.offer_text[offerLang]" :rows="10" class="w-full" placeholder="Текст оферты…" />
      </section>

      <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 grid gap-3">
        <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Электронные версии и сроки</h2>
        <div class="grid gap-3 sm:grid-cols-2">
          <UFormField label="Срок ссылки на PDF, дней"><UInput v-model.number="s.download_ttl_days" type="number" :min="1" class="w-full" /></UFormField>
          <UFormField label="Лимит скачиваний"><UInput v-model.number="s.download_limit" type="number" :min="1" class="w-full" /></UFormField>
          <UFormField label="Срок жизни QR, минут"><UInput v-model.number="s.qr_ttl_minutes" type="number" :min="5" class="w-full" /></UFormField>
          <UFormField label="«Оплачен, данных нет» через, минут"><UInput v-model.number="s.missing_data_alert_minutes" type="number" :min="5" class="w-full" /></UFormField>
        </div>
      </section>

      <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 grid gap-2">
        <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Тексты бота (переопределения)</h2>
        <p class="text-xs text-gray-400">Формат: {"ru.thanks": "Ваш текст", "uz.thanks": "…"}. Ключи: welcome, orderPaid, howToReceive, thanks, offHours, stShipped, stPickup, stDone, stCancelled и др. Переменные: {n}, {total}.</p>
        <UTextarea v-model="botJson" :rows="7" class="w-full font-mono text-xs" />
      </section>

      <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 xl:col-span-2">
        <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Менеджеры и доступ</h2>
        <table class="w-full text-sm">
          <thead class="text-xs uppercase text-gray-400 text-left"><tr><th class="py-2">Имя</th><th>Email</th><th>Роль</th><th>Telegram ID</th><th /></tr></thead>
          <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
            <tr v-for="u in users" :key="u.id">
              <td class="py-2 font-semibold">{{ u.name }}</td>
              <td>{{ u.email }}</td>
              <td>{{ u.role === 'manager' ? 'Менеджер' : 'Администратор' }}</td>
              <td class="tabular-nums">{{ u.tg_user_id ?? '—' }}</td>
              <td class="text-right"><UButton size="xs" variant="ghost" icon="i-lucide-pencil" @click="edit = { ...u, password: '' }" /></td>
            </tr>
          </tbody>
        </table>
        <UButton class="mt-3" size="sm" variant="outline" icon="i-lucide-plus" @click="edit = { name: '', email: '', role: 'manager', tg_user_id: '', password: '' }">Менеджер</UButton>
        <p class="mt-2 text-xs text-gray-400">Менеджер видит только заказы магазина. Telegram ID нужен для кнопки «Взять в работу» в группе (узнать: написать @userinfobot).</p>
        <div v-if="edit" class="mt-4 grid gap-2 rounded-xl bg-gray-50 dark:bg-gray-800 p-3 sm:grid-cols-3">
          <UInput v-model="edit.name" placeholder="Имя" />
          <UInput v-model="edit.email" placeholder="Email (логин)" />
          <UInput v-model="edit.password" type="password" :placeholder="edit.id ? 'Новый пароль (необязательно)' : 'Пароль, от 8 символов'" />
          <USelect v-model="edit.role" :items="[{ value: 'manager', label: 'Менеджер' }, { value: 'admin', label: 'Администратор' }]" />
          <UInput v-model="edit.tg_user_id" placeholder="Telegram ID" />
          <div class="flex gap-2">
            <UButton @click="saveUser">Сохранить</UButton>
            <UButton variant="outline" @click="edit = null">Отмена</UButton>
          </div>
          <p v-if="userErr" class="text-sm text-red-500 sm:col-span-3">{{ userErr }}</p>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const { apiFetch } = useApi()
const s = ref<any>(null)
const integ = ref<Record<string, boolean>>({})
const botJson = ref('{}')
const offerLang = ref<'ru' | 'uz' | 'en'>('ru')
const saving = ref(false)
const msg = ref('')
const msgErr = ref(false)
const users = ref<any[]>([])
const edit = ref<any>(null)
const userErr = ref('')

const integrationRows = [
  ['click', 'Click (Shop API)'], ['payme', 'Payme'], ['payme_test', 'Payme в тестовом режиме'], ['telegram', 'Telegram-бот'], ['managers_chat', 'Группа менеджеров'],
] as const

async function load() {
  const r = await apiFetch<any>('/admin/shop/settings')
  s.value = r.settings
  if (!Array.isArray(s.value.phones)) s.value.phones = ['', '']
  integ.value = r.integrations
  botJson.value = JSON.stringify(r.settings.bot_texts ?? {}, null, 2)
  users.value = (await apiFetch<{ data: any[] }>('/admin/shop/users')).data
}
onMounted(load)

async function save() {
  saving.value = true
  try {
    const bot_texts = JSON.parse(botJson.value || '{}')
    await apiFetch('/admin/shop/settings', { method: 'PUT', body: { settings: { ...s.value, bot_texts } } })
    msgErr.value = false
    msg.value = 'Сохранено'
  } catch (e: any) {
    msgErr.value = true
    msg.value = 'Ошибка: ' + (e?.data?.message ?? e?.message)
  } finally {
    saving.value = false
    setTimeout(() => (msg.value = ''), 2500)
  }
}
async function saveUser() {
  userErr.value = ''
  try {
    await apiFetch('/admin/shop/users', { method: 'POST', body: { ...edit.value, password: edit.value.password || undefined, tg_user_id: edit.value.tg_user_id || null } })
    edit.value = null
    await load()
  } catch (e: any) {
    userErr.value = e?.data?.message ?? 'Ошибка'
  }
}
</script>

