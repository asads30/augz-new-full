<template>
  <div class="p-8">
    <div class="flex flex-wrap items-center gap-3 mb-6">
      <UButton variant="ghost" icon="i-lucide-arrow-left" to="/shop/orders" />
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Заказ №{{ id }}</h1>
      <UBadge v-if="o" :color="SHOP_STATUS[o.status]?.color" variant="soft" size="lg">{{ SHOP_STATUS[o.status]?.label }}</UBadge>
      <p v-if="msg" class="ml-auto text-sm" :class="msgError ? 'text-red-500' : 'text-green-600'">{{ msg }}</p>
    </div>

    <div v-if="!o" class="py-20 flex justify-center"><UIcon name="i-lucide-loader-2" class="w-6 h-6 animate-spin text-gray-300" /></div>

    <div v-else class="grid gap-5 xl:grid-cols-[1fr_380px]">
      <div class="grid gap-5">
        <!-- Состав -->
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Состав</h2>
          <ul class="divide-y divide-gray-100 dark:divide-gray-800">
            <li v-for="i in o.items" :key="i.id" class="flex justify-between gap-3 py-2.5 text-sm">
              <span>
                <b>{{ i.title }}</b> <span class="text-gray-400">· {{ i.variant_label }}</span> <b v-if="i.qty > 1">× {{ i.qty }}</b>
                <UBadge v-if="i.discount_note" color="success" variant="soft" size="xs" class="ml-2">{{ i.discount_note }}</UBadge>
                <UBadge v-if="!i.ikpu" color="warning" variant="soft" size="xs" class="ml-2">нет ИКПУ</UBadge>
              </span>
              <span class="text-right tabular-nums">
                <span v-if="i.price_original" class="block text-xs text-gray-400 line-through">{{ shopSum(i.price_original * i.qty) }}</span>
                <span class="font-semibold">{{ shopSum(i.price * i.qty) }}</span>
              </span>
            </li>
          </ul>
          <div class="mt-2 flex justify-between border-t border-gray-100 dark:border-gray-800 pt-3 text-base font-bold">
            <span>Итого</span><span class="tabular-nums">{{ shopSum(o.total) }}</span>
          </div>
          <p class="mt-2 text-xs text-gray-400">
            Оплата: {{ o.paid_at ? `${shopProvider(o.provider)} · ${shopDate(o.paid_at)}` : 'не оплачен' }}
            · Создан {{ shopDate(o.created_at) }} · Язык {{ o.locale.toUpperCase() }} · {{ o.source === 'manager' ? 'создан менеджером' : 'с сайта' }}
          </p>
        </section>

        <!-- Данные доставки из бота -->
        <section v-if="o.has_physical" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Данные доставки (из Telegram-бота)</h2>
          <div class="grid gap-4 md:grid-cols-[1fr_260px]">
            <dl class="grid grid-cols-[130px_1fr] gap-x-3 gap-y-1.5 text-sm">
              <dt class="text-gray-400">Способ</dt><dd>{{ o.delivery_method ? SHOP_METHOD[o.delivery_method] : '—' }}</dd>
              <dt class="text-gray-400">Область</dt><dd>{{ o.region ?? '—' }}</dd>
              <dt class="text-gray-400">Адрес</dt><dd>{{ o.address ?? '—' }}</dd>
              <dt class="text-gray-400">Уточнение</dt><dd>{{ o.address_note ?? '—' }}</dd>
              <dt class="text-gray-400">Получатель</dt><dd>{{ o.recipient_name ?? '—' }}</dd>
              <dt class="text-gray-400">Телефон</dt><dd><a v-if="o.recipient_phone" class="text-primary-600" :href="`tel:${o.recipient_phone}`">{{ shopPhone(o.recipient_phone) }}</a><span v-else>—</span></dd>
              <dt class="text-gray-400">Тел. с сайта</dt><dd><a class="text-primary-600" :href="`tel:${o.phone}`">{{ shopPhone(o.phone) }}</a></dd>
              <dt class="text-gray-400">Telegram</dt>
              <dd><a v-if="o.tg_username" class="text-primary-600" :href="`https://t.me/${o.tg_username}`" target="_blank">@{{ o.tg_username }}</a><span v-else>{{ o.tg_chat_id ? 'без username' : 'не заходил в бот' }}</span></dd>
            </dl>
            <div v-if="o.lat && o.lng">
              <iframe title="map" class="h-[200px] w-full rounded-xl ring-1 ring-gray-200" :src="`https://www.openstreetmap.org/export/embed.html?bbox=${o.lng - 0.006},${o.lat - 0.004},${o.lng + 0.006},${o.lat + 0.004}&layer=mapnik&marker=${o.lat},${o.lng}`" />
              <div class="mt-2 flex gap-3 text-xs">
                <a class="text-primary-600" target="_blank" :href="`https://yandex.uz/maps/?pt=${o.lng},${o.lat}&z=17&l=map`">Яндекс Карты ↗</a>
                <a class="text-primary-600" target="_blank" :href="`https://maps.google.com/?q=${o.lat},${o.lng}`">Google ↗</a>
              </div>
            </div>
            <div v-else class="grid h-[200px] place-items-center rounded-xl bg-gray-50 dark:bg-gray-800 text-xs text-gray-400">Локация не отправлена</div>
          </div>

          <details v-if="!o.delivery_method && o.paid_at" class="mt-4 rounded-xl bg-gray-50 dark:bg-gray-800 p-3">
            <summary class="cursor-pointer text-sm font-semibold">Внести адрес вручную (клиент не дошёл до бота)</summary>
            <div class="mt-3 grid gap-2 sm:grid-cols-2">
              <USelect v-model="addr.delivery_method" :items="methodItems" placeholder="Способ…" />
              <UInput v-model="addr.region" placeholder="Область" />
              <UInput v-model="addr.address" placeholder="Адрес" class="sm:col-span-2" />
              <UInput v-model="addr.recipient_name" placeholder="Получатель" />
              <UInput v-model="addr.recipient_phone" placeholder="Телефон получателя" />
              <UButton class="sm:col-span-2 justify-center" :disabled="!addr.delivery_method || !addr.address" @click="act(() => apiFetch(`/admin/shop/orders/${id}`, { method: 'PATCH', body: addr }), 'Адрес сохранён, заказ — «Новый»')">Сохранить адрес</UButton>
            </div>
          </details>
        </section>

        <!-- Доставка -->
        <section v-if="o.has_physical && o.paid_at && o.status !== 'cancelled'" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Доставка</h2>
          <div class="grid gap-2 sm:grid-cols-3">
            <USelect v-model="ship.ship_service" :items="services" placeholder="Служба…" />
            <UInput v-model="ship.ship_tariff" placeholder="Тариф" />
            <UInput v-model="ship.tracking" placeholder="Трек-номер или ссылка" />
          </div>
          <div class="mt-3 flex flex-wrap gap-2">
            <UButton variant="outline" @click="act(() => apiFetch(`/admin/shop/orders/${id}`, { method: 'PATCH', body: ship }), 'Сохранено')">Сохранить</UButton>
            <template v-if="['new', 'paid_awaiting_data'].includes(o.status)">
              <UButton icon="i-lucide-truck" :disabled="!ship.ship_service || ship.ship_service === 'Самовывоз'" @click="act(async () => { await apiFetch(`/admin/shop/orders/${id}`, { method: 'PATCH', body: ship }); await setStatus('shipped') }, 'Передан в доставку — клиент получил трек в боте')">Передан в доставку</UButton>
              <UButton variant="outline" icon="i-lucide-store" @click="act(() => setStatus('ready_for_pickup'), 'Готов к выдаче — клиент получил адрес в боте')">Готов к выдаче (самовывоз)</UButton>
            </template>
            <UButton v-if="['shipped', 'ready_for_pickup'].includes(o.status)" color="success" icon="i-lucide-check" @click="act(() => setStatus('completed'), 'Выполнен')">Выполнен</UButton>
          </div>
        </section>

        <!-- История -->
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">История</h2>
          <div class="mb-4 flex gap-2">
            <UInput v-model="comment" placeholder="Комментарий для коллег" class="flex-1" />
            <UButton :disabled="!comment.trim()" @click="act(async () => { await apiFetch(`/admin/shop/orders/${id}/comment`, { method: 'POST', body: { text: comment } }); comment = '' }, 'Добавлено')">Добавить</UButton>
          </div>
          <ol class="relative space-y-3 border-l border-gray-200 dark:border-gray-700 pl-4">
            <li v-for="e in o.events" :key="e.id" class="text-sm">
              <span class="absolute -left-[4.5px] mt-1.5 w-2 h-2 rounded-full bg-primary-500" />
              <p>
                <b>{{ ACTION[e.action] ?? e.action }}</b>
                <template v-if="e.action === 'status' && e.data"> → {{ SHOP_STATUS[e.data.to]?.label ?? e.data.to }}</template>
                <template v-if="['comment', 'replied'].includes(e.action) && e.data">: {{ e.data.text }}</template>
              </p>
              <p class="text-xs text-gray-400">{{ shopDate(e.created_at) }} · {{ e.actor }}<template v-if="e.action === 'edit' && e.data"> · {{ Object.keys(e.data).join(', ') }}</template></p>
            </li>
          </ol>
        </section>
      </div>

      <div class="grid h-fit gap-5">
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Менеджер</h2>
          <USelect :model-value="o.manager_id ?? undefined" :items="managerItems" placeholder="Не назначен" class="w-full"
            @update:model-value="(v: any) => act(() => apiFetch(`/admin/shop/orders/${id}`, { method: 'PATCH', body: { manager_id: v ?? null } }), 'Назначен')" />
        </section>

        <section v-if="o.status === 'unpaid'" class="bg-white dark:bg-gray-900 rounded-2xl border-2 border-primary-500/40 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">{{ mode === 'request' ? 'Заявка — позвоните клиенту' : 'Оплата' }}</h2>
          <a :href="`tel:${o.phone}`" class="mb-3 flex items-center gap-2 text-lg font-bold text-primary-600"><UIcon name="i-lucide-phone" class="w-5 h-5" /> {{ shopPhone(o.phone) }}</a>
          <p class="mb-3 text-xs text-gray-400">
            {{ mode === 'request'
              ? 'Подтвердите состав, примите оплату (перевод, наличные, терминал) и нажмите кнопку. PDF-ссылки выдадутся автоматически, для печатных — внесите адрес.'
              : 'Если клиент оплатил не через Click/Payme, а менеджеру — отметьте вручную.' }}
          </p>
          <UButton block color="success" icon="i-lucide-badge-check" @click="markPaid">Оплата получена</UButton>
        </section>

        <section v-if="o.status === 'unpaid' && mode === 'online'" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Ссылка на оплату (QR)</h2>
          <p class="mb-2 text-xs text-gray-400">Отправьте клиенту — на странице QR-коды Click и Payme. Действует до {{ shopDate(o.expires_at) }}.</p>
          <div class="flex gap-2">
            <UInput :model-value="o.pay_page" readonly class="flex-1" />
            <UButton icon="i-lucide-copy" @click="copy(o.pay_page)" />
          </div>
        </section>

        <section v-if="o.has_digital && o.paid_at" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">PDF-ссылки</h2>
          <ul class="mb-3 space-y-1.5 text-xs">
            <li v-for="d in o.downloads" :key="d.id" :class="d.revoked ? 'text-gray-400 line-through' : ''">{{ d.title }} · {{ d.downloads }}/{{ d.max_downloads }} · до {{ shopDate(d.expires_at) }}</li>
          </ul>
          <UButton variant="outline" block icon="i-lucide-refresh-cw" @click="act(() => apiFetch(`/admin/shop/orders/${id}/downloads`, { method: 'POST' }), 'Новая ссылка выдана и отправлена в бот')">Новая ссылка на скачивание</UButton>
        </section>

        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Источник</h2>
          <dl class="grid grid-cols-[110px_1fr] gap-y-1 text-xs">
            <template v-for="k in ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term']" :key="k">
              <dt class="text-gray-400">{{ k }}</dt><dd class="break-all">{{ o.utm?.[k] ?? '—' }}</dd>
            </template>
            <dt class="text-gray-400">referrer</dt><dd class="break-all">{{ o.referrer ?? '—' }}</dd>
          </dl>
        </section>

        <section v-if="o.status !== 'cancelled'" class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Отмена</h2>
          <UButton v-if="!o.paid_at" color="error" variant="outline" block @click="cancelUnpaid">Отменить заказ</UButton>
          <template v-else-if="role === 'admin'">
            <p class="mb-2 text-xs text-gray-400">{{ o.provider === 'click' ? 'Click: возврат через API.' : o.provider === 'manual' ? 'Оплата принята менеджером — верните деньги тем же способом и отметьте «возврат вручную».' : 'Payme: верните деньги в кабинете Payme Business — статус обновится сам, либо отметьте «возврат вручную».' }}</p>
            <div class="grid gap-2">
              <UButton v-if="o.provider === 'click'" color="error" variant="outline" block @click="refund(false)">Отменить с возвратом (Click API)</UButton>
              <UButton color="error" variant="outline" block @click="refund(true)">Отменить, возврат вручную</UButton>
            </div>
          </template>
          <p v-else class="text-xs text-gray-400">Отмена оплаченного заказа — только администратор.</p>
        </section>
        <section v-else class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Отменён</h2>
          <p class="text-sm">{{ o.cancel_reason || '—' }}</p>
          <p v-if="o.refund_mode" class="mt-1 text-xs text-gray-400">Возврат: {{ o.refund_mode }}</p>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const route = useRoute()
const id = route.params.id as string
const { apiFetch } = useApi()
const role = useShopRole()
const mode = useShopPaymentMode()

const ACTION: Record<string, string> = {
  created: 'Заказ создан', paid: 'Оплачен', status: 'Статус', edit: 'Изменение', comment: 'Комментарий', taken: 'Взял в работу',
  downloads_issued: 'Выданы ссылки на PDF', refund: 'Возврат', refunded: 'Возврат (Payme)', fiscal_submitted: 'Фискальный чек отправлен',
  bot_opened: 'Клиент открыл бот', replied: 'Ответ менеджера в боте',
}
const services = ['Яндекс Доставка', 'CDEK Express', 'BTS', 'Самовывоз']
const methodItems = Object.entries(SHOP_METHOD).map(([value, label]) => ({ value, label }))

const { data: o, refresh } = await useAsyncData(`shop-order-${id}`, () => apiFetch<any>(`/admin/shop/orders/${id}`))
const { data: users } = await useAsyncData('shop-users', () => apiFetch<{ data: any[] }>('/admin/shop/users'))
const managerItems = computed(() => (users.value?.data ?? []).map(u => ({ value: u.id, label: u.name })))

const ship = reactive({ ship_service: '', ship_tariff: '', tracking: '' })
const addr = reactive({ delivery_method: '', region: '', address: '', recipient_name: '', recipient_phone: '' })
watch(o, (v) => {
  if (!v) return
  Object.assign(ship, { ship_service: v.ship_service ?? '', ship_tariff: v.ship_tariff ?? '', tracking: v.tracking ?? '' })
}, { immediate: true })

const comment = ref('')
const msg = ref('')
const msgError = ref(false)

async function act(fn: () => Promise<unknown>, ok: string) {
  try {
    await fn()
    msgError.value = false
    msg.value = ok
    await refresh()
  } catch (e: any) {
    msgError.value = true
    msg.value = 'Ошибка: ' + (e?.data?.message ?? e?.message)
  }
  setTimeout(() => (msg.value = ''), 3000)
}

const setStatus = (status: string, reason?: string) => apiFetch(`/admin/shop/orders/${id}/status`, { method: 'POST', body: { status, reason } })

function cancelUnpaid() {
  const r = prompt('Причина отмены')
  if (r !== null) act(() => setStatus('cancelled', r), 'Отменён')
}
function markPaid() {
  if (!o.value || !confirm(`Отметить заказ №${id} оплаченным на ${shopSum(o.value.total)}?`)) return
  act(() => apiFetch(`/admin/shop/orders/${id}/paid`, { method: 'POST' }), 'Оплата отмечена')
}
function refund(manual: boolean) {
  const r = prompt('Причина отмены (увидит клиент)')
  if (r) act(() => apiFetch(`/admin/shop/orders/${id}/refund`, { method: 'POST', body: { reason: r, manual } }), manual ? 'Отменён, возврат вручную' : 'Возврат выполнен')
}
function copy(text: string) {
  navigator.clipboard.writeText(text)
  msgError.value = false
  msg.value = 'Ссылка скопирована'
  setTimeout(() => (msg.value = ''), 2000)
}
</script>

