<template>
  <div>
    <section class="relative overflow-hidden bg-gray-950 min-h-[200px] md:min-h-[240px] flex items-end">
      <div class="relative container mx-auto px-4 pb-8 md:pb-10 pt-20 w-full">
        <nav class="flex items-center gap-2 text-xs text-white/50 mb-4">
          <NuxtLink :to="localePath('/')" class="hover:text-white">{{ t('nav.home') }}</NuxtLink><span>/</span>
          <NuxtLink :to="localePath('/shop')" class="hover:text-white">{{ t('shop.nav') }}</NuxtLink><span>/</span>
          <span class="text-white/80">{{ badge }}</span>
        </nav>
        <span class="text-[10px] font-bold uppercase tracking-widest text-(--theme-color) mb-2 block">{{ badge }}</span>
        <h1 v-if="o" class="text-3xl sm:text-5xl font-black uppercase tracking-tight text-white">{{ t('shop.order_n', { n: o.number }) }}</h1>
      </div>
    </section>

    <section class="section bg-gray-50 !pt-8 md:!pt-12">
      <div class="container mx-auto px-4 max-w-5xl">
        <!-- Не найден / отменён -->
        <div v-if="!o" class="rounded-2xl bg-white border border-gray-100 p-10 text-center text-gray-500">404</div>

        <div v-else-if="o.status === 'cancelled'" class="rounded-2xl bg-white border border-gray-100 p-8">
          <h2 class="text-2xl font-black uppercase">{{ t('shop.cancelled') }}</h2>
        </div>

        <!-- Оплачено -->
        <div v-else-if="o.paid" class="rounded-3xl bg-white border border-gray-100 p-6 md:p-10">
          <div class="flex items-center gap-3">
            <span class="grid w-12 h-12 place-items-center rounded-full bg-(--theme-color) text-white shadow-[0_8px_24px_-8px_#D1832C]"><Icon name="heroicons:check" class="w-6 h-6" /></span>
            <span class="text-xs font-bold uppercase tracking-widest text-(--theme-color)"><template v-if="o.provider === 'payme' || o.provider === 'click'">{{ o.provider === 'payme' ? 'Payme' : 'Click' }} · </template>{{ money(o.total) }}</span>
          </div>
          <h2 class="mt-5 text-3xl md:text-5xl font-black uppercase leading-[1.05] tracking-tight">{{ t('shop.paid_title', { n: o.number }) }}</h2>
          <p class="mt-4 max-w-xl text-gray-600 leading-relaxed">
            {{ o.has_physical ? (o.delivery_data_received ? t('shop.delivery_received') : o.provider === 'manual' ? t('shop.paid_lead_manual') : t('shop.paid_lead_physical')) : t('shop.paid_lead_digital') }}
          </p>

          <div v-if="o.has_physical && !o.delivery_data_received && o.bot_link" class="mt-8">
            <button type="button" class="inline-flex h-14 w-full sm:w-auto items-center justify-center gap-3 rounded-full bg-(--theme-color) px-7 text-base font-semibold text-white shadow-[0_12px_30px_-12px_#D1832C] hover:opacity-90 cursor-pointer" @click="goBot">
              <Icon name="simple-icons:telegram" class="w-5 h-5" /> {{ t('shop.to_telegram') }} <Icon name="heroicons:arrow-right" class="w-4 h-4" />
            </button>
            <p v-if="redirectIn && redirectIn > 0" class="mt-3 text-sm text-gray-400">{{ t('shop.auto_redirect', { s: redirectIn }) }}</p>
          </div>

          <div v-if="o.downloads.length" class="mt-10">
            <h3 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('shop.downloads') }}</h3>
            <ul class="mt-3 divide-y divide-gray-100 rounded-2xl border border-gray-100 overflow-hidden">
              <li v-for="d in o.downloads" :key="d.url" class="flex items-center gap-3 p-4">
                <span class="grid w-10 h-10 shrink-0 place-items-center rounded-xl bg-orange-50 text-(--theme-color)"><Icon name="heroicons:document-text" class="w-5 h-5" /></span>
                <div class="min-w-0 flex-1">
                  <p class="truncate text-sm font-semibold">{{ d.title }}</p>
                  <p class="text-xs text-gray-400">{{ t('shop.downloads_left', { n: d.left }) }}</p>
                </div>
                <a :href="d.url" class="inline-flex h-10 shrink-0 items-center gap-2 rounded-full bg-gray-900 px-4 text-sm font-semibold text-white hover:bg-black" @click="track('pdf_download', { order_id: o.number })">
                  <Icon name="heroicons:arrow-down-tray" class="w-4 h-4" /> <span class="hidden sm:inline">{{ t('shop.download') }}</span>
                </a>
              </li>
            </ul>
            <p class="mt-2 text-xs text-gray-400">{{ t('shop.downloads_bot') }}</p>
          </div>
        </div>

        <!-- Ожидание оплаты -->
        <div v-else class="grid gap-5 lg:grid-cols-[1fr_320px]">
          <!-- Режим заявок: оплаты на сайте нет, менеджер перезвонит -->
          <div v-if="o.mode === 'request'" class="rounded-3xl bg-white border border-gray-100 p-6 md:p-10">
            <span class="grid w-12 h-12 place-items-center rounded-full bg-(--theme-color) text-white shadow-[0_8px_24px_-8px_#D1832C]"><Icon name="heroicons:phone-arrow-down-left" class="w-6 h-6" /></span>
            <h2 class="mt-5 text-3xl md:text-4xl font-black uppercase leading-[1.05] tracking-tight">{{ t('shop.request_title', { n: o.number }) }}</h2>
            <p class="mt-4 max-w-xl text-gray-600 leading-relaxed">{{ t('shop.request_lead') }}</p>
            <p v-if="o.has_digital" class="mt-3 max-w-xl text-sm text-gray-500 leading-relaxed">{{ t('shop.request_lead_digital') }}</p>
          </div>

          <div v-else>
            <div class="mb-4 flex flex-wrap items-center gap-3">
              <span v-if="!expired" class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-xs font-semibold ring-1 ring-gray-100 tabular-nums">
                <Icon name="heroicons:clock" class="w-4 h-4 text-(--theme-color)" /> {{ t('shop.expires_in') }} {{ mm }}:{{ ss }}
              </span>
            </div>

            <div v-if="expired" class="grid place-items-center rounded-3xl border border-dashed border-(--theme-color)/50 bg-white px-6 py-14 text-center">
              <p class="text-lg font-semibold">{{ t('shop.expired') }}</p>
              <button type="button" class="mt-5 h-12 rounded-full bg-(--theme-color) px-7 font-semibold text-white hover:opacity-90 cursor-pointer" @click="refreshQr">{{ t('shop.refresh') }}</button>
            </div>

            <template v-else-if="o.pay">
              <div v-if="mobile" class="mb-5 grid gap-3">
                <p class="text-sm text-gray-500">{{ t('shop.mobile_hint') }}</p>
                <a :href="o.pay.click" class="flex h-14 items-center justify-between rounded-2xl bg-[#00aeef] px-5 font-semibold text-white" @click="track('pay_button_click', { provider: 'click' })">{{ t('shop.pay_in', { p: 'Click' }) }} <Icon name="heroicons:arrow-right" class="w-5 h-5" /></a>
                <a :href="o.pay.payme" class="flex h-14 items-center justify-between rounded-2xl bg-[#33cccc] px-5 font-semibold text-white" @click="track('pay_button_click', { provider: 'payme' })">{{ t('shop.pay_in', { p: 'Payme' }) }} <Icon name="heroicons:arrow-right" class="w-5 h-5" /></a>
                <div class="my-1 flex items-center gap-3 text-xs text-gray-400"><span class="h-px flex-1 bg-gray-200" />{{ t('shop.or_qr') }}<span class="h-px flex-1 bg-gray-200" /></div>
              </div>

              <div class="grid gap-4 sm:grid-cols-2">
                <figure v-for="b in brands" :key="b.id" class="relative overflow-hidden rounded-3xl bg-white p-5 border border-gray-100 shadow-xs">
                  <div class="flex items-center justify-between">
                    <span class="text-2xl font-black lowercase tracking-tighter" :style="{ color: b.color }">{{ b.id }}</span>
                    <span class="w-2 h-2 rounded-full" :style="{ background: b.color }" />
                  </div>
                  <div class="relative mx-auto mt-4 aspect-square w-full max-w-[240px]">
                    <img :src="`${base}/orders/${token}/qr/${b.id}?v=${qrVer}`" :alt="b.caption" width="240" height="240" class="w-full h-full" />
                    <span class="pointer-events-none absolute inset-x-2 top-2 h-[2px] rounded-full opacity-70" :style="{ background: b.color, boxShadow: `0 0 12px ${b.color}`, animation: 'shop-scan 3.2s ease-in-out infinite' }" />
                  </div>
                  <figcaption class="mt-4 text-center text-sm font-medium text-gray-600">{{ b.caption }}</figcaption>
                  <a v-if="!mobile" :href="b.href" target="_blank" rel="noopener" class="mt-2 block text-center text-xs text-gray-400 hover:text-gray-900 hover:underline">{{ t('shop.pay_in', { p: b.name }) }} ↗</a>
                </figure>
              </div>

              <p class="mt-5 flex items-center gap-2.5 text-sm text-gray-500" aria-live="polite">
                <span class="relative flex w-2.5 h-2.5">
                  <span class="absolute inline-flex w-full h-full animate-ping rounded-full bg-(--theme-color) opacity-60" />
                  <span class="relative inline-flex w-2.5 h-2.5 rounded-full bg-(--theme-color)" />
                </span>
                {{ t('shop.waiting') }}
              </p>
              <div v-if="o.fake_pay" class="mt-4 flex flex-wrap gap-2">
                <button v-for="p in ['click', 'payme']" :key="p" type="button" class="rounded-full border border-dashed border-gray-300 px-4 py-2 text-xs text-gray-500 hover:border-gray-500 cursor-pointer" @click="fakePay(p)">
                  {{ t('shop.fake_pay') }} ({{ p }})
                </button>
              </div>
            </template>
          </div>

          <aside class="h-fit rounded-3xl border border-gray-100 bg-white p-5">
            <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('shop.order_items') }}</h2>
            <ul class="mt-3 space-y-3">
              <li v-for="(i, k) in o.items" :key="k" class="flex justify-between gap-3 text-sm">
                <span class="min-w-0">
                  <span class="block font-semibold leading-snug">{{ i.title }}</span>
                  <span class="text-xs text-gray-400">{{ i.variant }}<template v-if="i.qty > 1"> × {{ i.qty }}</template></span>
                  <span v-if="i.discount_note" class="block text-[11px] font-semibold text-green-700">{{ i.discount_note }}</span>
                </span>
                <span class="shrink-0 text-right tabular-nums">
                  <span v-if="i.price_original" class="block text-[11px] text-gray-400 line-through">{{ money(i.price_original * i.qty) }}</span>
                  <span class="font-semibold">{{ money(i.price * i.qty) }}</span>
                </span>
              </li>
            </ul>
            <p v-if="o.savings > 0" class="mt-3 flex justify-between text-sm font-semibold text-green-700"><span>{{ t('shop.savings') }}</span><span class="tabular-nums">−{{ money(o.savings) }}</span></p>
            <div class="mt-4 flex items-baseline justify-between border-t border-gray-100 pt-3">
              <span class="text-sm">{{ t('shop.total') }}</span>
              <span class="text-2xl font-black tracking-tight tabular-nums">{{ money(o.total) }}</span>
            </div>
            <p v-if="o.has_physical" class="mt-2 text-xs text-gray-400">{{ t('shop.delivery_note') }}</p>
          </aside>
        </div>

        <!-- Телефоны менеджеров -->
        <div v-if="phones.length" class="mt-10 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-gray-200 pt-6 text-sm">
          <span class="text-gray-400">{{ t('shop.questions') }}</span>
          <a v-for="p in phones" :key="p" :href="telHref(p)" class="inline-flex items-center gap-1.5 font-semibold tabular-nums hover:text-(--theme-color)" @click="track('phone_click', { phone: p })">
            <Icon name="heroicons:phone" class="w-4 h-4 text-(--theme-color)" /> {{ p }}
          </a>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import type { ShopSettings } from '~/composables/useShop'

interface OrderView {
  number: number
  status: string
  paid: boolean
  expired: boolean
  expires_at: string
  total: number
  provider: 'click' | 'payme' | 'manual' | null
  mode: 'online' | 'request'
  has_physical: boolean
  has_digital: boolean
  delivery_data_received: boolean
  items: { title: string; variant: string; price: number; price_original: number | null; discount_note: string | null; qty: number; is_digital: boolean }[]
  savings: number
  pay: { click: string; payme: string } | null
  bot_link: string | null
  downloads: { title: string; url: string; expires_at: string; left: number }[]
  fake_pay: boolean
}

const route = useRoute()
const token = route.params.token as string
const { t } = useI18n()
const localePath = useLocalePath()
const money = useShopMoney()
const { base } = useShopApi()


const { data, refresh } = await useAsyncData(`shop-order-${token}`, () =>
  $fetch<OrderView>(`${base}/orders/${token}`).catch(() => null),
)
const { data: settings } = await useAsyncData('shop-settings', () => $fetch<ShopSettings>(`${base}/settings`))
const o = computed(() => data.value)
const phones = computed(() => settings.value?.phones ?? [])
const badge = computed(() => t(o.value?.mode === 'request' && !o.value.paid ? 'shop.request_badge' : 'shop.pay_badge'))
useSeoMeta({ title: () => badge.value, robots: 'noindex, nofollow' })

const now = ref(Date.now())
const mobile = ref(false)
const redirectIn = ref<number | null>(null)
const qrVer = ref(0)

const left = computed(() => (o.value ? Math.max(0, new Date(o.value.expires_at).getTime() - now.value) : 0))
const expired = computed(() => !!o.value && (o.value.expired || left.value === 0))
const mm = computed(() => String(Math.floor(left.value / 60000)).padStart(2, '0'))
const ss = computed(() => String(Math.floor((left.value % 60000) / 1000)).padStart(2, '0'))

const brands = computed(() => [
  { id: 'click', name: 'Click', color: '#00aeef', caption: t('shop.scan_click'), href: o.value?.pay?.click ?? '' },
  { id: 'payme', name: 'Payme', color: '#33cccc', caption: t('shop.scan_payme'), href: o.value?.pay?.payme ?? '' },
])

let tick: ReturnType<typeof setInterval> | undefined
let poll: ReturnType<typeof setInterval> | undefined

onMounted(() => {
  // окно корзины могло оставить блокировку прокрутки
  document.body.style.overflow = ''
  window.scrollTo(0, 0)
  mobile.value = window.matchMedia('(max-width: 767px), (pointer: coarse)').matches
  tick = setInterval(() => (now.value = Date.now()), 1000)
  // ожидание оплаты: опрос статуса каждые 4 с; после оплаты — ждём данных из бота
  poll = setInterval(async () => {
    const cur = o.value
    if (!cur || cur.status === 'cancelled') return
    if (!cur.paid) {
      const s = await $fetch<{ paid: boolean; expired: boolean }>(`${base}/orders/${token}/status`).catch(() => null)
      if (s?.paid) refresh()
      else if (s && s.expired !== cur.expired) data.value = { ...cur, expired: s.expired }
    } else if (cur.has_physical && !cur.delivery_data_received && Date.now() % 8000 < 4000) {
      refresh()
    }
  }, 4000)
})
onBeforeUnmount(() => {
  clearInterval(tick)
  clearInterval(poll)
})

// аналитика: показ QR и покупка (строго после подтверждения оплаты сервером)
let qrSent = false
watch(o, (cur) => {
  if (!import.meta.client || !cur) return
  if (!cur.paid && !cur.expired && cur.pay && !qrSent) {
    qrSent = true
    track('qr_shown', { order_id: cur.number })
  }
  if (cur.paid) {
    const key = `dxu_purchase_${token}`
    if (!localStorage.getItem(key)) {
      localStorage.setItem(key, '1')
      ecom('purchase', cur.items.map(i => ({ item_id: i.title, item_name: i.title, item_variant: i.variant, price: i.price, quantity: i.qty })), {
        transaction_id: String(cur.number), payment_type: cur.provider,
      })
      useShopCart().clear()
    }
    autoRedirect(cur)
  }
}, { immediate: true })

function goBot() {
  if (!o.value?.bot_link) return
  track('bot_click', { order_id: o.value.number })
  window.location.href = o.value.bot_link
}

// мобильный: автопереход в бот через 3 с (один раз)
function autoRedirect(cur: OrderView) {
  if (!cur.has_physical || cur.delivery_data_received || !mobile.value || !cur.bot_link || cur.provider === 'manual') return
  if (sessionStorage.getItem(`dxu_redirected_${token}`)) return
  sessionStorage.setItem(`dxu_redirected_${token}`, '1')
  redirectIn.value = 3
  const id = setInterval(() => {
    redirectIn.value = (redirectIn.value ?? 1) - 1
    if (redirectIn.value <= 0) {
      clearInterval(id)
      redirectIn.value = null
      goBot()
    }
  }, 1000)
}

async function refreshQr() {
  await $fetch(`${base}/orders/${token}/refresh`, { method: 'POST' })
  qrVer.value++
  await refresh()
}

async function fakePay(provider: string) {
  await $fetch(`${base}/orders/${token}/fake-pay`, { method: 'POST', body: { provider } })
  await refresh()
}
</script>
