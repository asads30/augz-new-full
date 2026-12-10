<template>
  <section id="shop-contacts" class="section bg-white border-t border-gray-100">
    <div class="container mx-auto px-4 grid gap-10 lg:grid-cols-[1fr_1.1fr] lg:gap-16">
      <div>
        <span class="text-[10px] font-bold uppercase tracking-widest text-(--theme-color)">{{ t('shop.nav') }}</span>
        <h2 class="mt-3 text-3xl md:text-4xl font-black uppercase tracking-tight">{{ t('shop.contact_title') }}</h2>
        <ul class="mt-8 space-y-3">
          <li v-for="p in settings.phones" :key="p">
            <a :href="telHref(p)" class="group inline-flex items-center gap-3 text-2xl font-bold tracking-tight tabular-nums" @click="track('phone_click', { phone: p })">
              <span class="grid w-10 h-10 place-items-center rounded-full bg-orange-50 text-(--theme-color) transition group-hover:bg-(--theme-color) group-hover:text-white">
                <Icon name="heroicons:phone" class="w-4 h-4" />
              </span>
              {{ p }}
            </a>
          </li>
        </ul>
        <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm">
          <a :href="`https://t.me/${settings.telegram.replace('@', '')}`" target="_blank" rel="noopener" class="inline-flex items-center gap-2 font-semibold text-(--theme-color) hover:opacity-80" @click="track('telegram_click')">
            <Icon name="simple-icons:telegram" class="w-4 h-4" /> {{ t('shop.telegram') }}
          </a>
          <span class="inline-flex items-center gap-2 text-gray-500"><Icon name="heroicons:clock" class="w-4 h-4" /> {{ t('shop.hours') }}</span>
        </div>
        <div class="mt-10 rounded-2xl border border-gray-100 bg-gray-50 p-5">
          <p class="flex items-center gap-2 text-sm font-bold uppercase tracking-wide"><Icon name="heroicons:truck" class="w-5 h-5 text-(--theme-color)" /> {{ t('shop.delivery') }}</p>
          <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ settings.delivery_text[locale as 'ru'] || settings.delivery_text.ru }}</p>
          <NuxtLink :to="localePath('/shop/offer')" class="mt-3 inline-block text-sm text-(--theme-color) underline underline-offset-2">{{ t('shop.offer') }}</NuxtLink>
        </div>
      </div>

      <div class="relative overflow-hidden rounded-3xl bg-gray-950 p-6 sm:p-10 text-white">
        <img src="/logos/main/ru.webp" alt="" width="192" height="182" loading="lazy" decoding="async" class="w-auto absolute -right-6 -bottom-6 h-40 opacity-5 brightness-0 invert pointer-events-none" />
        <h3 class="text-2xl sm:text-3xl font-black uppercase tracking-tight">{{ t('shop.callback') }}</h3>
        <p class="mt-3 max-w-md text-sm leading-relaxed text-white/60">{{ t('shop.callback_lead') }}</p>
        <p v-if="state === 'done'" class="mt-8 flex items-center gap-3 text-lg font-semibold text-(--theme-color)">
          <span class="grid w-10 h-10 place-items-center rounded-full bg-(--theme-color) text-white"><Icon name="heroicons:check" class="w-5 h-5" /></span>
          {{ t('shop.sent') }}
        </p>
        <form v-else class="relative mt-7 grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
          <input v-model="name" required maxlength="80" :placeholder="t('shop.name')" autocomplete="given-name" class="rounded-xl border border-white/10 bg-white/5 px-4 py-3 text-white placeholder:text-white/40 focus:outline-none focus:border-(--theme-color)" />
          <input :value="phone" inputmode="tel" autocomplete="tel" placeholder="+998 90 123-45-67" class="rounded-xl border border-white/10 bg-white/5 px-4 py-3 text-white tabular-nums placeholder:text-white/40 focus:outline-none focus:border-(--theme-color)" @input="phone = maskUzPhone(($event.target as HTMLInputElement).value)" />
          <p v-if="err" class="text-sm text-red-300 sm:col-span-2" role="alert">{{ err }}</p>
          <button :disabled="state === 'busy'" class="h-12 rounded-full bg-(--theme-color) font-semibold text-white hover:opacity-90 sm:col-span-2 cursor-pointer">{{ state === 'busy' ? '…' : t('shop.send') }}</button>
        </form>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import type { ShopSettings } from '~/composables/useShop'

defineProps<{ settings: ShopSettings }>()
const { t, locale } = useI18n()
const localePath = useLocalePath()
const { base } = useShopApi()
const name = ref('')
const phone = ref('+998 ')
const state = ref<'idle' | 'busy' | 'done'>('idle')
const err = ref('')

async function submit() {
  if (!uzPhoneComplete(phone.value)) return (err.value = t('shop.err_phone'))
  err.value = ''
  state.value = 'busy'
  try {
    const { utm, referrer } = readUtm()
    await $fetch(`${base}/callback`, { method: 'POST', headers: { Accept: 'application/json' }, body: { name: name.value, phone: phone.value, utm, referrer } })
    track('callback_request')
    state.value = 'done'
  } catch (e: any) {
    state.value = 'idle'
    err.value = e?.data?.message === 'too_many_requests' ? t('shop.err_spam') : t('shop.err_generic')
  }
}
</script>
