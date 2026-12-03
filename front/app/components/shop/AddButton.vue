<template>
  <button
    type="button"
    :disabled="!variant.in_stock"
    class="w-full inline-flex items-center justify-center gap-2 rounded-full font-semibold transition-all active:scale-[0.98] cursor-pointer disabled:cursor-not-allowed"
    :class="[big ? 'h-12 text-base' : 'h-10 text-sm', variant.in_stock ? 'bg-(--theme-color) text-white hover:opacity-90' : 'bg-gray-100 text-gray-400']"
    @click.stop="onAdd"
  >
    <template v-if="!variant.in_stock">{{ t('shop.out_of_stock') }}</template>
    <template v-else-if="done"><Icon name="heroicons:check" class="w-4 h-4" /> {{ t('shop.added') }}</template>
    <template v-else><Icon name="heroicons:shopping-bag" class="w-4 h-4" /> {{ t('shop.add') }}</template>
  </button>
</template>

<script setup lang="ts">
import type { ShopProduct, ShopVariant } from '~/composables/useShop'

const props = defineProps<{ product: ShopProduct; variant: ShopVariant; big?: boolean; qty?: number }>()
const { t } = useI18n()
const { add } = useShopCart()
const done = ref(false)
let timer: ReturnType<typeof setTimeout> | undefined

function onAdd() {
  const n = props.variant.format === 'digital' ? 1 : (props.qty ?? 1)
  add(props.product, props.variant, n)
  ecom('add_to_cart', [gaItem(props.product, props.variant, n)])
  done.value = true
  clearTimeout(timer)
  timer = setTimeout(() => (done.value = false), 1400)
}
</script>
