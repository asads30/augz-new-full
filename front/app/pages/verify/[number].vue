<template>
  <!-- Сюда ведёт QR с бумажного свидетельства: короткий ответ по статусу + ссылка на карточку -->
  <section class="min-h-[60vh] bg-gray-50 py-10 md:py-16">
    <div class="container mx-auto max-w-xl px-4">
      <p class="text-xs font-bold uppercase tracking-widest text-(--theme-color)">{{ t('registry.verify_title') }}</p>
      <h1 class="mt-2 font-mono text-2xl font-black tracking-tight md:text-3xl">{{ t('registry.verify_number', { n: r?.number ?? number }) }}</h1>

      <div class="mt-6 rounded-2xl p-6 md:p-8" :class="box">
        <div class="flex items-start gap-3">
          <Icon :name="icon" class="h-8 w-8 shrink-0" />
          <div>
            <p class="text-lg font-bold leading-snug">{{ message }}</p>
            <p v-if="r?.found && r.name" class="mt-2 text-base">{{ l10n(r.name) }}</p>
            <p v-else-if="r?.found" class="mt-2 text-sm opacity-80">{{ t('registry.verify_hidden_name') }}</p>
          </div>
        </div>
        <NuxtLink v-if="r?.slug" :to="cardPath" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-white/80 px-4 py-2.5 text-sm font-semibold text-gray-900 hover:bg-white">
          {{ t('registry.open_card') }} →
        </NuxtLink>
      </div>

      <div class="mt-8 rounded-2xl border border-gray-100 bg-white p-4 shadow-xs">
        <RegistryCheckForm type="company" />
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { L10n } from '~/composables/useRegistry'

interface VerifyResult { found: boolean; number: string; status: string; type?: 'company' | 'person'; joined_at?: string | null; expires_at?: string | null; name?: L10n | null; slug?: string | null }

const { t } = useI18n()
const l10n = useL10n()
const route = useRoute()
const localePath = useLocalePath()
const api = useRegistryApi()
const number = String(route.params.number)

const { data: r } = await useAsyncData(`registry-verify-${number}`, () =>
  $fetch<VerifyResult>(`${api}/verify/${encodeURIComponent(number)}`).catch((e: any) => ({ found: false, number, status: e?.status === 429 ? 'too_many' : 'not_member' } as VerifyResult)))

onMounted(() => track('registry_check', { result: r.value?.status, kind: 'qr' }))

const message = computed(() => {
  const v = r.value
  if (!v) return ''
  if (v.status === 'active') return v.joined_at ? t('registry.check_active', { from: registryDate(v.joined_at), to: registryDate(v.expires_at) }) : t('registry.check_active_open', { to: registryDate(v.expires_at) })
  if (v.status === 'expired') return t('registry.check_expired', { date: registryDate(v.expires_at) })
  if (v.status === 'suspended') return t('registry.check_suspended')
  if (v.status === 'too_many') return t('registry.check_too_many')
  return t('registry.check_not_member')
})
const box = computed(() => {
  const s = r.value?.status
  if (s === 'active') return 'bg-green-50 text-green-900 ring-1 ring-green-200'
  if (s === 'expired' || s === 'suspended') return 'bg-amber-50 text-amber-900 ring-1 ring-amber-200'
  return 'bg-gray-100 text-gray-800 ring-1 ring-gray-200'
})
const icon = computed(() => (r.value?.status === 'active' ? 'heroicons:check-badge' : r.value?.status === 'expired' || r.value?.status === 'suspended' ? 'heroicons:exclamation-triangle' : 'heroicons:x-circle'))
const cardPath = computed(() => localePath(`/members/${r.value?.type === 'person' ? 'people' : 'companies'}/${r.value?.slug}`))

useSeoMeta({ title: () => `${t('registry.verify_number', { n: r.value?.number ?? number })} — ${t('registry.verify_title')}`, robots: 'noindex, follow' })
</script>
