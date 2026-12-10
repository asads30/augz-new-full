// Реестр членов ассоциации и партнёров: типы, общие данные (справочники и счётчики) и мелкие помощники.

export type L10n = { ru: string; uz?: string; en?: string }
export type DictItem = { code: string; name: L10n }
export type MemberStatus = 'active' | 'expired' | 'suspended'

export interface RegistryMeta {
  dictionaries: Record<string, DictItem[]>
  counts: { companies: number; people: number; partners: number; regions: number; industries: number }
  /** действующие компании по отраслям / регионам: { код: число } */
  facets?: { industry: Record<string, number>; region: Record<string, number> }
  updated_at: string | null
  /** false — реестр ещё не запущен (REGISTRY_PUBLIC): страницы noindex */
  public?: boolean
}

export interface MemberListItem {
  type: 'company' | 'person'
  slug: string
  name: L10n
  region: DictItem | null
  status: MemberStatus
  certificate_number: string
  membership_type: DictItem | null
  joined_at: string | null
  expires_at: string | null
  council_member: boolean
  // юрлицо
  short_name?: L10n | null
  logo?: string | null
  inn?: string | null
  industry?: DictItem | null
  // физлицо
  photo?: string | null
  specialization?: DictItem | null
  certificates?: { name: string; number?: string; issuer?: string; year?: number; valid_until?: string }[]
}

export interface PartnerListItem {
  slug: string
  name: L10n
  logo: string
  partner_type: DictItem | null
  status: 'active' | 'expired'
  years: number[]
  latest: { kind: DictItem | null; year: number } | null
}

export function useRegistryApi() {
  const config = useRuntimeConfig()
  return `${config.public.apiBase}/registry`
}

/** Справочники и счётчики: один запрос на страницу, общий для шапки, фильтров и вкладок. */
export function useRegistryMeta() {
  const api = useRegistryApi()
  return useAsyncData('registry-meta', () => $fetch<RegistryMeta>(`${api}/meta`), { dedupe: 'defer' })
}

/** Текст на текущем языке с запасным русским (тексты об участниках бывают на одном языке). */
export function useL10n() {
  const { locale } = useI18n()
  return (v: L10n | null | undefined): string => {
    if (!v) return ''
    return (v as any)[locale.value] || v.ru || v.uz || v.en || ''
  }
}

/** 2026-12-10 → 10.12.2026 */
export function registryDate(iso: string | null | undefined): string {
  if (!iso) return ''
  const [y, m, d] = iso.slice(0, 10).split('-')
  return `${d}.${m}.${y}`
}

/** Инициалы для заглушки: «ООО «Ракам Софт»» → «РС», «Алишер Каримов» → «АК». */
export function registryInitials(name: string): string {
  const clean = name.replace(/["«»“”'‘’]/g, ' ').replace(/\b(ООО|АО|ЧП|ИП|MChJ|AJ|LLC|JSC|XK|QK)\b/gi, ' ')
  const words = clean.split(/\s+/).filter(w => /[\p{L}\d]/u.test(w))
  return words.slice(0, 2).map(w => w[0]!.toUpperCase()).join('') || '•'
}

/** Стабильный цвет фона заглушки по названию. */
export function registryColor(name: string): string {
  const palette = ['#D1832C', '#2563eb', '#0f766e', '#7c3aed', '#be123c', '#4d7c0f', '#0369a1', '#a16207']
  let h = 0
  for (const ch of name) h = (h * 31 + ch.charCodeAt(0)) >>> 0
  return palette[h % palette.length]!
}

/** Превью картинки (_sm), если сервер его сделал (растровые; SVG — как есть). */
export function registrySmall(url: string | null | undefined): string | null {
  if (!url) return null
  return url.includes('/storage/registry/') && /\.(webp|png)$/i.test(url) ? url.replace(/\.(webp|png)$/i, '_sm.$1') : url
}

/** Разметка BreadcrumbList: Главная → … (пути без языкового префикса). */
export function useRegistryBreadcrumbs(items: { name: string; path: string }[]) {
  const { t, locale } = useI18n()
  const siteUrl = String(useRuntimeConfig().public.siteUrl).replace(/\/$/, '')
  const prefix = locale.value === 'ru' ? '' : `/${locale.value}`
  useHead({
    script: [{
      key: 'ld-breadcrumbs',
      type: 'application/ld+json',
      innerHTML: JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'BreadcrumbList',
        itemListElement: [{ name: t('nav.home'), path: '' }, ...items].map((it, i) => ({
          '@type': 'ListItem', position: i + 1, name: it.name, item: `${siteUrl}${prefix}${it.path}` || siteUrl,
        })),
      }),
    }],
  })
}
