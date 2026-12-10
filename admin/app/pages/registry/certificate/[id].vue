<template>
  <div class="cert-root">
    <div class="toolbar print:hidden">
      <UButton variant="ghost" icon="i-lucide-arrow-left" :to="back">К карточке</UButton>
      <p class="hint">Печать → «Сохранить как PDF», ориентация альбомная, поля «Нет», фон — включить.</p>
      <UButton icon="i-lucide-printer" :disabled="!printable" @click="print">Печать / PDF</UButton>
    </div>
    <UAlert v-if="!printable" color="warning" variant="soft" class="mx-auto mb-4 max-w-[297mm] print:hidden" :title="`Статус «${statusMeta(m.effective_status).label}»: свидетельство печатается только для действующих членов.`" />

    <article class="sheet">
      <div class="frame">
        <header class="head">
          <img :src="logo" alt="" class="logo">
          <div>
            <p class="org">Ассоциация участников государственных закупок</p>
            <p class="org-uz">Davlat xaridlari ishtirokchilari uyushmasi</p>
          </div>
        </header>

        <h1 class="title">Свидетельство о членстве</h1>
        <p class="title-uz">Aʼzolik guvohnomasi</p>
        <p class="number">№ {{ m.certificate_number }}</p>

        <p class="lead">Настоящим подтверждается, что</p>
        <p class="name">{{ m.name.ru }}</p>
        <p v-if="m.name.uz && m.name.uz !== m.name.ru" class="name-uz">{{ m.name.uz }}</p>
        <p v-if="m.type === 'company'" class="meta">ИНН {{ m.inn }}<span v-if="m.legal_address"> · {{ m.legal_address }}</span></p>
        <p v-else-if="m.specialization" class="meta">{{ dicts.label('specialization', m.specialization) }}</p>
        <p class="lead">является <b>{{ membershipLabel }}</b> Ассоциации участников государственных закупок</p>

        <div class="bottom">
          <dl class="dates">
            <div><dt>Дата вступления</dt><dd>{{ fmtDate(m.joined_at) }}</dd></div>
            <div><dt>Действительно до</dt><dd>{{ fmtDate(m.expires_at) }}</dd></div>
          </dl>
          <div class="sign">
            <div class="line" />
            <p>Председатель Ассоциации</p>
            <p class="mp">М.П.</p>
          </div>
          <figure class="qr">
            <img v-if="printable" :src="qr" alt="QR-код проверки">
            <figcaption>Проверить подлинность:<br><b>{{ verifyHost }}/verify/{{ m.certificate_number }}</b></figcaption>
          </figure>
        </div>
      </div>
    </article>
  </div>
</template>

<script setup lang="ts">
import logo from '~/assets/img/logo.svg'

definePageMeta({ middleware: 'auth', layout: false })
const route = useRoute()
const { apiFetch } = useApi()
const config = useRuntimeConfig()
const dicts = useRegistryDicts()
await dicts.ready
const m = await apiFetch<any>(`/admin/registry/members/${route.params.id}`)
const back = `/registry/${m.type === 'company' ? 'companies' : 'people'}/${m.id}`
const printable = m.effective_status === 'active'
const qr = `${config.public.apiBase}/registry/qr/${m.certificate_number}`
const verifyHost = String(config.public.siteUrl).replace(/^https?:\/\//, '').replace(/\/$/, '')
const typeLabel = dicts.label('membership_type', m.membership_type)
// «Действительный член» → «действительным членом»: в творительном падеже для частых типов
const instrumental: Record<string, string> = { full: 'действительным членом', resident: 'членом-резидентом', expert: 'членом-экспертом' }
const membershipLabel = instrumental[m.membership_type] ?? `членом (${typeLabel.toLowerCase()})`

useHead({ title: `Свидетельство ${m.certificate_number}`, htmlAttrs: { class: 'cert-print' } })
function print() {
  window.print()
}
</script>

<style>
@page { size: A4 landscape; margin: 0; }
html.cert-print, html.cert-print body { background: #e5e7eb; color-scheme: light; }
@media print {
  html.cert-print, html.cert-print body { background: #fff; }
}
</style>

<style scoped>
.cert-root { min-height: 100vh; padding: 24px 0 48px; font-family: 'Manrope', 'Segoe UI', Arial, sans-serif; color: #1f2937; }
.toolbar { display: flex; align-items: center; gap: 16px; max-width: 297mm; margin: 0 auto 16px; }
.hint { flex: 1; font-size: 12px; color: #6b7280; }
.sheet { width: 297mm; height: 210mm; margin: 0 auto; background: #fff; padding: 10mm; box-shadow: 0 10px 40px rgba(0,0,0,.15); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.frame { position: relative; height: 100%; border: 2.5mm double #d1832c; padding: 10mm 16mm; display: flex; flex-direction: column; align-items: center; text-align: center;
  background: radial-gradient(circle at 50% 45%, #fdf6ee 0, #fff 70%); }
.head { display: flex; align-items: center; gap: 5mm; align-self: flex-start; text-align: left; }
.logo { width: 18mm; height: auto; }
.org { font-size: 13pt; font-weight: 800; color: #111827; }
.org-uz { font-size: 10pt; color: #6b7280; }
.title { margin-top: 7mm; font-size: 30pt; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #d1832c; }
.title-uz { font-size: 12pt; letter-spacing: .2em; text-transform: uppercase; color: #9ca3af; }
.number { margin-top: 3mm; font-family: ui-monospace, Menlo, monospace; font-size: 14pt; font-weight: 700; }
.lead { margin-top: 6mm; font-size: 12pt; color: #4b5563; }
.lead b { color: #111827; }
.name { margin-top: 3mm; font-size: 24pt; font-weight: 800; line-height: 1.15; color: #111827; max-width: 230mm; }
.name-uz { font-size: 13pt; color: #6b7280; }
.meta { margin-top: 2mm; font-size: 10.5pt; color: #6b7280; }
.bottom { margin-top: auto; width: 100%; display: grid; grid-template-columns: 1fr 1fr auto; align-items: end; gap: 10mm; text-align: left; }
.dates { display: grid; gap: 2mm; font-size: 11pt; }
.dates dt { font-size: 8.5pt; text-transform: uppercase; letter-spacing: .08em; color: #9ca3af; }
.dates dd { font-weight: 700; }
.sign { position: relative; font-size: 10pt; color: #4b5563; }
.sign .line { border-bottom: 1px solid #9ca3af; width: 70mm; height: 12mm; }
.sign .mp { position: absolute; right: 0; top: 0; font-size: 9pt; color: #9ca3af; }
.qr { display: flex; align-items: center; gap: 4mm; }
.qr img { width: 30mm; height: 30mm; }
.qr figcaption { font-size: 8.5pt; color: #6b7280; max-width: 45mm; word-break: break-all; }
@media print {
  .cert-root { padding: 0; }
  .sheet { margin: 0; box-shadow: none; }
}
</style>
