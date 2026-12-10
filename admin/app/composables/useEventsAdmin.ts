// Мероприятия в админке: даты вводятся и показываются по Ташкенту (UTC+5, без перехода на летнее время).
export const EVENT_TYPES = [
  { label: 'Вебинар', value: 'webinar' },
  { label: 'Семинар', value: 'seminar' },
  { label: 'Обучение', value: 'training' },
  { label: 'Форум', value: 'forum' },
  { label: 'Встреча', value: 'meeting' },
]
export const EVENT_FORMATS = [
  { label: 'Онлайн', value: 'online' },
  { label: 'Очно', value: 'offline' },
  { label: 'Очно и онлайн', value: 'hybrid' },
]
export const REG_STATUSES = [
  { label: 'Новая', value: 'new', color: 'warning' },
  { label: 'Подтверждена', value: 'confirmed', color: 'info' },
  { label: 'Пришёл', value: 'attended', color: 'success' },
  { label: 'Отменена', value: 'cancelled', color: 'neutral' },
] as const

const OFFSET = 5 * 3600e3

/** ISO (UTC) → значение для <input type="datetime-local"> по Ташкенту */
export const toLocalInput = (iso?: string | null) => iso ? new Date(new Date(iso).getTime() + OFFSET).toISOString().slice(0, 16) : ''
/** значение datetime-local (Ташкент) → ISO с поясом для API */
export const fromLocalInput = (v?: string | null) => v ? `${v}:00+05:00` : null
/** «15.12.2026, 15:00» по Ташкенту */
export const fmtTashkent = (iso?: string | null) => iso
  ? new Intl.DateTimeFormat('ru-RU', { timeZone: 'Asia/Tashkent', day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(new Date(iso))
  : '—'
