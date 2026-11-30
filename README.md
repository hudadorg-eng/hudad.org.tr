# HUDAD Web Sitesi (hudad.org.tr)

Hukuk Eğitim Programları Değerlendirme ve Akreditasyon Derneği kurumsal sitesi.

- **Site:** Astro 5, statik çıktı. Sunucuda düz HTML/CSS çalışır; veritabanı ya da sunucu kodu yoktur.
- **Yönetim paneli:** Decap CMS (`/admin`). İçerikler Git deposundaki Markdown/JSON dosyalarında tutulur, her değişiklik geçmişiyle birlikte kayıt altına alınır.

## Nasıl çalışır?

```
Editör /admin'de duyuru ekler
  → Decap CMS, GitHub deposuna commit atar
  → GitHub Actions siteyi derler (npm run build)
  → dist/ klasörü SSH/rsync ile Türkiye'deki sunucuya yüklenir (1–2 dk)
```

## Yerelde çalıştırma

İki terminal açın:

```bash
npm install
npm run dev      # site: http://localhost:4321
npm run cms      # panel köprüsü (decap-server, port 8081)
```

Panel: <http://localhost:4321/admin/index.html> → **Giriş**. Yerelde giriş gerekmez; kayıtlar doğrudan `src/content/` klasörüne yazılır.

## Panelde neler düzenlenir?

| Koleksiyon | Dosyalar | Sitede |
|---|---|---|
| Duyurular ve Haberler (TR/EN) | `src/content/duyurular/{tr,en}/` | Ana sayfa, `/duyurular`, `/duyurular/<ad>` |
| Etkinlikler ve Takvim | `src/content/etkinlikler/` | Ana sayfadaki “Yaklaşan Tarihler” |
| Ölçütler ve Belgeler | `src/content/belgeler/` | `/belgeler` (güncel sürümler + arşiv) |
| Akredite Programlar | `src/content/programlar/` | `/akreditasyon/akredite-programlar` |
| Sayfalar (TR/EN) | `src/content/sayfalar/{tr,en}/` | Menüdeki tüm metin sayfaları (Tüzük, Kalite Politikası, KVKK…) |
| Site Ayarları | `src/data/ayarlar.json` | Adres, e-posta, telefon, YÖKAK durumu, Başkanın mesajı |
| Medya | `public/uploads/` | Yüklenen PDF, DOCX ve görseller |

Notlar:
- İngilizce alanlar boş bırakılırsa o kayıt İngilizce sitede gösterilmez. İngilizce duyuru hiç yoksa İngilizce ana sayfa Türkçe duyuruları gösterir.
- Belgelerde yeni sürüm yayımlarken eski kayıt silinmez. Eski kaydın “Güncel sürüm” kutusu kapatılıp yürürlükten kalkış tarihi girilir; kayıt otomatik olarak Arşiv bölümüne geçer.
- İçeriği girilmemiş menü sayfaları “hazırlanıyor” notuyla görünür, kırık bağlantı oluşmaz.
- Menü yapısı `src/data/site.ts` dosyasındadır. Yeni bir menü sayfası eklenirse `public/admin/config.yml` içindeki “Menüdeki yeri” listesine de eklenmelidir.

## Canlıya alma (bir kerelik kurulum)

1. **GitHub deposu:** Derneğin kendi GitHub hesabı/organizasyonu altında `hudad-web` deposu açılır ve bu klasör oraya gönderilir. `public/admin/config.yml` içindeki `repo:` satırı güncellenir.
2. **Editör hesapları:** Panele girecek her kişinin bir GitHub hesabı olur ve depoya *Write* yetkisiyle davet edilir. Hesaplarda iki aşamalı doğrulama zorunlu tutulur (Organization → Settings → Authentication security).
3. **Giriş (OAuth):** Ek bir servise gerek yoktur; giriş sunucudaki `public/api/cms-auth.php` ile yapılır. GitHub → Settings → Developer settings → OAuth Apps altında uygulama açılır. *Authorization callback URL* `https://hudad.org.tr/api/cms-auth.php` olur. Client ID ve Client secret `hudad-data/config.php` içindeki `github_client_id` / `github_client_secret` alanlarına yazılır.
4. **Barındırma:** cPanel'li hosting. SSL (AutoSSL) açılır; cPanel → FTP Accounts'ta dizini `public_html` olan bir yayın hesabı oluşturulur.
5. **Yayın iş akışı:** `.github/workflows/deploy.yml` siteyi derleyip FTPS ile `public_html`'e yükler. GitHub'da `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD` gizli değerleri tanımlanır. Bundan sonra paneldeki her kayıt siteyi 1–3 dakikada kendiliğinden günceller.
6. **İsteğe bağlı onay akışı:** İçeriklerin yayından önce onaylanması isteniyorsa `config.yml` dosyasına `publish_mode: editorial_workflow` eklenir. Bu durumda panelde Taslak → İncelemede → Yayına hazır aşamaları oluşur.

## cPanel'e elle yükleme

Otomatik yayın kurulana kadar site elle yüklenir:

```bash
npm run paket    # derler ve proje kökünde site.zip üretir (gizli .htaccess dosyaları dahil)
```

`site.zip` cPanel → File Manager ile `public_html` içine yüklenip **Extract** edilir. Form ayarları (`hudad-data/config.php`) `public_html`'in bir üst klasöründe durur ve yeniden yüklemelerde değişmez. Adım adım anlatım için aşağıdaki "Formlar → Sunucuda bir kerelik kurulum" bölümüne bakın.

`public/.htaccess` dosyası sunucu tarafını ayarlar: özel 404 sayfası, `www` → alan adı yönlendirmesi, güvenlik başlıkları (HSTS yalnızca HTTPS'te), önbellek kuralları ve sıkıştırma. HTTPS'e zorlama cPanel → Domains → **Force HTTPS Redirect** ile açılır; sertifika hazır olmadan açılmaması için `.htaccess` dosyasına konmamıştır. `public/uploads/.htaccess` yüklenen dosyalarda betik çalıştırılmasını engeller.

## Güvenlik

- İçerik yönetimi için sunucuda panel ya da veritabanı yoktur; `/admin` yalnızca tarayıcıda çalışan bir sayfadır. Yetki GitHub hesabıyla (ve 2FA ile) sağlanır. Sunucuda çalışan tek kod, aşağıdaki form işleyicisi ve panel giriş betiğidir.
- Panel betiği sabit sürümle (`decap-cms@3.17.3`) ve SRI bütünlük karmasıyla yüklenir. Sürüm yükseltilirken karma da yenilenir.
- Güvenlik başlıkları (`Strict-Transport-Security`, `X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`, `Permissions-Policy`) `public/.htaccess` ile gönderilir. Nginx kullanılırsa aynı başlıklar sunucu yapılandırmasına eklenmelidir.

## Formlar

| Form | Sayfa | Bildirim adresi (`recipients`) |
|---|---|---|
| Genel iletişim / Şikâyet ve öneri | `/iletisim` (`/iletisim#sikayet`) | `iletisim` / `sikayet` |
| Değerlendirici başvurusu (+ PDF özgeçmiş) | `/degerlendiriciler/basvuru` | `degerlendirici` |
| Üyelik başvurusu | `/uyelik/basvuru` | `uyelik` |
| Etkinlik kaydı | `/etkinlikler/kayit` (panelde “Siteden kayıt alınsın” açık etkinlikler) | `etkinlik` |

Sunucu tarafı **PHP 8.1+** ile yazılmıştır (Türkiye'deki paylaşımlı hostinglerin neredeyse tamamında hazır gelir), ek kütüphane gerektirmez. Gerekli eklentiler: `pdo_sqlite`, `openssl`, `mbstring`.

- `public/api/form.php`: Gönderimi doğrular, saklar ve e-postayla bildirir.
- `public/api/kayitlar.php`: Şifreli kayıt paneli. Kayıtlar listelenir, durumları (Yeni / İşlemde / Kapandı) güncellenir, CSV olarak Excel'e aktarılır, özgeçmişler indirilir, KVKK talebi üzerine kayıt silinir.
- `public/api/cms-auth.php`: Yönetim paneli için GitHub OAuth girişi. `state` çereziyle korunur, erişim anahtarını yalnızca sitenin kendi adresine iletir.
- `public/api/lib/`: Ortak kod ve SMTP istemcisi. Web'den erişime kapalıdır.

**Koruma katmanları:** gizli bal küpü alanı, sunucu imzalı zaman damgası (3 saniyeden hızlı ya da 2 saatten eski gönderim reddedilir), aynı bağlantıdan 10 dakikada en fazla 8 deneme, Origin denetimi, alan beyaz listesi ve uzunluk sınırları, en fazla 3 bağlantı, PDF'in içerik imzasıyla doğrulanması (en fazla 5 MB), panelde CSRF koruması, oturum çerezinde `HttpOnly` / `SameSite=Strict`, giriş denemesi sınırı, sıkı CSP ve CSV formül enjeksiyonuna karşı önlem.

**KVKK:** Her formda aydınlatma metni onayı zorunludur. IP adresi saklanmaz; hız sınırı için yalnızca IP'nin gizli tuzla karması 24 saat tutulur. Kayıtlar ve özgeçmişler web kökünün dışında saklanır ve `retention_days` (varsayılan 730 gün) sonunda otomatik silinir.

### Sunucuda bir kerelik kurulum

1. Web kökünün **dışında** bir klasör açın: `/home/KULLANICI/hudad-data/` (`public_html` ile aynı seviyede). İzni `700` olsun.
2. `public/api/config.sample.php` dosyasını bu klasöre `config.php` adıyla kopyalayıp doldurun: `secret`, bildirim adresleri, SMTP bilgileri ve panel şifresinin karması. Karma şöyle üretilir:
   ```bash
   php -r "echo password_hash('GUCLU-BIR-SIFRE', PASSWORD_DEFAULT);"
   ```
3. Klasör başka bir yerdeyse sunucuda `HUDAD_DATA_DIR` ortam değişkeniyle gösterilir.
4. Apache'de `.htaccess` dosyaları `lib/` klasörünü kapatır. Nginx kullanılıyorsa aynı kural (`location ^~ /api/lib/ { deny all; }`) sunucu yapılandırmasına eklenmelidir.
5. Kayıt paneli: `https://hudad.org.tr/api/kayitlar.php`

### Yerelde form testi

Astro'nun geliştirme sunucusu PHP çalıştırmaz. Formlar şöyle test edilir:

```bash
npm run build
HUDAD_DATA_DIR=/bir/test/klasoru php -S localhost:8000 -t dist
```

## Site içi arama ve site haritası

- **Arama:** [Pagefind](https://pagefind.app). `npm run build` komutu Astro derlemesinden sonra `pagefind --site dist` çalıştırır ve arama dizinini `dist/pagefind/` altına üretir. Sunucu tarafı yoktur; tarayıcı yalnızca gereken dizin parçalarını indirir. Türkçe ve İngilizce dizinler ayrıdır ve sayfanın diline göre seçilir.
- Arama penceresi başlıktaki büyüteç simgesiyle, <kbd>Ctrl</kbd>+<kbd>K</kbd> ile ya da <kbd>/</kbd> tuşuyla açılır. Sonuçlar arasında ok tuşlarıyla gezilebilir.
- Dizine yalnızca sayfaların ana içeriği (`data-pagefind-body`) girer. Menü, alt bilgi, içerik yolu ve yan menüler dışarıda kalır. Ana sayfa ile içeriği girilmemiş “hazırlanıyor” sayfaları dizine alınmaz; bu sayfalar `noindex` olarak da işaretlenir.
- Arama `npm run dev` sırasında çalışmaz, çünkü dizin derleme aşamasında üretilir. Denemek için `npm run build && npm run preview` kullanılır.
- **Site haritası:** `/sitemap.xml` (`src/pages/sitemap.xml.ts`). Yalnızca içeriği olan sayfaları ve duyuruları listeler; İngilizce karşılığı olan sayfalarda `hreflang` bağlantılarını da verir. `robots.txt` dosyası site haritasını gösterir, `/admin/` ve `/api/` adreslerini ise taramaya kapatır.

## Yapılacaklar

- [ ] Yayından sonra site haritasını Google Search Console'a ve Yandex Webmaster'a bildirmek
- [ ] KVKK uyumlu ziyaretçi istatistiği (çerez onayından sonra yüklenir)
- [ ] Gerçek logo, kurumsal renkler, metinler ve İngilizce çeviriler
