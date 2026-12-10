<template>
  <div v-if="p">
    <RegistryHero active="partners" :crumb="l10n(p.name)" />

    <section class="bg-gray-50 pb-16 md:pb-24">
      <div class="container mx-auto px-4 pt-6 md:pt-8">
        <div class="flex flex-col gap-5 rounded-2xl border border-gray-100 bg-white p-5 shadow-xs md:flex-row md:items-center md:p-8">
          <RegistryLogoPlate :src="p.logo" :alt="l10n(p.name)" size="card" />
          <div class="min-w-0 flex-1">
            <h1 class="text-2xl font-black leading-tight tracking-tight text-gray-900 md:text-3xl">{{ l10n(p.name) }}</h1>
            <p class="mt-2 text-sm text-gray-500">
              <span v-if="p.partner_type">{{ l10n(p.partner_type.name) }}</span>
              <span v-if="p.country"> · {{ p.country }}</span>
            </p>
            <p v-if="p.status === 'expired'" class="mt-3 inline-block rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">{{ t('registry.cooperation_years', { years: yearsText }) }}</p>
            <a v-if="p.website" :href="p.website" target="_blank" rel="noopener" class="mt-3 flex items-center gap-1.5 text-sm font-semibold text-(--theme-color) hover:underline">
              <Icon name="heroicons:globe-alt" class="h-4 w-4" />{{ p.website.replace(/^https?:\/\//, '').replace(/\/$/, '') }}
            </a>
          </div>
        </div>

        <article v-if="l10n(p.about)" class="mt-6 rounded-2xl border border-gray-100 bg-white p-5 shadow-xs md:p-6">
          <p class="whitespace-pre-line leading-relaxed text-gray-700">{{ l10n(p.about) }}</p>
        </article>

        <h2 class="mb-4 mt-10 text-xl font-black uppercase tracking-tight">{{ t('registry.documents') }}</h2>
        <div class="grid gap-4 md:grid-cols-2">
          <article v-for="d in p.documents" :key="d.id" class="flex flex-col gap-3 rounded-2xl border border-gray-100 bg-white p-5 shadow-xs">
            <div class="flex items-start justify-between gap-3">
              <div>
                <h3 class="font-bold text-gray-900">{{ l10n(d.kind?.name) }}<span v-if="d.number" class="font-normal text-gray-500"> · {{ t('registry.doc_no', { n: d.number }) }}</span></h3>
                <p class="mt-1 text-sm text-gray-500">
                  {{ t('registry.signed', { date: registryDate(d.signed_at) }) }}<span v-if="d.valid_until"> · {{ t('registry.doc_valid_until', { date: registryDate(d.valid_until) }) }}</span>
                </p>
              </div>
              <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold" :class="d.status === 'active' ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700'">
                {{ d.status === 'active' ? t('registry.doc_active') : t('registry.doc_expired') }}
              </span>
            </div>
            <p class="text-sm leading-relaxed text-gray-700"><span class="font-semibold">{{ t('registry.subject') }}:</span> {{ l10n(d.subject) }}</p>
            <img v-if="d.photo" :src="d.photo" :alt="l10n(p.name)" loading="lazy" class="aspect-video w-full rounded-xl object-cover" />
            <div v-if="d.scan_url || d.news_url" class="mt-auto flex flex-wrap gap-4 text-sm">
              <a v-if="d.scan_url" :href="d.scan_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 font-semibold text-(--theme-color) hover:underline"><Icon name="heroicons:document-arrow-down" class="h-4 w-4" />{{ t('registry.scan') }}</a>
              <a v-if="d.news_url" :href="d.news_url" class="inline-flex items-center gap-1.5 font-semibold text-(--theme-color) hover:underline"><Icon name="heroicons:newspaper" class="h-4 w-4" />{{ t('registry.news') }}</a>
            </div>
          </article>
        </div>

        <div class="mt-10 flex flex-wrap items-center justify-between gap-4">
          <NuxtLink :to="localePath('/partners')" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-600 hover:text-gray-900">
            <Icon name="heroicons:arrow-left" class="h-4 w-4" />{{ t('registry.back_partners') }}
          </NuxtLink>
          <RegistryReportForm subject="partner" :slug="p.slug" />
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import type { DictItem, L10n, PartnerListItem } from '~/composables/useRegistry'

interface PartnerCard extends PartnerListItem {
  country: string | null
  about: L10n | null
  website: string | null
  documents: { id: number; kind: DictItem | null; number: string | null; signed_at: string; valid_until: string | null; subject: L10n; status: 'active' | 'expired'; photo: string | null; news_url: string | null; scan_url: string | null }[]
}

const { t, locale } = useI18n()
const l10n = useL10n()
const route = useRoute()
const localePath = useLocalePath()
const api = useRegistryApi()
const siteUrl = String(useRuntimeConfig().public.siteUrl).replace(/\/$/, '')

const slug = String(route.params.slug)
const { data, error } = await useAsyncData(`registry-partner-${slug}`, () => $fetch<{ data: PartnerCard }>(`${api}/partners/${slug}`))
if (error.value || !data.value) throw createError({ statusCode: 404, statusMessage: 'Not found', fatal: true })
const p = computed(() => data.value?.data)
const yearsText = computed(() => {
  const y = p.value?.years ?? []
  return y.length === 2 && y[0] !== y[1] ? `${y[0]}–${y[1]}` : String(y[0] ?? '')
})

const name = computed(() => l10n(p.value?.name))
const title = computed(() => `${name.value} — ${t('registry.partners_title').toLowerCase()} | ${locale.value === 'uz' ? 'DXIU' : locale.value === 'en' ? 'AUGZ' : 'АУГЗ'}`)
const description = computed(() => (l10n(p.value?.about) || l10n(p.value?.documents[0]?.subject) || name.value).slice(0, 160))
useSeoMeta({ title, description, ogTitle: title, ogDescription: description, ogImage: () => p.value?.logo })
const prefix = locale.value === 'ru' ? '' : `/${locale.value}`
useHead(() => ({
  script: [{
    key: 'ld-partner',
    type: 'application/ld+json',
    innerHTML: JSON.stringify({
      '@context': 'https://schema.org',
      '@type': 'Organization',
      name: name.value,
      url: p.value?.website || `${siteUrl}${prefix}/partners/${slug}`,
      logo: p.value?.logo,
      description: l10n(p.value?.about) || undefined,
      sameAs: p.value?.website ? [p.value.website] : undefined,
      // партнёрство с ассоциацией — через подписанные документы
      subjectOf: p.value?.documents.map(d => ({
        '@type': 'DigitalDocument',
        name: [l10n(d.kind?.name), d.number ? `№ ${d.number}` : ''].filter(Boolean).join(' '),
        dateCreated: d.signed_at,
        expires: d.valid_until || undefined,
        description: l10n(d.subject),
        about: [{ '@id': `${siteUrl}/#organization` }, { '@type': 'Organization', name: name.value }],
      })),
    }),
  }],
}))
useRegistryBreadcrumbs([
  { name: t('registry.tab_partners'), path: '/partners' },
  { name: name.value, path: `/partners/${slug}` },
])
</script>
