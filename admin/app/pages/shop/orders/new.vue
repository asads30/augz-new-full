<template>
  <div class="p-8">
    <div class="flex items-center gap-3 mb-6">
      <UButton variant="ghost" icon="i-lucide-arrow-left" to="/shop/orders" />
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Заказ по звонку</h1>
    </div>

    <div v-if="created" class="max-w-xl bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-6">
      <p class="text-lg font-bold">Заказ №{{ created.id }} создан</p>
      <p class="mt-1 text-sm text-gray-400">Отправьте клиенту ссылку (Telegram/SMS) — там QR-коды Click и Payme. Ссылка действует 24 часа.</p>
      <div class="mt-4 flex gap-2">
        <UInput :model-value="created.pay_page" readonly class="flex-1" />
        <UButton icon="i-lucide-copy" @click="copyLink">{{ copied ? 'Скопировано' : 'Копировать' }}</UButton>
      </div>
      <UButton class="mt-4" variant="outline" :to="`/shop/orders/${created.id}`">Открыть заказ</UButton>
    </div>

    <div v-else class="grid gap-5 lg:grid-cols-[1fr_340px]">
      <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
        <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Товары</h2>
        <ul class="divide-y divide-gray-100 dark:divide-gray-800">
          <template v-for="p in products" :key="p.id">
            <li v-for="v in p.variants" :key="v.id" class="flex items-center gap-3 py-2 text-sm">
              <span class="flex-1">{{ p.title }} <span class="text-gray-400">· {{ variantName(v) }}</span>
                <span v-if="!v.in_stock || (v.format === 'digital' && !v.has_pdf)" class="ml-2 text-xs text-red-500">нет в наличии</span></span>
              <span class="w-28 text-right tabular-nums">{{ shopSum(v.price) }}</span>
              <UInput v-model.number="qty[v.id]" type="number" :min="0" :max="v.format === 'digital' ? 1 : 100" class="w-20" :disabled="!v.in_stock || (v.format === 'digital' && !v.has_pdf)" />
            </li>
          </template>
        </ul>
      </div>
      <div class="h-fit bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 grid gap-3">
        <h2 class="text-xs font-bold uppercase tracking-wide text-gray-400">Клиент</h2>
        <UInput v-model="phone" placeholder="+998 90 123-45-67" />
        <USelect v-model="locale" :items="[{ value: 'ru', label: 'Русский' }, { value: 'uz', label: 'O‘zbekcha' }, { value: 'en', label: 'English' }]" />
        <UTextarea v-model="comment" :rows="3" placeholder="Комментарий" />
        <div class="flex justify-between text-base font-bold"><span>Итого</span><span class="tabular-nums">{{ shopSum(total) }}</span></div>
        <p v-if="err" class="text-sm text-red-500">{{ err }}</p>
        <UButton block :loading="saving" :disabled="!total || phone.replace(/\D/g, '').length < 9" @click="create">Создать и получить ссылку на оплату</UButton>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const { apiFetch } = useApi()
const { data } = await useAsyncData('shop-products-admin', () => apiFetch<{ data: any[] }>('/admin/shop/products'))
const products = computed(() => data.value?.data ?? [])
const qty = reactive<Record<number, number>>({})
const phone = ref('+998 ')
const locale = ref('ru')
const comment = ref('')
const err = ref('')
const saving = ref(false)
const created = ref<{ id: number; pay_page: string } | null>(null)
const copied = ref(false)

const total = computed(() => products.value.flatMap(p => p.variants).reduce((s: number, v: any) => s + (qty[v.id] || 0) * v.price, 0))

async function create() {
  err.value = ''
  saving.value = true
  try {
    created.value = await apiFetch('/admin/shop/orders', {
      method: 'POST',
      body: { phone: phone.value, locale: locale.value, comment: comment.value || null, lines: Object.entries(qty).filter(([, q]) => q > 0).map(([id, q]) => ({ variant_id: Number(id), qty: q })) },
    })
  } catch (e: any) {
    err.value = e?.data?.message ?? 'Ошибка'
  } finally {
    saving.value = false
  }
}
function copyLink() {
  navigator.clipboard.writeText(created.value!.pay_page)
  copied.value = true
}
</script>
