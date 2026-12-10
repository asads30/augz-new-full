<template>
  <!-- Проверка членства: юрлицо — ИНН или номер, физлицо — только номер. Ответ сразу под полем. -->
  <div>
    <form class="flex flex-col gap-2 sm:flex-row" @submit.prevent="check">
      <label class="sr-only" :for="id">{{ placeholder }}</label>
      <input
        :id="id"
        v-model="q"
        type="text"
        inputmode="text"
        autocomplete="off"
        :placeholder="placeholder"
        class="flex-1 rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm focus:border-(--theme-color) focus:outline-none"
      />
      <button type="submit" :disabled="loading" class="inline-flex items-center justify-center gap-2 rounded-xl bg-gray-900 px-6 py-3 text-sm font-semibold text-white hover:bg-gray-800 disabled:opacity-60 cursor-pointer">
        <Icon v-if="loading" name="heroicons:arrow-path" class="h-4 w-4 animate-spin" />
        <Icon v-else name="heroicons:shield-check" class="h-4 w-4" />
        {{ t('registry.check_btn') }}
      </button>
    </form>

    <div v-if="message" class="mt-3 flex flex-col gap-2 rounded-xl px-4 py-3 text-sm sm:flex-row sm:items-center sm:justify-between" :class="tone" role="status" aria-live="polite">
      <div class="flex items-start gap-2">
        <Icon :name="icon" class="mt-0.5 h-5 w-5 shrink-0" />
        <div>
          <p class="font-semibold">{{ message }}</p>
          <p v-if="result?.found && result.name" class="mt-0.5 opacity-80">{{ l10n(result.name) }} · {{ result.certificate_number }}</p>
          <p v-else-if="result?.found" class="mt-0.5 opacity-80">{{ result.certificate_number }}</p>
        </div>
      </div>
      <NuxtLink v-if="result?.slug" :to="cardPath" class="shrink-0 font-semibold underline underline-offset-4">{{ t('registry.open_card') }} →</NuxtLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { L10n } from '~/composables/useRegistry'

interface CheckResult {
  found: boolean
  status: 'active' | 'expired' | 'suspended' | 'not_member' | 'invalid'
  type?: 'company' | 'person'
  certificate_number?: string
  joined_at?: string | null
  expires_at?: string | null
  name?: L10n | null
  slug?: string | null
}

const props = defineProps<{ type: 'company' | 'person' }>()
const { t } = useI18n()
const localePath = useLocalePath()
const l10n = useL10n()
const api = useRegistryApi()
const id = useId()

const q = ref('')
const loading = ref(false)
const result = ref<CheckResult | null>(null)
const error = ref('')

const placeholder = computed(() => t(props.type === 'company' ? 'registry.check_placeholder_company' : 'registry.check_placeholder_person'))

async function check() {
  const value = q.value.trim()
  if (!value) return
  error.value = ''
  result.value = null
  const isInn = /^\d{9}$/.test(value)
  const isNumber = /^DXU[\s\-_]*\d{4}[\s\-_]*\d{1,6}$/i.test(value)
  if ((props.type === 'person' && !isNumber) || (!isInn && !isNumber)) {
    error.value = t(props.type === 'company' ? 'registry.check_invalid_company' : 'registry.check_invalid_person')
    return
  }
  loading.value = true
  try {
    result.value = await $fetch<CheckResult>(`${api}/check`, { query: { q: value, type: props.type === 'person' ? 'person' : undefined } })
    track('registry_check', { result: result.value.status, kind: isInn ? 'inn' : 'number' })
  } catch (e: any) {
    error.value = e?.status === 429 ? t('registry.check_too_many') : t(props.type === 'company' ? 'registry.check_invalid_company' : 'registry.check_invalid_person')
  } finally {
    loading.value = false
  }
}

const message = computed(() => {
  if (error.value) return error.value
  const r = result.value
  if (!r) return ''
  if (r.status === 'active') {
    return r.joined_at
      ? t('registry.check_active', { from: registryDate(r.joined_at), to: registryDate(r.expires_at) })
      : t('registry.check_active_open', { to: registryDate(r.expires_at) })
  }
  if (r.status === 'expired') return t('registry.check_expired', { date: registryDate(r.expires_at) })
  if (r.status === 'suspended') return t('registry.check_suspended')
  return t('registry.check_not_member')
})
const tone = computed(() => {
  if (error.value) return 'bg-gray-100 text-gray-700'
  const s = result.value?.status
  if (s === 'active') return 'bg-green-50 text-green-800 ring-1 ring-green-200'
  if (s === 'expired' || s === 'suspended') return 'bg-amber-50 text-amber-800 ring-1 ring-amber-200'
  return 'bg-gray-100 text-gray-700 ring-1 ring-gray-200'
})
const icon = computed(() => {
  const s = result.value?.status
  if (!error.value && s === 'active') return 'heroicons:check-badge'
  if (!error.value && (s === 'expired' || s === 'suspended')) return 'heroicons:exclamation-triangle'
  return 'heroicons:information-circle'
})
const cardPath = computed(() => localePath(`/members/${result.value?.type === 'person' ? 'people' : 'companies'}/${result.value?.slug}`))
</script>
