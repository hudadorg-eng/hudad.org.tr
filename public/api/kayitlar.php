<?php
/**
 * HUDAD form kayıtları paneli — şifre korumalı.
 * Listeleme, ayrıntı, durum güncelleme, CSV dışa aktarma, özgeçmiş indirme,
 * KVKK silme talebi için kayıt silme.
 */
declare(strict_types=1);
const HUDAD = true;
require __DIR__ . '/lib/bootstrap.php';

security_headers();
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Robots-Tag: noindex, nofollow');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('hudad_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/api/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

$cfg = config();
$types = form_types();
$statuses = ['yeni' => 'Yeni', 'islemde' => 'İşlemde', 'kapandi' => 'Kapandı'];
$self = strtok($_SERVER['REQUEST_URI'] ?? '/api/kayitlar.php', '?');

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrfOk = fn() => hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));

/* ------------------------------------------------ Giriş / çıkış */
$error = '';
if (isset($_POST['logout']) && $csrfOk()) {
    $_SESSION = [];
    session_destroy();
    header("Location: $self");
    exit;
}
if (empty($_SESSION['auth'])) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['password'])) {
        if (empty($cfg['admin_password_hash'])) {
            $error = 'Panel şifresi henüz tanımlanmadı (config.php → admin_password_hash).';
        } elseif (!rate_ok(client_key('login'), 5, 900)) {
            $error = 'Çok fazla deneme. 15 dakika sonra tekrar deneyin.';
        } elseif ($csrfOk() && password_verify((string)$_POST['password'], $cfg['admin_password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['auth'] = true;
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            header('Location: ' . $self . (isset($_GET['id']) ? '?id=' . (int)$_GET['id'] : ''));
            exit;
        } else {
            sleep(1);
            $error = 'Şifre hatalı.';
        }
    }
    page_start('Giriş');
    ?>
    <form method="post" class="login">
      <h1>HUDAD Kayıtlar</h1>
      <?php if ($error): ?><p class="err"><?= h($error) ?></p><?php endif; ?>
      <label>Şifre <input type="password" name="password" required autofocus autocomplete="current-password"></label>
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <button>Giriş</button>
    </form>
    <?php
    page_end();
    exit;
}

/* ------------------------------------------------ İşlemler */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $csrfOk()) {
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['status'], $statuses[$_POST['status']])) {
        db()->prepare('UPDATE submissions SET status = ? WHERE id = ?')->execute([$_POST['status'], $id]);
    }
    if (isset($_POST['delete'])) {
        $st = db()->prepare('SELECT file FROM submissions WHERE id = ?');
        $st->execute([$id]);
        if ($f = $st->fetchColumn()) @unlink(data_dir() . '/uploads/' . basename($f));
        db()->prepare('DELETE FROM submissions WHERE id = ?')->execute([$id]);
        header("Location: $self?silindi=$id");
        exit;
    }
    header("Location: $self?id=$id");
    exit;
}

// Özgeçmiş indirme
if (isset($_GET['dosya'])) {
    $st = db()->prepare('SELECT file, type FROM submissions WHERE id = ?');
    $st->execute([(int)$_GET['dosya']]);
    $row = $st->fetch() ?: [];
    $f = $row['file'] ?? null;
    $path = $f ? data_dir() . '/uploads/' . basename($f) : '';
    if (!$path || !is_file($path)) { http_response_code(404); exit('Dosya bulunamadı.'); }
    $suffix = ($row['type'] ?? '') === 'degerlendirici' ? 'ozgecmis' : 'ek';
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="kayit-' . (int)$_GET['dosya'] . '-' . $suffix . '.pdf"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

// CSV dışa aktarma (Excel uyumlu: UTF-8 BOM + noktalı virgül)
if (isset($_GET['csv'], $types[$_GET['csv']])) {
    $t = $_GET['csv'];
    $st = db()->prepare('SELECT * FROM submissions WHERE type = ? ORDER BY id');
    $st->execute([$t]);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="hudad-' . $t . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $cols = array_filter($types[$t]['fields'], fn($f) => ($f['kind'] ?? '') !== 'file');
    fputcsv($out, array_merge(['No', 'Tarih', 'Durum'], array_column($cols, 'label')), ';', '"', '');
    foreach ($st as $r) {
        $d = json_decode($r['data'], true) ?: [];
        $row = [$r['id'], date('d.m.Y H:i', strtotime($r['created_at'])), $statuses[$r['status']] ?? $r['status']];
        foreach (array_keys($cols) as $k) {
            $v = (string)($d[$k] ?? '');
            // Excel formül enjeksiyonuna karşı
            if ($v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) $v = "'" . $v;
            $row[] = $v;
        }
        fputcsv($out, $row, ';', '"', '');
    }
    exit;
}

/* ------------------------------------------------ Ayrıntı */
if (isset($_GET['id'])) {
    $st = db()->prepare('SELECT * FROM submissions WHERE id = ?');
    $st->execute([(int)$_GET['id']]);
    $r = $st->fetch();
    page_start($r ? 'Kayıt #' . $r['id'] : 'Bulunamadı');
    if (!$r) { echo '<p>Kayıt bulunamadı (silinmiş olabilir).</p><p><a href="' . h($self) . '">← Tüm kayıtlar</a></p>'; page_end(); exit; }
    $def = $types[$r['type']] ?? ['label' => $r['type'], 'fields' => []];
    $d = json_decode($r['data'], true) ?: [];
    ?>
    <p><a href="<?= h($self) ?>?tur=<?= h($r['type']) ?>">← <?= h($def['label']) ?></a></p>
    <h1><?= h($def['label']) ?> · #<?= (int)$r['id'] ?></h1>
    <p class="muted"><?= h(date('d.m.Y H:i', strtotime($r['created_at']))) ?> · E-posta bildirimi: <?= $r['mail_ok'] ? 'gönderildi' : '<b class="warn">gönderilemedi</b>' ?></p>
    <dl class="detail">
      <?php foreach ($def['fields'] as $k => $f): ?>
        <dt><?= h($f['label']) ?></dt>
        <dd><?php if (($f['kind'] ?? '') === 'file'): ?>
              <?= $r['file'] ? '<a href="' . h($self) . '?dosya=' . (int)$r['id'] . '">PDF indir</a>' : '—' ?>
            <?php elseif (($f['kind'] ?? '') === 'email' && !empty($d[$k])): ?>
              <a href="mailto:<?= h($d[$k]) ?>"><?= h($d[$k]) ?></a>
            <?php else: ?><?= nl2br(h($d[$k] ?? '—')) ?><?php endif; ?></dd>
      <?php endforeach; ?>
      <?php foreach (array_diff_key($d, $def['fields']) as $k => $v): // form tanımı sonradan değiştiyse eski alanlar ?>
        <dt><?= h((string)$k) ?> <span class="muted small">(eski alan)</span></dt>
        <dd><?= nl2br(h(is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_UNICODE))) ?></dd>
      <?php endforeach; ?>
    </dl>
    <div class="actions">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <label>Durum <select name="status"><?php foreach ($statuses as $k => $l): ?><option value="<?= $k ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
        <button>Kaydet</button>
      </form>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <label class="small"><input type="checkbox" required> Kayıt ve eki kalıcı olarak silinecek</label>
        <button name="delete" value="1" class="danger">Kaydı sil (KVKK talebi)</button>
      </form>
    </div>
    <?php
    page_end();
    exit;
}

/* ------------------------------------------------ Liste */
$tur = isset($_GET['tur'], $types[$_GET['tur']]) ? $_GET['tur'] : array_key_first($types);
$counts = db()->query("SELECT type, COUNT(*) n, SUM(status = 'yeni') yeni FROM submissions GROUP BY type")->fetchAll(PDO::FETCH_UNIQUE);
$st = db()->prepare('SELECT * FROM submissions WHERE type = ? ORDER BY id DESC LIMIT 500');
$st->execute([$tur]);
$rows = $st->fetchAll();

page_start('Kayıtlar');
?>
<h1>Form kayıtları</h1>
<?php if (isset($_GET['silindi'])): ?><p class="ok">#<?= (int)$_GET['silindi'] ?> numaralı kayıt silindi.</p><?php endif; ?>
<nav class="tabs">
  <?php foreach ($types as $k => $t): $c = $counts[$k] ?? ['n' => 0, 'yeni' => 0]; ?>
    <a href="?tur=<?= $k ?>" class="<?= $k === $tur ? 'on' : '' ?>"><?= h($t['label']) ?> <span><?= (int)$c['n'] ?></span><?php if ($c['yeni']): ?> <b><?= (int)$c['yeni'] ?> yeni</b><?php endif; ?></a>
  <?php endforeach; ?>
</nav>
<p><a href="?csv=<?= h($tur) ?>" class="btn">Excel’e aktar (CSV)</a></p>
<?php if (!$rows): ?>
  <p class="muted">Bu türde kayıt yok.</p>
<?php else: ?>
<table>
  <thead><tr><th>No</th><th>Tarih</th><th>Ad / Kurum</th><th>E-posta</th><th>Durum</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $d = json_decode($r['data'], true) ?: []; ?>
    <tr class="<?= $r['status'] === 'yeni' ? 'new' : '' ?>">
      <td><a href="?id=<?= (int)$r['id'] ?>">#<?= (int)$r['id'] ?></a></td>
      <td><?= h(date('d.m.Y H:i', strtotime($r['created_at']))) ?></td>
      <td><a href="?id=<?= (int)$r['id'] ?>"><?= h($d['name'] ?? '') ?></a><br><span class="muted"><?= h($d['institution'] ?? $d['university'] ?? $d['org'] ?? $d['event'] ?? '') ?></span></td>
      <td><?= h($d['email'] ?? '') ?></td>
      <td><?= h($statuses[$r['status']] ?? $r['status']) ?><?= $r['mail_ok'] ? '' : ' <span class="warn" title="E-posta bildirimi gönderilemedi">✉✕</span>' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<p class="muted small">Kayıtlar <?= (int)($cfg['retention_days'] ?? 730) ?> gün sonra otomatik silinir.</p>
<?php
page_end();

/* ------------------------------------------------ Şablon */
function page_start(string $title): void
{
    ?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title><?= h($title) ?> · HUDAD Kayıtlar</title>
<style>
  :root { --navy:#102542; --brass:#c4a067; --line:#e3ddd1; --muted:#4f5a68; }
  * { box-sizing: border-box; }
  body { margin: 0; font: 15px/1.55 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: #f8f6f1; color: #18212d; }
  header { background: var(--navy); color: #fff; padding: .8rem 1.25rem; display: flex; justify-content: space-between; align-items: center; }
  header b { letter-spacing: .05em; } header b span { color: var(--brass); font-weight: 500; }
  main { max-width: 1100px; margin: 0 auto; padding: 1.5rem 1.25rem 3rem; }
  h1 { font-family: Georgia, serif; color: #0b1a2e; margin: .5rem 0 1rem; }
  a { color: #163259; }
  table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; }
  th, td { text-align: left; padding: .65rem .8rem; border-bottom: 1px solid var(--line); vertical-align: top; }
  th { font-size: .75rem; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); background: #faf8f4; }
  tr.new td:first-child { box-shadow: inset 3px 0 0 var(--brass); font-weight: 600; }
  .tabs { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: 1rem; }
  .tabs a { padding: .5rem .8rem; border-radius: 999px; background: #fff; border: 1px solid var(--line); text-decoration: none; color: #18212d; }
  .tabs a.on { background: var(--navy); color: #fff; border-color: var(--navy); }
  .tabs span { opacity: .6; } .tabs b { color: #9b2c2c; font-size: .8rem; } .tabs a.on b { color: var(--brass); }
  .btn, button { display: inline-block; padding: .55rem 1rem; border-radius: 8px; border: 0; background: var(--navy); color: #fff; font: inherit; cursor: pointer; text-decoration: none; }
  button.danger { background: #9b2c2c; } header button { background: transparent; border: 1px solid #ffffff55; }
  .muted { color: var(--muted); } .small { font-size: .85rem; } .warn { color: #9b2c2c; }
  .ok { background: #e6f4ea; padding: .6rem .9rem; border-radius: 8px; } .err { background: #fdecea; color: #9b2c2c; padding: .6rem .9rem; border-radius: 8px; }
  .detail { display: grid; grid-template-columns: 220px 1fr; gap: .1rem 1rem; background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 1rem 1.25rem; }
  .detail dt { font-weight: 600; color: #7d5f2c; padding: .45rem 0; } .detail dd { margin: 0; padding: .45rem 0; border-bottom: 1px dashed var(--line); }
  .actions { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1rem; margin-top: 1.25rem; }
  .actions form { display: flex; gap: .5rem; align-items: center; }
  select, input { font: inherit; padding: .5rem .6rem; border: 1px solid #cfc8ba; border-radius: 8px; }
  .login { max-width: 360px; margin: 10vh auto; background: #fff; padding: 2rem; border-radius: 14px; border: 1px solid var(--line); display: grid; gap: 1rem; }
  .login label { display: grid; gap: .3rem; font-weight: 600; }
  @media (max-width: 640px) { .detail { grid-template-columns: 1fr; } .detail dt { padding-bottom: 0; } table { font-size: .9rem; } }
</style></head><body>
<header><b>HUDAD <span>Kayıtlar</span></b>
<?php if (!empty($_SESSION['auth'])): ?><form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><button name="logout" value="1">Çıkış</button></form><?php endif; ?>
</header><main>
<?php
}

function page_end(): void
{
    echo '</main></body></html>';
}
