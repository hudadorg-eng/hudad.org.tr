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
export interface NavGroup { tr: string; en: string; href: string; desc?: { tr: string; en: string }; children?: NavLink[] }

export const nav: NavGroup[] = [
  {
    tr: 'Kurumsal', en: 'About', href: '/kurumsal/hakkimizda',
    desc: { tr: 'Derneğin yapısı, kurulları ve politikaları', en: 'Structure, boards and policies' },
    children: [
      { tr: 'Hakkımızda ve Tarihçe', en: 'About Us & History', href: '/kurumsal/hakkimizda' },
      { tr: 'Misyon, Vizyon ve Amaçlar', en: 'Mission, Vision & Goals', href: '/kurumsal/misyon-vizyon' },
      { tr: 'Tüzük', en: 'Statute', href: '/kurumsal/tuzuk' },
      { tr: 'Organizasyon Şeması', en: 'Organisation Chart', href: '/kurumsal/organizasyon-semasi' },
      { tr: 'Yönetim ve Denetim Kurulu', en: 'Executive & Audit Boards', href: '/kurumsal/kurullar' },
      { tr: 'Hukuk Akreditasyon Kurulu (HAK)', en: 'Law Accreditation Board (HAK)', href: '/kurumsal/hak' },
      { tr: 'Komiteler', en: 'Committees', href: '/kurumsal/komiteler' },
      { tr: 'Kalite Politikası', en: 'Quality Policy', href: '/kurumsal/kalite-politikasi' },
      { tr: 'Etik, Tarafsızlık ve Çıkar Çatışması', en: 'Ethics, Impartiality & Conflict of Interest', href: '/kurumsal/etik-ilkeler' },
      { tr: 'Stratejik Plan', en: 'Strategic Plan', href: '/kurumsal/stratejik-plan' },
      { tr: 'Faaliyet Raporları', en: 'Annual Reports', href: '/kurumsal/faaliyet-raporlari' },
      { tr: 'YÖKAK Dış Değerlendirme ve Yetkilendirme', en: 'YÖKAK External Review & Recognition', href: '/kurumsal/yokak-yetkilendirme' },
      { tr: 'Uluslararası Üyelikler ve İş Birlikleri', en: 'International Memberships', href: '/kurumsal/uluslararasi' },
      { tr: 'Kurumsal Kimlik ve Logo', en: 'Corporate Identity', href: '/kurumsal/kurumsal-kimlik' },
    ],
  },
  {
    tr: 'Akreditasyon', en: 'Accreditation', href: '/akreditasyon/surec',
    desc: { tr: 'Süreç, başvuru, kararlar ve raporlar', en: 'Process, application, decisions, reports' },
    children: [
      { tr: 'Akreditasyon Neden Önemli?', en: 'Why Accreditation?', href: '/akreditasyon/neden-akreditasyon' },
      { tr: 'Akreditasyon Süreci', en: 'Accreditation Process', href: '/akreditasyon/surec' },
      { tr: 'Başvuru, Niyet Mektubu ve Takvim', en: 'Application & Calendar', href: '/akreditasyon/basvuru' },
      { tr: 'Akreditasyon Ücretleri', en: 'Fees', href: '/akreditasyon/ucretler' },
      { tr: 'Akredite Programlar', en: 'Accredited Programmes', href: '/akreditasyon/akredite-programlar' },
      { tr: 'Değerlendirme Raporları ve Kararlar', en: 'Reports & Decisions', href: '/akreditasyon/raporlar' },
      { tr: 'İtiraz ve Şikâyet Usulü', en: 'Appeals & Complaints', href: '/akreditasyon/itiraz-sikayet' },
      { tr: 'Tematik Analiz Raporları', en: 'Thematic Analysis Reports', href: '/akreditasyon/tematik-analiz' },
    ],
  },
  {
    tr: 'Ölçütler ve Belgeler', en: 'Standards & Documents', href: '/belgeler',
    desc: { tr: 'Onaylı son sürümler ve arşiv', en: 'Approved versions and archive' },
    children: [
      { tr: 'Akreditasyon Ölçütleri', en: 'Accreditation Standards', href: '/belgeler#olcutler' },
      { tr: 'Ölçütler Rehberi ve Değerlendirme Anahtarı', en: 'Standards Guide & Rubric', href: '/belgeler#rehber' },
      { tr: 'Yönetmelik ve Yönergeler', en: 'Regulations & Directives', href: '/belgeler#yonergeler' },
      { tr: 'Kılavuzlar', en: 'Handbooks', href: '/belgeler#kilavuzlar' },
      { tr: 'Formlar ve Şablonlar', en: 'Forms & Templates', href: '/belgeler#formlar' },
      { tr: 'Arşiv', en: 'Archive', href: '/belgeler#arsiv' },
    ],
  },
  {
    tr: 'Değerlendiriciler', en: 'Evaluators', href: '/degerlendiriciler/cagri',
    children: [
      { tr: 'Değerlendirici Çağrısı', en: 'Call for Evaluators', href: '/degerlendiriciler/cagri' },
      { tr: 'Değerlendirici Başvuru Formu', en: 'Evaluator Application', href: '/degerlendiriciler/basvuru' },
      { tr: 'Eğitimler ve Yetkinlik Sınavı', en: 'Training & Competency Exam', href: '/degerlendiriciler/egitimler' },
      { tr: 'Öğrenci Değerlendirici', en: 'Student Evaluators', href: '/degerlendiriciler/ogrenci' },
      { tr: 'Değerlendirici Listesi', en: 'Evaluator List', href: '/degerlendiriciler/liste' },
    ],
  },
  {
    tr: 'Etkinlikler', en: 'Events', href: '/etkinlikler/takvim',
    children: [
      { tr: 'Etkinlik Takvimi', en: 'Event Calendar', href: '/etkinlikler/takvim' },
      { tr: 'Etkinlik Kaydı', en: 'Event Registration', href: '/etkinlikler/kayit' },
      { tr: 'Bilgilendirme Toplantıları', en: 'Information Meetings', href: '/etkinlikler/bilgilendirme' },
      { tr: 'Değerlendirici Eğitimleri', en: 'Evaluator Trainings', href: '/etkinlikler/degerlendirici-egitimleri' },
      { tr: 'Çalıştay, Sempozyum, Konferans', en: 'Workshops & Conferences', href: '/etkinlikler/calistaylar' },
      { tr: 'Fotoğraf Albümü', en: 'Photo Gallery', href: '/etkinlikler/fotograflar' },
    ],
  },
  {
    tr: 'Üyelik', en: 'Membership', href: '/uyelik/kosullar',
    children: [
      { tr: 'Üyelik Koşulları ve Usul', en: 'Membership Requirements', href: '/uyelik/kosullar' },
      { tr: 'Üyelik Başvuru Formu', en: 'Membership Application', href: '/uyelik/basvuru' },
      { tr: 'Aidat Bilgileri', en: 'Dues', href: '/uyelik/aidat' },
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

export const processSteps = [
  { t: 'Niyet Mektubu', d: 'Fakülte, akreditasyon talebini niyet mektubuyla bildirir ve başvuru takvimine dahil olur.' },
  { t: 'Özdeğerlendirme', d: 'Program, ölçütler doğrultusunda özdeğerlendirme raporunu hazırlar ve kanıtlarıyla sunar.' },
  { t: 'Saha Ziyareti', d: 'Bağımsız değerlendirme takımı raporu inceler, kurumu ziyaret eder ve paydaşlarla görüşür.' },
  { t: 'Değerlendirme Raporu', d: 'Takımın bulguları rapora dönüştürülür; program, maddi hatalara karşı görüş bildirir.' },
  { t: 'Akreditasyon Kararı', d: 'Hukuk Akreditasyon Kurulu kararını verir; karar ve rapor kamuoyuyla paylaşılır.' },
];

export const docCategories = [
  { id: 'olcutler', tr: 'Akreditasyon Ölçütleri' },
  { id: 'rehber', tr: 'Ölçütler Rehberi ve Dereceli Değerlendirme Anahtarı' },
  { id: 'yonergeler', tr: 'Yönetmelik ve Yönergeler' },
  { id: 'kilavuzlar', tr: 'Kılavuzlar' },
  { id: 'formlar', tr: 'Formlar ve Şablonlar' },
];

export const fmtDate = (iso: string, lang: Lang = 'tr') =>
  new Date(iso + 'T12:00:00').toLocaleDateString(lang === 'tr' ? 'tr-TR' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
