// robots.txt: адрес sitemap из настроек; демо/стейджинг (NUXT_PUBLIC_NOINDEX=true) закрыт целиком.
// ИИ-краулеры (OAI-SearchBot, PerplexityBot, Claude-SearchBot, GPTBot…) подпадают под общее правило
// «User-agent: *» — отдельные группы не заводим, чтобы случайно не закрыть новых агентов.
export default defineEventHandler((event) => {
  const { siteUrl, noindex } = useRuntimeConfig().public as { siteUrl: string; noindex: boolean }
  const site = String(siteUrl).replace(/\/$/, '')
  setHeader(event, 'Content-Type', 'text/plain; charset=utf-8')
  if (noindex) return 'User-agent: *\nDisallow: /\n'
  return [
    'User-agent: *',
    'Allow: /',
    // личные страницы оплаты и служебные пути
    'Disallow: /shop/pay/',
    'Disallow: /uz/shop/pay/',
    'Disallow: /en/shop/pay/',
    'Disallow: /api/',
    '',
    `Sitemap: ${site}/sitemap_index.xml`,
    '',
    '# Краткое описание сайта для ИИ-ассистентов',
    `# ${site}/llms.txt`,
    '',
  ].join('\n')
})
