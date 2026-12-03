<template>
  <div class="inline-flex items-center rounded-full border border-gray-200 bg-white" :class="big ? 'h-12' : 'h-10'" @click.stop>
    <button type="button" class="grid h-full aspect-square place-items-center rounded-full text-gray-500 hover:text-gray-900 disabled:opacity-30 cursor-pointer" :disabled="modelValue <= 1" aria-label="−" @click="set(modelValue - 1)">
      <Icon name="heroicons:minus" class="w-3.5 h-3.5" />
    </button>
    <input
      :value="modelValue"
      inputmode="numeric"
      class="w-8 bg-transparent text-center text-sm font-bold tabular-nums focus:outline-none"
      :aria-label="label"
      @change="set(Number(($event.target as HTMLInputElement).value) || 1)"
    />
    <button type="button" class="grid h-full aspect-square place-items-center rounded-full text-gray-500 hover:text-gray-900 disabled:opacity-30 cursor-pointer" :disabled="modelValue >= SHOP_MAX_QTY" aria-label="+" @click="set(modelValue + 1)">
      <Icon name="heroicons:plus" class="w-3.5 h-3.5" />
    </button>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{ modelValue: number; big?: boolean; label?: string }>()
const emit = defineEmits<{ 'update:modelValue': [v: number] }>()
function set(v: number) {
  emit('update:modelValue', Math.max(1, Math.min(SHOP_MAX_QTY, Math.floor(v))))
}
void props
</script>
