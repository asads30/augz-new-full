/**
 * Картинка из CMS с проверкой: если файл не открывается (удалён, не перенесён на сервер),
 * возвращает '' — компонент показывает свою стандартную картинку вместо пустого фона.
 */
export function useVerifiedImage(src: () => string | null | undefined) {
  const broken = ref(false)
  if (import.meta.client) {
    watch(src, (url) => {
      broken.value = false
      if (!url) return
      const img = new Image()
      img.onerror = () => (broken.value = true)
      img.src = url
    }, { immediate: true })
  }
  return computed(() => (broken.value ? '' : src() || ''))
}
