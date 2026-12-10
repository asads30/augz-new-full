<template>
  <section class="relative overflow-hidden bg-[#0f1420] py-16 md:py-24" aria-labelledby="home-complaint-heading">
    <div class="pointer-events-none absolute -right-40 -top-40 h-[480px] w-[480px] rounded-full bg-(--theme-color)/15 blur-3xl" />
    <div class="container relative mx-auto grid items-center gap-10 px-4 lg:grid-cols-[1.1fr_1fr] lg:gap-16">
      <div>
        <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-bold uppercase tracking-widest text-(--theme-color)">
          <Icon name="heroicons:scale" class="h-4 w-4" /> {{ t('landing.complaint_label') }}
        </span>
        <h2 id="home-complaint-heading" class="mt-5 text-3xl font-black leading-tight text-white md:text-5xl">{{ t('landing.complaint_title') }}</h2>
        <p class="mt-5 max-w-xl text-base leading-relaxed text-white/70 md:text-lg">{{ t('landing.complaint_text') }}</p>
        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
          <NuxtLink :to="localePath('/report')" @click="cta('/report')" class="inline-flex items-center justify-center gap-2 rounded-lg bg-(--theme-color) px-7 py-3.5 text-base font-semibold text-white transition hover:brightness-110">
            <Icon name="heroicons:megaphone" class="h-5 w-5" /> {{ t('landing.complaint_btn') }}
          </NuxtLink>
          <NuxtLink :to="localePath('/appeals-rules')" @click="cta('/appeals-rules')" class="inline-flex items-center justify-center rounded-lg border border-white/20 px-7 py-3.5 text-base font-semibold text-white/90 transition hover:border-white/50 hover:text-white">
            {{ t('landing.complaint_rules') }}
          </NuxtLink>
        </div>
      </div>

      <ol class="flex flex-col gap-3">
        <li v-for="(s, i) in steps" :key="i" class="flex gap-4 rounded-2xl border border-white/10 bg-white/5 p-5 backdrop-blur-sm md:p-6">
          <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-(--theme-color)/15 text-(--theme-color)">
            <Icon :name="s.icon" class="h-6 w-6" />
          </span>
          <div>
            <p class="text-xs font-bold uppercase tracking-widest text-white/40">0{{ i + 1 }}</p>
            <h3 class="mt-1 text-lg font-bold text-white">{{ t(`landing.complaint_step${i + 1}_title`) }}</h3>
            <p class="mt-1 text-[15px] leading-relaxed text-white/60">{{ t(`landing.complaint_step${i + 1}_text`) }}</p>
          </div>
        </li>
      </ol>
    </div>
  </section>
</template>

<script setup lang="ts">
const { t } = useI18n()
const localePath = useLocalePath()
const cta = (target: string) => track('cta_click', { location: 'home_complaint', target })
const steps = [{ icon: 'heroicons:pencil-square' }, { icon: 'heroicons:paper-clip' }, { icon: 'heroicons:check-badge' }]
</script>
