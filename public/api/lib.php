<?php
// ═══════════ مكتبة الباك اند: الاتصال بقاعدة البيانات والجداول والصلاحيات ═══════════
declare(strict_types=1);

function cfg(?string $k = null) {
  static $c = null;
  if ($c === null) {
    $file = __DIR__ . '/config.php';
    if (!is_file($file)) fail('config.php مش موجود — انسخي config.sample.php باسم config.php واكتبي بيانات قاعدة البيانات', 500);
    $c = require $file;
    date_default_timezone_set($c['timezone'] ?? 'Africa/Cairo');
  }
  return $k === null ? $c : ($c[$k] ?? null);
}

function db(): PDO {
  static $pdo = null;
  if ($pdo) return $pdo;
  $c = cfg();
  try {
    if (!empty($c['db_dsn'])) {
      $pdo = new PDO($c['db_dsn'], $c['db_user'] ?? null, $c['db_pass'] ?? null); // للتجربة (sqlite)
    } else {
      $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass']);
    }
  } catch (PDOException $e) {
    fail('مش قادر يتصل بقاعدة البيانات — راجعي بيانات config.php', 500);
  }
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  return $pdo;
}

function out($payload, int $code = 200): void {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
function fail(string $msg, int $code = 400): void { out(['data' => null, 'error' => ['message' => $msg]], $code); }

function now(): string { return date('Y-m-d H:i:s'); }
function uuid(): string {
  $d = random_bytes(16);
  $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
  $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
  return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
}
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

/* ═══════════ الجداول وأنواع الأعمدة ═══════════
   s = نص  i = رقم  b = نعم/لا  d = تاريخ  t = تاريخ ووقت  j = JSON */
function bi(array $names): array { $o = []; foreach ($names as $n) { $o[$n . '_ar'] = 's'; $o[$n . '_en'] = 's'; } return $o; }
function tables(): array {
  static $t = null;
  if ($t) return $t;
  $base = ['id' => 's', 'sort_order' => 'i', 'active' => 'b', 'created_at' => 't'];
  $t = [
    'blocks'   => ['pk' => 'key', 'public' => true,  'cols' => ['key' => 's', 'data' => 'j', 'updated_at' => 't']],
    'services' => ['pk' => 'id',  'public' => true,  'cols' => $base + ['slug' => 's', 'featured' => 'b', 'image_url' => 's']
                    + bi(['title', 'short', 'intro', 'def_title', 'def_lead', 'def_cards', 'framework', 'importance', 'pillars', 'usecases', 'steps', 'outputs', 'why', 'faq'])],
    'board'    => ['pk' => 'id',  'public' => true,  'cols' => $base + bi(['name', 'role', 'bio']) + ['photo_url' => 's']],
    'clients'  => ['pk' => 'id',  'public' => true,  'cols' => $base + bi(['name']) + ['category' => 's', 'logo_url' => 's']],
    'posts'    => ['pk' => 'id',  'public' => true,  'cols' => $base + ['slug' => 's', 'image_url' => 's', 'published_at' => 'd'] + bi(['category', 'title', 'excerpt', 'body'])],
    'gallery'  => ['pk' => 'id',  'public' => true,  'cols' => $base + ['image_url' => 's'] + bi(['title'])],
    'videos'   => ['pk' => 'id',  'public' => true,  'cols' => $base + ['video_url' => 's', 'thumb_url' => 's'] + bi(['title'])],
    'jobs'     => ['pk' => 'id',  'public' => true,  'cols' => $base + bi(['title', 'location', 'type', 'description'])],
    'library'  => ['pk' => 'id',  'public' => true,  'cols' => $base + bi(['title', 'description', 'highlights'])
                    + ['category' => 's', 'access' => 's', 'file_url' => 's', 'cover_url' => 's', 'pages' => 'i', 'published_at' => 'd']],
    'messages' => ['pk' => 'id',  'public' => false, 'cols' => ['id' => 's', 'source' => 's', 'name' => 's', 'email' => 's', 'phone' => 's', 'company' => 's',
                    'subject' => 's', 'body' => 's', 'link' => 's', 'is_read' => 'b', 'ip' => 's', 'created_at' => 't']],
  ];
  return $t;
}
function table(string $name): array {
  $t = tables();
  if (!isset($t[$name])) fail('جدول غير معروف: ' . $name, 404);
  return $t[$name];
}

// قيمة من الواجهة → قيمة لقاعدة البيانات
function to_db($v, string $type) {
  if ($v === null) return null;
  switch ($type) {
    case 'b': return ($v === true || $v === 1 || $v === '1' || $v === 'true') ? 1 : 0;
    case 'i': return $v === '' ? null : (int)$v;
    case 'j': return json_encode(is_array($v) || is_object($v) ? $v : [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    case 'd': $s = trim((string)$v); return $s === '' ? null : substr($s, 0, 10);
    case 't': $s = trim((string)$v); return $s === '' ? null : date('Y-m-d H:i:s', strtotime($s) ?: time());
    default:  return is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_UNICODE);
  }
}
// قيمة من قاعدة البيانات → الواجهة
function from_db(array $row, array $cols): array {
  foreach ($row as $k => $v) {
    if ($v === null || !isset($cols[$k])) continue;
    switch ($cols[$k]) {
      case 'b': $row[$k] = (bool)(int)$v; break;
      case 'i': $row[$k] = (int)$v; break;
      case 'j': $row[$k] = json_decode((string)$v, true) ?? new stdClass(); break;
      case 't': $row[$k] = date('c', strtotime((string)$v)); break;
    }
  }
  return $row;
}
function q(string $col): string { return '`' . str_replace('`', '', $col) . '`'; }

/* ═══════════ تسجيل الدخول ═══════════ */
function auth_token(): string {
  $h = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? '';
  if (!$h) {
    $a = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (stripos($a, 'Bearer ') === 0) $h = substr($a, 7);
  }
  return preg_match('/^[a-f0-9]{64}$/', $h) ? $h : '';
}
function current_admin(): ?array {
  static $done = false, $admin = null;
  if ($done) return $admin;
  $done = true;
  $tok = auth_token();
  if (!$tok) return null;
  $st = db()->prepare('SELECT a.id, a.email FROM sessions s JOIN admins a ON a.id = s.admin_id WHERE s.token_hash = ? AND s.expires_at > ?');
  $st->execute([hash('sha256', $tok), now()]);
  $admin = $st->fetch() ?: null;
  return $admin;
}
function require_admin(): array {
  $a = current_admin();
  if (!$a) fail('لازم تسجلي دخول كأدمن', 401);
  return $a;
}

// حماية بسيطة من التكرار (رسائل/محاولات دخول) لكل IP
function throttle(string $kind, int $max, int $minutes): void {
  $pdo = db();
  $since = date('Y-m-d H:i:s', time() - $minutes * 60);
  $st = $pdo->prepare('SELECT COUNT(*) FROM throttle WHERE ip = ? AND kind = ? AND created_at > ?');
  $st->execute([client_ip(), $kind, $since]);
  if ((int)$st->fetchColumn() >= $max) fail('محاولات كثيرة — حاولي بعد شوية', 429);
}
function throttle_hit(string $kind): void {
  db()->prepare('INSERT INTO throttle (ip, kind, created_at) VALUES (?, ?, ?)')->execute([client_ip(), $kind, now()]);
  if (random_int(1, 50) === 1) db()->prepare('DELETE FROM throttle WHERE created_at < ?')->execute([date('Y-m-d H:i:s', time() - 86400)]);
}

// المحتوى الافتراضي (الخدمات والعملاء ومجلس الإدارة والمقالات والنصوص) — بيتضاف مرة واحدة للجداول الفاضية
function seed_defaults(): array {
  $file = __DIR__ . '/seed.json';
  if (!is_file($file)) return [];
  $seed = json_decode((string)file_get_contents($file), true) ?: [];
  $pdo = db(); $done = [];
  foreach (tables() as $name => $t) {
    if (!isset($seed[$name]) || (int)$pdo->query('SELECT COUNT(*) FROM ' . q($name))->fetchColumn() > 0) continue;
    $cols = $t['cols'];
    $rows = $name === 'blocks' ? array_map(fn($k, $v) => ['key' => $k, 'data' => $v], array_keys($seed['blocks']), $seed['blocks']) : $seed[$name];
    $pdo->beginTransaction();
    foreach ($rows as $i => $r) {
      $row = [];
      foreach ($r as $k => $v) if (isset($cols[$k])) $row[$k] = to_db($v, $cols[$k]);
      if ($t['pk'] === 'id') $row['id'] = uuid();
      if (isset($cols['sort_order']) && !isset($row['sort_order'])) $row['sort_order'] = $i;
      if (isset($cols['active']) && !isset($row['active'])) $row['active'] = 1;
      if (isset($cols['created_at'])) $row['created_at'] = now();
      if (isset($cols['updated_at'])) $row['updated_at'] = now();
      $keys = array_keys($row);
      $pdo->prepare('INSERT INTO ' . q($name) . ' (' . implode(',', array_map('q', $keys)) . ') VALUES (' . implode(',', array_fill(0, count($keys), '?')) . ')')->execute(array_values($row));
    }
    $pdo->commit();
    $done[$name] = count($rows);
  }
  return $done;
}

/* ═══════════ إرسال الإيميل: SMTP لو متظبط، وإلا mail() ═══════════ */
function smtp_cmd($fp, ?string $cmd, array $ok): string {
  if ($cmd !== null) fwrite($fp, $cmd . "\r\n");
  $resp = '';
  while (($line = fgets($fp, 1024)) !== false) { $resp .= $line; if (strlen($line) < 4 || $line[3] === ' ') break; }
  $code = (int)substr($resp, 0, 3);
  if (!in_array($code, $ok, true)) throw new RuntimeException('SMTP: ' . trim($resp));
  return $resp;
}
function smtp_send(string $to, string $subject, string $body, array $headers, string $from): void {
  $host = (string)cfg('smtp_host'); $port = (int)(cfg('smtp_port') ?: 465);
  $secure = (string)(cfg('smtp_secure') ?: ($port === 465 ? 'ssl' : 'tls'));
  $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
  $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $en, $es, 15, STREAM_CLIENT_CONNECT, $ctx);
  if (!$fp) throw new RuntimeException("SMTP connect: $es");
  stream_set_timeout($fp, 15);
  $me = preg_replace('/[^a-z0-9.\-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
  smtp_cmd($fp, null, [220]);
  smtp_cmd($fp, "EHLO $me", [250]);
  if ($secure === 'tls') {
    smtp_cmd($fp, 'STARTTLS', [220]);
    if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('SMTP: STARTTLS failed');
    smtp_cmd($fp, "EHLO $me", [250]);
  }
  if (cfg('smtp_user')) {
    smtp_cmd($fp, 'AUTH LOGIN', [334]);
    smtp_cmd($fp, base64_encode((string)cfg('smtp_user')), [334]);
    smtp_cmd($fp, base64_encode((string)cfg('smtp_pass')), [235]);
  }
  smtp_cmd($fp, "MAIL FROM:<$from>", [250]);
  foreach (array_map('trim', explode(',', $to)) as $rcpt) if ($rcpt !== '') smtp_cmd($fp, "RCPT TO:<$rcpt>", [250, 251]);
  smtp_cmd($fp, 'DATA', [354]);
  $msg = implode("\r\n", array_merge($headers, ['To: ' . $to, 'Subject: ' . $subject, 'Date: ' . date('r'),
    'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . (explode('@', $from)[1] ?? $me) . '>'])) . "\r\n\r\n";
  $b = preg_replace("/\r?\n/", "\r\n", $body);
  $msg .= preg_replace('/^\./m', '..', $b);
  smtp_cmd($fp, $msg . "\r\n.", [250]);
  smtp_cmd($fp, 'QUIT', [221]);
  fclose($fp);
}
/** بترجع '' لو نجح، أو رسالة الخطأ */
function send_mail(string $to, string $subject, string $body, array $headers, string $from): string {
  try {
    if (cfg('smtp_host')) { smtp_send($to, $subject, $body, $headers, $from); return ''; }
    if (!function_exists('mail')) return 'دالة mail() مقفولة على السيرفر — ظبطي SMTP في config.php';
    $ok = @mail($to, $subject, $body, implode("\r\n", $headers), '-f' . $from);
    return $ok ? '' : 'mail() رجعت فشل — جربي إعدادات SMTP في config.php';
  } catch (Throwable $e) {
    error_log('[riqueza-api] mail: ' . $e->getMessage());
    return $e->getMessage();
  }
}
