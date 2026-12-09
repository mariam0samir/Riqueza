<?php
// ═══════════ إعدادات الباك اند ═══════════
// انسخي الملف ده باسم config.php (في نفس الفولدر) واكتبي بيانات قاعدة البيانات من cPanel.
// ملف config.php مش بيترفع على GitHub (موجود في .gitignore) عشان فيه كلمة السر.
return [
  // من cPanel → MySQL® Databases
  'db_host' => 'localhost',
  'db_name' => 'cpaneluser_riqueza',   // اسم قاعدة البيانات
  'db_user' => 'cpaneluser_riqueza',   // اسم المستخدم
  'db_pass' => 'CHANGE_ME',            // كلمة السر

  // المواقع المسموح لها تكلم الـ API من دومين تاني (مثلاً وقت التجربة على جهازك).
  // لو الموقع والـ API على نفس الدومين، سيبيها زي ما هي.
  'allowed_origins' => ['http://localhost:5173'],

  // فولدر رفع الصور والملفات (جوه public_html) ورابطه
  'upload_dir' => __DIR__ . '/../uploads',
  'upload_url' => '/uploads',
  'max_upload_mb' => 50,

  // كل طلب جديد من الموقع (استشارة أونلاين، طلب دراسة، تواصل) بيوصل على الإيميل ده
  'notify_email' => 'info@riqueza-eg.com',
  // الإيميل اللي الرسالة بتتبعت منه — يُفضّل يكون إيميل حقيقي على نفس الدومين (اعمليه من cPanel → Email Accounts)
  'mail_from' => 'no-reply@riqueza-eg.com',

  'timezone' => 'Africa/Cairo',

  // سيبيها فاضية. لو احتجتي تضيفي أدمن أو تغيري كلمة السر من /api/setup.php اكتبي فيها كلمة طويلة مؤقتًا
  'setup_key' => '',

  // خليها false على الموقع الحقيقي
  'debug' => false,
];
