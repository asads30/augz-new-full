/**
 * API отдаёт абсолютные адреса картинок с http:// (Laravel asset() со старым APP_URL).
 * На https-странице такие картинки браузер блокирует как mixed content,
 * а поисковики игнорируют http-URL в структурированных данных.
 * Поэтому все картинки из API пропускаем через этот помощник.
 */
export function imageUrl(url?: string | null): string {
  if (!url) return ''
  return url.replace(/^http:\/\//i, 'https://')
}
