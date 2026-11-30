// Menü yapısı ve sabit metinler.
// Duyuru, etkinlik, belge, program ve sayfa içerikleri src/content/ altındadır
// ve yönetim panelinden (/admin) düzenlenir.

export type Lang = 'tr' | 'en';

import ayarlar from './ayarlar.json';

// Kurum bilgileri yönetim panelindeki "Site Ayarları"ndan gelir (src/data/ayarlar.json)
export const settings = ayarlar;
export const org = {
  short: ayarlar.short,
  name: { tr: ayarlar.name_tr, en: ayarlar.name_en },
  address: ayarlar.address,
  email: ayarlar.email,
  emailAccreditation: ayarlar.email_accreditation,
  phone: ayarlar.phone,
};

export interface NavLink { tr: string; en: string; href: string }
export interface NavGroup { tr: string; en: string; href: string; short?: { tr: string; en: string }; desc?: { tr: string; en: string }; children?: NavLink[] }

export const nav: NavGroup[] = [
  {
    tr: 'Kurumsal', en: 'About', href: '/kurumsal/hakkimizda',
    desc: { tr: 'Derneğin yapısı, kurulları ve politikaları', en: 'Structure, boards and policies' },
    children: [
      { tr: 'Hakkımızda ve Tarihçe', en: 'About Us & History', href: '/kurumsal/hakkimizda' },
      { tr: 'Başkanın Mesajı', en: "President's Message", href: '/kurumsal/baskanin-mesaji' },
      { tr: 'Misyon, Vizyon ve Amaçlar', en: 'Mission, Vision & Goals', href: '/kurumsal/misyon-vizyon' },
      { tr: 'Tüzük', en: 'Statute', href: '/kurumsal/tuzuk' },
      { tr: 'Organizasyon Şeması', en: 'Organisation Chart', href: '/kurumsal/organizasyon-semasi' },
      { tr: 'Yönetim Kurulu ve Denetim Kurulu', en: 'Executive & Audit Boards', href: '/kurumsal/kurullar' },
      { tr: 'Hukuk Eğitim Programları Akreditasyon Kurulu (HAK)', en: 'Law Education Programmes Accreditation Board (HAK)', href: '/kurumsal/hak' },
      { tr: 'Komiteler ve Görev Tanımları', en: 'Committees', href: '/kurumsal/komiteler' },
      { tr: 'Kalite Politikası', en: 'Quality Policy', href: '/kurumsal/kalite-politikasi' },
      { tr: 'Etik İlkeler, Tarafsızlık ve Çıkar Çatışması', en: 'Ethics, Impartiality & Conflict of Interest', href: '/kurumsal/etik-ilkeler' },
      { tr: 'Stratejik Plan', en: 'Strategic Plan', href: '/kurumsal/stratejik-plan' },
      { tr: 'Faaliyet Raporları', en: 'Annual Reports', href: '/kurumsal/faaliyet-raporlari' },
      { tr: 'Ulusal Dış Değerlendirme ve Yetkilendirme', en: 'National External Review & Recognition', href: '/kurumsal/yokak-yetkilendirme' },
      { tr: 'Uluslararası Üyelikler ve İş Birlikleri', en: 'International Memberships', href: '/kurumsal/uluslararasi' },
      { tr: 'Kurumsal Kimlik ve Logo', en: 'Corporate Identity', href: '/kurumsal/kurumsal-kimlik' },
    ],
  },
  {
    tr: 'Akreditasyon', en: 'Accreditation', href: '/akreditasyon/surec',
    desc: { tr: 'Süreç, başvuru, kararlar ve raporlar', en: 'Process, application, decisions, reports' },
    children: [
      { tr: 'Akreditasyonun Anlamı ve Kazanımları', en: 'Why Accreditation?', href: '/akreditasyon/neden-akreditasyon' },
      { tr: 'Akreditasyon Süreci', en: 'Accreditation Process', href: '/akreditasyon/surec' },
      { tr: 'Başvuru Koşulları, Başvuru Formu ve Teyit Mektubu', en: 'Eligibility & Application', href: '/akreditasyon/basvuru' },
      { tr: 'Başvuru Takvimi', en: 'Application Calendar', href: '/akreditasyon/takvim' },
      { tr: 'Akreditasyon Ücretleri', en: 'Fees', href: '/akreditasyon/ucretler' },
      { tr: 'Akredite Programlar', en: 'Accredited Programmes', href: '/akreditasyon/akredite-programlar' },
      { tr: 'Değerlendirme Raporları ve Akreditasyon Kararları', en: 'Reports & Decisions', href: '/akreditasyon/raporlar' },
      { tr: 'İtiraz ve Şikâyet Usulü', en: 'Appeals & Complaints', href: '/akreditasyon/itiraz-sikayet' },
      { tr: 'Tematik Analiz Raporları', en: 'Thematic Analysis Reports', href: '/akreditasyon/tematik-analiz' },
    ],
  },
  {
    tr: 'Ölçütler ve Belgeler', en: 'Standards & Documents', href: '/belgeler',
    desc: { tr: 'Onaylı son sürümler ve arşiv', en: 'Approved versions and archive' },
    children: [
      { tr: 'HUDAD Değerlendirme Ölçütleri', en: 'HUDAD Evaluation Standards', href: '/belgeler/olcutler' },
      { tr: 'Ölçütler Rehberi', en: 'Standards Guide', href: '/belgeler/olcutler-rehberi' },
      { tr: 'Yönetmelik ve Yönergeler', en: 'Regulations & Directives', href: '/belgeler#yonergeler' },
      { tr: 'Kılavuzlar', en: 'Handbooks', href: '/belgeler#kilavuzlar' },
      { tr: 'Formlar ve Şablonlar', en: 'Forms & Templates', href: '/belgeler#formlar' },
      { tr: 'Arşiv', en: 'Archive', href: '/belgeler#arsiv' },
    ],
  },
  {
    tr: 'Değerlendiriciler', en: 'Evaluators', href: '/degerlendiriciler/cagri',
    children: [
      { tr: 'Değerlendirici Çağrısı ve Koşullar', en: 'Call for Evaluators', href: '/degerlendiriciler/cagri' },
      { tr: 'Değerlendirici Başvuru Formu', en: 'Evaluator Application', href: '/degerlendiriciler/basvuru' },
      { tr: 'Değerlendirici Eğitimleri', en: 'Evaluator Training', href: '/degerlendiriciler/egitimler' },
      { tr: 'Öğrenci Değerlendirici', en: 'Student Evaluators', href: '/degerlendiriciler/ogrenci' },
      { tr: 'Değerlendirici Listesi', en: 'Evaluator List', href: '/degerlendiriciler/liste' },
    ],
  },
  {
    tr: 'Eğitim ve Etkinlikler', en: 'Training & Events', href: '/etkinlikler/takvim', short: { tr: 'Etkinlikler', en: 'Events' },
    children: [
      { tr: 'Eğitim ve Etkinlik Takvimi', en: 'Training & Event Calendar', href: '/etkinlikler/takvim' },
      { tr: 'Etkinlik Kaydı', en: 'Event Registration', href: '/etkinlikler/kayit' },
      { tr: 'Bilgilendirme Toplantıları', en: 'Information Meetings', href: '/etkinlikler/bilgilendirme' },
      { tr: 'Eğitim Sunumları ve Materyaller', en: 'Training Materials', href: '/etkinlikler/materyaller' },
      { tr: 'Çalıştaylar ve Paydaş Toplantıları', en: 'Workshops & Stakeholder Meetings', href: '/etkinlikler/calistaylar' },
      { tr: 'Fotoğraf Albümü', en: 'Photo Gallery', href: '/etkinlikler/fotograflar' },
    ],
  },
  {
    tr: 'Üyelik', en: 'Membership', href: '/uyelik/kosullar',
    children: [
      { tr: 'Üyelik Koşulları ve Başvuru Usulü', en: 'Membership Requirements', href: '/uyelik/kosullar' },
      { tr: 'Üyelik Başvuru Formu', en: 'Membership Application', href: '/uyelik/basvuru' },
      { tr: 'Aidat', en: 'Dues', href: '/uyelik/aidat' },
      { tr: 'Üye Listesi', en: 'Members', href: '/uyelik/uyeler' },
    ],
  },
  { tr: 'Duyurular', en: 'News', href: '/duyurular' },
  { tr: 'İletişim', en: 'Contact', href: '/iletisim' },
];

export const utilityNav: NavLink[] = [
  { tr: 'Yayınlar', en: 'Publications', href: '/yayinlar' },
  { tr: 'Bağlantılar', en: 'Links', href: '/baglantilar' },
  { tr: 'Şikâyet ve Öneri', en: 'Feedback', href: '/iletisim#sikayet' },
];

export const legalNav: NavLink[] = [
  { tr: 'KVKK Aydınlatma Metni', en: 'Privacy Notice', href: '/kvkk' },
  { tr: 'Çerez Politikası', en: 'Cookie Policy', href: '/cerez-politikasi' },
  { tr: 'Gizlilik Politikası', en: 'Privacy Policy', href: '/gizlilik' },
];

// Gerçek sayfası olan yollar (diğerleri “hazırlanıyor” sayfasıyla üretilir)
export const builtPages = new Set([
  '/', '/akreditasyon/surec', '/akreditasyon/akredite-programlar',
  '/belgeler', '/duyurular', '/iletisim',
  '/degerlendiriciler/basvuru', '/uyelik/basvuru', '/etkinlikler/kayit',
]);

// Akreditasyon süreci: 3 aşama, 12 adım (HUDAD Değerlendirme ve Akreditasyon Uygulama Esasları)
export const processPhases = [
  {
    t: 'Başvuru ve hazırlık', when: 'Ocak–Mart',
    d: 'Fakülte başvurur, uygunluk incelenir, bilgilendirme yapılır ve teyit mektubuyla başvuru kesinleşir.',
    steps: [
      { t: 'Başvuru', when: '1–20 Ocak', d: 'Fakülte, yetkili yöneticisinin imzaladığı Başvuru Formu ve ekleriyle Genel Sekreterliğe başvurur.' },
      { t: 'Uygunluk incelemesi', when: '31 Ocak’a kadar', d: 'Yönetim Kurulu başvurunun koşullara ve usule uygunluğunu inceler.' },
      { t: 'Bilgilendirme', when: '1 Şubat–15 Mart', d: 'HAK’ın görevlendirdiği kişiler ölçütler, kanıt beklentileri, rapor formatı ve takvim hakkında bilgi verir.' },
      { t: 'Ücret bildirimi ve teyit mektubu', when: 'Şubat–Mart sonu', d: 'HUDAD ücreti şubat sonuna kadar bildirir; teyit mektubunun mart sonuna kadar gönderilmesiyle başvuru kesinleşir.' },
    ],
  },
  {
    t: 'Öz değerlendirme ve ön inceleme', when: 'Haziran–Ekim',
    d: 'Fakülte öz değerlendirme raporunu sunar, rapor ön incelemeden geçer ve değerlendirme takımı belirlenir.',
    steps: [
      { t: 'Öz değerlendirme raporu', when: '30 Haziran', d: 'Fakülte, her program için belirlenen formatta öz değerlendirme raporunu ve eklerini gönderir.' },
      { t: 'Format incelemesi ve ön inceleme', when: 'Temmuz–Eylül', d: 'Rapor format yönünden incelenir, ardından değerlendiricilerin ön inceleme raporu HAK’ta görüşülür.' },
      { t: 'Değerlendirme takımı', when: '1–15 Ekim', d: 'Takım üyeleri fakülteye bildirilir; fakülte çıkar çatışması gerekçesiyle yedi gün içinde itiraz edebilir.' },
    ],
  },
  {
    t: 'Saha ziyareti ve karar', when: 'Kasım–sonraki yıl',
    d: 'Takım fakülteyi ziyaret eder, rapor ve tutarlılık incelemesinin ardından HAK gerekçeli kararını verir.',
    steps: [
      { t: 'Saha ziyareti', when: 'Kasım–Aralık', d: 'Takım fakülteyi ziyaret eder ve bulgularını çıkış görüşmesinde sunar.' },
      { t: 'Fakültenin yanıtı', when: '30 gün', d: 'Fakülte maddi hataların düzeltilmesini isteyebilir, ek bilgi sunabilir ve aldığı önlemleri belgeleyebilir.' },
      { t: 'Rapor ve tutarlılık incelemesi', when: '60–90 gün', d: 'Takım taslak raporunu hazırlar; Tutarlılık Komitesi değerlendirmelerin tutarlılığını denetler.' },
      { t: 'HAK kararı', when: '', d: 'HAK; takım raporunu, fakültenin yanıtlarını ve Tutarlılık Komitesi raporunu değerlendirerek gerekçeli kararını verir.' },
      { t: 'İtiraz ve ilan', when: '30 gün', d: 'Fakülte kararın tebliğinden itibaren 30 gün içinde itiraz edebilir; kararlar itiraz süreci tamamlandıktan sonra ilan edilir.' },
    ],
  },
];

// Karar türleri: HUDAD Değerlendirme ve Akreditasyon Uygulama Esasları
export const decisionTypes = {
  SGD: 'Tam Akreditasyon – Sonraki Genel Değerlendirme',
  AR: 'Süreli Akreditasyon – Ara Rapor',
  AZ: 'Süreli Akreditasyon – Ara Ziyaret',
  RU: 'Süre Uzatımı – Raporla Uzatma',
  ZU: 'Süre Uzatımı – Ziyaretle Uzatma',
  S: 'Sonlandırma',
} as const;

export const docCategories: { id: string; tr: string; intro?: string; more?: { label: string; href: string } }[] = [
  { id: 'olcutler', tr: 'HUDAD Değerlendirme Ölçütleri',
    intro: 'Hukuk lisans programının HUDAD akreditasyonu alabilmesi için sağlaması gereken asgari şartlar. Aynı dönemde değerlendirilen bütün programlara aynı ölçütler uygulanır.',
    more: { label: 'Ölçütler, hukuk lisans çıktıları ve güncelleme usulü', href: '/belgeler/olcutler' } },
  { id: 'rehber', tr: 'Ölçütler Rehberi',
    intro: 'Ölçütlerin değerlendiriciler ve fakülteler tarafından aynı biçimde anlaşılmasına ve uygulanmasına yardımcı olur.',
    more: { label: 'Rehberin içeriği ve uygulama ilkeleri', href: '/belgeler/olcutler-rehberi' } },
  { id: 'yonergeler', tr: 'Yönetmelik ve Yönergeler',
    intro: 'HUDAD’ın amacını, organlarını ve değerlendirme süreçlerini belirleyen düzenlemeler. Her belgenin yürürlükteki sürümü yayımlanır, önceki sürümler Arşiv bölümünde saklanır. Kalite Politikası ile Misyon, Vizyon ve Stratejik Hedefler Kurumsal bölümünde, Ücretlendirme Politikası Akreditasyon Ücretleri sayfasında yer alır.' },
  { id: 'kilavuzlar', tr: 'Kılavuzlar',
    intro: 'Kılavuzlar ile Değerlendirme ve Akreditasyon Uygulama Esasları Yönergesi arasında farklılık bulunması hâlinde Yönerge hükümleri uygulanır.' },
  { id: 'formlar', tr: 'Formlar ve Şablonlar',
    intro: 'Değerlendiricilere yönelik formlar Değerlendirme Kılavuzunun ekidir ve değerlendirme takımlarınca kullanılır. Fakülteler de değerlendirmenin nasıl yapıldığını görmek için inceleyebilir.' },
];

export const fmtDate = (iso: string, lang: Lang = 'tr') =>
  new Date(iso + 'T12:00:00').toLocaleDateString(lang === 'tr' ? 'tr-TR' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
