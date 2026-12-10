<template>
  <RegistryMembersTable type="person" />
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
</script>
