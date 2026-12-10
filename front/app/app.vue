<template>
  <Navbar/>
  <NuxtLayout>
    <NuxtPage />
  </NuxtLayout>
</template>

<script setup lang="ts">
const config = useRuntimeConfig()
const siteUrl = String(config.public.siteUrl).replace(/\/$/, '')
const settings = useSettings()
const { locale } = useI18n()
const route = useRoute()

// <html lang>, hreflang ru/uz/en/x-default и og:locale — на всех страницах сайта
const i18nHead = useLocaleHead({ dir: true, lang: true, seo: true })

// canonical — текущий адрес с языковым префиксом, без query (?utm=…, ?page=…)
const canonical = computed(() => `${siteUrl}${route.path === '/' ? '' : route.path.replace(/\/$/, '')}` || siteUrl)

const orgName = {
  ru: 'Ассоциация участников государственных закупок (АУГЗ)',
  uz: "Davlat xaridlari ishtirokchilari uyushmasi (DXIU)",
  en: 'Association of Public Procurement Participants (AUGZ)',
}

useHead(() => ({
  htmlAttrs: { lang: i18nHead.value.htmlAttrs?.lang ?? locale.value, dir: 'ltr' },
  link: [
    ...(i18nHead.value.link ?? []).filter((l: any) => l.rel !== 'canonical'),
    { key: 'canonical', rel: 'canonical', href: canonical.value },
  ],
  meta: [
    ...(i18nHead.value.meta ?? []),
    // значения по умолчанию; страницы переопределяют og:title/og:image через useSeoMeta
    { key: 'og:url', property: 'og:url', content: canonical.value },
    { key: 'og:site_name', property: 'og:site_name', content: locale.value === 'ru' ? 'АУГЗ' : locale.value === 'uz' ? 'DXIU' : 'AUGZ' },
    { key: 'og:type', property: 'og:type', content: 'website' },
    { key: 'og:image', property: 'og:image', content: `${siteUrl}/og-default.jpg` },
    { key: 'twitter:card', name: 'twitter:card', content: 'summary_large_image' },
    // демо-стенд не должен попадать в поиск как дубль боевого сайта
    ...(config.public.noindex ? [{ key: 'robots', name: 'robots', content: 'noindex, nofollow' }] : []),
  ],
  script: [
    {
      key: 'ld-org',
      type: 'application/ld+json',
      innerHTML: JSON.stringify([
        {
          '@context': 'https://schema.org',
          '@type': ['Organization', 'NGO'],
          '@id': `${siteUrl}/#organization`,
          name: orgName[locale.value as 'ru'] ?? orgName.ru,
          alternateName: ['АУГЗ', 'AUGZ', 'DXIU', 'Davlat Xaridlari Ishtirokchilari Uyushmasi'],
          legalName: 'ННО «Davlat Xaridlari Ishtirokchilari Uyushmasi»',
          url: siteUrl,
          logo: { '@type': 'ImageObject', url: `${siteUrl}/logos/main/ru.png`, width: 827, height: 784 },
          image: `${siteUrl}/og-default.jpg`,
          description: 'Некоммерческая ассоциация участников государственных закупок Узбекистана: защита интересов поставщиков, обучение, аналитика, рассмотрение жалоб.',
          areaServed: { '@type': 'Country', name: 'Uzbekistan' },
          knowsAbout: [
            'Государственные закупки', 'Тендеры', 'Жалобы на нарушения в закупках', 'Закон о государственных закупках Республики Узбекистан',
            'Davlat xaridlari', 'Tenderlar', 'Public procurement', 'Procurement compliance', 'Uzbekistan',
          ],
          contactPoint: {
            '@type': 'ContactPoint',
            telephone: settings.value?.contacts?.phone?.replace(/\s/g, '') || '+998555031221',
            email: settings.value?.contacts?.email || 'info@augz.uz',
            contactType: 'customer service',
            availableLanguage: ['Russian', 'Uzbek', 'English'],
            hoursAvailable: {
              '@type': 'OpeningHoursSpecification',
              dayOfWeek: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
              opens: '09:00',
              closes: '18:00',
            },
          },
          address: {
            '@type': 'PostalAddress',
            streetAddress: 'ул. Нукуса, 89',
            addressLocality: 'Ташкент',
            addressRegion: 'Мирабадский район',
            postalCode: '100000',
            addressCountry: 'UZ',
          },
          // все соцсети из админки (Настройки → Соцсети) — ИИ-поиск сверяет по ним, что это одна организация
          sameAs: [...new Set([
            settings.value?.contacts?.telegram_url || 'https://t.me/uzbtender',
            ...((settings.value?.socials ?? []) as { url?: string }[]).map(s => s.url).filter((u): u is string => !!u && /^https?:\/\//.test(u)),
          ])],
        },
        {
          '@context': 'https://schema.org',
          '@type': 'WebSite',
          '@id': `${siteUrl}/#website`,
          url: siteUrl,
          name: 'АУГЗ / DXIU',
          inLanguage: ['ru', 'uz', 'en'],
          publisher: { '@id': `${siteUrl}/#organization` },
        },
      ]),
    },
  ],
}))
</script>
