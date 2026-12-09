// Магазин /shop: типы, загрузка каталога, корзина (localStorage), форматирование.

export type L10n = { ru: string; uz: string; en: string }

export interface ShopVariant {
  id: number
  format: 'print' | 'digital' | 'size' | 'design' | 'default'
  language: 'ru' | 'uz' | null
  label: L10n
  price: number
  image: string | null
  in_stock: boolean
}

export interface ShopProduct {
  id: number
  slug: string
  kind: 'book' | 'apparel' | 'merch'
  title: L10n
  description: L10n
  images: string[]
  in_stock: boolean
  variants: ShopVariant[]
}

export interface ShopBundle {
  id: string
  percent: number
  title: L10n
  description: L10n
  items: { slug: string; format?: string }[]
}

export interface ShopPromo {
  pdf_with_print_percent: number
  wholesale_tiers: { min: number; percent: number }[]
  bundles: ShopBundle[]
}

export interface QuoteItem {
  variant_id: number
  product_id: number
  title: string
  variant_label: string
  is_digital: boolean
  price: number
  price_original: number | null
  discount_note: string | null
  qty: number
}

export interface Quote { items: QuoteItem[]; subtotal: number; total: number; savings: number; offers: string[] }

/** Цена со скидкой, округлённая до 100 сум — как на сервере (Pricing::discounted). */
export const discounted = (price: number, percent: number) => (percent > 0 ? Math.round((price * (100 - percent)) / 100 / 100) * 100 : price)

export interface ShopSettings {
  promo?: ShopPromo
  phones: string[]
  telegram: string
  delivery_text: L10n
  pickup_address: L10n
  offer_text: L10n
  is_working_time: boolean
  bot_username: string
  /** request — заявка, менеджер перезванивает; online — оплата Click/Payme по QR */
  payment_mode?: 'online' | 'request'
  /** false — магазин ещё не запущен: noindex, нет в меню */
  public?: boolean
}

export interface CartLine { variantId: number; productId: number; qty: number }

const CART_KEY = 'dxu_shop_cart_v1'
/** Максимум штук одной позиции (опт и корпоративные заказы). */
export const SHOP_MAX_QTY = 100

export function useShopApi() {
  const config = useRuntimeConfig()
  const base = `${config.public.apiBase}/shop`
  return { base }
}

/** Превью-версия картинки (_sm), которую бэкенд создаёт при загрузке. */
export function shopThumb(url?: string | null) {
  return url ? url.replace(/\.(webp|jpg)$/, '_sm.$1') : ''
}

export function useShopMoney() {
  const { locale } = useI18n()
  return (n: number) => {
    const cur = locale.value === 'uz' ? "so'm" : locale.value === 'en' ? 'UZS' : 'сум'
    return `${n.toLocaleString('ru-RU').replace(/[  ,]/g, ' ')} ${cur}`
  }
}

/** Подпись варианта: «Печатная · RU», «PDF · UZ», «M», «DXIU». */
export function useVariantLabel() {
  const { t, locale } = useI18n()
  return (v: ShopVariant, long = false) => {
    const parts: string[] = []
    if (v.format === 'print') parts.push(t('shop.print'))
    if (v.format === 'digital') parts.push(long ? t('shop.digital_long') : t('shop.pdf'))
    if (v.language) parts.push(long ? t(`shop.lang_${v.language}_long`) : t(`shop.lang_${v.language}`))
    const label = v.label[locale.value as keyof L10n] || v.label.ru
    if (label) parts.push(label)
    return parts.join(' · ')
  }
}

export function useShopCart() {
  const lines = useState<CartLine[]>('shop-cart', () => [])
  const open = useState<boolean>('shop-cart-open', () => false)
  const bump = useState<number>('shop-cart-bump', () => 0)
  // шаг окна корзины общий: «Оформить» с карточки открывает сразу шаг оплаты
  const step = useState<'cart' | 'checkout'>('shop-cart-step', () => 'cart')
  const loaded = useState<boolean>('shop-cart-loaded', () => false)

  if (import.meta.client && !loaded.value) {
    loaded.value = true
    try {
      lines.value = JSON.parse(localStorage.getItem(CART_KEY) ?? '[]')
    } catch {}
    watch(lines, v => localStorage.setItem(CART_KEY, JSON.stringify(v)), { deep: true })
  }

  function add(p: ShopProduct, v: ShopVariant, qty = 1) {
    const n = v.format === 'digital' ? 1 : Math.max(1, Math.min(SHOP_MAX_QTY, qty))
    const ex = lines.value.find(l => l.variantId === v.id)
    if (ex) {
      if (v.format !== 'digital') ex.qty = Math.min(SHOP_MAX_QTY, ex.qty + n)
    } else {
      lines.value.push({ variantId: v.id, productId: p.id, qty: n })
    }
    bump.value++
  }
  function setQty(variantId: number, qty: number) {
    if (qty <= 0) lines.value = lines.value.filter(l => l.variantId !== variantId)
    else {
      const l = lines.value.find(x => x.variantId === variantId)
      if (l) l.qty = Math.min(SHOP_MAX_QTY, qty)
    }
  }
  function clear() {
    lines.value = []
  }
  function openCheckout() {
    step.value = 'checkout'
    open.value = true
  }
  const lineOf = (variantId: number) => lines.value.find(l => l.variantId === variantId)

  /** Строки корзины с актуальными ценами и наличием из свежего каталога. */
  function resolve(products: ShopProduct[]) {
    return lines.value
      .map((l) => {
        const product = products.find(p => p.id === l.productId)
        const variant = product?.variants.find(v => v.id === l.variantId)
        return product && variant && variant.in_stock ? { ...l, product, variant } : null
      })
      .filter(Boolean) as (CartLine & { product: ShopProduct; variant: ShopVariant })[]
  }

  return { lines, open, bump, step, add, setQty, clear, resolve, openCheckout, lineOf }
}

/** Маска +998 XX XXX-XX-XX */
export function maskUzPhone(raw: string) {
  let d = raw.replace(/\D/g, '')
  if (d.startsWith('998')) d = d.slice(3)
  d = d.slice(0, 9)
  let s = '+998'
  if (d.slice(0, 2)) s += ' ' + d.slice(0, 2)
  if (d.slice(2, 5)) s += ' ' + d.slice(2, 5)
  if (d.slice(5, 7)) s += '-' + d.slice(5, 7)
  if (d.slice(7, 9)) s += '-' + d.slice(7, 9)
  return s
}
export const uzPhoneComplete = (s: string) => s.replace(/\D/g, '').length === 12
export const telHref = (s: string) => 'tel:+' + s.replace(/\D/g, '')

/**
 * Выбор варианта товара: у книг — формат (печатная/PDF) × язык издания (RU/UZ),
 * у одежды — размер, у кружки — дизайн.
 */
export function useVariantSelection(p: ShopProduct) {
  const isBook = p.kind === 'book'
  // на узбекской версии сайта по умолчанию — узбекское издание (если есть в наличии)
  const { locale } = useI18n()
  const preferLang = locale.value === 'uz' ? 'uz' : 'ru'
  const first = p.variants.find(v => v.in_stock && (!v.language || v.language === preferLang))
    ?? p.variants.find(v => v.in_stock) ?? p.variants[0]!
  const format = ref<string>(first.format)
  const language = ref<string | null>(first.language)
  const variantId = ref<number>(first.id)

  const formats = computed(() => [...new Set(p.variants.map(v => v.format))])
  const languages = computed(() => [...new Set(p.variants.map(v => v.language).filter(Boolean))] as string[])

  const variant = computed<ShopVariant>(() => {
    if (isBook) {
      return p.variants.find(v => v.format === format.value && v.language === language.value)
        ?? p.variants.find(v => v.format === format.value)
        ?? first
    }
    return p.variants.find(v => v.id === variantId.value) ?? first
  })

  const image = computed(() => variant.value.image || p.images[0] || '')
  const allOut = computed(() => p.variants.every(v => !v.in_stock))
  const formatAvailable = (f: string) => p.variants.some(v => v.format === f && v.in_stock && (!language.value || v.language === language.value))
  const languageAvailable = (l: string) => p.variants.some(v => v.language === l && v.format === format.value && v.in_stock)

  return { isBook, format, language, variantId, formats, languages, variant, image, allOut, formatAvailable, languageAvailable }
}

export function gaItem(p: ShopProduct, v: ShopVariant, qty = 1): GaItem {
  return {
    item_id: `${p.slug}-${v.id}`,
    item_name: p.title.ru,
    item_variant: [v.format, v.language, v.label.ru].filter(Boolean).join(' '),
    item_category: p.kind,
    price: v.price,
    quantity: qty,
  }
}

/**
 * Количество в карточке: пока товара нет в корзине — локальное значение,
 * после добавления переключатель меняет количество прямо в корзине.
 */
export function useCardQty(variant: Ref<ShopVariant> | ComputedRef<ShopVariant>) {
  const cart = useShopCart()
  const local = ref(1)
  const inCart = computed(() => !!cart.lineOf(variant.value.id))
  const qty = computed({
    get: () => cart.lineOf(variant.value.id)?.qty ?? local.value,
    set: (v: number) => (inCart.value ? cart.setQty(variant.value.id, v) : (local.value = v)),
  })
  watch(() => variant.value.id, () => (local.value = 1))
  return { qty, inCart }
}

/** Настройки акций для корзины и окна товара (useNuxtData не подходит: на сайте включён purgeCachedData). */
export const useShopPromo = () => useState<ShopPromo | null>('shop-promo', () => null)
/** Режим оформления с бэкенда (SHOP_PAYMENT_MODE). Пока онлайн-оплата не подключена — заявка. */
export const useShopMode = () => useState<'online' | 'request'>('shop-mode', () => 'request')
