<template>
  <div class="flex flex-col gap-2">
    <!-- Книги: формат + язык издания -->
    <template v-if="sel.isBook">
      <div v-if="!lockFormat" class="grid grid-cols-2 rounded-full bg-gray-100 p-0.5" :class="big ? 'text-sm' : 'text-xs'">
        <button
          v-for="f in sel.formats.value"
          :key="f"
          type="button"
          class="rounded-full px-2 py-1.5 font-semibold transition-all cursor-pointer disabled:opacity-40 disabled:line-through"
          :class="sel.format.value === f ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-900'"
          :disabled="!sel.formatAvailable(f)"
          @click.stop="sel.format.value = f"
        >
          {{ f === 'print' ? t('shop.print') : (big ? t('shop.digital_long') : t('shop.pdf')) }}
        </button>
      </div>
      <div v-if="sel.languages.value.length > 1" class="flex items-center gap-1.5" :class="big ? 'text-sm' : 'text-xs'">
        <span v-if="big" class="text-gray-400 mr-1">{{ t('shop.edition_lang') }}:</span>
        <button
          v-for="l in sel.languages.value"
          :key="l"
          type="button"
          class="rounded-full border px-3 py-1 font-semibold transition-colors cursor-pointer disabled:opacity-40"
          :class="sel.language.value === l ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-200 bg-white text-gray-600 hover:border-gray-400'"
          :disabled="!sel.languageAvailable(l)"
          @click.stop="sel.language.value = l"
        >
          {{ big ? t(`shop.lang_${l}_long`) : t(`shop.lang_${l}`) }}
        </button>
      </div>
    </template>

    <!-- Одежда / кружка: размер или дизайн -->
    <div v-else-if="product.variants.length > 1" class="flex flex-wrap gap-1.5" role="radiogroup">
      <span v-if="big" class="w-full text-sm text-gray-400">{{ product.kind === 'apparel' ? t('shop.size') : t('shop.design') }}</span>
      <button
        v-for="v in product.variants"
        :key="v.id"
        type="button"
        role="radio"
        :aria-checked="sel.variantId.value === v.id"
        :disabled="!v.in_stock"
        class="min-w-9 rounded-full border px-3 font-semibold transition-colors cursor-pointer disabled:border-dashed disabled:text-gray-300 disabled:line-through"
        :class="[big ? 'h-10 text-sm' : 'h-8 text-xs', sel.variantId.value === v.id ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-gray-400']"
        @click.stop="sel.variantId.value = v.id"
      >
        {{ v.label[locale as 'ru'] || v.label.ru }}
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { ShopProduct } from '~/composables/useShop'

defineProps<{
  product: ShopProduct
  sel: ReturnType<typeof useVariantSelection>
  big?: boolean
  /** формат зафиксирован (печатная книга в комплекте) — переключатель не показываем */
  lockFormat?: boolean
}>()
const { t, locale } = useI18n()
</script>
