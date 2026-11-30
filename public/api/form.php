<?php
/**
 * HUDAD form işleyici
 *   GET  /api/form.php?token  → { token }  (form açılırken alınır)
 *   POST /api/form.php        → kaydı doğrular, saklar, e-postayla bildirir
 */
declare(strict_types=1);
const HUDAD = true;
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/mailer.php';

security_headers();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET' && isset($_GET['token'])) {
    json_out(200, ['token' => make_token()]);
}
if ($method !== 'POST') {
    header('Allow: GET, POST');
    json_out(405, ['ok' => false, 'error' => 'Desteklenmeyen istek.']);
}

// Yalnızca kendi sitemizden gelen gönderimler (tarayıcı Origin başlığı)
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowed = config()['allowed_origins'] ?? [];
if ($origin !== '' && $allowed && !in_array($origin, $allowed, true)) {
    json_out(403, ['ok' => false, 'error' => 'Geçersiz kaynak.']);
}

$fail = fn(string $msg, int $code = 422) => json_out($code, ['ok' => false, 'error' => $msg]);

// 1) Bot tuzakları — botlara başarılı gibi görünür, kayıt yapılmaz
if (($_POST['website'] ?? '') !== '') json_out(200, ['ok' => true]);
if (!check_token((string)($_POST['token'] ?? ''))) {
    $fail('Form süresi doldu ya da çok hızlı gönderildi. Lütfen sayfayı yenileyip tekrar deneyin.');
}

// 2) Hız sınırı: aynı bağlantıdan 10 dakikada en fazla 5 gönderim
if (!rate_ok(client_key('form'), (int)(config()['rate_limit'] ?? 5), 600)) {
    $fail('Kısa sürede çok fazla gönderim yapıldı. Lütfen birkaç dakika sonra tekrar deneyin.', 429);
}

// 3) Form türü ve alanlar (beyaz liste)
$types = form_types();
$type = (string)($_POST['type'] ?? '');
if (!isset($types[$type])) $fail('Geçersiz form türü.');
$def = $types[$type];

if (($_POST['kvkk'] ?? '') !== 'on') $fail('Devam etmek için KVKK aydınlatma metnini onaylamanız gerekir.');

$data = [];
$errors = [];
$upload = null;
// Koşullu alanlar ("when") koşul alanı doğrulandıktan sonra işlenir
$fields = $def['fields'];
uasort($fields, fn($a, $b) => (int)isset($a['when']) <=> (int)isset($b['when']));
foreach ($fields as $key => $f) {
    $kind = $f['kind'] ?? 'text';
    if (isset($f['when']) && ($data[$f['when'][0]] ?? null) !== $f['when'][1]) continue;

    if ($kind === 'bool') {
        $raw = $_POST[$key] ?? '';
        if ($raw !== '' && $raw !== 'on') { $errors[$key] = 'Geçersiz değer.'; continue; }
        if ($raw === '') {
            if ($f['r']) { $errors[$key] = "Devam etmek için “{$f['label']}” onaylanmalıdır."; continue; }
            $data[$key] = 'Hayır';
            continue;
        }
        $data[$key] = 'Evet';
        continue;
    }
    if ($kind === 'multi') {
        $raw = $_POST[$key] ?? [];
        if (!is_array($raw) || count($raw) > count($f['options'])) { $errors[$key] = 'Geçersiz değer.'; continue; }
        $picked = [];
        foreach ($raw as $v) {
            if (!is_string($v) || !in_array($v, $f['options'], true)) { $errors[$key] = "{$f['label']} için geçersiz seçim."; continue 2; }
            $picked[$v] = true;
        }
        if (!$picked) {
            if ($f['r']) $errors[$key] = "{$f['label']} için en az bir seçim yapın.";
            continue;
        }
        // Seçenek sırasıyla, tekrarsız
        $data[$key] = implode(', ', array_values(array_filter($f['options'], fn($o) => isset($picked[$o]))));
        continue;
    }
    if ($kind === 'file') {
        $file = $_FILES[$key] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            if ($f['r']) $errors[$key] = "{$f['label']} zorunludur.";
            continue;
        }
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
            $errors[$key] = "{$f['label']} en fazla 5 MB olmalıdır."; continue;
        }
        // Uzantıya değil içeriğe bakılır: gerçek PDF imzası
        $head = (string)file_get_contents($file['tmp_name'], false, null, 0, 5);
        if ($head !== '%PDF-') { $errors[$key] = "{$f['label']} PDF biçiminde olmalıdır."; continue; }
        $upload = $file;
        continue;
    }

    $raw = $_POST[$key] ?? '';
    if (!is_string($raw)) { $errors[$key] = 'Geçersiz değer.'; continue; }
    $val = ($f['max'] ?? 0) > 300 ? clean_text($raw) : clean_line($raw);

    if ($val === '') {
        if ($f['r']) $errors[$key] = "{$f['label']} zorunludur.";
        continue;
    }
    if (mb_strlen($val) > ($f['max'] ?? 300)) { $errors[$key] = "{$f['label']} çok uzun."; continue; }
    if ($kind === 'email' && !filter_var($val, FILTER_VALIDATE_EMAIL)) { $errors[$key] = 'Geçerli bir e-posta adresi girin.'; continue; }
    if ($kind === 'enum' && !in_array($val, $f['options'], true)) { $errors[$key] = "{$f['label']} için geçersiz seçim."; continue; }
    if ($kind === 'date') {
        $dt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $val) ? DateTimeImmutable::createFromFormat('!Y-m-d', $val) : false;
        if (!$dt || $dt->format('Y-m-d') !== $val || $val < '1950-01-01') { $errors[$key] = "{$f['label']} geçerli bir tarih olmalıdır."; continue; }
        if ($val > date('Y-m-d')) { $errors[$key] = "{$f['label']} ileri bir tarih olamaz."; continue; }
    }
    $data[$key] = $val;
}
if ($errors) json_out(422, ['ok' => false, 'error' => 'Lütfen işaretli alanları kontrol edin.', 'fields' => $errors]);

// 4) Basit içerik süzgeci: çok sayıda bağlantı içeren mesajlar
$allText = implode(' ', $data);
if (preg_match_all('~https?://~i', $allText) > 3) $fail('Mesajınız çok sayıda bağlantı içerdiği için gönderilemedi.');

// 5) Kaydet
purge_old();
$storedName = null;
if ($upload) {
    $storedName = bin2hex(random_bytes(16)) . '.pdf';
    if (!move_uploaded_file($upload['tmp_name'], data_dir() . '/uploads/' . $storedName)) {
        $fail('Dosya kaydedilemedi. Lütfen tekrar deneyin.', 500);
    }
    @chmod(data_dir() . '/uploads/' . $storedName, 0600);
}
$created = gmdate('c');
db()->prepare('INSERT INTO submissions (created_at, type, data, file) VALUES (?, ?, ?, ?)')
    ->execute([$created, $type, json_encode($data, JSON_UNESCAPED_UNICODE), $storedName]);
$id = (int)db()->lastInsertId();

// 6) İlgili kurumsal adrese bildirim
$cfg = config();
$recipients = (array)($cfg['recipients'][$def['to']] ?? $cfg['recipients']['default'] ?? []);
$lines = ["Web sitesinden yeni bir \"{$def['label']}\" kaydı alındı.", '', "Kayıt no : #$id", 'Tarih    : ' . date('d.m.Y H:i'), ''];
foreach ($def['fields'] as $key => $f) {
    if (($f['kind'] ?? '') === 'file') { $lines[] = $f['label'] . ': ' . ($storedName ? 'yüklendi (kayıt panelinden indirilebilir)' : '—'); continue; }
    if (!isset($data[$key])) continue;
    $v = $data[$key];
    $lines[] = str_contains($v, "\n") ? $f['label'] . ":\n" . $v . "\n" : $f['label'] . ': ' . $v;
}
$lines[] = '';
$lines[] = 'Tüm kayıtlar: ' . rtrim($cfg['site_url'] ?? '', '/') . '/api/kayitlar.php?id=' . $id;
$subject = "[HUDAD] {$def['label']} #$id — " . ($data['name'] ?? $data['university'] ?? '');
$mailOk = send_mail($recipients, $subject, implode("\n", $lines), $data['email'] ?? null);
db()->prepare('UPDATE submissions SET mail_ok = ? WHERE id = ?')->execute([$mailOk ? 1 : 0, $id]);

json_out(200, ['ok' => true, 'id' => $id, 'message' => 'Teşekkürler, iletiniz alındı. Kayıt numaranız: #' . $id]);
