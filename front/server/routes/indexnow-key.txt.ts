// Файл ключа IndexNow (https://www.indexnow.org): поисковики проверяют, что запросы на переобход шлёт владелец сайта.
// Сам ключ выдаёт back (/api/seo/indexnow-key), отправка — back/app/Services/Seo/IndexNow.php.
export default defineEventHandler(async (event) => {
  const api = String(useRuntimeConfig().public.apiBase).replace(/\/$/, '')
  const key = await $fetch<string>(`${api}/seo/indexnow-key`, { responseType: 'text' }).catch(() => '')
  if (!/^[a-f0-9]{8,128}$/.test(String(key).trim())) throw createError({ statusCode: 404 })
  setHeader(event, 'Content-Type', 'text/plain; charset=utf-8')
  setHeader(event, 'Cache-Control', 'public, max-age=86400')
  return String(key).trim()
})
