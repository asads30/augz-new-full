<template>
  <div class="p-8">
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Товары магазина</h1>
        <p class="text-sm text-gray-400 mt-0.5">Перетаскивайте строки, чтобы поменять порядок на сайте.</p>
      </div>
      <div class="flex gap-2">
        <UButton v-if="dirty" color="neutral" :loading="saving" @click="saveOrder">Сохранить порядок</UButton>
        <UButton icon="i-lucide-plus" to="/shop/products/new">Добавить</UButton>
      </div>
    </div>
    <ul class="grid gap-2">
      <li
        v-for="(p, i) in list"
        :key="p.id"
        draggable="true"
        class="flex items-center gap-4 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 p-3 cursor-grab active:cursor-grabbing"
        @dragstart="drag = i"
        @dragover.prevent
        @drop="onDrop(i)"
      >
        <UIcon name="i-lucide-grip-vertical" class="w-4 h-4 text-gray-300" />
        <span class="w-6 text-xs font-bold text-gray-400 tabular-nums">{{ String(i + 1).padStart(2, '0') }}</span>
        <img v-if="p.images?.[0]" :src="p.images[0].replace(/\.(webp|jpg)$/, '_sm.$1')" alt="" class="w-14 h-14 rounded-lg bg-gray-100 object-cover" />
        <div class="min-w-0 flex-1">
          <NuxtLink :to="`/shop/products/${p.id}`" class="font-semibold hover:text-primary-600">{{ p.title }}</NuxtLink>
          <p class="text-xs text-gray-400">
            {{ range(p) }} · {{ p.variants.length }} вар.
            <UBadge v-if="!p.ikpu" color="warning" variant="soft" size="xs" class="ml-1">нет ИКПУ</UBadge>
            <UBadge v-if="p.variants.some((v: any) => v.format === 'digital' && !v.has_pdf)" color="error" variant="soft" size="xs" class="ml-1">нет PDF</UBadge>
          </p>
        </div>
        <UBadge v-if="!p.is_visible" color="neutral" variant="soft">скрыт</UBadge>
        <UBadge v-if="!p.in_stock" color="error" variant="soft">нет в наличии</UBadge>
        <UButton size="xs" variant="ghost" icon="i-lucide-pencil" :to="`/shop/products/${p.id}`" />
      </li>
    </ul>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const { apiFetch } = useApi()
const { data } = await useAsyncData('shop-products-admin', () => apiFetch<{ data: any[] }>('/admin/shop/products'))
const list = ref<any[]>([])
watch(data, v => (list.value = [...(v?.data ?? [])]), { immediate: true })
const drag = ref<number | null>(null)
const dirty = ref(false)
const saving = ref(false)

function range(p: any) {
  const prices = p.variants.map((v: any) => v.price)
  const lo = Math.min(...prices), hi = Math.max(...prices)
  return lo === hi ? shopSum(lo) : `${shopSum(lo)} – ${shopSum(hi)}`
}
function onDrop(to: number) {
  if (drag.value === null || drag.value === to) return
  const [m] = list.value.splice(drag.value, 1)
  list.value.splice(to, 0, m)
  drag.value = null
  dirty.value = true
}
async function saveOrder() {
  saving.value = true
  await apiFetch('/admin/shop/products/reorder', { method: 'POST', body: { ids: list.value.map(p => p.id) } })
  saving.value = false
  dirty.value = false
}
</script>
