<template>
  <div class="p-8">
    <div class="flex flex-wrap items-center gap-3 mb-6">
      <UButton variant="ghost" icon="i-lucide-arrow-left" to="/shop/products" />
      <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ isNew ? 'Новый товар' : form.title || 'Товар' }}</h1>
      <div class="ml-auto flex items-center gap-2">
        <p v-if="err" class="text-sm text-red-500">{{ err }}</p>
        <UButton v-if="!isNew" color="error" variant="ghost" icon="i-lucide-trash-2" @click="remove">Удалить</UButton>
        <UButton :loading="saving" @click="save">Сохранить</UButton>
      </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-[1fr_380px]">
      <div class="grid gap-5">
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Название и описание</h2>
          <LangTabs v-model="lang" class="mb-4" />
          <div class="grid gap-3">
            <UFormField label="Название" required>
              <UInput v-if="lang === 'ru'" v-model="form.title" class="w-full" />
              <UInput v-else v-model="form.translations[lang].title" class="w-full" :placeholder="form.title" />
            </UFormField>
            <UFormField label="Описание">
              <UTextarea v-if="lang === 'ru'" v-model="form.description" :rows="7" class="w-full" />
              <UTextarea v-else v-model="form.translations[lang].description" :rows="7" class="w-full" :placeholder="form.description" />
            </UFormField>
          </div>
          <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <UFormField label="Адрес (slug, латиница)">
              <UInput v-model="form.slug" class="w-full" @update:model-value="(v: string) => (form.slug = v.toLowerCase().replace(/[^a-z0-9-]/g, '-'))" />
            </UFormField>
            <UFormField label="Тип">
              <USelect v-model="form.kind" :items="kinds" class="w-full" @update:model-value="onKind" />
            </UFormField>
          </div>
        </section>

        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Варианты и цены</h2>
          <ul class="grid gap-2">
            <li v-for="(v, i) in form.variants" :key="i" class="grid items-center gap-2 rounded-xl bg-gray-50 dark:bg-gray-800 p-3 md:grid-cols-[130px_90px_1fr_140px_auto_auto]">
              <USelect v-model="v.format" :items="formats" />
              <USelect v-if="v.format === 'print' || v.format === 'digital'" v-model="v.language" :items="[{ value: 'ru', label: 'RU' }, { value: 'uz', label: 'UZ' }]" placeholder="Язык" />
              <UInput v-else v-model="v.label" placeholder="M / DXIU" />
              <USelect v-model="v.image" :items="imageItems" placeholder="Фото варианта (необязательно)" />
              <UInput v-model.number="v.price" type="number" :min="0" placeholder="Цена, сум" />
              <UCheckbox v-model="v.in_stock" label="в наличии" />
              <UButton size="xs" color="error" variant="ghost" icon="i-lucide-x" @click="form.variants.splice(i, 1)" />
              <div v-if="v.format === 'digital'" class="flex flex-wrap items-center gap-2 text-xs md:col-span-6">
                <span :class="v.pdf_path ? 'text-green-600' : 'text-amber-600'">{{ v.pdf_path ? '✓ PDF загружен (личные ссылки, водяной знак)' : 'PDF не загружен — вариант не продаётся' }}</span>
                <label class="ml-auto inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-1.5 font-medium">
                  <UIcon :name="busy === `pdf${i}` ? 'i-lucide-loader-2' : 'i-lucide-upload'" class="w-3.5 h-3.5" :class="busy === `pdf${i}` ? 'animate-spin' : ''" />
                  {{ v.pdf_path ? 'Заменить PDF' : 'Загрузить PDF' }}
                  <input type="file" accept="application/pdf" class="hidden" @change="uploadPdf($event, v, i)" />
                </label>
              </div>
            </li>
          </ul>
          <UButton class="mt-3" size="sm" variant="outline" icon="i-lucide-plus" @click="addVariant">Вариант</UButton>
        </section>
      </div>

      <div class="grid h-fit gap-5">
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Фото ({{ form.images.length }}/4)</h2>
          <div class="grid grid-cols-2 gap-2">
            <div v-for="(src, i) in form.images" :key="src" class="group relative">
              <img :src="src.replace(/\.(webp|jpg)$/, '_sm.$1')" alt="" class="aspect-[4/5] w-full rounded-lg bg-gray-100 object-cover" />
              <span v-if="i === 0" class="absolute left-1 top-1 rounded bg-primary-500 px-1.5 text-[11px] text-white">обложка</span>
              <div class="absolute inset-x-1 bottom-1 flex justify-between opacity-0 group-hover:opacity-100 transition">
                <UButton size="xs" color="neutral" variant="solid" icon="i-lucide-arrow-left" :disabled="i === 0" @click="move(i)" />
                <UButton size="xs" color="error" variant="solid" icon="i-lucide-trash-2" @click="form.images.splice(i, 1)" />
              </div>
            </div>
            <label v-if="form.images.length < 4" class="grid aspect-[4/5] cursor-pointer place-items-center rounded-lg border-2 border-dashed border-gray-200 dark:border-gray-700 text-xs text-gray-400 hover:border-primary-400 hover:text-primary-500">
              <span>{{ busy === 'img' ? 'Сжимаю…' : '+ Фото' }}</span>
              <input type="file" accept="image/*" class="hidden" @change="uploadImage" />
            </label>
          </div>
          <p class="mt-2 text-xs text-gray-400">Фото сжимаются автоматически (WebP 1600px + превью).</p>
        </section>

        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 grid gap-2">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Показ</h2>
          <UCheckbox v-model="form.is_visible" label="Показывать на сайте" />
          <UCheckbox v-model="form.in_stock" label="В наличии (печатные книги и мерч)" />
        </section>

        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 p-5 grid gap-3">
          <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">Фискальный чек</h2>
          <UFormField label="ИКПУ (MXIK)"><UInput v-model="form.ikpu" class="w-full" /></UFormField>
          <UFormField label="Код упаковки"><UInput v-model="form.package_code" class="w-full" /></UFormField>
          <UFormField label="Ставка НДС, %"><UInput v-model.number="form.vat_percent" type="number" :min="0" :max="100" class="w-full" /></UFormField>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({ middleware: 'auth' })
const route = useRoute()
const id = route.params.id as string
const isNew = id === 'new'
const { apiFetch } = useApi()
const config = useRuntimeConfig()
const token = useCookie('admin_token')

const lang = ref<'ru' | 'uz' | 'en'>('ru')
const saving = ref(false)
const busy = ref('')
const err = ref('')

const kinds = [{ value: 'book', label: 'Книга / методичка' }, { value: 'apparel', label: 'Одежда (размеры)' }, { value: 'merch', label: 'Мерч' }]
const formats = [
  { value: 'print', label: 'Печатная' }, { value: 'digital', label: 'PDF' }, { value: 'size', label: 'Размер' },
  { value: 'design', label: 'Дизайн' }, { value: 'default', label: 'Обычный' },
]
const preset: Record<string, any[]> = {
  book: [{ format: 'print', language: 'ru' }, { format: 'digital', language: 'ru' }],
  apparel: ['S', 'M', 'L', 'XL', 'XXL'].map(label => ({ format: 'size', label })),
  merch: [{ format: 'default' }],
}
const blankVariant = (v: any = {}) => ({ id: null, format: 'default', language: null, label: '', label_translations: {}, price: 0, in_stock: true, pdf_path: null, image: null, ...v })

const form = reactive<any>({
  slug: '', kind: 'book', title: '', description: '', translations: { uz: { title: '', description: '' }, en: { title: '', description: '' } },
  images: [], in_stock: true, is_visible: true, ikpu: '', package_code: '', vat_percent: 0, variants: preset.book.map(blankVariant),
})

if (!isNew) {
  const p = await apiFetch<any>(`/admin/shop/products/${id}`)
  Object.assign(form, p, {
    translations: { uz: { title: '', description: '', ...(p.translations?.uz ?? {}) }, en: { title: '', description: '', ...(p.translations?.en ?? {}) } },
    variants: p.variants.map((v: any) => blankVariant(v)),
  })
}

const imageItems = computed(() => form.images.map((src: string, i: number) => ({ value: src, label: `Фото ${i + 1}` })))

function onKind(k: string) {
  if (isNew) form.variants = preset[k].map(blankVariant)
}
function addVariant() {
  form.variants.push(blankVariant({ format: form.kind === 'apparel' ? 'size' : form.kind === 'book' ? 'print' : 'default', price: form.variants[0]?.price ?? 0 }))
}
function move(i: number) {
  const a = form.images
  ;[a[i - 1], a[i]] = [a[i], a[i - 1]]
}

async function upload(path: string, field: string, file: File) {
  const fd = new FormData()
  fd.append(field, file)
  return $fetch<any>(`${config.public.apiBase}${path}`, { method: 'POST', body: fd, headers: { Authorization: `Bearer ${token.value}`, Accept: 'application/json' } })
}
async function uploadImage(e: Event) {
  const f = (e.target as HTMLInputElement).files?.[0]
  if (!f) return
  busy.value = 'img'
  try {
    const r = await upload('/admin/shop/upload/image', 'image', f)
    form.images.push(r.url)
  } catch (x: any) {
    err.value = x?.data?.message ?? 'Ошибка загрузки'
  } finally {
    busy.value = ''
    ;(e.target as HTMLInputElement).value = ''
  }
}
async function uploadPdf(e: Event, v: any, i: number) {
  const f = (e.target as HTMLInputElement).files?.[0]
  if (!f) return
  busy.value = `pdf${i}`
  try {
    const r = await upload('/admin/shop/upload/pdf', 'pdf', f)
    v.pdf_path = r.path
  } catch (x: any) {
    err.value = x?.data?.message === 'pdf_unsupported' ? 'Этот PDF не удаётся обработать для водяного знака' : (x?.data?.message ?? 'Ошибка загрузки')
  } finally {
    busy.value = ''
  }
}

async function save() {
  err.value = ''
  saving.value = true
  try {
    const body = { ...form, variants: form.variants.map((v: any) => ({ ...v, language: ['print', 'digital'].includes(v.format) ? v.language : null })) }
    const res = await apiFetch<any>(isNew ? '/admin/shop/products' : `/admin/shop/products/${id}`, { method: isNew ? 'POST' : 'PUT', body })
    await navigateTo(isNew ? `/shop/products/${res.id}` : '/shop/products')
  } catch (x: any) {
    err.value = x?.data?.message ?? 'Ошибка сохранения'
  } finally {
    saving.value = false
  }
}
async function remove() {
  if (!confirm('Удалить товар? Если по нему были заказы, он будет только скрыт.')) return
  await apiFetch(`/admin/shop/products/${id}`, { method: 'DELETE' })
  await navigateTo('/shop/products')
}
</script>

