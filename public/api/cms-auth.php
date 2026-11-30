<?php
/**
 * Yönetim paneli (Decap CMS) için GitHub girişi.
 *
 * Decap "Giriş" düğmesine basıldığında bu adresi açılır pencerede açar:
 *   1) /api/cms-auth.php?provider=github  → GitHub'ın izin ekranına yönlendirir
 *   2) GitHub kullanıcıyı ?code=…&state=… ile buraya geri gönderir
 *   3) Kod, gizli anahtarla erişim anahtarına çevrilir ve panele postMessage ile iletilir
 *
 * GitHub OAuth uygulamasının bilgileri hudad-data/config.php içindedir:
 *   'github_client_id', 'github_client_secret' (isteğe bağlı 'github_scope', varsayılan 'repo')
 * OAuth uygulamasındaki "Authorization callback URL": https://hudad.org.tr/api/cms-auth.php
 */
declare(strict_types=1);
define('HUDAD', true);
require __DIR__ . '/lib/bootstrap.php';

security_headers();
header('X-Frame-Options: DENY');

$cfg      = config();
$clientId = (string)($cfg['github_client_id'] ?? '');
$secret   = (string)($cfg['github_client_secret'] ?? '');
$scope    = (string)($cfg['github_scope'] ?? 'repo');
$site     = rtrim((string)($cfg['site_url'] ?? 'https://hudad.org.tr'), '/');
$origin   = (string)(parse_url($site, PHP_URL_SCHEME) . '://' . parse_url($site, PHP_URL_HOST) . (parse_url($site, PHP_URL_PORT) ? ':' . parse_url($site, PHP_URL_PORT) : ''));
$secure   = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || str_starts_with($site, 'https://');
$cookie   = 'hudad_cms_state';

/** Sonucu açan pencereye (yalnızca sitenin kendi adresine) iletir ve pencereyi kapatır. */
function finish(string $origin, string $status, array $payload): never
{
    header('Content-Type: text/html; charset=utf-8');
    $msg = 'authorization:github:' . $status . ':' . json_encode($payload, JSON_UNESCAPED_SLASHES);
    $js  = json_encode($msg, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $org = json_encode($origin, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    $text = $status === 'success' ? 'Giriş yapıldı, bu pencere kapanıyor…' : 'Giriş yapılamadı: ' . h((string)($payload['message'] ?? ''));
    echo <<<HTML
<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>HUDAD Yönetim Paneli</title></head>
<body style="font:16px system-ui,sans-serif;padding:2rem"><p>{$text}</p>
<script>
(function () {
  var origin = {$org}, msg = {$js};
  if (!window.opener) { document.body.insertAdjacentHTML('beforeend', '<p>Bu pencereyi kapatıp yönetim panelinden yeniden deneyin.</p>'); return; }
  window.addEventListener('message', function (e) {
    if (e.origin !== origin) return;
    window.opener.postMessage(msg, origin);
    setTimeout(function () { window.close(); }, 300);
  });
  window.opener.postMessage('authorizing:github', origin);
})();
</script></body></html>
HTML;
    exit;
}

if ($clientId === '' || $secret === '') {
    http_response_code(500);
    finish($origin, 'error', ['message' => 'Sunucuda GitHub OAuth ayarları eksik (config.php).']);
}

/* ---------------------------------------------------------------- 1) Başlat */
if (!isset($_GET['code']) && !isset($_GET['error'])) {
    $state = bin2hex(random_bytes(16));
    setcookie($cookie, $state, [
        'expires' => time() + 600, 'path' => '/api/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax',
    ]);
    $url = 'https://github.com/login/oauth/authorize?' . http_build_query([
        'client_id'    => $clientId,
        'redirect_uri' => $site . '/api/cms-auth.php',
        'scope'        => $scope,
        'state'        => $state,
        'allow_signup' => 'false',
    ]);
    header('Location: ' . $url, true, 302);
    exit;
}

/* ---------------------------------------------------------------- 2) Geri dönüş */
$expected = (string)($_COOKIE[$cookie] ?? '');
setcookie($cookie, '', ['expires' => 1, 'path' => '/api/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);

if (isset($_GET['error'])) {
    finish($origin, 'error', ['message' => 'GitHub izni verilmedi.']);
}
if ($expected === '' || !hash_equals($expected, (string)($_GET['state'] ?? ''))) {
    http_response_code(400);
    finish($origin, 'error', ['message' => 'Oturum doğrulanamadı; lütfen yeniden deneyin.']);
}

$body = http_build_query([
    'client_id'     => $clientId,
    'client_secret' => $secret,
    'code'          => (string)$_GET['code'],
    'redirect_uri'  => $site . '/api/cms-auth.php',
]);
$headers = ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded', 'User-Agent: HUDAD-CMS'];

if (function_exists('curl_init')) {
    $ch = curl_init('https://github.com/login/oauth/access_token');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $raw = curl_exec($ch);
    curl_close($ch);
} else {
    $raw = @file_get_contents('https://github.com/login/oauth/access_token', false, stream_context_create([
        'http' => ['method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => $body, 'timeout' => 15],
    ]));
}

$res = is_string($raw) ? json_decode($raw, true) : null;
if (!is_array($res) || empty($res['access_token'])) {
    error_log('HUDAD CMS: GitHub erişim anahtarı alınamadı: ' . (is_array($res) ? ($res['error'] ?? '?') : 'bağlantı hatası'));
    finish($origin, 'error', ['message' => 'GitHub ile bağlantı kurulamadı.']);
}

finish($origin, 'success', ['token' => (string)$res['access_token'], 'provider' => 'github']);
