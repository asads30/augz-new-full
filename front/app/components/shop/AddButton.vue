<template>
  <button
    type="button"
    :disabled="!variant.in_stock"
    class="w-full inline-flex items-center justify-center gap-2 rounded-full font-semibold transition-all active:scale-[0.98] cursor-pointer disabled:cursor-not-allowed"
    :class="[big ? 'h-12 text-base' : 'h-10 text-sm', !variant.in_stock ? 'bg-gray-100 text-gray-400' : inCart ? 'bg-gray-900 text-white hover:bg-black' : 'bg-(--theme-color) text-white hover:opacity-90']"
    @click.stop="inCart ? onCheckout() : onAdd()"
  >
    <template v-if="!variant.in_stock">{{ t('shop.out_of_stock') }}</template>
    <!-- уже в корзине: одна кнопка ведёт сразу к оплате -->
    <template v-else-if="inCart">
      <Icon :name="justAdded ? 'heroicons:check' : 'heroicons:credit-card'" class="w-4 h-4" /> {{ t('shop.checkout') }}
      <Icon name="heroicons:arrow-right" class="w-4 h-4" />
    </template>
    <template v-else><Icon name="heroicons:shopping-bag" class="w-4 h-4" /> {{ t('shop.add') }}</template>
  </button>
</template>

<script setup lang="ts">
import type { ShopProduct, ShopVariant } from '~/composables/useShop'

const props = defineProps<{ product: ShopProduct; variant: ShopVariant; big?: boolean; qty?: number }>()
const emit = defineEmits<{ checkout: [] }>()
const { t } = useI18n()
const cart = useShopCart()
const inCart = computed(() => !!cart.lineOf(props.variant.id))
const justAdded = ref(false)
let timer: ReturnType<typeof setTimeout> | undefined

function onAdd() {
  const n = props.variant.format === 'digital' ? 1 : (props.qty ?? 1)
  cart.add(props.product, props.variant, n)
  ecom('add_to_cart', [gaItem(props.product, props.variant, n)])
  justAdded.value = true
  clearTimeout(timer)
  timer = setTimeout(() => (justAdded.value = false), 1500)
}

function onCheckout() {
  emit('checkout')
  cart.openCheckout()
}
</script>
