<template>
  <!-- Белая плашка под логотип (ТЗ 4.3): вписывается целиком, отступ 12 px, белая и в тёмной теме -->
  <div
    class="shrink-0 grid place-items-center overflow-hidden bg-white ring-1 ring-gray-200"
    :class="[sizes[size], round ? 'rounded-full' : 'rounded-xl']"
    style="padding: 12px; color-scheme: light"
  >
    <img v-if="src" :src="size === 'card' || size === 'partner' ? src : (registrySmall(src) ?? src)" :alt="alt" loading="lazy" decoding="async" :class="round ? 'h-full w-full object-cover' : 'max-h-full max-w-full object-contain'" />
    <span v-else class="grid h-full w-full place-items-center rounded-lg font-black text-white" :class="round ? 'rounded-full' : ''" :style="{ background: registryColor(alt), fontSize: textSize }" aria-hidden="true">
      {{ registryInitials(alt) }}
    </span>
  </div>
</template>

<script setup lang="ts">
const props = withDefaults(defineProps<{ src?: string | null; alt: string; size?: 'list' | 'card' | 'partner' | 'strip' | 'avatar' | 'avatar-lg'; round?: boolean }>(), { size: 'list' })
const sizes: Record<string, string> = {
  list: 'w-40 h-24',            // 160×96
  card: 'w-60 h-36',            // 240×144
  partner: 'w-full aspect-[5/3]', // 200×120 в сетке
  strip: 'w-[120px] h-[72px]',
  avatar: 'w-[120px] h-[120px] !p-0',
  'avatar-lg': 'w-[200px] h-[200px] !p-0',
}
const textSize = computed(() => ({ list: '1.5rem', card: '2.25rem', partner: '2rem', strip: '1rem', avatar: '2.25rem', 'avatar-lg': '3.5rem' }[props.size]))
</script>
