<?php
// ═══════════ Riqueza API — نقطة الدخول الوحيدة ═══════════
// /api/?r=db | login | session | logout | is_admin | upload
declare(strict_types=1);
require __DIR__ . '/lib.php';

// CORS — للتجربة من جهازك أو من دومين تاني مسموح في config.php
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin && in_array($origin, (array)cfg('allowed_origins'), true)) {
  header('Access-Control-Allow-Origin: ' . $origin);
  header('Vary: Origin');
  header('Access-Control-Allow-Headers: Content-Type, X-Auth-Token, Authorization');
  header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
header('Cache-Control: no-store');

$route = $_GET['r'] ?? '';
$body = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
  $raw = file_get_contents('php://input', false, null, 0, 2_000_000);
  $body = json_decode($raw ?: '[]', true);
  if (!is_array($body)) fail('طلب غير صالح');
}

try {
  switch ($route) {
    case 'db':       handle_db($body); break;
    case 'login':    handle_login($body); break;
    case 'session':  $a = current_admin(); out(['data' => ['session' => $a ? ['user' => ['email' => $a['email']]] : null], 'error' => null]);
    case 'logout':   handle_logout(); break;
    case 'is_admin': out(['data' => (bool)current_admin(), 'error' => null]);
    case 'upload':   handle_upload(); break;
    case 'admins':   handle_admins($body); break;
    case 'mail_test': handle_mail_test(); break;
    case 'health':   db()->query('SELECT 1'); out(['data' => 'ok', 'error' => null]);
    default:         fail('مسار غير معروف', 404);
  }
} catch (PDOException $e) {
  error_log('[riqueza-api] ' . $e->getMessage());
  fail('خطأ في قاعدة البيانات' . (cfg('debug') ? ': ' . $e->getMessage() : ''), 500);
}

/* ═══════════ قراءة وكتابة الجداول ═══════════ */
function handle_db(array $b): void {
  $name = (string)($b['table'] ?? '');
  $t = table($name);
  $cols = $t['cols'];
  $op = (string)($b['op'] ?? 'select');
  $admin = current_admin();

  // الشروط (eq فقط) — أعمدة معروفة بس
  $where = []; $args = [];
  foreach ((array)($b['filters'] ?? []) as $f) {
    [$col, $fop, $val] = array_pad((array)$f, 3, null);
    if (!isset($cols[$col])) fail('عمود غير معروف: ' . $col);
    if ($fop === 'eq') { $where[] = q($col) . ' = ?'; $args[] = to_db($val, $cols[$col]); }
    elseif ($fop === 'neq') { $where[] = q($col) . ' <> ?'; $args[] = to_db($val, $cols[$col]); }
    else fail('شرط غير مدعوم');
  }

  if ($op === 'select') {
    if (!$admin) {
      if (!$t['public']) fail('غير مسموح', 401);
      if (isset($cols['active'])) $where[] = '`active` = 1'; // الزائر يشوف المفعّل بس
    }
    $wsql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $count = null;
    if (!empty($b['count'])) {
      $st = db()->prepare('SELECT COUNT(*) FROM ' . q($name) . $wsql);
      $st->execute($args);
      $count = (int)$st->fetchColumn();
      if (!empty($b['head'])) out(['data' => null, 'count' => $count, 'error' => null]);
    }
    $sel = trim((string)($b['columns'] ?? '*'));
    if ($sel === '*' || $sel === '') $fields = array_keys($cols);
    else { $fields = array_map('trim', explode(',', $sel)); foreach ($fields as $c) if (!isset($cols[$c])) fail('عمود غير معروف: ' . $c); }
    if (!$admin && $name === 'messages') fail('غير مسموح', 401);
    $osql = [];
    foreach ((array)($b['order'] ?? []) as $o) {
      [$col, $asc] = array_pad((array)$o, 2, true);
      if (!isset($cols[$col])) fail('عمود غير معروف: ' . $col);
      $osql[] = q($col) . ($asc ? ' ASC' : ' DESC');
    }
    $sql = 'SELECT ' . implode(',', array_map('q', $fields)) . ' FROM ' . q($name) . $wsql . ($osql ? ' ORDER BY ' . implode(',', $osql) : '');
    $limit = isset($b['limit']) ? max(1, min(5000, (int)$b['limit'])) : 5000;
    if (!empty($b['single'])) $limit = 1;
    $sql .= ' LIMIT ' . $limit;
    $st = db()->prepare($sql);
    $st->execute($args);
    $rows = array_map(fn($r) => from_db($r, $cols), $st->fetchAll());
    if (!empty($b['single'])) out(['data' => $rows[0] ?? null, 'error' => null]);
    out(['data' => $rows, 'count' => $count, 'error' => null]);
  }

  if ($op === 'insert' && $name === 'messages' && !$admin) { insert_message((array)($b['values'] ?? [])); }

  require_admin();
  $pk = $t['pk'];

  if ($op === 'insert' || $op === 'upsert') {
    $list = (array)($b['values'] ?? []);
    if ($list && array_keys($list) !== range(0, count($list) - 1)) $list = [$list];
    foreach ($list as $vals) {
      $row = clean_values((array)$vals, $cols);
      if ($op === 'upsert' && isset($row[$pk])) {
        $ex = db()->prepare('SELECT COUNT(*) FROM ' . q($name) . ' WHERE ' . q($pk) . ' = ?');
        $ex->execute([$row[$pk]]);
        if ((int)$ex->fetchColumn() > 0) { update_row($name, $row, [q($pk) . ' = ?'], [$row[$pk]]); continue; }
      }
      if ($pk === 'id' && empty($row['id'])) $row['id'] = uuid();
      if (isset($cols['created_at']) && empty($row['created_at'])) $row['created_at'] = now();
      if (isset($cols['updated_at']) && empty($row['updated_at'])) $row['updated_at'] = now();
      if (isset($cols['active']) && !array_key_exists('active', $row)) $row['active'] = 1;
      if (isset($cols['sort_order']) && !isset($row['sort_order'])) $row['sort_order'] = 0;
      $keys = array_keys($row);
      $st = db()->prepare('INSERT INTO ' . q($name) . ' (' . implode(',', array_map('q', $keys)) . ') VALUES (' . implode(',', array_fill(0, count($keys), '?')) . ')');
      $st->execute(array_values($row));
    }
    out(['data' => null, 'error' => null]);
  }

  if (!$where) fail('لازم تحديد السجل');
  if ($op === 'update') {
    $row = clean_values((array)($b['values'] ?? []), $cols);
    unset($row[$pk]);
    if (isset($cols['updated_at'])) $row['updated_at'] = now();
    if ($row) update_row($name, $row, $where, $args);
    out(['data' => null, 'error' => null]);
  }
  if ($op === 'delete') {
    db()->prepare('DELETE FROM ' . q($name) . ' WHERE ' . implode(' AND ', $where))->execute($args);
    out(['data' => null, 'error' => null]);
  }
  fail('عملية غير مدعومة');
}

function clean_values(array $vals, array $cols): array {
  $row = [];
  foreach ($vals as $k => $v) if (isset($cols[$k]) && $k !== 'ip') $row[$k] = to_db($v, $cols[$k]);
  return $row;
}
function update_row(string $name, array $row, array $where, array $args): void {
  $set = implode(',', array_map(fn($k) => q($k) . ' = ?', array_keys($row)));
  db()->prepare('UPDATE ' . q($name) . ' SET ' . $set . ' WHERE ' . implode(' AND ', $where))->execute([...array_values($row), ...$args]);
}

// رسائل الزوار (فورم التواصل / طلب دراسة / استشارة) — مسموحة من غير تسجيل دخول
function insert_message(array $v): void {
  $lim = ['source' => 40, 'name' => 150, 'email' => 200, 'phone' => 40, 'company' => 200, 'subject' => 300, 'body' => 5000, 'link' => 500];
  $row = [];
  foreach ($lim as $k => $max) {
    $s = isset($v[$k]) && $v[$k] !== null ? trim((string)$v[$k]) : '';
    if (mb_strlen($s) > $max) fail('النص طويل جدًا: ' . $k);
    $row[$k] = $s === '' ? null : $s;
  }
  if (!$row['name']) fail('الاسم مطلوب');
  if (!$row['source']) $row['source'] = 'contact';
  throttle('message', 8, 10);
  $row += ['id' => uuid(), 'is_read' => 0, 'ip' => client_ip(), 'created_at' => now()];
  $keys = array_keys($row);
  db()->prepare('INSERT INTO messages (' . implode(',', array_map('q', $keys)) . ') VALUES (' . implode(',', array_fill(0, count($keys), '?')) . ')')->execute(array_values($row));
  throttle_hit('message');
  notify_email($row);
  out(['data' => null, 'error' => null]);
}

// إرسال كل طلب جديد على إيميل الشركة (notify_email في config.php)
function notify_email(array $m): void {
  $src = explode(':', (string)$m['source'])[0];
  $to = notify_target($src);
  if ($to === '') return;
  $labels = ['online' => 'طلب استشارة أونلاين (Zoom)', 'library' => 'طلب دراسة كاملة من المكتبة', 'consult' => 'طلب استشارة', 'popup' => 'طلب استشارة (البوب أب)',
             'contact' => 'رسالة من صفحة تواصل معنا', 'footer' => 'رسالة من أسفل الموقع', 'service' => 'طلب من صفحة خدمة', 'careers' => 'طلب توظيف'];
  $title = $labels[$src] ?? 'رسالة جديدة من الموقع';
  $host = preg_replace('/[^a-z0-9.\-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'riqueza-eg.com'));
  $from = trim((string)(cfg('mail_from') ?? '')) ?: ('no-reply@' . preg_replace('/^www\./', '', $host));
  $lines = [
    'النوع' => $title, 'الاسم' => $m['name'], 'الهاتف' => $m['phone'], 'الإيميل' => $m['email'], 'الشركة' => $m['company'],
    'الخدمة / الموضوع' => $m['subject'], 'الرسالة' => $m['body'], 'الرابط' => $m['link'], 'التاريخ' => date('Y-m-d H:i'),
  ];
  $body = '';
  foreach ($lines as $k => $v) if ($v !== null && $v !== '') $body .= $k . ': ' . str_replace(["\r"], '', (string)$v) . "\n";
  $body .= "\nتقدري تشوفي كل الطلبات من لوحة التحكم ← الرسائل.\n";
  $clean = fn($s) => trim(preg_replace('/[\r\n]+/', ' ', (string)$s));
  $subject = '=?UTF-8?B?' . base64_encode($title . ' — ' . $clean($m['name'])) . '?=';
  $headers = ['From: =?UTF-8?B?' . base64_encode('موقع ركويزا') . '?= <' . $clean($from) . '>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
  if (!empty($m['email']) && filter_var($m['email'], FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: ' . $clean($m['email']);
  send_mail($clean($to), $subject, $body, $headers, $clean($from));
}
/** مين يستلم: notify_routes حسب نوع الفورم (مثلاً online → info@)، وإلا notify_email */
function notify_target(string $src): string {
  $routes = cfg('notify_routes');
  if (is_array($routes) && !empty($routes[$src])) return trim((string)$routes[$src]);
  return trim((string)(cfg('notify_email') ?? ''));
}
function handle_mail_test(): void {
  require_admin();
  $targets = [];
  $add = function (string $to, string $what) use (&$targets) { if ($to !== '') $targets[$to][] = $what; };
  $add(trim((string)(cfg('notify_email') ?? '')), 'باقي الفورمات (تواصل معنا، الاستشارة، الخدمات، المكتبة، التوظيف)');
  foreach ((array)(cfg('notify_routes') ?? []) as $src => $to) $add(trim((string)$to), $src === 'online' ? 'الاستشارة الأونلاين (الميتنج)' : (string)$src);
  if (!$targets) fail('مفيش notify_email في config.php', 400);
  $from = trim((string)(cfg('mail_from') ?? '')) ?: 'no-reply@riqueza-eg.com';
  $headers = ['From: =?UTF-8?B?' . base64_encode('موقع ركويزا') . '?= <' . $from . '>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
  $sent = []; $errors = [];
  foreach ($targets as $to => $whats) {
    $subject = '=?UTF-8?B?' . base64_encode('تجربة إيميل من موقع ركويزا') . '?=';
    $body = "دي رسالة تجربة من لوحة التحكم.\nالإيميل ده هيستقبل: " . implode('، ', $whats) . "\n\nالتاريخ: " . date('Y-m-d H:i');
    $err = send_mail($to, $subject, $body, $headers, $from);
    if ($err === '') $sent[] = $to; else $errors[] = "$to: $err";
  }
  if ($errors) fail('الإيميل ما اتبعتش — ' . implode(' | ', $errors), 500);
  out(['data' => ['to' => implode(' و ', $sent), 'via' => cfg('smtp_host') ? 'smtp' : 'mail'], 'error' => null]);
}


/* ═══════════ الدخول والخروج ═══════════ */
function handle_login(array $b): void {
  throttle('login', 10, 15);
  $email = mb_strtolower(trim((string)($b['email'] ?? '')));
  $pass = (string)($b['password'] ?? '');
  $st = db()->prepare('SELECT id, email, password_hash FROM admins WHERE email = ?');
  $st->execute([$email]);
  $a = $st->fetch();
  if (!$a || !password_verify($pass, $a['password_hash'])) {
    throttle_hit('login');
    usleep(600000);
    fail('الإيميل أو كلمة السر غلط', 401);
  }
  $tok = bin2hex(random_bytes(32));
  db()->prepare('INSERT INTO sessions (token_hash, admin_id, created_at, expires_at) VALUES (?, ?, ?, ?)')
    ->execute([hash('sha256', $tok), $a['id'], now(), date('Y-m-d H:i:s', time() + 30 * 86400)]);
  db()->prepare('DELETE FROM sessions WHERE expires_at < ?')->execute([now()]);
  out(['data' => ['session' => ['access_token' => $tok, 'user' => ['email' => $a['email']]]], 'error' => null]);
}
function handle_logout(): void {
  $tok = auth_token();
  if ($tok) db()->prepare('DELETE FROM sessions WHERE token_hash = ?')->execute([hash('sha256', $tok)]);
  out(['data' => null, 'error' => null]);
}

/* ═══════════ رفع الصور والملفات ═══════════ */
function handle_upload(): void {
  require_admin();
  $f = $_FILES['file'] ?? null;
  if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $code = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    fail($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE ? 'الملف أكبر من الحد المسموح على الاستضافة' : 'الملف ما اترفعش');
  }
  $max = (int)(cfg('max_upload_mb') ?? 50) * 1024 * 1024;
  if ($f['size'] > $max) fail('الملف أكبر من ' . cfg('max_upload_mb') . ' ميجا');
  $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
  $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'mp4', 'webm', 'mov', 'mp3', 'zip'];
  if (!in_array($ext, $allowed, true)) fail('نوع الملف غير مسموح: ' . $ext);
  $sub = date('Y-m');
  $dir = rtrim((string)cfg('upload_dir'), '/') . '/' . $sub;
  if (!is_dir($dir) && !mkdir($dir, 0755, true)) fail('مش قادر يعمل فولدر الرفع — راجعي صلاحيات فولدر uploads', 500);
  $fname = time() . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
  if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $fname)) fail('فشل حفظ الملف', 500);
  out(['data' => ['url' => rtrim((string)cfg('upload_url'), '/') . '/' . $sub . '/' . $fname], 'error' => null]);
}

/* ═══════════ مستخدمي لوحة التحكم ═══════════ */
function handle_admins(array $b): void {
  $me = require_admin();
  $op = (string)($b['op'] ?? 'list');
  $pdo = db();
  if ($op === 'list') {
    $rows = $pdo->query('SELECT id, email, created_at FROM admins ORDER BY id')->fetchAll();
    out(['data' => array_map(fn($r) => ['id' => (int)$r['id'], 'email' => $r['email'], 'created_at' => $r['created_at'] ? date('c', strtotime($r['created_at'])) : null, 'me' => (int)$r['id'] === (int)$me['id']], $rows), 'error' => null]);
  }
  if ($op === 'add') {
    $email = mb_strtolower(trim((string)($b['email'] ?? '')));
    $pass = (string)($b['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('الإيميل غير صحيح');
    if (mb_strlen($pass) < 8) fail('كلمة السر لازم تكون 8 حروف على الأقل');
    $st = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE email = ?'); $st->execute([$email]);
    if ((int)$st->fetchColumn() > 0) fail('الإيميل ده موجود بالفعل');
    $pdo->prepare('INSERT INTO admins (email, password_hash, created_at) VALUES (?, ?, ?)')->execute([$email, password_hash($pass, PASSWORD_DEFAULT), now()]);
    out(['data' => null, 'error' => null]);
  }
  if ($op === 'delete') {
    $id = (int)($b['id'] ?? 0);
    if ($id === (int)$me['id']) fail('مينفعش تمسحي حسابك وإنتي داخلة بيه');
    if ((int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() <= 1) fail('لازم يفضل أدمن واحد على الأقل');
    $pdo->prepare('DELETE FROM sessions WHERE admin_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM admins WHERE id = ?')->execute([$id]);
    out(['data' => null, 'error' => null]);
  }
  if ($op === 'password') {
    $cur = (string)($b['current'] ?? ''); $new = (string)($b['password'] ?? '');
    $st = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?'); $st->execute([$me['id']]);
    if (!password_verify($cur, (string)$st->fetchColumn())) fail('كلمة السر الحالية غلط');
    if (mb_strlen($new) < 8) fail('كلمة السر الجديدة لازم تكون 8 حروف على الأقل');
    $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $me['id']]);
    $tok = auth_token();
    $pdo->prepare('DELETE FROM sessions WHERE admin_id = ? AND token_hash <> ?')->execute([$me['id'], hash('sha256', $tok)]);
    out(['data' => null, 'error' => null]);
  }
  fail('عملية غير مدعومة');
}
