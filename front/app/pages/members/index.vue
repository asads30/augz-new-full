<template><div /></template>

<script setup lang="ts">
// /members → реестр юрлиц (пункт меню «Реестр» ведёт сюда)
const localePath = useLocalePath()
await navigateTo(localePath('/members/companies'), { redirectCode: 301, replace: true })
</script>
