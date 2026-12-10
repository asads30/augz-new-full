<template>
  <section ref="root" class="bg-gray-50 pb-16 md:pb-24" aria-labelledby="stats-heading">
    <div class="container mx-auto px-4">
      <div class="relative overflow-hidden rounded-3xl bg-gray-950 px-6 py-10 text-white md:px-12 md:py-14">
        <!-- атмосфера: медное свечение и логотип-водяной знак -->
        <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-(--theme-color) opacity-20 blur-3xl" />
        <img src="/logos/main/ru.webp" alt="" width="192" height="182" loading="lazy" decoding="async" class="w-auto pointer-events-none absolute -bottom-8 -right-6 hidden h-64 opacity-[0.04] brightness-0 invert md:block" />

        <div class="relative flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
          <div>
            <span class="text-xs font-bold uppercase tracking-widest text-(--theme-color)">{{ lt(stats?.label) }}</span>
            <h2 id="stats-heading" class="mt-2 text-3xl font-black uppercase leading-none tracking-tight md:text-4xl">{{ lt(stats?.heading) }}</h2>
          </div>
        </div>

        <dl class="relative mt-10 grid grid-cols-2 gap-y-10 md:mt-12 lg:grid-cols-4">
          <div
            v-for="(item, i) in parsed"
            :key="i"
            class="flex flex-col gap-3 px-2 md:px-6"
            :class="[i % 2 ? 'border-l border-white/10' : '', i === 2 ? 'lg:border-l lg:border-white/10' : '']"
          >
            <dt class="order-3 text-sm leading-snug text-white/60">{{ item.label }}</dt>
            <dd class="order-1">
              <span class="grid h-11 w-11 place-items-center rounded-full ring-1 ring-white/15">
                <Icon :name="item.icon" class="h-5 w-5 text-(--theme-color)" />
              </span>
            </dd>
            <dd class="order-2 text-4xl font-black leading-none tracking-tight tabular-nums md:text-6xl">
              <!-- «компаний-членов» — ссылка на реестр, число считается из реестра -->
              <NuxtLink v-if="item.registry" :to="localePath('/members/companies')" class="hover:text-(--theme-color) transition-colors">
                {{ format(display[i] ?? item.number) }}
              </NuxtLink>
              <template v-else-if="Number.isFinite(item.number)">{{ item.prefix }}{{ format(display[i] ?? item.number) }}<span class="text-(--theme-color)">{{ item.suffix }}</span></template>
              <template v-else>{{ item.raw }}</template>
            </dd>
          </div>
        </dl>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
const pageContent = usePageContent()
const lt = useLocaleText()
const localePath = useLocalePath()
const { data: registry } = await useRegistryMeta()
// живой счётчик — только когда реестр запущен (REGISTRY_PUBLIC) и в нём есть компании
const memberCount = computed(() => (registry.value?.public ? registry.value.counts.companies : 0) ?? 0)
// пункт про компании-членов узнаём по иконке или подписи
const isMembersItem = (item: any) => item.icon === 'heroicons:user-group' || /член|a'zo|member/i.test(String(item.label?.ru ?? '') + String(item.label?.en ?? ''))

const stats = computed(() => pageContent.value?.stats)

// «3000+» → число 3000 + суффикс «+» (для анимированного счётчика)
const parsed = computed(() => (stats.value?.items ?? []).map((item: any) => {
  const raw = String(lt(item.value) ?? '')
  const m = raw.match(/^([^\d]*)([\d\s.,]+)(.*)$/)
  const number = m ? Number(m[2]!.replace(/[\s,]/g, '')) : NaN
  // пока реестр пуст — показываем цифру из админки как есть
  if (isMembersItem(item) && memberCount.value > 0) {
    return { icon: item.icon, label: lt(item.label), raw: String(memberCount.value), number: memberCount.value, prefix: '', suffix: '', registry: true }
  }
  return { icon: item.icon, label: lt(item.label), raw, number, prefix: m?.[1] ?? '', suffix: m ? m[3]! : '', registry: false }
}))

const display = ref<number[]>([])
const format = (n: number) => (Number.isFinite(n) ? n.toLocaleString('ru-RU').replace(/ /g, ' ') : '')

// счётчик запускается один раз, когда блок появляется на экране
const root = ref<HTMLElement | null>(null)
onMounted(() => {
  if (!root.value || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
  display.value = parsed.value.map(() => 0)
  const io = new IntersectionObserver(([e]) => {
    if (!e?.isIntersecting) return
    io.disconnect()
    const start = performance.now()
    const dur = 1400
    const tick = (now: number) => {
      const k = Math.min(1, (now - start) / dur)
      const ease = 1 - Math.pow(1 - k, 3)
      display.value = parsed.value.map(p => (Number.isFinite(p.number) ? Math.round(p.number * ease) : 0))
      if (k < 1) requestAnimationFrame(tick)
    }
    requestAnimationFrame(tick)
  }, { threshold: 0.35 })
  io.observe(root.value)
})
</script>
