import { defineEventHandler } from 'h3'

interface NewsItem {
  id: number
  published_at: string | null
  image: string | null
}

const LOCALES = ['', '/uz', '/en'] as const

export default defineEventHandler(async () => {
  const config = useRuntimeConfig()
  const apiBase = config.public.apiBase

  // реестр: карточки юрлиц, физлиц (только с согласием на индексацию) и партнёров — на трёх языках
  type SitemapRes = Record<'companies' | 'people' | 'partners', { slug: string; updated_at: string | null }[]> & { industries?: string[]; regions?: string[]; public?: boolean }
  const registry = await $fetch<SitemapRes>(`${apiBase}/registry/sitemap`)
    .then((r) => {
      if (r.public === false) return []
      // разделы реестра (пока реестр скрыт — REGISTRY_PUBLIC=false — их нет в карте сайта)
      const sections = ([['/members/companies', 0.9, 'daily'], ['/members/people', 0.8, 'weekly'], ['/partners', 0.8, 'monthly'], ['/verify', 0.5, 'yearly']] as const)
        .flatMap(([path, priority, changefreq]) => LOCALES.map(prefix => ({ loc: `${prefix}${path}`, priority, changefreq })))
      const base = { companies: '/members/companies', people: '/members/people', partners: '/partners' } as const
      const cards = (Object.keys(base) as (keyof typeof base)[]).flatMap(kind => (r[kind] ?? []).flatMap(item =>
        LOCALES.map(prefix => ({
          loc: `${prefix}${base[kind]}/${item.slug}`,
          lastmod: item.updated_at ?? undefined,
          changefreq: 'monthly' as const,
          priority: prefix === '' ? 0.6 : 0.5,
        }))))
      // страницы отраслей и регионов (только с действующими компаниями)
      const facets = ([['industry', r.industries ?? []], ['region', r.regions ?? []]] as const).flatMap(([kind, codes]) =>
        codes.flatMap(code => LOCALES.map(prefix => ({
          loc: `${prefix}/members/companies/${kind}/${code}`,
          changefreq: 'weekly' as const,
          priority: prefix === '' ? 0.6 : 0.5,
        }))))
      return [...sections, ...cards, ...facets]
    })
    .catch(() => [])

  // мероприятия: страницы событий на трёх языках (список /events карта сайта находит сама)
  const events = await $fetch<{ data: { slug: string; starts_at: string; is_past: boolean }[] }>(`${apiBase}/events?scope=all&limit=100`)
    .then(r => (r.data ?? []).flatMap(e => LOCALES.map(prefix => ({
      loc: `${prefix}/events/${e.slug}`,
      changefreq: e.is_past ? 'yearly' as const : 'weekly' as const,
      priority: e.is_past ? 0.4 : (prefix === '' ? 0.8 : 0.6),
    }))))
    .catch(() => [])

  try {
    const res = await $fetch<{ data: NewsItem[] }>(
      `${apiBase}/news?per_page=200&sort=newest`,
    )

    // Новости существуют на трёх языках, поэтому в карту сайта кладём все три адреса.
    // API отдаёт картинки по http — для карты сайта и структурированных данных нужен https.
    return [...registry, ...events, ...(res.data ?? []).flatMap((article) =>
      LOCALES.map((prefix) => ({
        loc: `${prefix}/news/${article.id}`,
        lastmod: article.published_at ?? undefined,
        changefreq: 'weekly' as const,
        priority: prefix === '' ? 0.8 : 0.6,
        images: article.image
          ? [{ loc: article.image.replace(/^http:\/\//i, 'https://'), title: `Article ${article.id}` }]
          : undefined,
      })),
    )]
  } catch {
    return [...registry, ...events]
  }
})
