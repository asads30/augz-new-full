<template>
  <div>
    <RegistryHero active="people" :lead="t('registry.people_lead')" />
    <RegistryMemberList type="person" />
  </div>
</template>

<script setup lang="ts">
const { t } = useI18n()
usePageSeo('registry_people')
useRegistryBreadcrumbs([{ name: t('registry.tab_people'), path: '/members/people' }])
</script>
