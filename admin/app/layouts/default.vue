<template>
  <div class="min-h-screen bg-gray-50 dark:bg-gray-950 flex">
    <aside class="w-60 shrink-0 bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 flex flex-col">
      <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary-500 flex items-center justify-center text-white font-black text-sm">А</div>
        <span class="font-bold text-sm text-gray-900 dark:text-white">АУГЗ Админ</span>
      </div>

      <nav class="flex-1 p-3 flex flex-col gap-1 overflow-y-auto">
        <template v-for="(sec, si) in sections" :key="sec.title">
          <div v-if="si" class="my-1 border-t border-gray-100 dark:border-gray-800" />
          <p class="px-3 pt-1 pb-0.5 text-[10px] font-bold uppercase tracking-widest text-gray-300 dark:text-gray-600">{{ sec.title }}</p>
          <NuxtLink
            v-for="link in sec.links"
            :key="link.to"
            :to="link.to"
            class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
            :class="(sec.exact ? $route.path === link.to : $route.path.startsWith(link.to))
              ? 'bg-primary-50 dark:bg-primary-950 text-primary-600 dark:text-primary-400'
              : 'text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-gray-900 dark:hover:text-white'"
          >
            <UIcon :name="link.icon" class="w-4 h-4 shrink-0" />
            {{ link.label }}
            <span v-if="link.badge" class="ml-auto rounded-full bg-primary-500 px-1.5 text-[10px] font-bold text-white">{{ link.badge }}</span>
          </NuxtLink>
        </template>
      </nav>

      <div class="p-3 border-t border-gray-100 dark:border-gray-800">
        <div class="px-3 py-2 text-xs text-gray-400 truncate mb-1">{{ user?.email }}</div>
        <button
          class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-red-50 dark:hover:bg-red-950 hover:text-red-600 dark:hover:text-red-400 transition-colors"
          @click="logout"
        >
          <UIcon name="i-lucide-log-out" class="w-4 h-4 shrink-0" />
          Выйти
        </button>
      </div>
    </aside>

    <main class="flex-1 min-w-0">
      <slot />
    </main>
  </div>
</template>

<script setup lang="ts">
defineOptions({ name: 'DefaultLayout' })

const { user, logout } = useAuth()
const shopRole = useShopRole()
const shopLinks = computed(() => [
  { to: '/shop/orders',    icon: 'i-lucide-shopping-bag',  label: 'Заказы' },
  { to: '/shop/callbacks', icon: 'i-lucide-phone-call',    label: 'Перезвонить' },
  ...(shopRole.value === 'admin' ? [
    { to: '/shop/products', icon: 'i-lucide-package',      label: 'Товары' },
    { to: '/shop/settings', icon: 'i-lucide-sliders-horizontal', label: 'Настройки магазина' },
  ] : []),
])

// роль registry (администратор реестра) видит только раздел «Реестр»;
// партнёры — только admin; справочники registry видит без права записи
const route = useRoute()
const { apiFetch } = useApi()
const newRequests = ref(0)
if (import.meta.client) {
  watch(shopRole, (r) => {
    if (r === 'registry' && !route.path.startsWith('/registry')) navigateTo('/registry/companies')
    if (r === 'admin' || r === 'registry') {
      apiFetch<{ new: number }>('/admin/registry/requests', { query: { status: 'new' } }).then(x => (newRequests.value = x.new)).catch(() => {})
    }
  }, { immediate: true })
}
const registryLinks = computed(() => [
  { to: '/registry/companies',    icon: 'i-lucide-building',     label: 'Юридические лица' },
  { to: '/registry/people',       icon: 'i-lucide-id-card',      label: 'Физические лица' },
  ...(shopRole.value === 'admin' ? [{ to: '/registry/partners', icon: 'i-lucide-handshake', label: 'Партнёры' }] : []),
  { to: '/registry/import',       icon: 'i-lucide-file-spreadsheet', label: 'Импорт из Excel' },
  { to: '/registry/requests',     icon: 'i-lucide-flag',         label: 'Заявки на исправление', badge: newRequests.value || undefined },
  { to: '/registry/reports',      icon: 'i-lucide-chart-column', label: 'Отчёты' },
  { to: '/registry/dictionaries', icon: 'i-lucide-list',         label: 'Справочники' },
])

type NavLink = { to: string; icon: string; label: string; badge?: number }
const sections = computed<{ title: string; links: NavLink[]; exact?: boolean }[]>(() => {
  const registry = { title: 'Реестр', links: registryLinks.value }
  if (shopRole.value === 'registry') return [registry]
  const list: { title: string; links: NavLink[]; exact?: boolean }[] = [
    { title: 'Контент страниц', links: navLinks, exact: true },
    { title: 'Динамика', links: dynamicLinks },
  ]
  if (shopRole.value === 'admin') list.push(registry)
  list.push({ title: 'Магазин', links: shopLinks.value })
  list.push({ title: 'Система', links: [{ to: '/settings', icon: 'i-lucide-settings', label: 'Настройки' }] })
  return list
})

const navLinks = [
  { to: '/pages/home',       icon: 'i-lucide-layout',      label: 'Главная' },
  { to: '/pages/about',      icon: 'i-lucide-info',        label: 'Стр. о нас' },
  { to: '/pages/news',       icon: 'i-lucide-file-text',   label: 'Стр. новостей' },
  { to: '/pages/services',   icon: 'i-lucide-briefcase',   label: 'Стр. услуг' },
  { to: '/pages/membership', icon: 'i-lucide-users',       label: 'Стр. членства' },
  { to: '/pages/markets',    icon: 'i-lucide-store',       label: 'Стр. площадок' },
  { to: '/pages/contacts',   icon: 'i-lucide-phone',       label: 'Стр. контактов' },
  { to: '/pages/report',      icon: 'i-lucide-alert-triangle', label: 'Портал жалоб' },
  { to: '/pages/tenderzone',   icon: 'i-lucide-search',      label: 'TenderZone' },
  { to: '/pages/regulations', icon: 'i-lucide-scroll-text', label: 'Норм. документы' },
]

const dynamicLinks = [
  { to: '/complaints',   icon: 'i-lucide-alert-triangle',  label: 'Жалобы' },
  { to: '/leaders',     icon: 'i-lucide-user-circle',    label: 'Руководство' },
  { to: '/markets',     icon: 'i-lucide-building-2',     label: 'Торг. площадки' },
  { to: '/services',    icon: 'i-lucide-layers',         label: 'Услуги' },
  { to: '/news',        icon: 'i-lucide-newspaper',      label: 'Новости' },
  { to: '/events',      icon: 'i-lucide-calendar-days',  label: 'Мероприятия' },
  { to: '/videos',      icon: 'i-lucide-play-circle',    label: 'Видео' },
  { to: '/applications',icon: 'i-lucide-inbox',          label: 'Заявки' },
  { to: '/questions',   icon: 'i-lucide-message-circle', label: 'Вопросы' },
  { to: '/leads',       icon: 'i-lucide-zap',            label: 'Лиды' },
  { to: '/navbar',       icon: 'i-lucide-menu',             label: 'Навигация' },
  { to: '/footer',       icon: 'i-lucide-layout-panel-top', label: 'Футер' },
  { to: '/regulations',  icon: 'i-lucide-scroll-text',      label: 'Норм. документы' },
]
</script>
