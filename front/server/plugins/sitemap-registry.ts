// Пока реестр скрыт (REGISTRY_PUBLIC=false на бэкенде) — убираем его страницы из карты сайта.
// Модуль sitemap сам находит страницы в pages/, поэтому одного источника urls.ts мало.
const REGISTRY_PATH = /^(?:https?:\/\/[^/]+)?(?:\/(?:uz|en))?\/(?:members|partners|verify)(?:\/|$)/

export default defineNitroPlugin((nitroApp) => {
  nitroApp.hooks.hook('sitemap:resolved' as any, async (ctx: { urls: { loc: string }[] }) => {
    const api = String(useRuntimeConfig().public.apiBase).replace(/\/$/, '')
    const isPublic = await $fetch<{ public?: boolean }>(`${api}/registry/meta`).then(r => r.public === true).catch(() => false)
    if (!isPublic) ctx.urls = ctx.urls.filter(u => !REGISTRY_PATH.test(typeof u === 'string' ? u : u.loc))
  })
})
