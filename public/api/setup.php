<?php
// ═══════════ إعداد حساب الأدمن ═══════════
// أول مرة: افتحي /api/setup.php واعملي حساب الأدمن.
// بعد ما يتعمل أول أدمن، الصفحة بتتقفل. لإضافة أدمن جديد أو تغيير كلمة السر:
// اكتبي setup_key في config.php (أي كلمة طويلة)، واستخدميها في الصفحة، وبعدين امسحيها تاني.
declare(strict_types=1);
require __DIR__ . '/lib.php';
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');

try {
  $count = (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
} catch (PDOException $e) {
  exit('<p dir="rtl" style="font-family:sans-serif;padding:40px">الجداول مش موجودة — استوردي ملف <b>schema.sql</b> من phpMyAdmin الأول، وبعدين ارجعي للصفحة دي.</p>');
}
$key = (string)(cfg('setup_key') ?? '');
$msg = ''; $ok = false;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
  $pass = (string)($_POST['password'] ?? '');
  $given = (string)($_POST['setup_key'] ?? '');
  if ($count > 0 && ($key === '' || !hash_equals($key, $given))) {
    $msg = 'الصفحة مقفولة — لازم setup_key صحيح من config.php';
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $msg = 'الإيميل غير صحيح';
  } elseif (mb_strlen($pass) < 10) {
    $msg = 'كلمة السر لازم تكون 10 حروف على الأقل';
  } else {
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $st = db()->prepare('SELECT id FROM admins WHERE email = ?');
    $st->execute([$email]);
    if ($id = $st->fetchColumn()) {
      db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([$hash, $id]);
      db()->prepare('DELETE FROM sessions WHERE admin_id = ?')->execute([$id]);
      $msg = 'تم تغيير كلمة السر ✓';
    } else {
      db()->prepare('INSERT INTO admins (email, password_hash, created_at) VALUES (?, ?, ?)')->execute([$email, $hash, now()]);
      $seeded = seed_defaults();
      $msg = 'تم إنشاء حساب الأدمن ✓' . ($seeded ? ' — واتضاف المحتوى الافتراضي للوحة التحكم' : '') . ' — ادخلي على /admin';
    }
    $ok = true;
    $count = (int)db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
  }
}
$locked = $count > 0 && $key === '';
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>إعداد الأدمن — Riqueza</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#0F3D2E;font-family:system-ui,'Segoe UI',Tahoma,sans-serif}
.box{background:#fff;width:min(420px,92vw);padding:32px;border-radius:16px;box-shadow:0 30px 60px rgba(0,0,0,.3)}
h1{margin:0 0 6px;color:#0F3D2E;font-size:22px}p{color:#5B6B63;line-height:1.7;font-size:14px}
label{display:block;margin:14px 0 6px;font-size:14px;color:#0F3D2E}input{width:100%;box-sizing:border-box;padding:12px;border:1px solid #D5DED8;border-radius:10px;font-size:15px}
button{margin-top:20px;width:100%;padding:13px;border:0;border-radius:10px;background:#8DC63F;color:#0F3D2E;font-weight:700;font-size:16px;cursor:pointer}
.msg{padding:12px;border-radius:10px;background:#FFF2F2;color:#A32020;margin-top:12px}.msg.ok{background:#EEF5E6;color:#1F6A50}
</style></head><body><div class="box">
<h1>إعداد حساب الأدمن</h1>
<?php if ($locked): ?>
  <p>تم إنشاء حساب الأدمن بالفعل، والصفحة مقفولة للأمان.<br>لإضافة أدمن أو تغيير كلمة السر: اكتبي <b>setup_key</b> في ملف config.php، وارجعي للصفحة دي.</p>
  <?php if ($msg): ?><div class="msg <?= $ok ? 'ok' : '' ?>"><?= $h($msg) ?></div><?php endif; ?>
<?php else: ?>
  <p><?= $count === 0 ? 'اعملي أول حساب أدمن للوحة التحكم.' : 'إضافة أدمن جديد أو تغيير كلمة سر أدمن موجود.' ?></p>
  <form method="post" autocomplete="off">
    <label>الإيميل</label><input name="email" type="email" dir="ltr" required>
    <label>كلمة السر (10 حروف على الأقل)</label><input name="password" type="password" dir="ltr" minlength="10" required>
    <?php if ($count > 0): ?><label>setup_key</label><input name="setup_key" type="password" dir="ltr" required><?php endif; ?>
    <button>حفظ</button>
  </form>
  <?php if ($msg): ?><div class="msg <?= $ok ? 'ok' : '' ?>"><?= $h($msg) ?></div><?php endif; ?>
<?php endif; ?>
</div></body></html>
