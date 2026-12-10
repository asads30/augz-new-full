<template>
  <article class="group flex flex-col bg-white rounded-2xl border border-gray-100 shadow-xs overflow-hidden hover:shadow-md transition-shadow">
    <button type="button" class="relative block bg-gray-50 cursor-pointer" :aria-label="title" @click="$emit('open')">
      <span class="pointer-events-none absolute right-3 top-1 z-10 select-none text-5xl md:text-6xl font-black text-gray-900/5">{{ String(index + 1).padStart(2, '0') }}</span>
      <img
        :src="shopThumb(sel.image.value)"
        :alt="title"
        :loading="index < 3 ? 'eager' : 'lazy'"
        decoding="async"
        class="aspect-[4/5] w-full transition-transform duration-500 group-hover:scale-[1.03]"
        :class="[product.kind === 'book' ? 'object-contain p-5 md:p-7 drop-shadow-xl' : 'object-cover', sel.allOut.value ? 'opacity-50 grayscale' : '']"
      />
      <span class="absolute left-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-[10px] font-bold uppercase tracking-widest text-gray-500 backdrop-blur">
        {{ t(`shop.kind_${product.kind}`) }}
      </span>
      <span v-if="sel.variant.value.format === 'digital'" class="absolute bottom-3 left-3 inline-flex items-center gap-1 rounded-full bg-gray-900 px-2.5 py-1 text-[11px] font-semibold text-white">
        <Icon name="heroicons:document-arrow-down" class="w-3.5 h-3.5" /> PDF
      </span>
    </button>
    <div class="flex flex-1 flex-col p-3 md:p-5">
      <h3 class="line-clamp-2 min-h-[2.6em] text-sm md:text-base font-bold leading-snug text-gray-900">
        <button type="button" class="text-left hover:text-(--theme-color) transition-colors cursor-pointer" @click="$emit('open')">{{ title }}</button>
      </h3>
      <div class="mt-3">
        <ShopVariantPicker :product="product" :sel="sel" />
      </div>
      <div class="mt-auto pt-3">
        <p v-if="timed" class="mb-1.5 inline-flex items-center gap-1 text-[11px] font-medium text-gray-500"><Icon name="heroicons:clock" class="w-3.5 h-3.5 shrink-0" /> {{ t('shop.lead_time') }}</p>
        <p class="mb-2 text-lg md:text-xl font-black tracking-tight text-gray-900 tabular-nums">{{ money(sel.variant.value.price) }}</p>
        <div class="flex flex-col gap-2 xl:flex-row xl:items-center">
          <ShopQtyStepper v-if="sel.variant.value.format !== 'digital' && sel.variant.value.in_stock" v-model="qty" class="w-full justify-between xl:w-auto xl:shrink-0" />
          <ShopAddButton :product="product" :variant="sel.variant.value" :qty="qty" class="min-w-0" />
        </div>
      </div>
    </div>
  </article>
</template>

<script setup lang="ts">
import type { ShopProduct } from '~/composables/useShop'

const props = defineProps<{ product: ShopProduct; index: number }>()
defineEmits<{ open: [] }>()
const { t, locale } = useI18n()
const money = useShopMoney()
const sel = useVariantSelection(props.product)
const { qty } = useCardQty(sel.variant)
const timed = computed(() => props.product.kind !== 'book')
const title = computed(() => props.product.title[locale.value as 'ru'] || props.product.title.ru)
</script>
