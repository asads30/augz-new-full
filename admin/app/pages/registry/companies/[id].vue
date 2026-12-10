<template>
  <RegistryMemberEditor :key="String(route.params.id)" type="company" :id="String(route.params.id)" />
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const route = useRoute()
</script>
