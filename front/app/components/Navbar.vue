<template>
  <header class="sticky top-0 z-50 bg-white border-b border-gray-100">
    <div class="container mx-auto px-4">

      <!-- Row 1: Logo + actions -->
      <div class="py-3 flex justify-between items-center border-b border-gray-50">
        <Logo />

        <!-- Desktop actions -->
        <div class="hidden lg:flex items-center gap-x-5">
          <LocaleSwitcher />
          <NuxtLink :to="localePath('/report')">
            <UiButton>{{ t('nav.report') || 'Подать жалобу' }}</UiButton>
          </NuxtLink>
        </div>

        <!-- Mobile burger -->
        <button type="button" @click="open = !open" class="lg:hidden cursor-pointer p-2 -mr-2 rounded-md hover:bg-gray-50 transition">
          <svg v-if="!open" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
          <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Row 2: Nav links (desktop only); пункт с вложенными ссылками — выпадающее меню -->
      <nav class="hidden lg:flex flex-wrap items-center gap-x-1 py-1.5">
        <template v-for="link in links" :key="link.href">
          <div v-if="link.children?.length" class="relative" @mouseenter="openMenu = link.href" @mouseleave="openMenu = null" @focusout="onFocusOut($event, link.href)">
            <button
              type="button"
              class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md text-sm whitespace-nowrap hover:text-(--theme-color) hover:bg-orange-50 transition-colors cursor-pointer"
              :class="isActive(link) ? 'text-(--theme-color) font-semibold' : 'text-gray-600'"
              :aria-expanded="openMenu === link.href"
              aria-haspopup="true"
              @click="openMenu = link.href"
              @keydown.esc="openMenu = null"
            >
              {{ lt(link.label) }}
              <svg class="w-3.5 h-3.5 transition-transform" :class="openMenu === link.href ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
            </button>
            <div v-show="openMenu === link.href" class="absolute left-0 top-full z-50 pt-1">
              <ul class="min-w-64 rounded-xl border border-gray-100 bg-white p-1.5 shadow-lg">
                <li v-for="child in link.children" :key="child.href">
                  <NuxtLink
                    :to="localePath(child.href)"
                    class="block rounded-lg px-3 py-2 text-sm hover:bg-orange-50 hover:text-(--theme-color) transition-colors"
                    :class="$route.path === localePath(child.href) ? 'text-(--theme-color) font-semibold' : 'text-gray-700'"
                    @click="openMenu = null"
                  >
                    {{ lt(child.label) }}
                  </NuxtLink>
                </li>
              </ul>
            </div>
          </div>
          <NuxtLink
            v-else
            :to="localePath(link.href)"
            class="px-3 py-1.5 rounded-md text-sm whitespace-nowrap hover:text-(--theme-color) hover:bg-orange-50 transition-colors"
            :class="isActive(link) ? 'text-(--theme-color) font-semibold' : 'text-gray-600'"
          >
            {{ lt(link.label) }}
          </NuxtLink>
        </template>
      </nav>

      <!-- Mobile dropdown -->
      <div v-show="open" class="lg:hidden pb-5 border-t border-gray-100 pt-4 flex flex-col gap-y-5">
        <ul class="flex flex-col gap-y-1">
          <li v-for="link in links" :key="link.href">
            <template v-if="link.children?.length">
              <span class="block px-2 pt-2 pb-1 text-xs font-bold uppercase tracking-widest text-gray-400">{{ lt(link.label) }}</span>
              <NuxtLink
                v-for="child in link.children"
                :key="child.href"
                :to="localePath(child.href)"
                @click="open = false"
                class="block pl-4 pr-2 py-2 rounded-md hover:bg-gray-50 hover:text-(--theme-color) transition"
              >
                {{ lt(child.label) }}
              </NuxtLink>
            </template>
            <NuxtLink
              v-else
              :to="localePath(link.href)"
              @click="open = false"
              class="block px-2 py-2 rounded-md hover:bg-gray-50 hover:text-(--theme-color) transition"
            >
              {{ lt(link.label) }}
            </NuxtLink>
          </li>
        </ul>
        <div class="flex items-center gap-x-4 pt-3 border-t border-gray-100">
          <LocaleSwitcher />
          <NuxtLink :to="localePath('/report')">
            <UiButton>{{ t('nav.report') || 'Подать жалобу' }}</UiButton>
          </NuxtLink>
        </div>
      </div>

    </div>
  </header>
</template>

<script setup lang="ts">
const { t } = useI18n()
const localePath = useLocalePath()
const config = useRuntimeConfig()
const lt = useLocaleText()
const route = useRoute()

const open = ref(false)
const openMenu = ref<string | null>(null)

// пункт подсвечен, если открыт он сам или любая вложенная страница (у «Реестра» — /members/*, /partners, /verify)
function isActive(link: any): boolean {
  const hrefs: string[] = [link.href, ...(link.children ?? []).map((c: any) => c.href)]
  return hrefs.some(h => route.path === localePath(h) || route.path.startsWith(localePath(h) + '/'))
}
function onFocusOut(e: FocusEvent, href: string) {
  const next = e.relatedTarget as Node | null
  if (!next || !(e.currentTarget as HTMLElement).contains(next)) { if (openMenu.value === href) openMenu.value = null }
}
watch(() => route.fullPath, () => { openMenu.value = null })

const { data: links } = await useAsyncData(
  'navbar-links',
  () => $fetch<{ data: any[] }>(`${config.public.apiBase}/navbar`)
    .then(res => res.data),
  { default: () => [] }
)
</script>
