<?php
/**
 * Bağımlılıksız, küçük SMTP istemcisi (SSL 465 / STARTTLS 587, AUTH LOGIN).
 * SMTP ayarı yoksa PHP mail() kullanılır.
 */
declare(strict_types=1);
defined('HUDAD') or exit;

function mime_header(string $s): string
{
    return '=?UTF-8?B?' . base64_encode($s) . '?=';
}

/**
 * @param string[] $to
 * @return bool gönderildi mi
 */
function send_mail(array $to, string $subject, string $body, ?string $replyTo = null): bool
{
    $cfg = config();
    $from = $cfg['mail_from'];
    $fromName = $cfg['mail_from_name'] ?? 'HUDAD Web Sitesi';
    $to = array_values(array_filter($to, fn($a) => filter_var($a, FILTER_VALIDATE_EMAIL)));
    if (!$to) return false;
    if ($replyTo !== null && !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $replyTo = null;

    $headers = [
        'Date: ' . date('r'),
        'From: ' . mime_header($fromName) . " <$from>",
        'To: ' . implode(', ', $to),
        'Subject: ' . mime_header($subject),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (explode('@', $from)[1] ?? 'localhost') . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'Auto-Submitted: auto-generated',
    ];
    if ($replyTo) $headers[] = "Reply-To: $replyTo";
    $encoded = rtrim(chunk_split(base64_encode($body), 76, "\r\n"));

    $smtp = $cfg['smtp'] ?? null;
    if (!$smtp || empty($smtp['host'])) {
        // mail(): To ve Subject ayrı parametrelerdir
        $extra = array_filter($headers, fn($h) => !str_starts_with($h, 'To:') && !str_starts_with($h, 'Subject:'));
        return @mail(implode(', ', $to), mime_header($subject), $encoded, implode("\r\n", $extra), '-f' . $from);
    }

    try {
        smtp_send($smtp, $from, $to, implode("\r\n", $headers) . "\r\n\r\n" . $encoded);
        return true;
    } catch (Throwable $e) {
        error_log('HUDAD SMTP hatası: ' . $e->getMessage());
        return false;
    }
}

function smtp_send(array $s, string $from, array $rcpt, string $data): void
{
    $secure = $s['secure'] ?? 'tls'; // 'ssl' | 'tls' | 'none'
    $port = (int)($s['port'] ?? ($secure === 'ssl' ? 465 : 587));
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $s['host'] . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) throw new RuntimeException("Bağlantı kurulamadı: $errstr ($errno)");
    stream_set_timeout($fp, 15);

    $read = function () use ($fp): string {
        $out = '';
        while (($line = fgets($fp, 515)) !== false) {
            $out .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $out;
    };
    $cmd = function (?string $c, array $ok) use ($fp, $read): string {
        if ($c !== null) fwrite($fp, $c . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) {
            throw new RuntimeException('SMTP beklenmeyen yanıt: ' . trim($r) . ($c && !str_starts_with($c, 'AUTH') ? " ($c)" : ''));
        }
        return $r;
    };

    $host = gethostname() ?: 'localhost';
    $cmd(null, [220]);
    $cmd("EHLO $host", [250]);
    if ($secure === 'tls') {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            throw new RuntimeException('TLS başlatılamadı');
        }
        $cmd("EHLO $host", [250]);
    }
    if (!empty($s['user'])) {
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($s['user']), [334]);
        $cmd(base64_encode($s['pass']), [235]);
    }
    $cmd("MAIL FROM:<$from>", [250]);
    foreach ($rcpt as $r) $cmd("RCPT TO:<$r>", [250, 251]);
    $cmd('DATA', [354]);
    // Satır başındaki noktalar çiftlenir (RFC 5321 §4.5.2)
    $cmd(preg_replace('/^\./m', '..', $data) . "\r\n.", [250]);
    $cmd('QUIT', [221]);
    fclose($fp);
}
