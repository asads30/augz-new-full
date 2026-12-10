// Админка реестра: справочники, загрузка файлов, подписи статусов.

export type L10n = { ru: string; uz?: string; en?: string }
export interface DictRow { id: number; kind: string; code: string; name: L10n; sort_order: number; is_active: boolean }

export const REGISTRY_STATUSES = [
  { value: 'active', label: 'Действующий', color: 'success' },
  { value: 'expired', label: 'Истёк', color: 'warning' },
  { value: 'suspended', label: 'Приостановлен', color: 'warning' },
  { value: 'excluded', label: 'Исключён', color: 'error' },
  { value: 'draft', label: 'Черновик', color: 'neutral' },
] as const

export const DICT_KINDS: Record<string, string> = {
  region: 'Регионы',
  industry: 'Отрасли',
  specialization: 'Специализации физлиц',
  membership_type: 'Типы членства',
  procurement_role: 'Роли в закупках',
  platform: 'Площадки',
  partner_type: 'Типы партнёров',
  document_kind: 'Виды документов',
  person_certificate: 'Сертификаты физлиц (для фильтра)',
  employees: 'Число сотрудников',
}

export function statusMeta(s: string) {
  return REGISTRY_STATUSES.find(x => x.value === s) ?? { value: s, label: s, color: 'neutral' as const }
}

/** Справочники: [{value, label}] по виду. Один запрос на сессию страницы. */
export function useRegistryDicts() {
  const { apiFetch } = useApi()
  const req = useAsyncData('admin-registry-dicts', () => apiFetch<{ data: DictRow[] }>('/admin/registry/dictionaries'), { dedupe: 'defer' })
  const { data, refresh } = req
  const options = (kind: string, withInactive = false) =>
    (data.value?.data ?? []).filter(d => d.kind === kind && (withInactive || d.is_active)).map(d => ({ value: d.code, label: d.name.ru }))
  const label = (kind: string, code?: string | null) => (code ? (data.value?.data ?? []).find(d => d.kind === kind && d.code === code)?.name.ru ?? code : '')
  // ready: дождаться загрузки (await dicts.ready), если страница строит из справочников своё состояние
  return { data, refresh, options, label, ready: req.then(() => undefined) }
}

/** multipart-загрузка в API админки (Bearer). */
export function useRegistryUpload() {
  const config = useRuntimeConfig()
  const token = useCookie('admin_token')
  return async <T = any>(path: string, file: File, extra: Record<string, string> = {}): Promise<T> => {
    const fd = new FormData()
    fd.append('file', file)
    for (const [k, v] of Object.entries(extra)) fd.append(k, v)
    return $fetch<T>(`${config.public.apiBase}${path}`, { method: 'POST', body: fd, headers: { Authorization: `Bearer ${token.value}`, Accept: 'application/json' } })
  }
}

/** Файл из API с токеном: без filename — открыть во вкладке (согласие, скан), с filename — скачать (Excel). */
export function useRegistryDownload() {
  const config = useRuntimeConfig()
  const token = useCookie('admin_token')
  return async (path: string, filename?: string) => {
    const blob = await $fetch<Blob>(`${config.public.apiBase}${path}`, { headers: { Authorization: `Bearer ${token.value}` }, responseType: 'blob' })
    const url = URL.createObjectURL(blob)
    if (filename) {
      const a = document.createElement('a')
      a.href = url
      a.download = filename
      a.click()
    } else {
      window.open(url, '_blank')
    }
    setTimeout(() => URL.revokeObjectURL(url), 60_000)
  }
}

export function apiError(e: any, fallback = 'Ошибка сохранения'): string {
  const errors = e?.data?.errors
  if (errors) return Object.values(errors).flat().join(' ')
  return e?.data?.message ?? fallback
}

export function fmtDate(iso?: string | null) {
  if (!iso) return '—'
  const [y, m, d] = iso.slice(0, 10).split('-')
  return `${d}.${m}.${y}`
}
