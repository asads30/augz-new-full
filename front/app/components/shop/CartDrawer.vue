<template>
  <div v-if="open" class="fixed inset-0 z-[60]" role="dialog" aria-modal="true" :aria-label="t('shop.cart')">
    <div class="absolute inset-0 bg-gray-950/50 backdrop-blur-[2px]" @click="open = false" />
    <aside class="absolute inset-x-0 bottom-0 flex max-h-[92dvh] flex-col rounded-t-3xl bg-white sm:inset-y-0 sm:left-auto sm:right-0 sm:max-h-none sm:w-[440px] sm:rounded-none shop-drawer">
      <div class="mx-auto mt-2 h-1 w-10 rounded-full bg-gray-200 sm:hidden" />
      <header class="flex items-center gap-2 px-5 pb-3 pt-3 sm:pt-6">
        <button v-if="step === 'checkout'" type="button" class="-ml-2 grid w-9 h-9 place-items-center rounded-full hover:bg-gray-100 cursor-pointer" :aria-label="t('shop.back')" @click="step = 'cart'">
          <Icon name="heroicons:arrow-left" class="w-4 h-4" />
        </button>
        <h2 class="text-xl font-black uppercase tracking-tight">{{ step === 'cart' ? t('shop.cart') : t('shop.checkout') }}</h2>
        <span v-if="step === 'cart' && count" class="rounded-full bg-orange-50 px-2 py-0.5 text-xs font-bold text-(--theme-color) tabular-nums">{{ count }}</span>
        <button type="button" class="ml-auto grid w-10 h-10 place-items-center rounded-full hover:bg-gray-100 cursor-pointer" :aria-label="t('shop.close')" @click="open = false">
          <Icon name="heroicons:x-mark" class="w-5 h-5" />
        </button>
      </header>

      <div v-if="!lines.length" class="flex flex-1 flex-col items-center justify-center px-8 py-16 text-center">
        <span class="grid w-16 h-16 place-items-center rounded-full bg-orange-50 text-(--theme-color)"><Icon name="heroicons:shopping-bag" class="w-7 h-7" /></span>
        <p class="mt-4 text-lg font-bold">{{ t('shop.cart_empty') }}</p>
        <p class="mt-1 text-sm text-gray-400">{{ t('shop.cart_empty_hint') }}</p>
      </div>

      <template v-else-if="step === 'cart'">
        <ul class="flex-1 divide-y divide-gray-100 overflow-y-auto px-5">
          <li v-for="l in lines" :key="l.variantId" class="flex gap-3 py-4">
            <img :src="shopThumb(l.variant.image || l.product.images[0])" alt="" class="h-20 w-16 shrink-0 rounded-xl bg-gray-50" :class="l.product.kind === 'book' ? 'object-contain p-1' : 'object-cover'" />
            <div class="flex min-w-0 flex-1 flex-col">
              <p class="line-clamp-2 text-sm font-semibold leading-snug">{{ l.product.title[locale as 'ru'] || l.product.title.ru }}</p>
              <p class="mt-0.5 text-xs text-gray-400">{{ vLabel(l.variant, true) }}</p>
              <p v-for="n in notesOf(l.variantId)" :key="n" class="mt-0.5 inline-flex items-center gap-1 text-[11px] font-semibold text-green-700"><Icon name="heroicons:tag" class="w-3 h-3" /> {{ n }}</p>
              <div class="mt-auto flex items-center justify-between pt-2">
                <button v-if="l.variant.format === 'digital'" type="button" class="text-xs text-gray-400 hover:text-gray-900 hover:underline cursor-pointer" @click="cart.setQty(l.variantId, 0)">{{ t('shop.remove') }}</button>
                <div v-else class="flex items-center rounded-full border border-gray-200">
                  <button type="button" class="grid w-8 h-8 place-items-center cursor-pointer" aria-label="−" @click="cart.setQty(l.variantId, l.qty - 1)"><Icon name="heroicons:minus" class="w-3.5 h-3.5" /></button>
                  <span class="w-6 text-center text-sm font-semibold tabular-nums">{{ l.qty }}</span>
                  <button type="button" class="grid w-8 h-8 place-items-center cursor-pointer" aria-label="+" @click="cart.setQty(l.variantId, l.qty + 1)"><Icon name="heroicons:plus" class="w-3.5 h-3.5" /></button>
                </div>
                <span class="text-right tabular-nums">
                  <span v-if="lineTotal(l) < l.variant.price * l.qty" class="block text-[11px] text-gray-400 line-through">{{ money(l.variant.price * l.qty) }}</span>
                  <span class="text-sm font-bold">{{ money(lineTotal(l)) }}</span>
                </span>
              </div>
            </div>
          </li>
          <li v-for="u in pdfUpsells" :key="'pdf' + u.variant.id" class="flex items-center gap-3 py-3">
            <span class="grid w-10 h-10 shrink-0 place-items-center rounded-xl bg-green-50 text-green-700"><Icon name="heroicons:document-arrow-down" class="w-5 h-5" /></span>
            <p class="min-w-0 flex-1 text-xs leading-snug text-gray-600">{{ t('shop.pdf_upsell', { title: u.product.title[locale as 'ru'] || u.product.title.ru, price: money(u.price), old: money(u.variant.price) }) }}</p>
            <button type="button" class="shrink-0 rounded-full border border-green-600 px-3 py-1.5 text-xs font-semibold text-green-700 hover:bg-green-50 cursor-pointer" @click="cart.add(u.product, u.variant)">{{ t('shop.pdf_upsell_btn') }}</button>
          </li>
        </ul>
        <footer class="border-t border-gray-100 px-5 pt-4 pb-[max(20px,env(safe-area-inset-bottom))]">
          <div v-if="savings > 0" class="mb-1 flex items-baseline justify-between text-sm text-gray-500">
            <span>{{ t('shop.subtotal') }}</span><span class="tabular-nums line-through">{{ money(subtotal) }}</span>
          </div>
          <div v-if="savings > 0" class="mb-2 flex items-baseline justify-between text-sm font-semibold text-green-700">
            <span>{{ t('shop.savings') }}</span><span class="tabular-nums">−{{ money(savings) }}</span>
          </div>
          <div class="flex items-baseline justify-between">
            <span class="text-sm text-gray-500">{{ t('shop.total') }}</span>
            <span class="text-2xl font-black tracking-tight tabular-nums">{{ money(total) }}</span>
          </div>
          <p v-if="hasTimed" class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-gray-600"><Icon name="heroicons:clock" class="w-3.5 h-3.5" /> {{ t('shop.lead_time') }}</p>
          <p v-if="hasPhysical" class="mt-1 text-xs text-gray-400">{{ t('shop.delivery_note') }}</p>
          <button type="button" class="mt-4 h-12 w-full inline-flex items-center justify-center gap-2 rounded-full bg-(--theme-color) font-semibold text-white hover:opacity-90 cursor-pointer" @click="toCheckout">
            {{ t('shop.checkout') }} <Icon name="heroicons:arrow-right" class="w-4 h-4" />
          </button>
        </footer>
      </template>

      <form v-else class="flex flex-1 flex-col overflow-y-auto px-5 pb-[max(20px,env(safe-area-inset-bottom))]" @submit.prevent="submit">
        <div class="rounded-2xl bg-gray-50 p-4">
          <div v-for="l in lines" :key="l.variantId" class="flex justify-between gap-3 py-1 text-sm">
            <span class="min-w-0 truncate text-gray-600">{{ l.product.title[locale as 'ru'] || l.product.title.ru }}<template v-if="l.qty > 1"> × {{ l.qty }}</template></span>
            <span class="shrink-0 font-semibold tabular-nums">{{ money(lineTotal(l)) }}</span>
          </div>
          <div v-if="savings > 0" class="mt-1 flex justify-between text-sm font-semibold text-green-700">
            <span>{{ t('shop.savings') }}</span><span class="tabular-nums">−{{ money(savings) }}</span>
          </div>
          <div class="mt-2 flex justify-between border-t border-gray-200 pt-2 font-black">
            <span>{{ t('shop.total') }}</span><span class="tabular-nums">{{ money(total) }}</span>
          </div>
        </div>
        <p v-if="hasPhysical" class="mt-3 text-xs leading-snug text-gray-400">{{ deliveryText }}</p>

        <label for="shop-phone" class="mt-6 text-sm font-semibold">{{ t('shop.phone') }}</label>
        <input
          id="shop-phone"
          v-model="phone"
          inputmode="tel"
          autocomplete="tel"
          class="mt-2 w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-lg tracking-wide tabular-nums focus:outline-none focus:border-(--theme-color) transition-colors"
          placeholder="+998 90 123-45-67"
          @input="phone = maskUzPhone(($event.target as HTMLInputElement).value)"
          @focus="phone.length < 5 && (phone = '+998 ')"
        />
        <p class="mt-1.5 text-xs text-gray-400">{{ t(mode === 'online' ? 'shop.phone_hint' : 'shop.phone_hint_req') }}</p>

        <label class="mt-5 flex cursor-pointer gap-3 text-xs leading-snug text-gray-600">
          <input v-model="consent" type="checkbox" class="mt-0.5 w-5 h-5 shrink-0 accent-[#D1832C]" />
          <span>{{ t('shop.consent_1') }} <NuxtLink :to="localePath('/shop/offer')" target="_blank" class="text-(--theme-color) underline underline-offset-2">{{ t('shop.consent_offer') }}</NuxtLink> {{ t('shop.consent_2') }}</span>
        </label>

        <p v-if="err" class="mt-4 rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700" role="alert">{{ err }}</p>

        <div class="mt-auto pt-6">
          <button type="submit" :disabled="!consent || busy" class="h-12 w-full inline-flex items-center justify-center gap-2 rounded-full bg-(--theme-color) font-semibold text-white hover:opacity-90 disabled:opacity-40 cursor-pointer">
            {{ busy ? '…' : t(mode === 'online' ? 'shop.to_pay' : 'shop.to_request') }} <Icon v-if="!busy" name="heroicons:arrow-right" class="w-4 h-4" />
          </button>
        </div>
      </form>
    </aside>
  </div>
</template>

<script setup lang="ts">
import type { Quote, ShopProduct, ShopSettings, ShopVariant } from '~/composables/useShop'

const props = defineProps<{ products: ShopProduct[]; deliveryText: string }>()
const { t, locale } = useI18n()
const localePath = useLocalePath()
const money = useShopMoney()
const vLabel = useVariantLabel()
const cart = useShopCart()
const { open } = cart
const { base } = useShopApi()

const { step } = cart
const phone = ref('+998 ')
const consent = ref(false)
const busy = ref(false)
const err = ref('')

const lines = computed(() => cart.resolve(props.products))
const count = computed(() => lines.value.reduce((s, l) => s + l.qty, 0))
const subtotal = computed(() => lines.value.reduce((s, l) => s + l.qty * l.variant.price, 0))

// цены с акциями считает сервер (комплекты, PDF к печатной, опт)
const quote = useState<Quote | null>('shop-quote', () => null)
let quoteTimer: ReturnType<typeof setTimeout> | undefined
watch(() => lines.value.map(l => `${l.variantId}:${l.qty}`).join(','), (key) => {
  clearTimeout(quoteTimer)
  if (!key) return (quote.value = null)
  quoteTimer = setTimeout(async () => {
    quote.value = await $fetch<Quote>(`${base}/quote`, {
      method: 'POST', headers: { Accept: 'application/json' },
      body: { lines: lines.value.map(l => ({ variant_id: l.variantId, qty: l.qty })), locale: locale.value },
    }).catch(() => null)
  }, 200)
}, { immediate: true })

const total = computed(() => quote.value?.total ?? subtotal.value)
const savings = computed(() => Math.max(0, subtotal.value - total.value))
const lineTotal = (l: { variantId: number; qty: number; variant: { price: number } }) => {
  const rows = quote.value?.items.filter(i => i.variant_id === l.variantId)
  return rows?.length ? rows.reduce((s, i) => s + i.price * i.qty, 0) : l.variant.price * l.qty
}
const notesOf = (variantId: number) => [...new Set((quote.value?.items ?? []).filter(i => i.variant_id === variantId && i.discount_note).map(i => i.discount_note!))]

// «Добавьте PDF этой книги за полцены», если в корзине печатная без PDF
const shopPromo = useShopPromo()
const mode = useShopMode()
const pdfUpsells = computed(() => {
  const p = shopPromo.value?.pdf_with_print_percent ?? 0
  if (!p) return []
  const out: { product: ShopProduct; variant: ShopVariant; price: number }[] = []
  for (const l of lines.value) {
    if (l.variant.format !== 'print') continue
    const pdf = l.product.variants.find(v => v.format === 'digital' && v.language === l.variant.language && v.in_stock)
    if (!pdf || cart.lineOf(pdf.id) || l.product.variants.some(v => v.format === 'digital' && cart.lineOf(v.id))) continue
    if (!out.some(o => o.variant.id === pdf.id)) out.push({ product: l.product, variant: pdf, price: discounted(pdf.price, p) })
  }
  return out
})
const hasTimed = computed(() => lines.value.some(l => l.product.kind !== 'book'))
const hasPhysical = computed(() => lines.value.some(l => l.variant.format !== 'digital'))
const items = () => lines.value.map(l => gaItem(l.product, l.variant, l.qty))

watch(open, (v) => {
  if (import.meta.client) document.body.style.overflow = v ? 'hidden' : ''
  // открыли сразу на шаге оплаты (кнопка «Оформить» в карточке)
  if (v && step.value === 'checkout') ecom('begin_checkout', items())
  if (!v) {
    step.value = 'cart'
    err.value = ''
  } else {
    const saved = localStorage.getItem('dxu_phone')
    if (saved) phone.value = saved
  }
})

function toCheckout() {
  ecom('begin_checkout', items())
  step.value = 'checkout'
}

async function submit() {
  err.value = ''
  if (!uzPhoneComplete(phone.value)) return (err.value = t('shop.err_phone'))
  busy.value = true
  try {
    const { utm, referrer } = readUtm()
    const res = await $fetch<{ token: string }>(`${base}/orders`, {
      method: 'POST',
      headers: { Accept: 'application/json' },
      body: { lines: lines.value.map(l => ({ variant_id: l.variantId, qty: l.qty })), phone: phone.value, consent: true, locale: locale.value, utm, referrer },
    })
    localStorage.setItem('dxu_phone', phone.value)
    // в режиме заявок это ещё не оплата — для аналитики отдельное событие
    if (mode.value === 'online') ecom('add_payment_info', items())
    else track('shop_request', { value: total.value })
    open.value = false
    await navigateTo(localePath(`/shop/pay/${res.token}`))
  } catch (e: any) {
    const code = e?.data?.message
    err.value = code === 'out_of_stock' || code === 'variant_not_found' ? t('shop.err_stock')
      : code === 'too_many_orders' ? t('shop.err_spam')
      : code === 'bad_phone' ? t('shop.err_phone')
      : t('shop.err_generic')
  } finally {
    busy.value = false
  }
}
</script>
