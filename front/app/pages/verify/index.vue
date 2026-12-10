<template>
  <section class="min-h-[60vh] bg-gray-50 py-10 md:py-16">
    <div class="container mx-auto max-w-2xl px-4">
      <nav class="mb-4 flex items-center gap-2 text-xs text-gray-400">
        <NuxtLink :to="localePath('/')" class="hover:text-gray-900">{{ t('nav.home') }}</NuxtLink><span>/</span><span class="text-gray-600">{{ t('registry.verify_title') }}</span>
      </nav>
      <h1 class="text-3xl font-black uppercase tracking-tight md:text-4xl">{{ t('registry.verify_title') }}</h1>
      <p class="mt-3 text-sm leading-relaxed text-gray-500">{{ t('registry.verify_lead') }}</p>
      <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-4 shadow-xs md:p-6">
        <RegistryCheckForm type="company" />
      </div>
      <div class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold">
        <NuxtLink :to="localePath('/members/companies')" class="text-(--theme-color) hover:underline">{{ t('registry.tab_companies') }} →</NuxtLink>
        <NuxtLink :to="localePath('/members/people')" class="text-(--theme-color) hover:underline">{{ t('registry.tab_people') }} →</NuxtLink>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const { t } = useI18n()
const localePath = useLocalePath()
const { data: registryMeta } = await useRegistryMeta()
// реестр ещё не запущен (REGISTRY_PUBLIC=false) — страницу не индексируем
usePageSeo('verify', registryMeta.value?.public === false ? { robots: 'noindex, nofollow' } : {})
</script>
