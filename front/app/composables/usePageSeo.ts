import { SEO } from '~~/i18n/seo'

/**
 * Title / description / Open Graph / Twitter для страницы на текущем языке.
 * og:url и canonical с языковым префиксом ставит app.vue.
 */
export function usePageSeo(page: keyof (typeof SEO)['ru'], opts: { robots?: string; image?: string } = {}) {
  const { locale } = useI18n()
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
}
