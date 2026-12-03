<template>
  <div class="fixed inset-0 z-[60] flex items-end justify-center sm:items-center sm:p-6" role="dialog" aria-modal="true" :aria-label="title">
    <div class="absolute inset-0 bg-gray-950/50 backdrop-blur-[2px]" @click="$emit('close')" />
    <div class="relative grid max-h-[92dvh] w-full max-w-4xl overflow-y-auto rounded-t-3xl bg-white sm:grid-cols-[1.05fr_1fr] sm:rounded-3xl shop-sheet">
      <button type="button" class="absolute right-3 top-3 z-10 grid w-10 h-10 place-items-center rounded-full bg-white/90 shadow-sm cursor-pointer" :aria-label="t('shop.close')" @click="$emit('close')">
        <Icon name="heroicons:x-mark" class="w-5 h-5" />
      </button>
      <div class="bg-gray-50 p-3 sm:p-4">
        <img :src="mainImage" :alt="title" class="aspect-[4/5] w-full rounded-2xl" :class="product.kind === 'book' ? 'object-contain p-6 drop-shadow-xl' : 'object-cover'" />
        <div v-if="gallery.length > 1" class="mt-3 grid grid-cols-4 gap-2">
          <button
            v-for="(src, i) in gallery"
            :key="src"
            type="button"
            class="overflow-hidden rounded-xl ring-2 transition cursor-pointer bg-white"
            :class="src === mainImage ? 'ring-(--theme-color)' : 'ring-transparent opacity-70 hover:opacity-100'"
            @click="picked = src"
          >
            <img :src="shopThumb(src)" alt="" class="aspect-square w-full" :class="product.kind === 'book' ? 'object-contain p-1' : 'object-cover'" />
          </button>
        </div>
      </div>
      <div class="flex flex-col p-5 sm:p-8">
        <span class="text-[10px] font-bold uppercase tracking-widest text-(--theme-color)">{{ t(`shop.kind_${product.kind}`) }}</span>
        <h2 class="mt-2 text-2xl sm:text-3xl font-black leading-tight tracking-tight text-gray-900">{{ title }}</h2>
        <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-gray-600">{{ description }}</p>
        <div class="mt-6">
          <ShopVariantPicker :product="product" :sel="sel" big />
        </div>
        <p v-if="sel.variant.value.format === 'digital'" class="mt-3 text-xs leading-snug text-gray-400">{{ t('shop.pdf_note') }}</p>
        <div class="mt-auto pt-6">
          <p class="mb-3 text-3xl font-black tracking-tight text-gray-900 tabular-nums">{{ money(sel.variant.value.price) }}</p>
          <div class="flex items-center gap-2">
            <ShopQtyStepper v-if="sel.variant.value.format !== 'digital' && sel.variant.value.in_stock" v-model="qty" big class="shrink-0" />
            <ShopAddButton :product="product" :variant="sel.variant.value" :qty="qty" big class="min-w-0" />
          </div>
          <p v-if="qty > 1 && sel.variant.value.format !== 'digital'" class="mt-2 text-sm text-gray-500 tabular-nums">{{ qty }} × {{ money(sel.variant.value.price) }} = <b class="text-gray-900">{{ money(sel.variant.value.price * qty) }}</b></p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { ShopProduct } from '~/composables/useShop'

const props = defineProps<{ product: ShopProduct }>()
const emit = defineEmits<{ close: [] }>()
const { t, locale } = useI18n()
const money = useShopMoney()
const sel = useVariantSelection(props.product)
const picked = ref<string | null>(null)
const qty = ref(1)
const title = computed(() => props.product.title[locale.value as 'ru'] || props.product.title.ru)
const description = computed(() => props.product.description[locale.value as 'ru'] || props.product.description.ru)
const gallery = computed(() => props.product.images.slice(0, 4))
// при смене варианта показываем его фото (обложка UZ, дизайн кружки)
watch(() => sel.variant.value.id, () => (picked.value = null))
const mainImage = computed(() => picked.value || sel.image.value)

onMounted(() => {
  ecom('view_item', [gaItem(props.product, sel.variant.value)])
  document.body.style.overflow = 'hidden'
  window.addEventListener('keydown', onKey)
})
onBeforeUnmount(() => {
  document.body.style.overflow = ''
  window.removeEventListener('keydown', onKey)
})
function onKey(e: KeyboardEvent) {
  if (e.key === 'Escape') emit('close')
}
</script>
