<template>
  <Navbar/>
  <NuxtLayout>
    <NuxtPage />
  </NuxtLayout>
</template>

<script setup lang="ts">
const config = useRuntimeConfig()
const { locale } = useI18n()
const switchLocalePath = useSwitchLocalePath()

const siteUrl = String(config.public.siteUrl || 'https://dxu.uz').replace(/\/+$/, '')
const localeCodes = ['ru', 'uz', 'en'] as const
const ogLocales: Record<string, string> = { ru: 'ru_RU', uz: 'uz_UZ', en: 'en_US' }

const localeHref = (code: string) => {
  const path = switchLocalePath(code as (typeof localeCodes)[number]) || '/'
  return path === '/' ? `${siteUrl}/` : siteUrl + path.replace(/\/+$/, '')
}

useHead(() => ({
  htmlAttrs: { lang: locale.value },
  link: [
    { rel: 'canonical', href: localeHref(locale.value) },
    ...localeCodes.map(code => ({ rel: 'alternate', hreflang: code, href: localeHref(code) })),
    { rel: 'alternate', hreflang: 'x-default', href: localeHref('ru') },
  ],
  meta: [
    { property: 'og:locale', content: ogLocales[locale.value] ?? 'ru_RU' },
    { property: 'og:url', content: localeHref(locale.value) },
  ],
  script: [
    {
      type: 'application/ld+json',
      innerHTML: JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'Organization',
        name: 'АУГЗ — Ассоциация участников государственных закупок',
        alternateName: 'AUGZ',
        url: siteUrl,
        logo: `${siteUrl}/og-default.jpg`,
        contactPoint: {
          '@type': 'ContactPoint',
          telephone: '+998-55-503-12-21',
          email: 'info@augz.uz',
          contactType: 'customer service',
          availableLanguage: ['Russian', 'Uzbek'],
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
        sameAs: ['https://t.me/augz_uz'],
      }),
    },
  ],
}))
</script>
