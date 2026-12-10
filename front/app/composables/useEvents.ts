// Мероприятия и вебинары: типы и форматирование. Время всегда показываем по Ташкенту —
// одинаково на сервере и в браузере (иначе SSR и гидратация разойдутся).
export interface L10nText { ru: string; uz?: string | null; en?: string | null }
export interface EventItem {
  id: number
  slug: string
  title: L10nText
  summary: L10nText | null
  description: L10nText | null
  type: 'webinar' | 'seminar' | 'training' | 'forum' | 'meeting'
  format: 'online' | 'offline' | 'hybrid'
  starts_at: string
  ends_at: string | null
  location: L10nText | null
  image: string | null
  speakers: { name: string; role?: L10nText | null; photo?: string | null }[]
  price: number | null
  capacity: number | null
  spots_left: number | null
  is_past: boolean
  registration: 'open' | 'disabled' | 'closed' | 'full'
  recording_url: string | null
  has_online_link: boolean
}

const TZ = 'Asia/Tashkent'
const UZ_MONTHS = ['yanvar', 'fevral', 'mart', 'aprel', 'may', 'iyun', 'iyul', 'avgust', 'sentabr', 'oktabr', 'noyabr', 'dekabr']
const UZ_MONTHS_SHORT = ['yan', 'fev', 'mar', 'apr', 'may', 'iyn', 'iyl', 'avg', 'sen', 'okt', 'noy', 'dek']
const UZ_WEEKDAYS = ['yak', 'dush', 'sesh', 'chor', 'pay', 'jum', 'shan']
const INTL: Record<string, string> = { ru: 'ru-RU', uz: 'uz-Latn-UZ', en: 'en-GB' }

export function useEventFormat() {
  const { locale, t } = useI18n()
  const intl = computed(() => INTL[locale.value] ?? 'ru-RU')

  const parts = (iso: string) => {
    const d = new Date(iso)
    const time = new Intl.DateTimeFormat('ru-RU', { timeZone: TZ, hour: '2-digit', minute: '2-digit' }).format(d)
    if (locale.value === 'uz') {
      // в ICU браузеров и Node нет узбекских месяцев («2026 M12 15») — собираем сами
      const n = Object.fromEntries(new Intl.DateTimeFormat('en-US', { timeZone: TZ, year: 'numeric', month: 'numeric', day: 'numeric', weekday: 'short' })
        .formatToParts(d).map(p => [p.type, p.value]))
      const m = Number(n.month) - 1
      const wd = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(n.weekday ?? '')
      return { day: n.day, month: UZ_MONTHS_SHORT[m], weekday: UZ_WEEKDAYS[wd] ?? '', time, date: `${n.day}-${UZ_MONTHS[m]}, ${n.year}` }
    }
    const get = (o: Intl.DateTimeFormatOptions) => new Intl.DateTimeFormat(intl.value, { timeZone: TZ, ...o }).format(d)
    return {
      day: get({ day: 'numeric' }),
      month: get({ month: 'short' }).replace('.', ''),
      weekday: get({ weekday: 'short' }),
      time,
      date: get({ day: 'numeric', month: 'long', year: 'numeric' }),
    }
  }

  /** «15 декабря 2026, 15:00–17:00» */
  const when = (e: Pick<EventItem, 'starts_at' | 'ends_at'>) => {
    const s = parts(e.starts_at)
    const end = e.ends_at ? parts(e.ends_at) : null
    const sameDay = end && end.date === s.date
    return `${s.date}, ${s.time}${end ? (sameDay ? `–${end.time}` : ` — ${end.date}, ${end.time}`) : ''}`
  }

  const price = (p: number | null) => p ? t('events_page.price', { price: p.toLocaleString('ru-RU').replace(/ /g, ' ') }) : t('events_page.free')
  const typeLabel = (type: string) => t(`events_page.types.${type}`)
  const formatLabel = (f: string) => t(`events_page.formats.${f}`)
  const formatIcon = (f: string) => f === 'online' ? 'heroicons:video-camera' : f === 'hybrid' ? 'heroicons:signal' : 'heroicons:map-pin'

  /** Текст на текущем языке; пустой перевод — русский вариант. */
  const tx = (f?: L10nText | null) => String((f?.[locale.value as 'ru'] || f?.ru) ?? '').trim()

  return { parts, when, price, typeLabel, formatLabel, formatIcon, tx }
}
