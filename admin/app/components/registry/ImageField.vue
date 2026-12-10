<template>
  <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-gray-900">
    <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-gray-400">{{ kind === 'photo' ? 'Фото' : 'Логотип' }}</h2>
    <div class="flex items-center gap-4">
      <div class="grid shrink-0 place-items-center overflow-hidden bg-white ring-1 ring-gray-200" :class="kind === 'photo' ? 'h-24 w-24 rounded-full' : 'h-24 w-36 rounded-xl p-3'">
        <img v-if="modelValue" :src="modelValue" :alt="alt" :class="kind === 'photo' ? 'h-full w-full object-cover' : 'max-h-full max-w-full object-contain'" />
        <UIcon v-else :name="kind === 'photo' ? 'i-lucide-user' : 'i-lucide-image'" class="h-8 w-8 text-gray-300" />
      </div>
      <div class="grid gap-2">
        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium dark:border-gray-700">
          <UIcon :name="busy ? 'i-lucide-loader-2' : 'i-lucide-upload'" class="h-3.5 w-3.5" :class="busy ? 'animate-spin' : ''" />
          {{ modelValue ? 'Заменить' : 'Загрузить' }}
          <input type="file" :accept="kind === 'photo' ? 'image/jpeg,image/png,image/webp' : 'image/svg+xml,image/png,image/jpeg,image/webp'" class="hidden" @change="onFile" />
        </label>
        <UButton v-if="modelValue && !required" size="xs" color="error" variant="ghost" icon="i-lucide-x" @click="$emit('update:modelValue', null)">Убрать</UButton>
      </div>
    </div>
    <p class="mt-3 text-xs text-gray-400">{{ kind === 'photo' ? 'JPG/PNG, квадрат от 400×400, до 2 МБ. Сожмётся в WebP.' : 'SVG или PNG с прозрачным фоном, от 400 px по ширине, до 2 МБ.' }}</p>
    <ul v-if="warnings.length" class="mt-2 grid gap-1 text-xs text-amber-600">
      <li v-for="w in warnings" :key="w">⚠ {{ w }}</li>
    </ul>
    <p v-if="error" class="mt-2 text-xs text-red-500">{{ error }}</p>
  </section>
</template>

<script setup lang="ts">
const props = defineProps<{ modelValue: string | null; kind: 'logo' | 'photo' | 'partner'; alt?: string; required?: boolean }>()
const emit = defineEmits<{ 'update:modelValue': [v: string | null] }>()
const upload = useRegistryUpload()
const busy = ref(false)
const error = ref('')
const warnings = ref<string[]>([])

async function onFile(e: Event) {
  const input = e.target as HTMLInputElement
  const f = input.files?.[0]
  if (!f) return
  busy.value = true
  error.value = ''
  try {
    const r = props.kind === 'partner'
      ? await upload<{ url: string; warnings: string[] }>('/admin/registry/upload/partner-logo', f)
      : await upload<{ url: string; warnings: string[] }>('/admin/registry/upload/image', f, { kind: props.kind })
    warnings.value = r.warnings ?? []
    emit('update:modelValue', r.url)
  } catch (x: any) {
    error.value = apiError(x, 'Ошибка загрузки')
  } finally {
    busy.value = false
    input.value = ''
  }
}
</script>
