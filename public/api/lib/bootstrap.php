<?php
/**
 * HUDAD form altyapısı — ortak işlevler.
 * Bu klasöre web'den doğrudan erişim .htaccess ile kapalıdır.
 */
declare(strict_types=1);
defined('HUDAD') or exit;

date_default_timezone_set('Europe/Istanbul');

/* ------------------------------------------------------------------ Yapılandırma */

/** Veri klasörü web kökünün DIŞINDADIR: /home/kullanici/hudad-data (public_html'in bir üstü) */
function data_dir(): string
{
    $dir = getenv('HUDAD_DATA_DIR') ?: dirname(__DIR__, 3) . '/hudad-data';
    return rtrim($dir, '/\\');
}

function config(): array
{
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $file = data_dir() . '/config.php';
    if (!is_file($file)) {
        http_response_code(500);
        error_log('HUDAD: config.php bulunamadı: ' . $file);
        exit('Sunucu yapılandırması eksik.');
    }
    $cfg = require $file;
    return $cfg;
}

/* ------------------------------------------------------------------ Form tanımları
 * Sunucu yalnızca burada tanımlı alanları kabul eder (beyaz liste).
 * r = zorunlu, max = en fazla karakter
 * kind = text | email | enum (tek seçim) | multi (çoklu seçim, name[]; ", " ile birleştirilip saklanır)
 *        | bool (onay kutusu, değer "on"; "Evet"/"Hayır" saklanır) | date (YYYY-MM-DD, gelecek olamaz) | file (PDF)
 * when = ['alan', 'değer'] → alan yalnızca o alanın değeri buysa dikkate alınır (r de yalnızca o zaman geçerlidir)
 */
function form_types(): array
{
    $name  = ['label' => 'Ad Soyad', 'r' => true, 'max' => 120];
    $email = ['label' => 'E-posta', 'r' => true, 'max' => 160, 'kind' => 'email'];
    $phone = ['label' => 'Telefon', 'r' => false, 'max' => 30];
    $org   = ['label' => 'Kurum', 'r' => false, 'max' => 200];
    $msg   = ['label' => 'Mesaj', 'r' => true, 'max' => 5000];
    $student = ['role', 'Öğrenci değerlendirici'];

    return [
        'iletisim' => [
            'label' => 'Genel iletişim', 'to' => 'iletisim',
            'fields' => ['name' => $name, 'org' => $org, 'email' => $email, 'phone' => $phone,
                'subject' => ['label' => 'Konu', 'r' => true, 'kind' => 'enum', 'options' => [
                    'Akreditasyon süreci', 'Değerlendiricilik', 'Eğitim ve etkinlikler', 'Üyelik', 'Basın', 'Diğer']],
                'message' => $msg],
        ],
        'sikayet' => [
            'label' => 'Şikâyet ve öneri', 'to' => 'sikayet',
            'fields' => [
                'request_type' => ['label' => 'Başvuru türü', 'r' => true, 'kind' => 'enum', 'options' => ['Şikâyet', 'Öneri']],
                'name' => $name, 'org' => $org,
                'position' => ['label' => 'Görev', 'r' => false, 'max' => 120],
                'email' => $email, 'phone' => $phone,
                'capacity' => ['label' => 'Sıfatı', 'r' => true, 'kind' => 'enum', 'options' => [
                    'Fakülte yöneticisi veya mensubu', 'Değerlendirici', 'Öğrenci', 'Diğer']],
                'process' => ['label' => 'İlgili süreç', 'r' => true, 'kind' => 'enum', 'options' => [
                    'Başvuru', 'Saha ziyareti', 'Raporlama', 'Eğitim', 'Üyelik', 'Diğer']],
                'event_date' => ['label' => 'Olayın tarihi', 'r' => false, 'kind' => 'date'],
                'learned_date' => ['label' => 'Öğrenildiği tarih', 'r' => false, 'kind' => 'date'],
                'message' => ['label' => 'Açıklama ve gerekçe', 'r' => true, 'max' => 8000],
                'attachment' => ['label' => 'Ek belge (PDF)', 'r' => false, 'kind' => 'file'],
                'identity_consent' => ['label' => 'Kimliğin şikâyet edilen kişiye açıklanması', 'r' => true, 'kind' => 'enum',
                    'options' => ['İzin veriyorum', 'İzin vermiyorum']]],
        ],
        'degerlendirici' => [
            'label' => 'Değerlendirici başvurusu', 'to' => 'degerlendirici',
            'fields' => ['name' => $name,
                'title' => ['label' => 'Unvan', 'r' => true, 'max' => 80],
                'university' => ['label' => 'Üniversite', 'r' => true, 'max' => 200],
                'faculty' => ['label' => 'Fakülte', 'r' => true, 'max' => 200],
                'department' => ['label' => 'Anabilim dalı', 'r' => false, 'max' => 200],
                'role' => ['label' => 'Başvuru türü', 'r' => true, 'kind' => 'enum', 'options' => [
                    'Program değerlendiricisi', 'Öğrenci değerlendirici']],
                'law_field' => ['label' => 'Hukuk alanı', 'r' => true, 'kind' => 'enum', 'options' => ['Kamu hukuku', 'Özel hukuk']],
                'experience_areas' => ['label' => 'Deneyim alanları', 'r' => false, 'kind' => 'multi', 'options' => [
                    'Ölçme-değerlendirme', 'Sürekli iyileştirme', 'Akreditasyon hazırlığı veya dış değerlendirme',
                    'Fakülte veya üniversite kalite süreçleri']],
                'experience' => ['label' => 'Daha önce görev alınan değerlendirme ve akreditasyon çalışmaları', 'r' => false, 'max' => 3000],
                'student_program' => ['label' => 'Kayıtlı olunan program ve sınıf', 'r' => false, 'max' => 200, 'when' => $student],
                'no_discipline' => ['label' => 'Disiplin cezası almadığına ilişkin beyan', 'r' => true, 'kind' => 'bool', 'when' => $student],
                'conflicts' => ['label' => 'Çıkar çatışması doğurabilecek kurumsal bağlar', 'r' => false, 'max' => 3000],
                'cv' => ['label' => 'Özgeçmiş (PDF)', 'r' => true, 'kind' => 'file'],
                'email' => $email, 'phone' => $phone,
                'ethics' => ['label' => 'Etik Kuralları okudum ve kabul ediyorum', 'r' => true, 'kind' => 'bool'],
                'publish_consent' => ['label' => 'Adının değerlendirici listesinde yayımlanmasına açık rıza', 'r' => false, 'kind' => 'bool']],
        ],
        'uyelik' => [
            'label' => 'Üyelik başvurusu', 'to' => 'uyelik',
            'fields' => [
                'university' => ['label' => 'Üniversite', 'r' => true, 'max' => 200],
                'faculty' => ['label' => 'Fakülte', 'r' => true, 'max' => 200],
                'name' => ['label' => 'Yetkili / temsilci', 'r' => true, 'max' => 120],
                'title' => ['label' => 'Unvan / görev', 'r' => false, 'max' => 120],
                'email' => $email, 'phone' => $phone,
                'message' => ['label' => 'Not', 'r' => false, 'max' => 3000]],
        ],
        'etkinlik' => [
            'label' => 'Etkinlik kaydı', 'to' => 'etkinlik',
            'fields' => [
                'event' => ['label' => 'Etkinlik', 'r' => true, 'max' => 200],
                'name' => $name,
                'institution' => ['label' => 'Kurum', 'r' => true, 'max' => 200],
                'title' => ['label' => 'Unvan / görev', 'r' => false, 'max' => 120],
                'email' => $email, 'phone' => $phone,
                'attendance' => ['label' => 'Katılım şekli', 'r' => true, 'kind' => 'enum', 'options' => ['Yüz yüze', 'Çevrimiçi']]],
        ],
    ];
}

/* ------------------------------------------------------------------ Veritabanı (SQLite) */

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $dir = data_dir();
    if (!is_dir($dir . '/uploads')) @mkdir($dir . '/uploads', 0700, true);
    $pdo = new PDO('sqlite:' . $dir . '/kayitlar.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 3000;');
    $pdo->exec('CREATE TABLE IF NOT EXISTS submissions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        created_at TEXT NOT NULL,
        type TEXT NOT NULL,
        data TEXT NOT NULL,
        file TEXT,
        status TEXT NOT NULL DEFAULT \'yeni\',
        mail_ok INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS hits (k TEXT NOT NULL, ts INTEGER NOT NULL)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS hits_k ON hits (k, ts)');
    return $pdo;
}

/** KVKK: saklama süresi dolan kayıtları ve dosyalarını siler. */
function purge_old(): void
{
    $days = (int)(config()['retention_days'] ?? 730);
    $cut = gmdate('c', time() - $days * 86400);
    $st = db()->prepare('SELECT file FROM submissions WHERE created_at < ? AND file IS NOT NULL');
    $st->execute([$cut]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $f) @unlink(data_dir() . '/uploads/' . basename($f));
    db()->prepare('DELETE FROM submissions WHERE created_at < ?')->execute([$cut]);
    db()->prepare('DELETE FROM hits WHERE ts < ?')->execute([time() - 86400]);
}

/* ------------------------------------------------------------------ Güvenlik yardımcıları */

/** IP adresi saklanmaz; yalnızca gizli tuzla karması (hız sınırı için). */
function client_key(string $prefix): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    return $prefix . ':' . substr(hash_hmac('sha256', $ip, config()['secret']), 0, 32);
}

/** Pencere içinde en fazla $max deneme. Aşıldıysa false. */
function rate_ok(string $key, int $max, int $window): bool
{
    $st = db()->prepare('SELECT COUNT(*) FROM hits WHERE k = ? AND ts > ?');
    $st->execute([$key, time() - $window]);
    if ((int)$st->fetchColumn() >= $max) return false;
    db()->prepare('INSERT INTO hits (k, ts) VALUES (?, ?)')->execute([$key, time()]);
    return true;
}

/** Form açıldığında verilen imzalı zaman damgası (bot tuzağı). */
function make_token(): string
{
    $ts = (string)time();
    $nonce = bin2hex(random_bytes(8));
    return $ts . '.' . $nonce . '.' . hash_hmac('sha256', $ts . '.' . $nonce, config()['secret']);
}

/** Geçerli imza + en az 3 sn önce, en çok 2 saat önce üretilmiş olmalı. */
function check_token(string $t): bool
{
    $p = explode('.', $t);
    if (count($p) !== 3) return false;
    [$ts, $nonce, $sig] = $p;
    if (!ctype_digit($ts) || !hash_equals(hash_hmac('sha256', $ts . '.' . $nonce, config()['secret']), $sig)) return false;
    $age = time() - (int)$ts;
    return $age >= 3 && $age <= 7200;
}

function clean_line(string $s): string
{
    return trim(preg_replace('/[\r\n\t\x00-\x1F\x7F]+/u', ' ', $s) ?? '');
}

function clean_text(string $s): string
{
    $s = str_replace(["\r\n", "\r"], "\n", $s);
    return trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '');
}

function security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
}

function json_out(int $code, array $data): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
