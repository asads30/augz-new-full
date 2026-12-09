<template>
    <Membership/>
</template>
<script setup lang="ts">
import Membership from '~/components/membership/index.vue'

const { t } = useI18n()

useSeoMeta({
  title: () => t('meta.membership.title'),
  description: () => t('meta.membership.description'),
  ogTitle: () => t('meta.membership.title'),
  ogDescription: () => t('meta.membership.description'),
  ogImage: '/og-default.jpg',
  ogType: 'website',
  twitterCard: 'summary_large_image',
  twitterTitle: () => t('meta.membership.title'),
  twitterDescription: () => t('meta.membership.description'),
})
</script>