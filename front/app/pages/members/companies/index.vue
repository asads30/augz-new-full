<template>
  <div>
    <RegistryHero active="companies" :lead="t('registry.companies_lead')" />
    <RegistryMemberList type="company" />
    <RegistryFacetLinks />
  </div>
</template>

<script setup lang="ts">
const { t } = useI18n()
usePageSeo('registry_companies')
useRegistryBreadcrumbs([{ name: t('registry.tab_companies'), path: '/members/companies' }])
</script>
