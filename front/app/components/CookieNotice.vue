<template>
  <Transition
    enter-active-class="transition duration-300 ease-out"
    enter-from-class="translate-y-4 opacity-0"
    leave-active-class="transition duration-200 ease-in"
    leave-to-class="translate-y-4 opacity-0"
  >
    <div
      v-if="show"
      role="region"
      :aria-label="t('cookie.privacy_title')"
      class="fixed inset-x-3 bottom-[max(12px,env(safe-area-inset-bottom))] z-50 flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white/95 p-4 text-sm text-gray-700 shadow-xl backdrop-blur sm:left-4 sm:right-auto sm:max-w-md sm:flex-row sm:items-center md:bottom-6 md:left-6"
    >
      <p class="leading-snug">
        {{ t('cookie.notice') }}
        <NuxtLink :to="{ path: localePath('/privacy'), hash: '#cookies' }" class="font-semibold text-(--theme-color) hover:underline">{{ t('cookie.more') }}</NuxtLink>
      </p>
      <button type="button" class="shrink-0 cursor-pointer rounded-lg bg-gray-900 px-4 py-2 font-semibold text-white hover:bg-black" @click="accept">
        {{ t('cookie.ok') }}
      </button>
    </div>
  </Transition>
</template>

<script setup lang="ts">
// Информационное уведомление (счётчики грузятся сразу, без согласия «по кнопке»).
// Показывается только если в админке задан счётчик; после «Понятно» — больше не показывается.
const { t } = useI18n()
const localePath = useLocalePath()
const analyticsOn = useAnalyticsOn()

const KEY = 'dxu_cookie_ok'
const dismissed = ref(true) // на сервере не показываем — иначе расхождение при гидратации
onMounted(() => {
  try { dismissed.value = localStorage.getItem(KEY) === '1' } catch { dismissed.value = false }
})
const show = computed(() => analyticsOn.value && !dismissed.value)

function accept() {
  dismissed.value = true
  try { localStorage.setItem(KEY, '1') } catch {}
}
</script>
