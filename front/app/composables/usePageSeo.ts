import { SEO } from '~~/i18n/seo'

const HOME = { ru: 'Главная', uz: 'Bosh sahifa', en: 'Home' } as const

/**
 * Title / description / Open Graph / Twitter для страницы на текущем языке
 * + BreadcrumbList (Главная → страница) для поиска и ИИ-ассистентов.
 * og:url и canonical с языковым префиксом ставит app.vue.
 */
export function usePageSeo(page: keyof (typeof SEO)['ru'], opts: { robots?: string; image?: string } = {}) {
  const { locale } = useI18n()
  const route = useRoute()
  const localePath = useLocalePath()
  const siteUrl = String(useRuntimeConfig().public.siteUrl).replace(/\/$/, '')
  const m = computed(() => (SEO[locale.value as 'ru'] ?? SEO.ru)[page])
  useSeoMeta({
    title: () => m.value.title,
    description: () => m.value.description,
    ogTitle: () => m.value.title,
    ogDescription: () => m.value.description,
    twitterTitle: () => m.value.title,
    twitterDescription: () => m.value.description,
    ...(opts.image ? { ogImage: opts.image } : {}),
    ...(opts.robots ? { robots: opts.robots } : {}),
  })
  if (page === 'home') return
  useHead(() => ({
    script: [{
      key: 'ld-breadcrumb',
      type: 'application/ld+json',
      innerHTML: JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'BreadcrumbList',
        itemListElement: [
          { '@type': 'ListItem', position: 1, name: HOME[locale.value as 'ru'] ?? HOME.ru, item: `${siteUrl}${localePath('/') === '/' ? '' : localePath('/')}` },
          { '@type': 'ListItem', position: 2, name: m.value.title.split(' — ')[0], item: `${siteUrl}${route.path.replace(/\/$/, '')}` },
        ],
      }),
    }],
  }))
}
