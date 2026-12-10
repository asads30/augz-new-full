<template>
  <section v-if="url" class="bg-white py-12 md:py-16" aria-labelledby="home-tg-heading">
    <div class="container mx-auto px-4">
      <div class="relative flex flex-col items-start gap-6 overflow-hidden rounded-3xl bg-linear-to-br from-[#229ED9] to-[#1b7fb0] p-8 text-white md:flex-row md:items-center md:justify-between md:p-12">
        <Icon name="mdi:send" class="pointer-events-none absolute -right-6 -bottom-10 h-56 w-56 -rotate-12 text-white/10" />
        <div class="relative flex items-start gap-5">
          <span class="hidden h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white/15 sm:grid">
            <Icon name="mdi:send" class="h-7 w-7" />
          </span>
          <div class="max-w-2xl">
            <h2 id="home-tg-heading" class="text-2xl font-black leading-tight md:text-3xl">{{ t('landing.tg_title') }}</h2>
            <p class="mt-2 text-base leading-relaxed text-white/85 md:text-lg">{{ t('landing.tg_text') }}</p>
          </div>
        </div>
        <a :href="url" target="_blank" rel="noopener" class="relative inline-flex shrink-0 items-center gap-2 rounded-lg bg-white px-7 py-3.5 text-base font-semibold text-[#1b7fb0] shadow-sm transition hover:bg-white/90" @click="onClick">
          {{ t('landing.tg_btn') }}<span v-if="handle" class="font-normal text-[#1b7fb0]/70">{{ handle }}</span>
        </a>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const { t } = useI18n()
const settings = useSettings()

// ссылка на канал — из админки (Настройки → Соцсети, id «telegram»)
const tg = computed(() => (settings.value?.socials ?? []).find((s: any) => s.id === 'telegram' || /t\.me\//.test(s.url ?? '')) as any)
const url = computed(() => tg.value?.url as string | undefined)
const handle = computed(() => (tg.value?.handle ? ` ${tg.value.handle}` : ''))
const onClick = () => track('tg_subscribe_click', { location: 'home' })
</script>
