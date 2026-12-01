// События → dataLayer → GTM → GA4 + Яндекс Метрика (теги настраиваются в GTM без программиста).

declare global {
  interface Window { dataLayer?: unknown[] }
}

export function track(event: string, params: Record<string, unknown> = {}) {
  if (!import.meta.client) return
  window.dataLayer = window.dataLayer || []
  if ('ecommerce' in params) window.dataLayer.push({ ecommerce: null })
  window.dataLayer.push({ event, ...params })
}

export interface GaItem { item_id: string; item_name: string; item_variant?: string; item_category?: string; price: number; quantity: number }

export function ecom(event: string, items: GaItem[], extra: Record<string, unknown> = {}) {
  track(event, { ecommerce: { currency: 'UZS', value: items.reduce((s, i) => s + i.price * i.quantity, 0), items, ...extra } })
}

const UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term']
const UTM_STORE = 'dxu_utm'
const TTL = 30 * 86400_000

/** UTM и источник перехода хранятся 30 дней (последнее непустое касание). */
export function captureUtm() {
  try {
    const q = new URLSearchParams(location.search)
    const utm: Record<string, string> = {}
    for (const k of UTM_KEYS) {
      const v = q.get(k)
      if (v) utm[k] = v.slice(0, 200)
    }
    const ref = document.referrer && !document.referrer.startsWith(location.origin) ? document.referrer : ''
    if (Object.keys(utm).length || ref) localStorage.setItem(UTM_STORE, JSON.stringify({ utm, referrer: ref, at: Date.now() }))
  } catch {}
}

export function readUtm(): { utm: Record<string, string> | null; referrer: string | null } {
  const ga = (): Record<string, string> => {
    const m = document.cookie.match(/(?:^|; )_ga=GA\d\.\d\.([^;]+)/)
    return m ? { _ga: m[1]! } : {}
  }
  try {
    const raw = localStorage.getItem(UTM_STORE)
    if (!raw) return { utm: Object.keys(ga()).length ? ga() : null, referrer: null }
    const v = JSON.parse(raw)
    if (Date.now() - v.at > TTL) {
      localStorage.removeItem(UTM_STORE)
      return { utm: null, referrer: null }
    }
    return { utm: { ...v.utm, ...ga() }, referrer: v.referrer || null }
  } catch {
    return { utm: null, referrer: null }
  }
}
