<template>
  <div>
    <Membership/>
    <!-- ссылки на реестры членов -->
    <section class="bg-gray-50 py-12 md:py-16">
      <div class="container mx-auto px-4">
        <div class="grid gap-3 md:grid-cols-3 md:gap-4">
          <NuxtLink v-for="l in links" :key="l.to" :to="localePath(l.to)" class="group flex items-center gap-4 rounded-2xl border border-gray-100 bg-white p-5 shadow-xs transition hover:border-(--theme-color)/40 hover:shadow-md">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-orange-50 text-(--theme-color)"><Icon :name="l.icon" class="h-5 w-5" /></span>
            <span class="flex-1 font-bold text-gray-900 group-hover:text-(--theme-color)">{{ l.label }}</span>
            <Icon name="heroicons:arrow-right" class="h-4 w-4 text-gray-400 group-hover:text-(--theme-color)" />
          </NuxtLink>
        </div>
      </div>
    </section>
  </div>
</template>
<script setup lang="ts">
import Membership from '~/components/membership/index.vue'

const { t } = useI18n()
const localePath = useLocalePath()
const links = computed(() => [
  { to: '/members/companies', icon: 'heroicons:building-office-2', label: `${t('registry.title')}: ${t('registry.tab_companies').toLowerCase()}` },
  { to: '/members/people', icon: 'heroicons:user-group', label: `${t('registry.title')}: ${t('registry.tab_people').toLowerCase()}` },
  { to: '/verify', icon: 'heroicons:shield-check', label: t('registry.verify_title') },
])

usePageSeo('membership')
</script>
