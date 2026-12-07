// Title и description страниц на трёх языках (usePageSeo). Title ≤ 60 символов, description ≤ 160.
// Формулировки — как люди ищут: «государственные закупки Узбекистан», «davlat xaridlari», «тендер».

type Seo = { title: string; description: string }
type Pages = 'home' | 'about' | 'membership' | 'tenderzone' | 'contacts' | 'news' | 'markets' | 'report' | 'services'

export const SEO: Record<'ru' | 'uz' | 'en', Record<Pages, Seo>> = {
  ru: {
    home: {
      title: 'АУГЗ — Ассоциация участников госзакупок Узбекистана',
      description: 'Ассоциация участников государственных закупок Узбекистана: защита интересов поставщиков, жалобы на нарушения в тендерах, обучение, аналитика и новости.',
    },
    about: {
      title: 'О нас — АУГЗ',
      description: 'АУГЗ — некоммерческая ассоциация участников государственных закупок Узбекистана: миссия, руководство, направления работы и документы.',
    },
    membership: {
      title: 'Членство в АУГЗ — вступить в ассоциацию',
      description: 'Станьте членом АУГЗ: юридическая поддержка в тендерах, аналитика, обучение и защита интересов в государственных закупках Узбекистана.',
    },
    tenderzone: {
      title: 'TenderZone — платформа для участников тендеров | АУГЗ',
      description: 'TenderZone от АУГЗ: AI-помощник для подготовки тендерных заявок, мониторинг площадок, аналитика победителей и уведомления в Telegram.',
    },
    contacts: {
      title: 'Контакты — АУГЗ',
      description: 'Контакты АУГЗ: телефон +998 55 503 12 21, info@augz.uz, Ташкент, Мирабадский район, ул. Нукуса, 89. Пн–Пт 9:00–18:00.',
    },
    news: {
      title: 'Новости госзакупок Узбекистана — АУГЗ',
      description: 'Новости и аналитика государственных закупок Узбекистана: изменения законодательства, разборы тендеров, официальные сообщения АУГЗ.',
    },
    markets: {
      title: 'Торговые площадки Узбекистана для закупок — АУГЗ',
      description: 'Каталог государственных и корпоративных закупочных площадок Узбекистана: официальные ссылки, описание и порядок регистрации.',
    },
    report: {
      title: 'Сообщить о нарушении в закупках — АУГЗ',
      description: 'Подайте жалобу на нарушения в государственных закупках через официальную форму АУГЗ и отслеживайте статус обращения онлайн.',
    },
    services: {
      title: 'Услуги АУГЗ — консалтинг и сопровождение в закупках',
      description: 'Тендерный консалтинг, юридическое сопровождение, аналитика рынка, цифровые решения и обучение для участников госзакупок Узбекистана.',
    },
  },
  uz: {
    home: {
      title: "DXIU — O'zbekiston davlat xaridlari ishtirokchilari uyushmasi",
      description: "Davlat xaridlari ishtirokchilari uyushmasi: yetkazib beruvchilar manfaatlarini himoya qilish, tenderlardagi qoidabuzarliklar bo'yicha shikoyatlar, o'qitish va tahlil.",
    },
    about: {
      title: 'Biz haqimizda — DXIU',
      description: "DXIU — O'zbekiston davlat xaridlari ishtirokchilarining notijorat uyushmasi: missiya, rahbariyat, faoliyat yo'nalishlari va hujjatlar.",
    },
    membership: {
      title: "DXIU a'zoligi — uyushmaga a'zo bo'lish",
      description: "DXIU a'zosi bo'ling: tenderlarda yuridik yordam, tahlil, o'qitish va davlat xaridlarida manfaatlaringizni himoya qilish.",
    },
    tenderzone: {
      title: 'TenderZone — tender ishtirokchilari uchun platforma | DXIU',
      description: "DXIU'dan TenderZone: tender arizalarini tayyorlash uchun AI-yordamchi, maydonchalar monitoringi, g'oliblar tahlili va Telegram bildirishnomalari.",
    },
    contacts: {
      title: 'Kontaktlar — DXIU',
      description: "DXIU kontaktlari: +998 55 503 12 21, info@augz.uz, Toshkent, Mirobod tumani, Nukus ko'chasi, 89. Du–Ju 9:00–18:00.",
    },
    news: {
      title: "O'zbekiston davlat xaridlari yangiliklari — DXIU",
      description: "Davlat xaridlari yangiliklari va tahlili: qonunchilikdagi o'zgarishlar, tenderlar tahlili, DXIU rasmiy xabarlari.",
    },
    markets: {
      title: "O'zbekiston xarid savdo maydonchalari — DXIU",
      description: "O'zbekistonning davlat va korporativ xarid maydonchalari katalogi: rasmiy havolalar, tavsif va ro'yxatdan o'tish tartibi.",
    },
    report: {
      title: "Xaridlardagi qoidabuzarlik haqida xabar berish — DXIU",
      description: "Davlat xaridlaridagi qoidabuzarliklar bo'yicha DXIU rasmiy shakli orqali shikoyat yuboring va murojaat holatini onlayn kuzating.",
    },
    services: {
      title: "DXIU xizmatlari — xaridlarda konsalting va hamrohlik",
      description: "Tender konsaltingi, yuridik hamrohlik, bozor tahlili, raqamli yechimlar va davlat xaridlari ishtirokchilari uchun o'qitish.",
    },
  },
  en: {
    home: {
      title: 'AUGZ — Association of Public Procurement Participants of Uzbekistan',
      description: 'Association of public procurement participants in Uzbekistan: protecting suppliers, handling tender complaints, training, analytics and news.',
    },
    about: {
      title: 'About us — AUGZ',
      description: 'AUGZ is a non-profit association of public procurement participants in Uzbekistan: mission, leadership, areas of work and documents.',
    },
    membership: {
      title: 'AUGZ membership — join the association',
      description: 'Become an AUGZ member: legal support in tenders, analytics, training and protection of your interests in public procurement in Uzbekistan.',
    },
    tenderzone: {
      title: 'TenderZone — platform for tender participants | AUGZ',
      description: 'TenderZone by AUGZ: an AI assistant for tender bids, marketplace monitoring, winner analytics and Telegram notifications.',
    },
    contacts: {
      title: 'Contacts — AUGZ',
      description: 'AUGZ contacts: +998 55 503 12 21, info@augz.uz, 89 Nukus St., Mirabad district, Tashkent. Mon–Fri 9:00–18:00.',
    },
    news: {
      title: 'Uzbekistan public procurement news — AUGZ',
      description: 'News and analysis of public procurement in Uzbekistan: legislative changes, tender case studies and official AUGZ announcements.',
    },
    markets: {
      title: 'Procurement marketplaces of Uzbekistan — AUGZ',
      description: 'Directory of public and corporate procurement platforms in Uzbekistan: official links, descriptions and registration steps.',
    },
    report: {
      title: 'Report a procurement violation — AUGZ',
      description: 'File a complaint about violations in public procurement through the official AUGZ form and track its status online.',
    },
    services: {
      title: 'AUGZ services — procurement consulting and support',
      description: 'Tender consulting, legal support, market analytics, digital tools and training for public procurement participants in Uzbekistan.',
    },
  },
}
