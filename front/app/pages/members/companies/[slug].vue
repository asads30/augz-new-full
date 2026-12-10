<template>
  <div v-if="m">
    <RegistryHero active="companies" :crumb="l10n(m.short_name) || l10n(m.name)" />

    <section class="bg-gray-50 pb-16 md:pb-24">
      <div class="container mx-auto px-4 pt-6 md:pt-8">
        <!-- Шапка карточки: логотип, название и крупная плашка статуса -->
        <div class="flex flex-col gap-5 rounded-2xl border border-gray-100 bg-white p-5 shadow-xs md:flex-row md:items-center md:p-8">
          <RegistryLogoPlate :src="m.logo" :alt="l10n(m.short_name) || l10n(m.name)" size="card" />
          <div class="min-w-0 flex-1">
            <h1 class="text-2xl font-black leading-tight tracking-tight text-gray-900 md:text-3xl">{{ l10n(m.name) }}</h1>
            <p class="mt-2 text-sm text-gray-500">
              <span class="tabular-nums">{{ t('registry.inn') }} {{ m.inn }}</span>
              <span v-if="m.industry"> · <NuxtLink :to="localePath(`/members/companies/industry/${m.industry.code}`)" class="hover:text-(--theme-color) hover:underline">{{ l10n(m.industry.name) }}</NuxtLink></span>
              <span v-if="m.region"> · <NuxtLink :to="localePath(`/members/companies/region/${m.region.code}`)" class="hover:text-(--theme-color) hover:underline">{{ l10n(m.region.name) }}</NuxtLink></span>
            </p>
            <p v-if="m.council_member" class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-gray-900 px-3 py-1 text-xs font-semibold text-white">
              <Icon name="heroicons:star" class="h-3.5 w-3.5 text-(--theme-color)" />{{ t('registry.council') }}
            </p>
          </div>
          <div class="rounded-2xl px-5 py-4 md:min-w-64" :class="statusBox">
            <RegistryStatusBadge :status="m.status" />
            <p class="mt-2 font-mono text-base font-bold">{{ m.certificate_number }}</p>
            <p class="text-sm opacity-80">{{ validity }}</p>
          </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
          <div class="flex flex-col gap-6">
            <article v-if="l10n(m.description) || m.products?.length" class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs md:p-6">
              <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('registry.about_company') }}</h2>
              <p v-if="l10n(m.description)" class="mt-3 whitespace-pre-line leading-relaxed text-gray-700">{{ l10n(m.description) }}</p>
              <div v-if="m.products?.length" class="mt-4">
                <h3 class="text-sm font-semibold text-gray-900">{{ t('registry.products') }}</h3>
                <ul class="mt-2 flex flex-wrap gap-2">
                  <li v-for="p in m.products" :key="p" class="rounded-lg bg-gray-100 px-2.5 py-1 text-sm text-gray-700">{{ p }}</li>
                </ul>
              </div>
            </article>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs md:p-6">
              <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('registry.requisites') }}</h2>
              <dl class="mt-3 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                <template v-for="row in rows" :key="row.label">
                  <div>
                    <dt class="text-xs text-gray-400">{{ row.label }}</dt>
                    <dd class="text-sm text-gray-900">{{ row.value }}</dd>
                  </div>
                </template>
              </dl>
            </div>

            <div v-if="m.procurement_roles?.length || m.platforms?.length" class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs md:p-6">
              <div v-if="m.procurement_roles?.length">
                <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('registry.roles') }}</h2>
                <ul class="mt-2 flex flex-wrap gap-2">
                  <li v-for="r in m.procurement_roles" :key="r.code" class="rounded-lg bg-orange-50 px-2.5 py-1 text-sm font-semibold text-(--theme-color)">{{ l10n(r.name) }}</li>
                </ul>
              </div>
              <div v-if="m.platforms?.length" :class="m.procurement_roles?.length ? 'mt-5' : ''">
                <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('registry.platforms') }}</h2>
                <ul class="mt-2 flex flex-wrap gap-2">
                  <li v-for="p in m.platforms" :key="p.code" class="rounded-lg bg-gray-100 px-2.5 py-1 text-sm text-gray-700">{{ l10n(p.name) }}</li>
                </ul>
              </div>
            </div>

            <div v-if="m.certificates?.length" class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs md:p-6">
              <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('registry.certificates') }}</h2>
              <ul class="mt-3 divide-y divide-gray-100">
                <li v-for="(c, i) in m.certificates" :key="i" class="flex flex-wrap justify-between gap-2 py-2 text-sm">
                  <span class="font-semibold text-gray-900">{{ c.name }}<span v-if="c.number" class="font-normal text-gray-500"> · № {{ c.number }}</span></span>
                  <span v-if="c.valid_until" class="text-gray-500">{{ t('registry.valid_until', { date: registryDate(c.valid_until) }) }}</span>
                </li>
              </ul>
            </div>

            <RegistryReportForm subject="company" :slug="m.slug" />
          </div>

          <aside class="flex flex-col gap-6">
            <div v-if="m.contacts" class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs">
              <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('registry.contacts') }}</h2>
              <ul class="mt-3 flex flex-col gap-2.5 text-sm">
                <li v-if="m.contacts.phone"><a :href="`tel:${m.contacts.phone.replace(/[^\d+]/g, '')}`" class="inline-flex items-center gap-2 hover:text-(--theme-color)" data-track="off" @click="track('registry_contact_click', { kind: 'phone', slug: m.slug })"><Icon name="heroicons:phone" class="h-4 w-4 text-gray-400" />{{ m.contacts.phone }}</a></li>
                <li v-if="m.contacts.email"><a :href="`mailto:${m.contacts.email}`" class="inline-flex items-center gap-2 hover:text-(--theme-color)" data-track="off" @click="track('registry_contact_click', { kind: 'email', slug: m.slug })"><Icon name="heroicons:envelope" class="h-4 w-4 text-gray-400" />{{ m.contacts.email }}</a></li>
                <li v-if="m.contacts.website"><a :href="m.contacts.website" target="_blank" rel="noopener nofollow" class="inline-flex items-center gap-2 hover:text-(--theme-color) break-all" @click="track('registry_contact_click', { kind: 'website', slug: m.slug })"><Icon name="heroicons:globe-alt" class="h-4 w-4 shrink-0 text-gray-400" />{{ m.contacts.website.replace(/^https?:\/\//, '') }}</a></li>
                <li v-if="m.contacts.telegram"><a :href="tgUrl(m.contacts.telegram)" target="_blank" rel="noopener nofollow" class="inline-flex items-center gap-2 hover:text-(--theme-color)" data-track="off" @click="track('registry_contact_click', { kind: 'telegram', slug: m.slug })"><Icon name="heroicons:paper-airplane" class="h-4 w-4 text-gray-400" />{{ m.contacts.telegram }}</a></li>
              </ul>
            </div>
            <RegistryCertificateBlock :number="m.certificate_number" :badge-href="`/members/companies/${m.slug}`" />
          </aside>
        </div>

        <!-- Другие компании отрасли -->
        <div v-if="related.length" class="mt-12">
          <h2 class="mb-4 text-xl font-black uppercase tracking-tight">{{ t('registry.related') }}</h2>
          <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3 md:gap-4">
            <RegistryCompanyCard v-for="r in related" :key="r.slug" :item="r" />
          </div>
        </div>

        <NuxtLink :to="backPath" class="mt-10 inline-flex items-center gap-2 text-sm font-semibold text-gray-600 hover:text-gray-900">
          <Icon name="heroicons:arrow-left" class="h-4 w-4" />{{ t('registry.back') }}
        </NuxtLink>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import type { DictItem, L10n, MemberListItem } from '~/composables/useRegistry'

interface CompanyCard extends MemberListItem {
  legal_form: string | null
  industries_extra: DictItem[]
  okved: string | null
  legal_address: string | null
  founded_year: number | null
  employees: DictItem | null
  head: { name: string; position: string | null } | null
  description: L10n | null
  products: string[]
  procurement_roles: DictItem[]
  platforms: DictItem[]
  certificates: { name: string; number?: string; valid_until?: string }[]
  contacts: { phone?: string; email?: string; website?: string; telegram?: string } | null
  indexable: boolean
  updated_at: string | null
}

const { t, locale } = useI18n()
const l10n = useL10n()
const route = useRoute()
const localePath = useLocalePath()
const api = useRegistryApi()
const siteUrl = String(useRuntimeConfig().public.siteUrl).replace(/\/$/, '')
const back = useState<Record<string, string>>('registry-back', () => ({}))

const slug = String(route.params.slug)
const { data, error } = await useAsyncData(`registry-company-${slug}`, () => $fetch<{ data: CompanyCard; related: MemberListItem[] }>(`${api}/companies/${slug}`))
if (error.value || !data.value) throw createError({ statusCode: 404, statusMessage: 'Not found', fatal: true })

const m = computed(() => data.value?.data)
const related = computed(() => data.value?.related ?? [])
const backPath = computed(() => back.value.companies || localePath('/members/companies'))

const validity = computed(() => {
  const c = m.value!
  if (c.status === 'expired') return t('registry.expired_on', { date: registryDate(c.expires_at) })
  return c.expires_at ? t('registry.valid_until', { date: registryDate(c.expires_at) }) : ''
})
const statusBox = computed(() => (m.value?.status === 'active' ? 'bg-green-50 text-green-900' : 'bg-amber-50 text-amber-900'))

const rows = computed(() => {
  const c = m.value!
  return [
    { label: t('registry.membership_type'), value: l10n(c.membership_type?.name) },
    { label: t('registry.joined'), value: registryDate(c.joined_at) },
    { label: t('registry.expires'), value: registryDate(c.expires_at) },
    { label: t('registry.legal_form'), value: c.legal_form },
    { label: t('registry.inn'), value: c.inn },
    { label: t('registry.industry'), value: [l10n(c.industry?.name), ...c.industries_extra.map(i => l10n(i.name))].filter(Boolean).join(', ') },
    { label: t('registry.okved'), value: c.okved },
    { label: t('registry.region'), value: l10n(c.region?.name) },
    { label: t('registry.legal_address'), value: c.legal_address },
    { label: t('registry.founded'), value: c.founded_year },
    { label: t('registry.employees'), value: l10n(c.employees?.name) },
    { label: t('registry.head'), value: c.head ? [c.head.name, c.head.position].filter(Boolean).join(', ') : '' },
  ].filter(r => r.value) // пустые поля на сайте не показываются
})

const tgUrl = (v: string) => (v.startsWith('http') ? v : `https://t.me/${v.replace(/^@/, '')}`)

onMounted(() => track('registry_view', { type: 'company', slug }))

// SEO: «<Название> — член ассоциации участников госзакупок», Organization с memberOf
const name = computed(() => l10n(m.value?.name))
const title = computed(() => ({
  ru: `${name.value} — член ассоциации участников госзакупок`,
  uz: `${name.value} — davlat xaridlari ishtirokchilari uyushmasi a'zosi`,
  en: `${name.value} — member of the Public Procurement Participants Association`,
}[locale.value as 'ru'] ?? name.value))
const description = computed(() => {
  const c = m.value!
  const parts = [l10n(c.industry?.name), l10n(c.region?.name), `${t('registry.inn')} ${c.inn}`, `${t('registry.certificate')} ${c.certificate_number}`]
  return (l10n(c.description) || parts.filter(Boolean).join(' · ')).slice(0, 160)
})
useSeoMeta({
  title,
  description,
  ogTitle: title,
  ogDescription: description,
  ogImage: () => m.value?.logo || `${siteUrl}/og-default.jpg`,
  robots: () => (m.value?.indexable ? undefined : 'noindex, follow'),
})
const prefix = locale.value === 'ru' ? '' : `/${locale.value}`
useHead(() => ({
  script: [{
    key: 'ld-member',
    type: 'application/ld+json',
    innerHTML: JSON.stringify({
      '@context': 'https://schema.org',
      '@type': 'Organization',
      name: name.value,
      alternateName: l10n(m.value?.short_name) || undefined,
      url: `${siteUrl}${prefix}/members/companies/${slug}`,
      logo: m.value?.logo || undefined,
      taxID: m.value?.inn,
      description: l10n(m.value?.description) || undefined,
      address: m.value?.legal_address ? { '@type': 'PostalAddress', streetAddress: m.value.legal_address, addressCountry: 'UZ' } : undefined,
      telephone: m.value?.contacts?.phone,
      email: m.value?.contacts?.email,
      sameAs: m.value?.contacts?.website ? [m.value.contacts.website] : undefined,
      memberOf: {
        '@type': 'ProgramMembership',
        membershipNumber: m.value?.certificate_number,
        hostingOrganization: { '@id': `${siteUrl}/#organization` },
        validFrom: m.value?.joined_at,
        validThrough: m.value?.expires_at,
      },
    }),
  }],
}))
useRegistryBreadcrumbs([
  { name: t('registry.tab_companies'), path: '/members/companies' },
  { name: name.value, path: `/members/companies/${slug}` },
])
</script>
