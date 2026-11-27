<?php
/**
 * ÖRNEK yapılandırma — bu dosya web'de çalışmaz.
 *
 * Kurulum: bu dosyayı sunucuda web kökünün DIŞINA kopyalayın:
 *   /home/KULLANICI/hudad-data/config.php      (public_html ile aynı seviyede)
 * ve değerleri doldurun. Klasör izinleri: 700, dosya: 600.
 */
defined('HUDAD') or exit;

return [
    // En az 32 karakterlik rastgele bir değer. Üretmek için:
    //   php -r "echo bin2hex(random_bytes(32));"
    'secret' => 'BURAYA-RASTGELE-UZUN-BIR-DEGER',

    'site_url' => 'https://hudad.org.tr',
    'allowed_origins' => ['https://hudad.org.tr', 'https://www.hudad.org.tr'],

    // Form türüne göre bildirim alacak adresler
    'recipients' => [
        'default'        => ['info@hudad.org.tr'],
        'iletisim'       => ['info@hudad.org.tr'],
        'sikayet'        => ['info@hudad.org.tr', 'genelsekreter@hudad.org.tr'],
        'degerlendirici' => ['akreditasyon@hudad.org.tr'],
        'uyelik'         => ['info@hudad.org.tr'],
        'etkinlik'       => ['info@hudad.org.tr'],
    ],

    'mail_from'      => 'web@hudad.org.tr',
    'mail_from_name' => 'HUDAD Web Sitesi',

    // Kurumsal e-posta sağlayıcısının SMTP bilgileri. Boş bırakılırsa PHP mail() kullanılır.
    'smtp' => [
        'host'   => 'mail.hudad.org.tr',
        'port'   => 587,
        'secure' => 'tls',          // 'tls' (587) | 'ssl' (465) | 'none'
        'user'   => 'web@hudad.org.tr',
        'pass'   => 'SMTP-SIFRESI',
    ],

    // Kayıt paneli (/api/kayitlar.php) şifresinin karması. Üretmek için:
    //   php -r "echo password_hash('GUCLU-SIFRE', PASSWORD_DEFAULT);"
    'admin_password_hash' => '',

    // KVKK: kayıtlar ve yüklenen dosyalar bu süre sonunda otomatik silinir (gün)
    'retention_days' => 730,

    // Aynı bağlantıdan 10 dakikada en fazla gönderim
    'rate_limit' => 8,
];
