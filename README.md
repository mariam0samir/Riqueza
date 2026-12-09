# Riqueza — الموقع + لوحة التحكم

موقع ركويزا للاستشارات المالية، بالعربي والإنجليزي.
- **الواجهة:** Vite + React
- **الباك اند:** PHP + MySQL على استضافة الشركة (cPanel) — في فولدر `public/api`
- **لوحة التحكم:** `/admin`

> الموقع بيعرض المحتوى الافتراضي الموجود في `src/data` لو الباك اند لسه مش شغال، فعمره ما بيظهر فاضي.

---

## هيكل المشروع

```
public/
  api/              ← الباك اند (PHP)
    index.php       ← الـ API كله (/api/?r=...)
    lib.php         ← الاتصال بقاعدة البيانات والجداول والصلاحيات
    setup.php       ← صفحة عمل حساب الأدمن
    schema.sql      ← جداول MySQL (تتعمل Import مرة واحدة)
    seed.json       ← المحتوى الافتراضي (بيتضاف أول ما تعملي الأدمن)
    config.sample.php ← نموذج الإعدادات → انسخيه باسم config.php
  uploads/          ← الصور والملفات المرفوعة من لوحة التحكم
  .htaccess         ← توجيه الروابط على Apache
src/                ← الواجهة (React)
  lib/backend.js    ← الاتصال بالـ API
```

---

## الرفع على cPanel (أول مرة)

### 1) قاعدة البيانات
1. cPanel ← **MySQL® Database Wizard**.
2. اعملي قاعدة بيانات (مثلًا `riqueza`) ← ومستخدم بكلمة سر قوية ← واديله **ALL PRIVILEGES**.
3. احفظي: اسم القاعدة، اسم المستخدم، كلمة السر (cPanel بيحط اسم الحساب قبلهم، مثلًا `riquezae_riqueza`).
4. cPanel ← **phpMyAdmin** ← اختاري القاعدة من الشمال ← **Import** ← اختاري `public/api/schema.sql` ← **Go**.

### 2) بناء الموقع على جهازك
```bash
npm install
npm run build
```
هيطلع فولدر اسمه `dist` فيه الموقع كله، ومعاه `api` و`uploads` و`.htaccess`.

### 3) الرفع
1. اعملي zip لـ **محتويات** فولدر `dist` (مش الفولدر نفسه).
2. cPanel ← **File Manager** ← `public_html` ← **Upload** ← ارفعي الـ zip ← كليك يمين ← **Extract**.
3. فعّلي **Show Hidden Files** من Settings عشان تشوفي `.htaccess`.

### 4) الإعدادات
1. في `public_html/api` انسخي `config.sample.php` باسم `config.php`.
2. افتحي `config.php` (Edit) واكتبي بيانات قاعدة البيانات من الخطوة 1 ← Save.

### 5) حساب الأدمن
1. افتحي `https://riqueza-eg.com/api/setup.php`.
2. اكتبي إيميلك وكلمة سر (8 حروف على الأقل) ← حفظ.
3. المحتوى الافتراضي (الخدمات، العملاء، مجلس الإدارة، المقالات، النصوص) بيتضاف تلقائيًا للوحة التحكم.
4. الصفحة بتتقفل بعد أول أدمن. بعد كده أي مستخدمين جداد بيتضافوا من لوحة التحكم ← **المستخدمين**، ومنها كمان تغيير كلمة السر.

### 6) الإيميلات
كل فورم في الموقع بيتسجل في لوحة التحكم ← الرسائل، **وبيتبعت إيميل**:
- **الاستشارة الأونلاين (الميتنج)** ← `info@riqueza-eg.com` (من `notify_routes` في `config.php`)
- **باقي الفورمات** (تواصل معنا، أسفل الموقع، البوب أب، صفحات الخدمات، طلب دراسة من المكتبة، التوظيف) ← `riquezaconsulting123@gmail.com` (من `notify_email`)
1. cPanel ← **Email Accounts** ← اعملي `no-reply@riqueza-eg.com` بكلمة سر قوية.
2. في `config.php`: `smtp_host` = `mail.riqueza-eg.com`، `smtp_port` = `465`، `smtp_user` = `no-reply@riqueza-eg.com`، `smtp_pass` = كلمة سره. (`mail_from` لازم يكون نفس `smtp_user`.)
3. لو إيميل `info@` متشغّل على Google Workspace أو Outlook مش على الاستضافة: cPanel ← **Email Routing** ← اختاري الدومين ← **Remote Mail Exchanger**. لو ما اتعملتش، السيرفر هيسلّم الرسائل لنفسه ومش هتوصل.
4. cPanel ← **Email Deliverability** ← لو فيه مشكلة في SPF أو DKIM دوسي **Repair**.
5. لوحة التحكم ← **المستخدمين** ← **ابعت إيميل تجربة**. لو ظهر خطأ هيقول السبب.

### 7) جربي
- `https://riqueza-eg.com/api/?r=health` ← لازم يظهر `"data":"ok"`.
- `https://riqueza-eg.com/admin` ← سجلي دخول.
- ابعتي رسالة من كل فورم واتأكدي إنها وصلت على الإيميل الصح (وبصي في Spam أول مرة).

---

## التحديث بعد كده
```bash
npm run build
```
ارفعي محتويات `dist` تاني واعملي Extract واستبدال (Overwrite).
ملف `config.php` وفولدر الملفات المرفوعة اللي على الاستضافة **مش بيتمسحوا**.

## التجربة على جهازك
```bash
npm run dev
```
الواجهة هتشتغل بالمحتوى الافتراضي. عشان تربطيها بالباك اند الحقيقي وقت التجربة، اعملي ملف `.env`:
```
VITE_API_URL=https://riqueza-eg.com/api
```
وضيفي `http://localhost:5173` في `allowed_origins` جوه `config.php` على الاستضافة.

## الأمان
- `config.php` مش بيترفع على GitHub (موجود في `.gitignore`).
- كلمات السر متخزنة مشفرة (password_hash)، والدخول بتوكن بينتهي بعد 30 يوم.
- الزائر يقرأ المحتوى المفعّل بس، ويبعت رسائل (بحد أقصى 8 رسائل كل 10 دقايق لكل IP). أي تعديل محتاج أدمن.
- فولدر `uploads` ممنوع يشغّل أي سكريبت.
