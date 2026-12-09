// Общие помощники раздела «Магазин» в админке

export const SHOP_STATUS: Record<string, { label: string; color: 'neutral' | 'warning' | 'primary' | 'info' | 'secondary' | 'success' | 'error' }> = {
  unpaid:             { label: 'Не оплачен',            color: 'neutral' },
  paid_awaiting_data: { label: 'Оплачен, ждём данные',  color: 'warning' },
  new:                { label: 'Новый',                 color: 'primary' },
  shipped:            { label: 'Передан в доставку',    color: 'info' },
  ready_for_pickup:   { label: 'Готов к выдаче',        color: 'secondary' },
  completed:          { label: 'Выполнен',              color: 'success' },
  cancelled:          { label: 'Отменён',               color: 'error' },
}

export const SHOP_METHOD: Record<string, string> = { tashkent: 'Доставка по Ташкенту', region: 'Доставка в регион', pickup: 'Самовывоз' }

export const shopSum = (n: number) => `${(n ?? 0).toLocaleString('ru-RU').replace(/[  ,]/g, ' ')} сум`

export const shopDate = (s?: string | null) =>
  s ? new Date(s).toLocaleString('ru-RU', { timeZone: 'Asia/Tashkent', day: '2-digit', month: '2-digit', year: '2-digit', hour: '2-digit', minute: '2-digit' }) : '—'

export const shopPhone = (p?: string | null) => {
  if (!p) return '—'
  const d = p.replace(/\D/g, '')
  return d.length === 12 ? `+${d.slice(0, 3)} ${d.slice(3, 5)} ${d.slice(5, 8)}-${d.slice(8, 10)}-${d.slice(10)}` : p
}

export function variantName(v: { format: string; language?: string | null; label?: string }) {
  const f: Record<string, string> = { print: 'Печатная', digital: 'PDF' }
  return [f[v.format], v.language?.toUpperCase(), v.label].filter(Boolean).join(' · ') || '—'
}

/** Роль текущего пользователя: admin — всё, manager — только заказы. */
export function useShopRole() {
  const role = useState<string | null>('shop_role', () => null)
  const mode = useState<'online' | 'request' | null>('shop_payment_mode', () => null)
  const { apiFetch } = useApi()
  if (role.value === null && import.meta.client) {
    apiFetch<{ role: string; payment_mode: 'online' | 'request' }>('/admin/shop/me')
      .then((r) => { role.value = r.role; mode.value = r.payment_mode })
      .catch(() => (role.value = 'admin'))
  }
  return computed(() => role.value ?? 'admin')
}

/** Режим оформления на сайте (SHOP_PAYMENT_MODE): request — заявки, online — Click/Payme. */
export function useShopPaymentMode() {
  useShopRole()
  const mode = useState<'online' | 'request' | null>('shop_payment_mode', () => null)
  return computed(() => mode.value ?? 'request')
}

export const shopProvider = (p?: string | null) => ({ click: 'Click', payme: 'Payme', manual: 'менеджеру (вручную)' } as Record<string, string>)[p ?? ''] ?? '—'
