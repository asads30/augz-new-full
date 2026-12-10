<template>
  <RegistryMembersTable type="company" />
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
</script>
