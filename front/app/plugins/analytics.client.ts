// GTM на всём сайте + сохранение UTM + виртуальные просмотры при переходах без перезагрузки.
export default defineNuxtPlugin((nuxtApp) => {
  const id = useRuntimeConfig().public.gtmId as string
  if (id) {
    window.dataLayer = window.dataLayer || []
    window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' })
    const s = document.createElement('script')
    s.async = true
    s.src = `https://www.googletagmanager.com/gtm.js?id=${id}`
    document.head.appendChild(s)
  }
  captureUtm()
  let first = true
  nuxtApp.hook('page:finish', () => {
    captureUtm()
    if (first) {
      first = false
      return
    }
    track('virtual_pageview', { page_path: location.pathname, page_location: location.href, page_title: document.title })
  })
})
