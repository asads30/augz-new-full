<template>
  <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs">
    <h2 class="text-xs font-bold uppercase tracking-widest text-gray-400">{{ t('registry.cert_block') }}</h2>
    <div class="mt-4 flex items-center gap-4">
      <img :src="`${api}/qr/${number}`" :alt="`QR ${number}`" width="112" height="112" class="h-28 w-28 shrink-0 rounded-lg bg-white ring-1 ring-gray-100" loading="lazy" />
      <div class="min-w-0">
        <p class="font-mono text-lg font-bold tracking-tight text-gray-900">{{ number }}</p>
        <p class="mt-1 text-xs leading-relaxed text-gray-500">{{ t('registry.cert_qr_hint') }}</p>
        <button type="button" class="mt-2 inline-flex items-center gap-1.5 text-sm font-semibold text-(--theme-color) cursor-pointer" @click="copy(verifyUrl, 'link')">
          <Icon :name="copied === 'link' ? 'heroicons:check' : 'heroicons:link'" class="h-4 w-4" />
          {{ copied === 'link' ? t('registry.copied') : t('registry.copy_link') }}
        </button>
      </div>
    </div>

    <!-- Бейдж для сайта компании: картинка + код вставки со ссылкой на карточку -->
    <div v-if="badgeHref" class="mt-5 border-t border-gray-100 pt-5">
      <h3 class="text-sm font-bold text-gray-900">{{ t('registry.badge_title') }}</h3>
      <p class="mt-1 text-xs text-gray-500">{{ t('registry.badge_hint') }}</p>
      <img src="/registry-badge.svg" :alt="badgeAlt" width="200" height="56" class="mt-3 h-14 w-auto" loading="lazy" />
      <textarea readonly rows="3" :value="badgeCode" class="mt-3 w-full resize-none rounded-lg border border-gray-200 bg-gray-50 p-2 font-mono text-[11px] text-gray-600" @focus="($event.target as HTMLTextAreaElement).select()" />
      <button type="button" class="mt-1 inline-flex items-center gap-1.5 text-sm font-semibold text-(--theme-color) cursor-pointer" @click="copy(badgeCode, 'code')">
        <Icon :name="copied === 'code' ? 'heroicons:check' : 'heroicons:code-bracket'" class="h-4 w-4" />
        {{ copied === 'code' ? t('registry.code_copied') : t('registry.copy_code') }}
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{ number: string; badgeHref?: string }>()
const { t } = useI18n()
const api = useRegistryApi()
const siteUrl = String(useRuntimeConfig().public.siteUrl).replace(/\/$/, '')
const verifyUrl = computed(() => `${siteUrl}/verify/${props.number}`)
const badgeAlt = 'Член Ассоциации участников госзакупок DXU'
const badgeCode = computed(() => `<a href="${siteUrl}${props.badgeHref}" target="_blank" rel="noopener"><img src="${siteUrl}/registry-badge.svg" alt="${badgeAlt}" width="200" height="56"></a>`)

const copied = ref<'' | 'link' | 'code'>('')
async function copy(text: string, what: 'link' | 'code') {
  try {
    await navigator.clipboard.writeText(text)
    copied.value = what
    setTimeout(() => (copied.value = ''), 2000)
  } catch {}
}
</script>
