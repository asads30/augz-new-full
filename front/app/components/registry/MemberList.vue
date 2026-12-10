<template>
  <section class="bg-gray-50 pb-16 md:pb-24">
    <div class="container mx-auto px-4 pt-6 md:pt-8">
      <!-- Проверка членства + счётчики -->
      <div class="grid gap-4 lg:grid-cols-[1fr_auto] lg:items-center rounded-2xl border border-gray-100 bg-white p-4 shadow-xs md:p-6">
        <div>
          <h2 class="mb-3 text-sm font-bold uppercase tracking-widest text-gray-900">{{ t('registry.check_title') }}</h2>
          <RegistryCheckForm :type="type" />
        </div>
        <dl class="grid grid-cols-3 gap-2 lg:gap-8 lg:pl-8 lg:border-l lg:border-gray-100">
          <div v-for="s in stats" :key="s.label" class="text-center lg:text-left">
            <dd class="text-2xl md:text-3xl font-black tabular-nums text-gray-900">{{ s.value }}</dd>
            <dt class="text-xs text-gray-500">{{ s.label }}</dt>
          </div>
        </dl>
      </div>

      <!-- Поиск и сортировка -->
      <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="relative flex-1">
          <Icon name="heroicons:magnifying-glass" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
          <input
            v-model="search"
            type="search"
            :placeholder="t(type === 'company' ? 'registry.search_company' : 'registry.search_person')"
            :aria-label="t(type === 'company' ? 'registry.search_company' : 'registry.search_person')"
            class="w-full rounded-xl border border-gray-200 bg-white py-2.5 pl-10 pr-4 text-sm focus:border-(--theme-color) focus:outline-none"
          />
        </div>
        <label class="flex items-center gap-2 text-sm text-gray-500">
          <span class="whitespace-nowrap">{{ t('registry.sort') }}:</span>
          <select :value="query.sort || 'name'" class="rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-(--theme-color) focus:outline-none" @change="setQuery({ sort: ($event.target as HTMLSelectElement).value === 'joined' ? 'joined' : undefined })">
            <option value="name">{{ t('registry.sort_name') }}</option>
            <option value="joined">{{ t('registry.sort_joined') }}</option>
          </select>
        </label>
      </div>

      <div class="mt-6 grid gap-6 lg:grid-cols-[260px_1fr]">
        <!-- Фильтры: на десктопе — колонка слева, на телефоне — шторка по кнопке «Фильтры» -->
        <aside
          class="lg:block"
          :class="filtersOpen ? 'fixed inset-0 z-50 flex flex-col bg-white lg:static lg:z-auto lg:bg-transparent' : 'hidden'"
          :aria-label="t('registry.filters')"
        >
          <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3 lg:hidden">
            <span class="font-bold">{{ t('registry.filters') }}</span>
            <button type="button" class="p-2 -mr-2 cursor-pointer" :aria-label="t('registry.close')" @click="filtersOpen = false">
              <Icon name="heroicons:x-mark" class="h-5 w-5" />
            </button>
          </div>
          <div class="flex-1 overflow-y-auto p-4 lg:p-0 flex flex-col gap-5">
            <fieldset v-for="g in groups" :key="g.key" class="flex flex-col gap-1.5">
              <legend class="mb-1.5 text-xs font-bold uppercase tracking-widest text-gray-400">{{ g.label }}</legend>
              <label v-for="o in g.visible" :key="o.code" class="flex cursor-pointer items-start gap-2 text-sm text-gray-700 hover:text-gray-900">
                <input type="checkbox" class="mt-0.5 accent-(--theme-color)" :checked="selected(g.key).includes(o.code)" @change="toggle(g.key, o.code)" />
                <span>{{ l10n(o.name) }}</span>
              </label>
              <button v-if="g.options.length > g.visible.length" type="button" class="self-start text-xs font-semibold text-(--theme-color) cursor-pointer" @click="expanded[g.key] = true">
                {{ t('registry.show_more') }} ({{ g.options.length - g.visible.length }})
              </button>
            </fieldset>
            <label v-if="type === 'company'" class="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
              <input type="checkbox" class="accent-(--theme-color)" :checked="query.suspended === '1'" @change="setQuery({ suspended: query.suspended === '1' ? undefined : '1' })" />
              {{ t('registry.show_suspended') }}
            </label>
            <button v-if="hasFilters" type="button" class="self-start text-sm font-semibold text-gray-500 underline underline-offset-4 hover:text-gray-900 cursor-pointer" @click="resetFilters">
              {{ t('registry.reset') }}
            </button>
          </div>
          <div class="border-t border-gray-100 p-4 lg:hidden">
            <button type="button" class="w-full rounded-xl bg-(--theme-color) py-3 font-semibold text-white cursor-pointer" @click="filtersOpen = false">
              {{ t('registry.apply') }} ({{ total }})
            </button>
          </div>
        </aside>

        <div>
          <p class="mb-4 text-sm text-gray-500" aria-live="polite">{{ t('registry.found', { n: total }) }}</p>

          <div v-if="pending && !items.length" class="flex justify-center py-20">
            <Icon name="heroicons:arrow-path" class="h-5 w-5 animate-spin text-gray-300" />
          </div>
          <div v-else-if="!items.length" class="rounded-2xl border border-dashed border-gray-200 bg-white px-6 py-16 text-center text-gray-500">
            {{ t('registry.empty') }}
            <button v-if="hasFilters || search" type="button" class="mt-3 block mx-auto text-sm font-semibold text-(--theme-color) cursor-pointer" @click="resetFilters(); search = ''">{{ t('registry.reset') }}</button>
          </div>
          <div v-else class="grid gap-3 md:gap-4" :class="type === 'company' ? 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3' : 'grid-cols-2 md:grid-cols-3 xl:grid-cols-4'">
            <template v-if="type === 'company'">
              <RegistryCompanyCard v-for="m in items" :key="m.slug" :item="m" />
            </template>
            <template v-else>
              <RegistryPersonCard v-for="m in items" :key="m.slug" :item="m" />
            </template>
          </div>

          <div v-if="items.length < total" class="mt-8 flex justify-center">
            <button type="button" :disabled="loadingMore" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-6 py-3 text-sm font-semibold hover:border-(--theme-color) disabled:opacity-60 cursor-pointer" @click="loadMore">
              <Icon v-if="loadingMore" name="heroicons:arrow-path" class="h-4 w-4 animate-spin" />
              {{ t('registry.show_more') }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Кнопка «Фильтры» снизу на телефоне -->
    <button
      v-show="!filtersOpen"
      type="button"
      class="fixed bottom-[max(16px,env(safe-area-inset-bottom))] left-1/2 z-40 -translate-x-1/2 inline-flex items-center gap-2 rounded-full bg-gray-900 px-5 py-3 text-sm font-semibold text-white shadow-lg lg:hidden cursor-pointer"
      @click="filtersOpen = true"
    >
      <Icon name="heroicons:adjustments-horizontal" class="h-4 w-4" />
      {{ t('registry.filters') }}<span v-if="filterCount" class="grid h-5 min-w-5 place-items-center rounded-full bg-(--theme-color) px-1 text-xs">{{ filterCount }}</span>
    </button>
  </section>
</template>

<script setup lang="ts">
import type { DictItem, MemberListItem } from '~/composables/useRegistry'

// fixed — закреплённый фильтр страницы отрасли / региона (в адрес не пишется, в панели не показывается)
const props = defineProps<{ type: 'company' | 'person'; fixed?: Record<string, string> }>()
const { t, locale } = useI18n()
const l10n = useL10n()
const route = useRoute()
const router = useRouter()
const api = useRegistryApi()
const { data: meta } = await useRegistryMeta()

// ключи фильтров в адресе страницы: ?region=tashkent-city&industry=it — ссылкой можно поделиться
const FILTER_KEYS = (props.type === 'company' ? ['industry', 'region', 'role'] : ['specialization', 'region', 'certificate'])
  .filter(k => !props.fixed?.[k])
const ALL_KEYS = [...FILTER_KEYS, 'q', 'sort', 'suspended']

const query = computed(() => {
  const out: Record<string, string> = {}
  for (const k of ALL_KEYS) {
    const v = route.query[k]
    if (typeof v === 'string' && v) out[k] = v
  }
  return out
})

function setQuery(patch: Record<string, string | undefined>) {
  const next: Record<string, string> = { ...query.value }
  for (const [k, v] of Object.entries(patch)) {
    if (v) next[k] = v
    else delete next[k]
  }
  router.replace({ query: next })
}

const selected = (key: string) => (query.value[key] ?? '').split(',').filter(Boolean)
function toggle(key: string, code: string) {
  const cur = selected(key)
  const next = cur.includes(code) ? cur.filter(c => c !== code) : [...cur, code]
  setQuery({ [key]: next.join(',') || undefined })
}
const filterCount = computed(() => FILTER_KEYS.reduce((n, k) => n + selected(k).length, 0) + (query.value.suspended ? 1 : 0))
const hasFilters = computed(() => filterCount.value > 0)
function resetFilters() {
  setQuery(Object.fromEntries([...FILTER_KEYS, 'suspended'].map(k => [k, undefined])))
}

// поиск — с задержкой, чтобы не дёргать API на каждую букву
const search = ref(query.value.q ?? '')
let timer: ReturnType<typeof setTimeout> | undefined
watch(search, (v) => {
  clearTimeout(timer)
  timer = setTimeout(() => setQuery({ q: v.trim() || undefined }), 350)
})
watch(() => query.value.q, (v) => { if ((v ?? '') !== search.value.trim()) search.value = v ?? '' })

const expanded = reactive<Record<string, boolean>>({})
const dictKey: Record<string, string> = { industry: 'industry', region: 'region', role: 'procurement_role', specialization: 'specialization', certificate: 'person_certificate' }
const groupLabel: Record<string, string> = { industry: 'filter_industry', region: 'filter_region', role: 'filter_role', specialization: 'filter_specialization', certificate: 'filter_certificate' }
const groups = computed(() => FILTER_KEYS.map((key) => {
  const options: DictItem[] = meta.value?.dictionaries[dictKey[key]!] ?? []
  // выбранные значения всегда видны, даже если список свёрнут
  const visible = expanded[key] || options.length <= 7 ? options : options.filter((o, i) => i < 6 || selected(key).includes(o.code))
  return { key, label: t(`registry.${groupLabel[key]}`), options, visible }
}))

const stats = computed(() => [
  { value: props.type === 'company' ? meta.value?.counts.companies ?? 0 : meta.value?.counts.people ?? 0, label: t('registry.stat_members') },
  { value: meta.value?.counts.regions ?? 0, label: t('registry.stat_regions') },
  { value: meta.value?.counts.industries ?? 0, label: t('registry.stat_industries') },
])

// первая страница — на сервере (SSR, индексируется); «Показать ещё» дозагружает следующие
const endpoint = props.type === 'company' ? 'companies' : 'people'
const params = computed(() => ({ ...query.value, ...props.fixed, lang: locale.value, per_page: 24 }))
const { data, pending } = await useAsyncData(
  `registry-${endpoint}${props.fixed ? '-' + Object.entries(props.fixed).map(([k, v]) => `${k}=${v}`).join('&') : ''}`,
  () => $fetch<{ data: MemberListItem[]; meta: { total: number; page: number; last_page: number } }>(`${api}/${endpoint}`, { query: { ...params.value, page: 1 } }),
  { watch: [params] },
)
const more = ref<MemberListItem[]>([])
const page = ref(1)
watch(params, () => { more.value = []; page.value = 1 })
const items = computed(() => [...(data.value?.data ?? []), ...more.value])
const total = computed(() => data.value?.meta.total ?? 0)
const loadingMore = ref(false)
async function loadMore() {
  loadingMore.value = true
  try {
    const res = await $fetch<{ data: MemberListItem[] }>(`${api}/${endpoint}`, { query: { ...params.value, page: page.value + 1 } })
    more.value.push(...res.data)
    page.value++
  } finally {
    loadingMore.value = false
  }
}

// «Вернуться к реестру» на карточке ведёт сюда же, с теми же фильтрами
const back = useState<Record<string, string>>('registry-back', () => ({}))
watch(() => route.fullPath, (p) => { back.value[endpoint] = p }, { immediate: true })

const filtersOpen = ref(false)
watch(filtersOpen, (v) => { if (import.meta.client) document.documentElement.style.overflow = v ? 'hidden' : '' })
onBeforeUnmount(() => { if (import.meta.client) document.documentElement.style.overflow = '' })
</script>
