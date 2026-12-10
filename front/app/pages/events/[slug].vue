<template>
  <div v-if="ev">
    <!-- Hero -->
    <section class="relative flex min-h-[320px] items-end overflow-hidden bg-gray-950 md:min-h-[420px]">
      <img v-if="ev.image" :src="ev.image" :alt="tx(ev.title)" class="absolute inset-0 h-full w-full object-cover opacity-40" fetchpriority="high" />
      <div class="absolute inset-0 bg-linear-to-t from-gray-950 via-gray-950/80 to-gray-950/40" />
      <div class="relative container mx-auto px-4 pb-10 pt-24 md:pb-14 md:pt-28">
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-xs text-white/50">
          <NuxtLink :to="localePath('/')" class="hover:text-white">{{ t('nav.home') }}</NuxtLink>
          <span>/</span>
          <NuxtLink :to="localePath('/events')" class="hover:text-white">{{ t('events_page.heading_1') }}</NuxtLink>
        </nav>
        <div class="flex flex-wrap gap-2">
          <span class="rounded-full bg-(--theme-color) px-3 py-1 text-xs font-bold text-white">{{ typeLabel(ev.type) }}</span>
          <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white"><Icon :name="formatIcon(ev.format)" class="h-3.5 w-3.5" />{{ formatLabel(ev.format) }}</span>
        </div>
        <h1 class="mt-4 max-w-4xl text-3xl font-black leading-tight text-white md:text-5xl">{{ tx(ev.title) }}</h1>
        <p class="mt-4 flex items-center gap-2 text-base text-white/80 md:text-lg"><Icon name="heroicons:calendar-days" class="h-5 w-5 text-(--theme-color)" />{{ when(ev) }} <span class="text-white/50">({{ t('events_page.tz_note') }})</span></p>
      </div>
    </section>

    <section class="section bg-gray-50">
      <div class="container mx-auto grid gap-8 px-4 lg:grid-cols-[1fr_400px] lg:gap-12">
        <div class="space-y-8">
          <p v-if="tx(ev.summary)" class="text-lg leading-relaxed text-gray-700">{{ tx(ev.summary) }}</p>

          <dl class="grid gap-4 rounded-2xl border border-gray-100 bg-white p-6 sm:grid-cols-2">
            <div>
              <dt class="text-xs font-bold uppercase tracking-wider text-gray-400">{{ t('events_page.when') }}</dt>
              <dd class="mt-1 font-semibold text-gray-900">{{ when(ev) }}</dd>
              <dd class="text-sm text-gray-500">{{ t('events_page.tz_note') }}</dd>
            </div>
            <div>
              <dt class="text-xs font-bold uppercase tracking-wider text-gray-400">{{ t('events_page.where') }}</dt>
              <dd v-if="ev.format !== 'online' && tx(ev.location)" class="mt-1 font-semibold text-gray-900">{{ tx(ev.location) }}</dd>
              <dd v-if="ev.format !== 'offline'" class="mt-1 text-sm text-gray-600">{{ t('events_page.online_place') }}</dd>
            </div>
          </dl>

          <div v-if="paragraphs.length">
            <h2 class="text-xl font-black uppercase tracking-tight text-gray-900">{{ t('events_page.about') }}</h2>
            <div class="mt-4 space-y-4 text-[15px] leading-relaxed text-gray-700">
              <p v-for="(p, i) in paragraphs" :key="i" class="whitespace-pre-line">{{ p }}</p>
            </div>
          </div>

          <div v-if="ev.speakers.length">
            <h2 class="text-xl font-black uppercase tracking-tight text-gray-900">{{ t('events_page.speakers') }}</h2>
            <ul class="mt-4 grid gap-4 sm:grid-cols-2">
              <li v-for="(s, i) in ev.speakers" :key="i" class="flex items-center gap-4 rounded-2xl border border-gray-100 bg-white p-4">
                <img v-if="s.photo" :src="s.photo" :alt="s.name" class="h-14 w-14 shrink-0 rounded-full object-cover" loading="lazy" />
                <span v-else class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-orange-50 text-lg font-bold text-(--theme-color)">{{ initials(s.name) }}</span>
                <div>
                  <p class="font-bold text-gray-900">{{ s.name }}</p>
                  <p v-if="tx(s.role)" class="text-sm text-gray-500">{{ tx(s.role) }}</p>
                </div>
              </li>
            </ul>
          </div>

          <NuxtLink :to="localePath('/events')" class="inline-flex items-center gap-1.5 text-sm font-semibold text-gray-600 hover:text-(--theme-color)">← {{ t('events_page.back') }}</NuxtLink>
        </div>

        <!-- Запись -->
        <aside id="register" class="lg:sticky lg:top-36 lg:self-start">
          <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
            <div class="flex items-baseline justify-between gap-3">
              <span class="text-2xl font-black text-gray-900">{{ price(ev.price) }}</span>
              <span v-if="ev.spots_left !== null && !ev.is_past" class="text-sm text-gray-500">{{ ev.registration === 'full' ? t('events_page.full') : t('events_page.spots_left', { n: ev.spots_left }) }}</span>
            </div>

            <!-- готово -->
            <div v-if="done" class="mt-5">
              <p class="flex items-center gap-2 text-lg font-bold text-green-700"><Icon name="heroicons:check-circle" class="h-6 w-6" />{{ t('events_page.ok_title') }}</p>
              <p class="mt-2 text-sm text-gray-600">{{ done.already ? t('events_page.ok_already') : t('events_page.ok_text') }}</p>
              <div v-if="done.online_url" class="mt-4 rounded-xl bg-orange-50 p-4 text-sm">
                <p class="font-semibold text-gray-900">{{ t('events_page.ok_link') }}</p>
                <a :href="done.online_url" target="_blank" rel="noopener" class="break-all text-(--theme-color) underline">{{ done.online_url }}</a>
              </div>
              <p class="mt-5 text-xs font-bold uppercase tracking-wider text-gray-400">{{ t('events_page.add_calendar') }}</p>
              <div class="mt-2 flex flex-col gap-2">
                <a :href="googleUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-800 hover:border-(--theme-color)"><Icon name="heroicons:calendar" class="h-4 w-4" />{{ t('events_page.google_calendar') }}</a>
                <a :href="icsUrl" class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-800 hover:border-(--theme-color)"><Icon name="heroicons:arrow-down-tray" class="h-4 w-4" />{{ t('events_page.ics') }}</a>
              </div>
            </div>

            <!-- прошло: запись вебинара -->
            <div v-else-if="ev.is_past" class="mt-5">
              <p class="font-semibold text-gray-900">{{ t('events_page.closed_past') }}</p>
              <a v-if="ev.recording_url" :href="ev.recording_url" target="_blank" rel="noopener" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-(--theme-color) px-5 py-3 font-semibold text-white hover:brightness-110"><Icon name="heroicons:play-circle" class="h-5 w-5" />{{ t('events_page.recording') }}</a>
            </div>

            <!-- запись закрыта -->
            <div v-else-if="ev.registration !== 'open'" class="mt-5">
              <p class="font-semibold text-gray-900">{{ t('events_page.closed_title') }}</p>
              <p class="mt-1 text-sm text-gray-600">{{ ev.registration === 'full' ? t('events_page.err_full') : ev.registration === 'disabled' ? t('events_page.closed_disabled') : t('events_page.err_closed') }}</p>
            </div>

            <!-- форма -->
            <form v-else class="mt-5 space-y-4" novalidate @submit.prevent="submit">
              <h2 class="text-base font-bold text-gray-900">{{ t('events_page.form_title') }}</h2>
              <label class="block">
                <span class="text-sm font-medium text-gray-700">{{ t('events_page.form_name') }}</span>
                <input v-model.trim="form.name" type="text" autocomplete="name" maxlength="120" class="mt-1 w-full rounded-lg border px-3 py-2.5 text-sm outline-none focus:border-(--theme-color)" :class="err.name ? 'border-red-400' : 'border-gray-200'" />
                <span v-if="err.name" class="mt-1 block text-xs text-red-600">{{ err.name }}</span>
              </label>
              <label class="block">
                <span class="text-sm font-medium text-gray-700">{{ t('events_page.form_phone') }}</span>
                <input v-model.trim="form.phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="+998 90 123 45 67" maxlength="20" class="mt-1 w-full rounded-lg border px-3 py-2.5 text-sm outline-none focus:border-(--theme-color)" :class="err.phone ? 'border-red-400' : 'border-gray-200'" />
                <span v-if="err.phone" class="mt-1 block text-xs text-red-600">{{ err.phone }}</span>
              </label>
              <label class="block">
                <span class="text-sm font-medium text-gray-700">{{ t('events_page.form_email') }}</span>
                <input v-model.trim="form.email" type="email" autocomplete="email" maxlength="190" class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-(--theme-color)" />
                <span class="mt-1 block text-xs text-gray-400">{{ t('events_page.form_email_hint') }}</span>
              </label>
              <label class="block">
                <span class="text-sm font-medium text-gray-700">{{ t('events_page.form_org') }} <span class="font-normal text-gray-400">— {{ t('events_page.form_org_hint') }}</span></span>
                <input v-model.trim="form.organization" type="text" autocomplete="organization" maxlength="190" class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-(--theme-color)" />
              </label>
              <!-- ловушка для ботов: людям не видна -->
              <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="absolute -left-[9999px] h-0 w-0 opacity-0" />
              <label class="flex items-start gap-2.5 text-sm text-gray-600">
                <input v-model="form.consent" type="checkbox" class="mt-0.5 h-4 w-4 shrink-0 accent-(--theme-color)" />
                <span>{{ t('events_page.form_consent') }} <NuxtLink :to="localePath('/privacy')" target="_blank" class="text-(--theme-color) underline">{{ t('events_page.form_privacy') }}</NuxtLink></span>
              </label>
              <span v-if="err.consent" class="block text-xs text-red-600">{{ err.consent }}</span>
              <p v-if="err.form" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ err.form }}</p>
              <button type="submit" :disabled="sending" class="w-full cursor-pointer rounded-lg bg-(--theme-color) px-5 py-3 font-semibold text-white transition hover:brightness-110 disabled:opacity-60">
                {{ sending ? t('events_page.form_sending') : t('events_page.form_submit') }}
              </button>
            </form>
          </div>
        </aside>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import type { EventItem } from '~/composables/useEvents'

const { t, locale } = useI18n()
const localePath = useLocalePath()
const route = useRoute()
const config = useRuntimeConfig()
const { when, price, typeLabel, formatLabel, formatIcon, tx } = useEventFormat()
const slug = String(route.params.slug)
const api = config.public.apiBase
const siteUrl = String(config.public.siteUrl).replace(/\/$/, '')

const { data, error, refresh } = await useFetch<{ data: EventItem }>(`${api}/events/${slug}`, { key: `event-${slug}` })
if (error.value || !data.value?.data) {
  throw createError({ statusCode: 404, statusMessage: 'Not found', fatal: true })
}
const ev = computed(() => data.value?.data ?? null)

const paragraphs = computed(() => tx(ev.value?.description).split(/\n\s*\n/).map(p => p.trim()).filter(Boolean))
const initials = (n: string) => n.split(/\s+/).slice(0, 2).map(w => w[0] ?? '').join('').toUpperCase()

// ── запись ──
const form = reactive({ name: '', phone: '', email: '', organization: '', consent: false, website: '' })
const err = reactive<{ name?: string; phone?: string; consent?: string; form?: string }>({})
const sending = ref(false)
const done = ref<{ already: boolean; online_url: string | null } | null>(null)

const phoneOk = (p: string) => { const d = p.replace(/\D/g, ''); return d.length === 9 || (d.length === 12 && d.startsWith('998')) }

async function submit() {
  Object.assign(err, { name: undefined, phone: undefined, consent: undefined, form: undefined })
  if (form.name.length < 2) err.name = t('events_page.err_name')
  if (!phoneOk(form.phone)) err.phone = t('events_page.err_phone')
  if (!form.consent) err.consent = t('events_page.err_consent')
  if (err.name || err.phone || err.consent) return
  sending.value = true
  try {
    const res = await $fetch<{ ok: boolean; already: boolean; online_url: string | null }>(`${api}/events/${slug}/register`, {
      method: 'POST',
      body: { ...form, email: form.email || null, organization: form.organization || null, locale: locale.value },
    })
    done.value = { already: res.already, online_url: res.online_url }
    track('event_register', { event: slug, type: ev.value?.type, already: res.already })
    refresh()
  } catch (e: any) {
    const code = e?.data?.code
    if (code === 'phone') err.phone = t('events_page.err_phone')
    else if (code === 'full') err.form = t('events_page.err_full')
    else if (code === 'closed' || code === 'disabled') err.form = t('events_page.err_closed')
    else err.form = t('events_page.err_generic')
  } finally {
    sending.value = false
  }
}

// ── календарь ──
const pageUrl = computed(() => `${siteUrl}${localePath(`/events/${slug}`)}`)
const utc = (iso: string) => new Date(iso).toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, '')
const endIso = computed(() => ev.value?.ends_at ?? new Date(new Date(ev.value!.starts_at).getTime() + 2 * 3600e3).toISOString())
const googleUrl = computed(() => {
  const e = ev.value!
  const p = new URLSearchParams({
    action: 'TEMPLATE',
    text: tx(e.title),
    dates: `${utc(e.starts_at)}/${utc(endIso.value)}`,
    details: [tx(e.summary), done.value?.online_url, pageUrl.value].filter(Boolean).join('\n\n'),
    location: e.format === 'offline' ? tx(e.location) : (done.value?.online_url || pageUrl.value),
  })
  return `https://calendar.google.com/calendar/render?${p.toString()}`
})
const icsUrl = computed(() => `${api}/events/${slug}/ics?lang=${locale.value}`)

// ── SEO ──
const title = computed(() => `${tx(ev.value?.title)} — ${locale.value === 'uz' ? 'DXIU' : 'АУГЗ'}`)
const description = computed(() => (tx(ev.value?.summary) || paragraphs.value[0] || '').slice(0, 160))
const image = computed(() => (ev.value?.image ?? `${siteUrl}/og-default.jpeg`).replace(/^http:\/\//i, 'https://'))
useSeoMeta({
  title: () => title.value,
  description: () => description.value,
  ogTitle: () => title.value,
  ogDescription: () => description.value,
  ogImage: () => image.value,
  ogType: 'website',
  twitterCard: 'summary_large_image',
})

const MODE = { online: 'OnlineEventAttendanceMode', offline: 'OfflineEventAttendanceMode', hybrid: 'MixedEventAttendanceMode' } as const
useHead(() => {
  const e = ev.value
  if (!e) return {}
  const place = { '@type': 'Place', name: tx(e.location) || 'АУГЗ', address: { '@type': 'PostalAddress', streetAddress: tx(e.location), addressLocality: 'Tashkent', addressCountry: 'UZ' } }
  const virtual = { '@type': 'VirtualLocation', url: pageUrl.value }
  return {
    script: [{
      key: 'ld-event',
      type: 'application/ld+json',
      innerHTML: JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'Event',
        name: tx(e.title),
        description: description.value,
        startDate: e.starts_at,
        endDate: endIso.value,
        eventStatus: 'https://schema.org/EventScheduled',
        eventAttendanceMode: `https://schema.org/${MODE[e.format]}`,
        location: e.format === 'online' ? virtual : e.format === 'offline' ? place : [place, virtual],
        image: [image.value],
        url: pageUrl.value,
        organizer: { '@type': 'Organization', name: 'Ассоциация участников государственных закупок Узбекистана (АУГЗ)', url: siteUrl },
        ...(e.speakers.length ? { performer: e.speakers.map(s => ({ '@type': 'Person', name: s.name })) } : {}),
        offers: {
          '@type': 'Offer',
          url: pageUrl.value,
          price: e.price ?? 0,
          priceCurrency: 'UZS',
          availability: `https://schema.org/${e.registration === 'full' ? 'SoldOut' : e.registration === 'open' ? 'InStock' : 'Discontinued'}`,
        },
      }),
    }],
  }
})
</script>
