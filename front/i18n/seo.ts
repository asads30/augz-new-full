// Title и description страниц на трёх языках (usePageSeo). Title ≤ 60 символов, description ≤ 160.
// Формулировки — как люди ищут: «государственные закупки Узбекистан», «davlat xaridlari», «тендер».

type Seo = { title: string; description: string }
type Pages = 'home' | 'about' | 'membership' | 'tenderzone' | 'contacts' | 'news' | 'markets' | 'report' | 'services'
  | 'registry_companies' | 'registry_people' | 'partners' | 'verify' | 'events'

export const SEO: Record<'ru' | 'uz' | 'en', Record<Pages, Seo>> = {
  ru: {
    events: {
      title: 'Мероприятия и вебинары по госзакупкам — АУГЗ',
      description: 'Вебинары, семинары и обучение по государственным закупкам Узбекистана от экспертов ассоциации. Расписание и онлайн-запись.',
    },
    registry_companies: {
      title: 'Реестр членов ассоциации — юридические лица | АУГЗ',
      description: 'Компании — действующие члены Ассоциации участников госзакупок Узбекистана. Проверка членства по ИНН или номеру свидетельства.',
    },
    registry_people: {
      title: 'Реестр членов ассоциации — специалисты | АУГЗ',
      description: 'Специалисты по закупкам, брокеры, юристы и эксперты — члены ассоциации. Проверка свидетельства о членстве по номеру.',
    },
    partners: {
      title: 'Партнёры ассоциации — меморандумы и соглашения | АУГЗ',
      description: 'Организации, с которыми Ассоциация участников госзакупок подписала меморандумы, соглашения и договоры о сотрудничестве.',
    },
    verify: {
      title: 'Проверка свидетельства о членстве — АУГЗ',
      description: 'Проверьте подлинность свидетельства о членстве в Ассоциации участников государственных закупок Узбекистана по номеру.',
    },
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
    events: {
      title: "Davlat xaridlari bo'yicha tadbirlar va vebinarlar — DXIU",
      description: "Uyushma ekspertlaridan davlat xaridlari bo'yicha vebinarlar, seminarlar va o'quv mashg'ulotlari. Jadval va onlayn ro'yxatdan o'tish.",
    },
    registry_companies: {
      title: "Uyushma a'zolari reyestri — yuridik shaxslar | DXIU",
      description: "Davlat xaridlari ishtirokchilari uyushmasining amaldagi a'zo kompaniyalari. A'zolikni STIR yoki guvohnoma raqami bo'yicha tekshirish.",
    },
    registry_people: {
      title: "Uyushma a'zolari reyestri — mutaxassislar | DXIU",
      description: "Xaridlar bo'yicha mutaxassislar, brokerlar, yuristlar va ekspertlar — uyushma a'zolari. Guvohnomani raqam bo'yicha tekshirish.",
    },
    partners: {
      title: 'Uyushma hamkorlari — memorandum va kelishuvlar | DXIU',
      description: "Davlat xaridlari ishtirokchilari uyushmasi memorandum, kelishuv va hamkorlik shartnomalarini imzolagan tashkilotlar.",
    },
    verify: {
      title: "A'zolik guvohnomasini tekshirish — DXIU",
      description: "Davlat xaridlari ishtirokchilari uyushmasi a'zolik guvohnomasining haqiqiyligini raqam bo'yicha tekshiring.",
    },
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
    events: {
      title: 'Public procurement events and webinars — AUGZ',
      description: 'Webinars, seminars and training on public procurement in Uzbekistan by the association’s experts. Schedule and online registration.',
    },
    registry_companies: {
      title: 'Register of association members — companies | AUGZ',
      description: 'Companies that are current members of the Association of Public Procurement Participants of Uzbekistan. Verify by TIN or certificate number.',
    },
    registry_people: {
      title: 'Register of association members — specialists | AUGZ',
      description: 'Procurement specialists, brokers, lawyers and experts who are members of the association. Verify a membership certificate by number.',
    },
    partners: {
      title: 'Association partners — memoranda and agreements | AUGZ',
      description: 'Organisations the Association of Public Procurement Participants has signed memoranda, agreements and cooperation contracts with.',
    },
    verify: {
      title: 'Verify a membership certificate — AUGZ',
      description: 'Check that a membership certificate of the Association of Public Procurement Participants of Uzbekistan is genuine.',
    },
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
