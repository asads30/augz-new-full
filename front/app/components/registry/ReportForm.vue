<template>
  <div>
    <div class="flex flex-wrap gap-x-5 gap-y-2">
      <button type="button" class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-900 cursor-pointer" @click="open('error')">
        <Icon name="heroicons:flag" class="h-4 w-4" />{{ t('registry.report') }}
      </button>
      <button v-if="subject === 'person'" type="button" class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-gray-900 cursor-pointer" @click="open('removal')">
        <Icon name="heroicons:eye-slash" class="h-4 w-4" />{{ t('registry.report_removal') }}
      </button>
    </div>

    <Teleport to="body">
      <div v-if="kind" class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center sm:p-4" @click.self="kind = null" @keydown.esc="kind = null">
        <form class="shop-sheet w-full max-w-md rounded-t-2xl bg-white p-6 sm:rounded-2xl" role="dialog" aria-modal="true" :aria-label="title" @submit.prevent="send">
          <div class="mb-4 flex items-start justify-between gap-4">
            <h2 class="text-lg font-black">{{ title }}</h2>
            <button type="button" class="-mr-2 -mt-1 p-2 cursor-pointer" :aria-label="t('registry.close')" @click="kind = null"><Icon name="heroicons:x-mark" class="h-5 w-5" /></button>
          </div>
          <template v-if="!sent">
            <label class="block text-sm font-semibold text-gray-700">
              {{ kind === 'removal' ? t('registry.report_removal_message') : t('registry.report_message') }}
              <textarea v-model="message" required minlength="5" maxlength="2000" rows="4" class="mt-1 w-full rounded-xl border border-gray-200 px-3 py-2 text-sm font-normal focus:border-(--theme-color) focus:outline-none" />
            </label>
            <label class="mt-3 block text-sm font-semibold text-gray-700">
              {{ t('registry.report_contact') }}
              <input v-model="contact" required maxlength="200" class="mt-1 w-full rounded-xl border border-gray-200 px-3 py-2 text-sm font-normal focus:border-(--theme-color) focus:outline-none" />
            </label>
            <!-- ловушка для ботов -->
            <input v-model="website" type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true" />
            <p v-if="error" class="mt-3 text-sm text-red-600">{{ error }}</p>
            <button type="submit" :disabled="sending" class="mt-5 w-full rounded-xl bg-(--theme-color) py-3 font-semibold text-white disabled:opacity-60 cursor-pointer">{{ t('registry.report_send') }}</button>
          </template>
          <p v-else class="rounded-xl bg-green-50 px-4 py-3 text-sm text-green-800">{{ t('registry.report_sent') }}</p>
        </form>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
const props = defineProps<{ subject: 'company' | 'person' | 'partner'; slug: string }>()
const { t } = useI18n()
const api = useRegistryApi()

const kind = ref<null | 'error' | 'removal'>(null)
const message = ref('')
const contact = ref('')
const website = ref('')
const sending = ref(false)
const sent = ref(false)
const error = ref('')
const title = computed(() => t(kind.value === 'removal' ? 'registry.report_removal_title' : 'registry.report_title'))

function open(k: 'error' | 'removal') {
  kind.value = k
  sent.value = false
  error.value = ''
}

async function send() {
  sending.value = true
  error.value = ''
  try {
    await $fetch(`${api}/reports`, {
      method: 'POST',
      body: { subject: props.subject, slug: props.slug, kind: kind.value, message: message.value, contact: contact.value, ...(website.value ? { website: website.value } : {}) },
    })
    sent.value = true
    track('registry_report', { kind: kind.value })
    message.value = ''
  } catch {
    error.value = t('registry.report_error')
  } finally {
    sending.value = false
  }
}
</script>
