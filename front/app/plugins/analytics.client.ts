// Счётчики на всём сайте + сохранение UTM + просмотры при переходах без перезагрузки.
// ID берутся из админки (Настройки → Аналитика), GTM — ещё и из NUXT_PUBLIC_GTM_ID.
// Формат ID проверяется: в <script src> попадает только то, что похоже на настоящий ID.
// На localhost счётчики не грузятся (включить для проверки: localStorage.dxu_analytics_debug = '1').
const RE = { ga4: /^G-[A-Z0-9]{4,16}$/, ym: /^\d{5,12}$/, gtm: /^GTM-[A-Z0-9]{4,12}$/ }

function clean(v: unknown, re: RegExp) {
  const s = String(v ?? '').trim().toUpperCase()
  return re.test(s) ? s : ''
}

function load(src: string) {
  const s = document.createElement('script')
  s.async = true
  s.src = src
  document.head.appendChild(s)
}

export default defineNuxtPlugin((nuxtApp) => {
  const a = useSettings().value?.analytics ?? {}
  const gtm = clean(a.gtm_id, RE.gtm) || clean(useRuntimeConfig().public.gtmId, RE.gtm)
  const ga4 = clean(a.ga4_id, RE.ga4)
  const ym = Number(clean(a.ym_id, RE.ym)) || 0

  const local = /^(localhost|127\.0\.0\.1|\[::1\])$/.test(location.hostname)
  const enabled = !local || localStorage.getItem('dxu_analytics_debug') === '1'

  if (enabled && gtm) {
    window.dataLayer = window.dataLayer || []
    window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' })
    load(`https://www.googletagmanager.com/gtm.js?id=${gtm}`)
  }

  if (enabled && ga4) {
    // отдельный слой gaLayer: события для GTM (dataLayer) не попадают в GA4 второй раз
    const layer: unknown[] = ((window as any).gaLayer = (window as any).gaLayer || [])
    window.gtag = function () {
      // gtag.js ждёт именно объект arguments
      // eslint-disable-next-line prefer-rest-params
      layer.push(arguments)
    }
    window.gtag('js', new Date())
    // переходы внутри сайта GA4 считает сам (Enhanced measurement → «изменения в истории браузера»)
    window.gtag('config', ga4)
    load(`https://www.googletagmanager.com/gtag/js?id=${ga4}&l=gaLayer`)
  }

  if (enabled && ym) {
    const q = function () {
      // eslint-disable-next-line prefer-rest-params
      ;((q as any).a = (q as any).a || []).push(arguments)
    } as any
    q.l = Date.now()
    window.ym = window.ym || q
    window.__dxuYm = ym
    load('https://mc.yandex.ru/metrika/tag.js')
    // вебвизор выключен: он записывает, что вводят в формы (жалобы, телефоны) — это персональные данные
    window.ym(ym, 'init', { clickmap: true, trackLinks: true, accurateTrackBounce: true, webvisor: false })
  }

  // звонки, почта и Telegram по ссылкам на любой странице; ссылки с data-track="off" не считаются
  document.addEventListener('click', (e) => {
    const link = (e.target as Element | null)?.closest?.('a[href]') as HTMLAnchorElement | null
    if (!link || link.dataset.track === 'off') return
    const href = link.getAttribute('href') || ''
    if (href.startsWith('tel:')) track('phone_click')
    else if (href.startsWith('mailto:')) track('email_click')
    else if (/^https?:\/\/(t\.me|telegram\.me)\//i.test(href)) track('telegram_click')
  }, { capture: true })

  captureUtm()
  let first = true
  let prev = location.href
  nuxtApp.hook('page:finish', () => {
    captureUtm()
    if (first) {
      first = false
      return
    }
    // заголовок страницы обновляется чуть позже page:finish
    setTimeout(() => {
      const href = location.href
      if (href === prev) return
      track('virtual_pageview', { page_path: location.pathname, page_location: href, page_title: document.title })
      if (window.ym && window.__dxuYm) window.ym(window.__dxuYm, 'hit', href, { title: document.title, referer: prev })
      prev = href
    }, 100)
  })
})
