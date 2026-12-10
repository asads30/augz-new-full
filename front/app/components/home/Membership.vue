<template>
  <section class="section bg-white" aria-labelledby="home-membership-heading">
    <div class="container mx-auto grid gap-10 px-4 lg:grid-cols-[1fr_1.3fr] lg:items-center lg:gap-16">
      <div>
        <span class="text-xs font-bold uppercase tracking-widest text-(--theme-color)">{{ t('landing.membership_label') }}</span>
        <h2 id="home-membership-heading" class="mt-2 text-3xl font-black uppercase leading-none tracking-tight md:text-4xl">{{ t('landing.membership_title') }}</h2>
        <p class="mt-5 text-base leading-relaxed text-gray-600 md:text-lg">{{ t('landing.membership_text') }}</p>
        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
          <NuxtLink :to="{ path: localePath('/membership'), hash: '#form' }" @click="cta('/membership#form')" class="inline-flex items-center justify-center gap-2 rounded-lg bg-(--theme-color) px-7 py-3.5 text-base font-semibold text-white shadow-sm transition hover:brightness-110">
            {{ t('landing.membership_btn') }} <Icon name="heroicons:arrow-right" class="h-4 w-4" />
          </NuxtLink>
          <NuxtLink :to="localePath('/membership')" @click="cta('/membership')" class="inline-flex items-center justify-center rounded-lg border border-gray-200 px-7 py-3.5 text-base font-semibold text-gray-800 transition hover:border-(--theme-color) hover:text-(--theme-color)">
            {{ t('landing.membership_more') }}
          </NuxtLink>
        </div>
      </div>

      <!-- выгоды берутся из админки: Страницы → Членство → Преимущества -->
      <ul v-if="benefits.length" class="grid gap-4 sm:grid-cols-2">
        <li v-for="(b, i) in benefits" :key="i" class="rounded-2xl border border-gray-100 bg-gray-50 p-6">
          <span class="grid h-11 w-11 place-items-center rounded-xl bg-orange-50 text-(--theme-color)">
            <Icon :name="b.icon || 'heroicons:check-badge'" class="h-6 w-6" />
          </span>
          <h3 class="mt-4 text-lg font-bold text-gray-900">{{ b.title }}</h3>
          <p class="mt-1.5 text-[15px] leading-relaxed text-gray-600">{{ b.text }}</p>
        </li>
      </ul>
    </div>
  </section>
</template>

<script setup lang="ts">
const { t } = useI18n()
const lt = useLocaleText()
const localePath = useLocalePath()
const cta = (target: string) => track('cta_click', { location: 'home_membership', target })
const config = useRuntimeConfig()

const { data } = await useFetch<{ content: any }>(`${config.public.apiBase}/page/membership`, { key: 'home-membership' })

const benefits = computed(() =>
  ((data.value?.content?.benefits?.items ?? []) as any[]).slice(0, 4).map(b => ({
    icon: b.icon as string,
    title: lt(b.title),
    text: lt(b.description),
  })),
)
</script>
