<template>
  <section id="shop-faq" class="bg-white border-t border-gray-100 py-14 md:py-20" aria-labelledby="shop-faq-title">
    <div class="container mx-auto px-4 max-w-3xl">
      <h2 id="shop-faq-title" class="text-2xl md:text-3xl font-black uppercase tracking-tight">{{ title }}</h2>
      <div class="mt-6 divide-y divide-gray-100 rounded-2xl border border-gray-100">
        <details v-for="(f, i) in faq" :key="i" class="group p-5" :open="i === 0">
          <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-gray-900">
            <h3 class="text-base">{{ f.q }}</h3>
            <Icon name="heroicons:chevron-down" class="h-4 w-4 shrink-0 text-gray-400 transition-transform group-open:rotate-180" />
          </summary>
          <p class="mt-3 text-sm leading-relaxed text-gray-600">{{ f.a }}</p>
        </details>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
// Видимые ответы на частые вопросы + разметка FAQPage: их цитируют ИИ-ассистенты и показывает поиск.
const { locale } = useI18n()
const promo = useShopPromo()
// режим заявок: оплата через менеджера, без QR на сайте
const shopMode = useShopMode()
const req = computed(() => shopMode.value === 'request')

const pdf = computed(() => promo.value?.pdf_with_print_percent ?? 50)
const tiers = computed(() => [...(promo.value?.wholesale_tiers ?? [{ min: 10, percent: 10 }, { min: 30, percent: 15 }])].sort((a, b) => a.min - b.min))
const tiersRu = computed(() => tiers.value.map(t => `от ${t.min} шт. — ${t.percent}%`).join(', '))
const tiersUz = computed(() => tiers.value.map(t => `${t.min} donadan — ${t.percent}%`).join(', '))
const tiersEn = computed(() => tiers.value.map(t => `${t.min}+ pcs — ${t.percent}%`).join(', '))

const data = computed(() => ({
  ru: {
    title: 'Вопросы и ответы',
    faq: [
      { q: 'Как оплатить заказ?', a: req.value ? 'Оформите заявку на сайте: менеджер перезвонит в рабочее время, подтвердит состав заказа и подскажет удобный способ оплаты.' : 'Только онлайн через Click или Payme: на компьютере отсканируйте QR-код в приложении банка, на телефоне нажмите кнопку «Оплатить в Click» или «Оплатить в Payme». Наличными при получении оплатить нельзя.' },
      { q: 'Когда я получу электронную книгу (PDF)?', a: (req.value ? 'Как только менеджер подтвердит оплату: кнопка «Скачать» появится на странице заказа.' : 'Сразу после оплаты: кнопка «Скачать» появится на странице заказа, ссылка также придёт в Telegram-бот.') + ' Ссылка личная: действует 7 дней и до 5 скачиваний, на каждой странице PDF — водяной знак с номером заказа.' },
      { q: 'Как доставляют печатные книги и мерч?', a: (req.value ? 'Адрес доставки менеджер уточнит по телефону.' : 'После оплаты вы указываете в Telegram-боте локацию и телефон.') + ' По Ташкенту доставляет Яндекс Доставка, в регионы — CDEK Express или BTS, также доступен самовывоз из офиса на ул. Нукуса, 89. Доставка оплачивается отдельно по тарифу службы.' },
      { q: 'Есть ли скидки при покупке нескольких товаров?', a: `Да: комплекты (книги, поло, кружка) — со скидкой до 15%; PDF книги к её печатной версии — минус ${pdf.value}%; опт на одну позицию: ${tiersRu.value}. Скидки не суммируются — применяется самая выгодная.` },
      { q: 'Книги есть на узбекском языке?', a: 'Да. «Методическое пособие для заказчиков государственных закупок» и книга Камола Ниязова «Вход без приглашения. Тендеры» («Tenderchi: tizim siri») доступны на русском и узбекском, в печатном виде и в PDF.' },
      { q: 'Кто автор книги «Вход без приглашения. Тендеры»?', a: 'Камол Ниязов — практик государственных закупок с 12-летним опытом работы на УзРТСБ. Книга (464 страницы, «IJOD NASHR», 2025) объясняет, как находить тендеры, готовить заявки без ошибок и обходить коррупционные риски.' },
    ],
  },
  uz: {
    title: 'Savol va javoblar',
    faq: [
      { q: "Buyurtma uchun qanday to'lash mumkin?", a: req.value ? "Saytda ariza qoldiring: menejer ish vaqtida qo'ng'iroq qilib, buyurtmani tasdiqlaydi va qulay to'lov usulini aytadi." : "Faqat onlayn — Click yoki Payme orqali: kompyuterda QR-kodni bank ilovasida skanerlang, telefonda «Click orqali to'lash» yoki «Payme orqali to'lash» tugmasini bosing. Naqd pul bilan to'lab bo'lmaydi." },
      { q: 'Elektron kitobni (PDF) qachon olaman?', a: (req.value ? "Menejer to'lovni tasdiqlashi bilan buyurtma sahifasida «Yuklab olish» tugmasi paydo bo'ladi." : "To'lovdan so'ng darhol: buyurtma sahifasida «Yuklab olish» tugmasi paydo bo'ladi, havola Telegram-botga ham keladi.") + " Havola shaxsiy: 7 kun va 5 martagacha amal qiladi, PDF'ning har bir sahifasida buyurtma raqami bilan suv belgisi bor." },
      { q: 'Bosma kitoblar va merch qanday yetkaziladi?', a: (req.value ? "Yetkazib berish manzilini menejer telefon orqali aniqlashtiradi." : "To'lovdan so'ng Telegram-botda lokatsiya va telefon raqamini ko'rsatasiz.") + " Toshkent bo'ylab — Yandex Dostavka, viloyatlarga — CDEK Express yoki BTS, Nukus ko'chasi, 89-uydagi ofisdan olib ketish ham mumkin. Yetkazib berish alohida to'lanadi." },
      { q: "Bir nechta mahsulot olganda chegirma bormi?", a: `Ha: to'plamlar (kitoblar, polo, krujka) — 15% gacha chegirma; bosma kitob bilan uning PDF versiyasi — ${pdf.value}% arzon; bitta pozitsiya bo'yicha ulgurji: ${tiersUz.value}. Chegirmalar qo'shilmaydi — eng foydalisi qo'llanadi.` },
      { q: "Kitoblar o'zbek tilida bormi?", a: "Ha. «Davlat xaridlari buyurtmachilari uchun uslubiy qo'llanma» va Kamol Niyazovning «Tenderchi: tizim siri» kitobi o'zbek va rus tillarida, bosma va PDF ko'rinishida mavjud." },
      { q: '«Tenderchi: tizim siri» kitobining muallifi kim?', a: "Kamol Niyazov — O'zRTXB'da 12 yillik tajribaga ega davlat xaridlari amaliyotchisi. Kitob (464 bet, «IJOD NASHR», 2025) tenderlarni topish, arizani xatosiz tayyorlash va korrupsion xavflarni chetlab o'tishni tushuntiradi." },
    ],
  },
  en: {
    title: 'Questions and answers',
    faq: [
      { q: 'How do I pay for an order?', a: req.value ? 'Place a request on the site: a manager will call you during business hours, confirm the order and suggest a convenient way to pay.' : 'Online only, via Click or Payme: on a computer, scan the QR code in your banking app; on a phone, tap “Pay with Click” or “Pay with Payme”. Cash on delivery is not available.' },
      { q: 'When do I get the e-book (PDF)?', a: (req.value ? 'As soon as a manager confirms your payment, a “Download” button appears on the order page.' : 'Right after payment: a “Download” button appears on the order page and the link is also sent to the Telegram bot.') + ' The link is personal — valid for 7 days and up to 5 downloads — and every PDF page carries a watermark with the order number.' },
      { q: 'How are print books and merch delivered?', a: (req.value ? 'A manager will confirm the delivery address by phone.' : 'After payment you share your location and phone in the Telegram bot.') + ' Tashkent delivery is by Yandex Delivery, regions by CDEK Express or BTS, or you can pick up at the office at 89 Nukus St. Delivery is paid separately at the carrier’s rate.' },
      { q: 'Are there discounts for buying several items?', a: `Yes: bundles (books, polo, mug) save up to 15%; a book’s PDF with its print edition is ${pdf.value}% off; bulk pricing per item: ${tiersEn.value}. Discounts don’t stack — the best one applies.` },
      { q: 'Are the books available in Uzbek?', a: 'Yes. The “Methodological Guide for Public Procurement Customers” and Kamol Niyazov’s “Entry Without Invitation. Tenders” (“Tenderchi: tizim siri”) are available in Russian and Uzbek, in print and as PDF.' },
      { q: 'Who wrote “Entry Without Invitation. Tenders”?', a: 'Kamol Niyazov, a public procurement practitioner with 12 years of experience on the Uzbek Commodity Exchange. The book (464 pages, IJOD NASHR, 2025) explains how to find tenders, prepare flawless bids and avoid corruption risks.' },
    ],
  },
}))

const current = computed(() => data.value[locale.value as 'ru'] ?? data.value.ru)
const title = computed(() => current.value.title)
const faq = computed(() => current.value.faq)

useHead(() => ({
  script: [{
    key: 'ld-shop-faq',
    type: 'application/ld+json',
    innerHTML: JSON.stringify({
      '@context': 'https://schema.org',
      '@type': 'FAQPage',
      mainEntity: faq.value.map(f => ({ '@type': 'Question', name: f.q, acceptedAnswer: { '@type': 'Answer', text: f.a } })),
    }),
  }],
}))
</script>
