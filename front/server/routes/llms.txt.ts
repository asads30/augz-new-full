// /llms.txt (llmstxt.org): краткое, проверяемое описание ассоциации, разделов, магазина и свежих новостей
// для ИИ-ассистентов (ChatGPT, Perplexity, Claude, Gemini). Данные — из того же API, что и сайт.
interface L10n { ru: string; uz: string; en: string }

export default defineEventHandler(async (event) => {
  const cfg = useRuntimeConfig().public as { siteUrl: string; apiBase: string; noindex: boolean }
  const site = String(cfg.siteUrl).replace(/\/$/, '')
  const api = String(cfg.apiBase).replace(/\/$/, '')
  setHeader(event, 'Content-Type', 'text/markdown; charset=utf-8')
  setHeader(event, 'Cache-Control', 'public, max-age=3600')

  // магазин скрыт до запуска (SHOP_PUBLIC=false) — в llms.txt его не упоминаем
  const shopPublic = await $fetch<{ public?: boolean }>(`${api}/shop/settings`).then(s => s.public !== false).catch(() => false)
  // реестр скрыт до запуска (REGISTRY_PUBLIC=false) — тоже не упоминаем
  const registryPublic = await $fetch<{ public?: boolean }>(`${api}/registry/meta`).then(s => s.public === true).catch(() => false)
  const [products, news, settings, home] = await Promise.all([
    shopPublic ? $fetch<{ data: any[] }>(`${api}/shop/products`).then(r => r.data).catch(() => []) : Promise.resolve([]),
    $fetch<{ data: any[] }>(`${api}/news?per_page=10&sort=newest`).then(r => r.data).catch(() => []),
    $fetch<any>(`${api}/settings`).catch(() => ({})),
    $fetch<any>(`${api}/page/home`).catch(() => ({})),
  ])
  const upcomingEvents = await $fetch<{ data: any[] }>(`${api}/events?scope=upcoming&limit=10`).then(r => r.data).catch(() => [])
  const phone = settings?.contacts?.phone ?? '+998 55 503 12 21'
  const email = settings?.contacts?.email ?? 'info@augz.uz'
  const sum = (n: number) => `${n.toLocaleString('ru-RU').replace(/ /g, ' ')} UZS`
  const fmt = (v: any) => [v.format === 'print' ? 'печатная' : v.format === 'digital' ? 'PDF' : '', v.language?.toUpperCase(), v.label?.ru].filter(Boolean).join(', ')

  const lines: string[] = [
    '# АУГЗ — Ассоциация участников государственных закупок Узбекистана',
    '',
    '> Некоммерческая ассоциация (ННО «Davlat Xaridlari Ishtirokchilari Uyushmasi», DXIU) участников государственных закупок Узбекистана. Защищает интересы поставщиков и заказчиков, принимает жалобы на нарушения в тендерах, проводит обучение, публикует новости и аналитику госзакупок. Сайт на русском, узбекском (/uz) и английском (/en).',
    '',
    `Контакты: ${phone}, ${email}. Адрес: Ташкент, Мирабадский район, ул. Нукуса, 89. Пн–Пт 9:00–18:00.`,
    '',
    '## Основные разделы',
    `- [Об ассоциации](${site}/about): миссия, руководство, направления работы`,
    `- [Услуги](${site}/services): тендерный консалтинг, юридическое сопровождение, аналитика, обучение`,
    `- [Членство](${site}/membership): условия и порядок вступления`,
    ...(registryPublic ? [
      `- [Реестр членов — юридические лица](${site}/members/companies): действующие компании-члены, проверка по ИНН или номеру свидетельства`,
      `- [Реестр членов — физические лица](${site}/members/people): специалисты по закупкам, брокеры, юристы, эксперты`,
      `- [Партнёры](${site}/partners): организации, с которыми подписаны меморандумы и соглашения`,
      `- [Проверка свидетельства](${site}/verify): проверка подлинности свидетельства о членстве по номеру`,
    ] : []),
    `- [Подать жалобу](${site}/report): официальная форма жалобы на нарушения в госзакупках`,
    `- [Правила рассмотрения обращений](${site}/appeals-rules)`,
    `- [Торговые площадки](${site}/markets): каталог закупочных платформ Узбекистана`,
    `- [Нормативные документы](${site}/regulations): законы и постановления о госзакупках`,
    `- [Новости](${site}/news): новости и аналитика госзакупок`,
    `- [Мероприятия и вебинары](${site}/events): расписание вебинаров, семинаров и обучения, онлайн-запись`,
    `- [TenderZone](${site}/tenderzone): платформа для участников тендеров`,
    ...(shopPublic ? [`- [Магазин](${site}/shop): книги и мерч ассоциации`] : []),
    `- [Контакты](${site}/contacts)`,
    '',
  ]

  if (products.length) {
    lines.push('## Магазин: товары и цены', '', 'Заказ — заявкой на сайте или онлайн-оплатой (Click/Payme), PDF выдаётся после оплаты; печатные товары — доставка по Ташкенту (Яндекс Доставка), в регионы (CDEK Express, BTS) или самовывоз; доставка оплачивается отдельно.', '')
    for (const p of products) {
      const variants = p.variants.filter((v: any) => v.in_stock).map((v: any) => `${fmt(v)} — ${sum(v.price)}`).join('; ')
      lines.push(`- [${(p.title as L10n).ru}](${site}/shop#${p.slug}): ${variants || 'нет в наличии'}`)
    }
    lines.push('')
  }

  if (upcomingEvents.length) {
    lines.push('## Ближайшие мероприятия', '')
    const fmt = new Intl.DateTimeFormat('ru-RU', { timeZone: 'Asia/Tashkent', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' })
    const kind: Record<string, string> = { online: 'онлайн', offline: 'очно', hybrid: 'очно и онлайн' }
    for (const e of upcomingEvents) {
      const price = e.price ? `${Number(e.price).toLocaleString('ru-RU').replace(/\u00a0/g, ' ')} сум` : 'бесплатно'
      lines.push(`- [${e.title?.ru}](${site}/events/${e.slug}): ${fmt.format(new Date(e.starts_at))} (Ташкент), ${kind[e.format] ?? e.format}, ${price}`)
    }
    lines.push('')
  }

  // «Частые вопросы» с главной (админка → Страницы → Главная → Вопросы и ответы)
  const faq = (home?.content?.faq?.items ?? []) as Array<{ q?: L10n; a?: L10n }>
  const fill = (t: string) => t.replace(/\{phone\}/g, phone).replace(/\{email\}/g, email).replace(/\{telegram\}/g, settings?.contacts?.telegram ?? '')
  const qa = faq.map(f => ({ q: f.q?.ru?.trim(), a: f.a?.ru?.trim() })).filter(f => f.q && f.a)
  if (qa.length) {
    lines.push('## Частые вопросы', '')
    for (const f of qa) lines.push(`### ${f.q}`, '', fill(f.a!), '')
  }

  if (news.length) {
    lines.push('## Последние новости', '')
    for (const n of news) {
      const title = typeof n.title === 'object' ? n.title.ru : n.title
      const date = (n.published_at ?? '').slice(0, 10)
      lines.push(`- [${title}](${site}/news/${n.id})${date ? ` (${date})` : ''}`)
    }
    lines.push('')
  }

  lines.push('## Другие языки', `- O'zbekcha: ${site}/uz`, `- English: ${site}/en`, '')
  return lines.join('\n')
})
