<template>
  <div v-if="m">
    <RegistryHero active="people" :crumb="l10n(m.name)" />

    <section class="bg-gray-50 pb-16 md:pb-24">
      <div class="container mx-auto px-4 pt-6 md:pt-8">
        <div class="flex flex-col items-center gap-5 rounded-2xl border border-gray-100 bg-white p-5 text-center shadow-xs md:flex-row md:p-8 md:text-left">
          <RegistryLogoPlate :src="m.photo" :alt="l10n(m.name)" size="avatar-lg" round class="!w-32 !h-32 md:!w-[200px] md:!h-[200px]" />
          <div class="min-w-0 flex-1">
            <h1 class="text-2xl font-black leading-tight tracking-tight text-gray-900 md:text-3xl">{{ l10n(m.name) }}</h1>
            <p v-if="m.specialization" class="mt-2 text-lg text-gray-700">{{ l10n(m.specialization.name) }}</p>
            <p class="mt-1 text-sm text-gray-500">
              <span v-if="m.region">{{ l10n(m.region.name) }}</span>
              <span v-if="m.experience_years"> · {{ t('registry.experience') }}: {{ t('registry.years', { n: m.experience_years }) }}</span>
            </p>
          </div>
          <div class="w-full rounded-2xl px-5 py-4 md:w-auto md:min-w-64" :class="m.status === 'active' ? 'bg-green-50 text-green-900' : 'bg-amber-50 text-amber-900'">
            <RegistryStatusBadge :status="m.status" />
            <p class="mt-2 font-mono text-base font-bold">{{ m.certificate_number }}</p>
            <p class="text-sm opacity-80">{{ validity }}</p>
          </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
          <div class="flex flex-col gap-6">
            <article v-if="l10n(m.about)" class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs md:p-6">
              <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('registry.about_person') }}</h2>
              <p class="mt-3 whitespace-pre-line leading-relaxed text-gray-700">{{ l10n(m.about) }}</p>
            </article>

            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs md:p-6">
              <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2">
                <div v-for="row in rows" :key="row.label">
                  <dt class="text-xs text-gray-400">{{ row.label }}</dt>
                  <dd class="text-sm text-gray-900">{{ row.value }}</dd>
                </div>
                <div v-if="m.workplace" class="sm:col-span-2">
                  <dt class="text-xs text-gray-400">{{ t('registry.workplace') }}</dt>
                  <dd class="text-sm text-gray-900">
                    <NuxtLink v-if="m.workplace.member" :to="localePath(`/members/companies/${m.workplace.member.slug}`)" class="font-semibold text-(--theme-color) hover:underline">{{ l10n(m.workplace.member.name) }}</NuxtLink>
                    <span v-else>{{ m.workplace.name }}</span>
                    <span v-if="m.workplace.position">, {{ m.workplace.position }}</span>
                  </dd>
                </div>
              </dl>
            </div>

            <div v-if="m.certificates?.length" class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs md:p-6">
              <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('registry.certificates') }}</h2>
              <ul class="mt-3 divide-y divide-gray-100">
                <li v-for="(c, i) in m.certificates" :key="i" class="flex flex-wrap justify-between gap-2 py-2 text-sm">
                  <span class="font-semibold text-gray-900">{{ c.name }}<span v-if="c.issuer && c.issuer !== '—'" class="font-normal text-gray-500"> · {{ c.issuer }}</span></span>
                  <span v-if="c.year" class="text-gray-500 tabular-nums">{{ c.year }}</span>
                </li>
              </ul>
            </div>

            <RegistryReportForm subject="person" :slug="m.slug" />
          </div>

          <aside class="flex flex-col gap-6">
            <div v-if="m.contacts" class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs">
              <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('registry.contacts') }}</h2>
              <ul class="mt-3 flex flex-col gap-2.5 text-sm">
                <li v-if="m.contacts.email"><a data-track="off" :href="`mailto:${m.contacts.email}`" class="inline-flex items-center gap-2 hover:text-(--theme-color)"><Icon name="heroicons:envelope" class="h-4 w-4 text-gray-400" />{{ m.contacts.email }}</a></li>
                <li v-if="m.contacts.telegram"><a data-track="off" :href="m.contacts.telegram.startsWith('http') ? m.contacts.telegram : `https://t.me/${m.contacts.telegram.replace(/^@/, '')}`" target="_blank" rel="noopener nofollow" class="inline-flex items-center gap-2 hover:text-(--theme-color)"><Icon name="heroicons:paper-airplane" class="h-4 w-4 text-gray-400" />{{ m.contacts.telegram }}</a></li>
                <li v-if="m.contacts.linkedin"><a :href="m.contacts.linkedin" target="_blank" rel="noopener nofollow" class="inline-flex items-center gap-2 hover:text-(--theme-color) break-all"><Icon name="heroicons:briefcase" class="h-4 w-4 shrink-0 text-gray-400" />LinkedIn</a></li>
              </ul>
            </div>
            <RegistryCertificateBlock :number="m.certificate_number" />
          </aside>
        </div>

        <NuxtLink :to="back.people || localePath('/members/people')" class="mt-10 inline-flex items-center gap-2 text-sm font-semibold text-gray-600 hover:text-gray-900">
          <Icon name="heroicons:arrow-left" class="h-4 w-4" />{{ t('registry.back') }}
        </NuxtLink>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import type { L10n, MemberListItem } from '~/composables/useRegistry'

interface PersonCard extends MemberListItem {
  about: L10n | null
  experience_years: number | null
  workplace: { name: string | null; position: string | null; member: { slug: string; name: L10n } | null } | null
  contacts: { email?: string; telegram?: string; linkedin?: string } | null
  indexable: boolean
}

const { t, locale } = useI18n()
const l10n = useL10n()
const route = useRoute()
const localePath = useLocalePath()
const api = useRegistryApi()
const siteUrl = String(useRuntimeConfig().public.siteUrl).replace(/\/$/, '')
const back = useState<Record<string, string>>('registry-back', () => ({}))

const slug = String(route.params.slug)
const { data, error } = await useAsyncData(`registry-person-${slug}`, () => $fetch<{ data: PersonCard }>(`${api}/people/${slug}`))
if (error.value || !data.value) throw createError({ statusCode: 404, statusMessage: 'Not found', fatal: true })
const m = computed(() => data.value?.data)

const validity = computed(() => {
  const c = m.value!
  if (c.status === 'expired') return t('registry.expired_on', { date: registryDate(c.expires_at) })
  return c.expires_at ? t('registry.valid_until', { date: registryDate(c.expires_at) }) : ''
})
const rows = computed(() => {
  const c = m.value!
  return [
    { label: t('registry.membership_type'), value: l10n(c.membership_type?.name) },
    { label: t('registry.joined'), value: registryDate(c.joined_at) },
    { label: t('registry.expires'), value: registryDate(c.expires_at) },
    { label: t('registry.specialization'), value: l10n(c.specialization?.name) },
    { label: t('registry.region'), value: l10n(c.region?.name) },
  ].filter(r => r.value)
})

onMounted(() => track('registry_view', { type: 'person', slug }))

// имя не попадает в поисковики, если человек не разрешил индексацию (галочка в согласии)
const name = computed(() => l10n(m.value?.name))
const title = computed(() => `${name.value} — ${l10n(m.value?.specialization?.name) || t('registry.title')} | ${locale.value === 'uz' ? 'DXIU' : locale.value === 'en' ? 'AUGZ' : 'АУГЗ'}`)
const description = computed(() => (l10n(m.value?.about) || `${t('registry.certificate')} ${m.value?.certificate_number}`).slice(0, 160))
useSeoMeta({
  title,
  description,
  ogTitle: title,
  ogDescription: description,
  robots: () => (m.value?.indexable ? undefined : 'noindex, nofollow'),
})
const prefix = locale.value === 'ru' ? '' : `/${locale.value}`
useHead(() => ({
  script: m.value?.indexable ? [{
    key: 'ld-member',
    type: 'application/ld+json',
    innerHTML: JSON.stringify({
      '@context': 'https://schema.org',
      '@type': 'Person',
      name: name.value,
      url: `${siteUrl}${prefix}/members/people/${slug}`,
      image: m.value?.photo || undefined,
      jobTitle: l10n(m.value?.specialization?.name) || undefined,
      memberOf: {
        '@type': 'ProgramMembership',
        membershipNumber: m.value?.certificate_number,
        hostingOrganization: { '@id': `${siteUrl}/#organization` },
        validFrom: m.value?.joined_at,
        validThrough: m.value?.expires_at,
      },
    }),
  }] : [],
}))
</script>
