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
        'default'        => ['iletisim@hudad.org.tr'],
        'iletisim'       => ['iletisim@hudad.org.tr'],
        'sikayet'        => ['iletisim@hudad.org.tr'],
        'degerlendirici' => ['iletisim@hudad.org.tr'],
        'uyelik'         => ['iletisim@hudad.org.tr'],
        'etkinlik'       => ['iletisim@hudad.org.tr'],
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

    // Yönetim paneli (/admin) GitHub girişi — GitHub > Settings > Developer settings > OAuth Apps
    //   Homepage URL: https://hudad.org.tr   Callback URL: https://hudad.org.tr/api/cms-auth.php
    'github_client_id'     => '',
    'github_client_secret' => '',
    'github_scope'         => 'repo',   // depo herkese açıksa 'public_repo' yeterlidir

    // KVKK: kayıtlar ve yüklenen dosyalar bu süre sonunda otomatik silinir (gün)
    'retention_days' => 730,

    // Aynı bağlantıdan 10 dakikada en fazla gönderim
    'rate_limit' => 8,
];
