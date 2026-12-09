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

  try {
    const res = await $fetch<{ data: NewsItem[] }>(
      `${apiBase}/news?per_page=200&sort=newest`,
    )

    // Новости существуют на трёх языках, поэтому в карту сайта кладём все три адреса.
    // API отдаёт картинки по http — для карты сайта и структурированных данных нужен https.
    return (res.data ?? []).flatMap((article) =>
      LOCALES.map((prefix) => ({
        loc: `${prefix}/news/${article.id}`,
        lastmod: article.published_at ?? undefined,
        changefreq: 'weekly' as const,
        priority: prefix === '' ? 0.8 : 0.6,
        images: article.image
          ? [{ loc: article.image.replace(/^http:\/\//i, 'https://'), title: `Article ${article.id}` }]
          : undefined,
      })),
    )
  } catch {
    return []
  }
})
