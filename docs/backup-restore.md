# النسخ الاحتياطي والاستعادة

## مكان النسخ
- المسار الافتراضي: `C:\Backups\emdadat`
- الاسم: `backup-YYYY-MM-DD_HHMMSS.zip`
- الاحتفاظ: 14 يومًا (يُحذف الأقدم تلقائيًا بعد كل نسخة ناجحة).
- يتضمن الـ ZIP ملفات المشروع + ملف تفريغ قاعدة البيانات داخل مجلد `database/`.
- **تنبيه:** الـ ZIP يحتوي على `.env` (كلمات المرور) — خزّنه في مكان آمن.

## التشغيل
- تلقائيًا: أول طلب GET بعد تسجيل الدخول وبعد `02:30` يوميًا، مرة واحدة في اليوم، عبر `defer()` بعد إرسال الرد.
- يدويًا: زر «نسخة احتياطية الآن» في صفحة «المسودات والصيانة» — يظهر ويعمل للمستخدم `admin` فقط.
- من سطر الأوامر: `php artisan backup:project`.

## الاستعادة — خطوات مُختبرة فعليًا

تم الاختبار على هذا السيرفر في تاريخ 2026-11-22 باستخدام قاعدتي اختبار مؤقتتين، ثم تم حذفهما.

1. فك ضغط أحدث أرشيف إلى مجلد مؤقت:
   ```powershell
   Expand-Archive -Path C:\Backups\emdadat\backup-YYYY-MM-DD_HHMMSS.zip -DestinationPath C:\Temp\emdadat_restore
   ```
2. إنشاء قاعدة بيانات اختبار:
   ```sql
   CREATE DATABASE emdadat_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. استيراد ملف SQL (داخل مجلد `database/`):
   ```powershell
   & "C:\Program Files\MySQL\MySQL Server 9.6\bin\mysql.exe" -h 127.0.0.1 -P 3306 -u <user> -p emdadat_restore_test < C:\Temp\emdadat_restore\database\<db>-YYYY-MM-DD_HHMMSS.sql
   ```
4. مقارنة عدد الصفوف في الجداول الأساسية بين الأصل والاختبار:
   ```sql
   SELECT 'users', COUNT(*) FROM users
   UNION ALL SELECT 'supply_requests', COUNT(*) FROM supply_requests
   UNION ALL SELECT 'priced_delivery_permits', COUNT(*) FROM priced_delivery_permits
   UNION ALL SELECT 'drafts', COUNT(*) FROM drafts;
   ```
5. بعد نجاح المقارنة: انسخ ملفات المشروع من المجلد المؤقت فوق نسخة التطبيق، ثم حدّث `.env` للإشارة إلى قاعدة البيانات المستعادة، ثم نفّذ:
   ```powershell
   php artisan config:cache
   php artisan view:clear
   php artisan view:cache
   npm ci
   npm run build
   ```
6. حذف قاعدة بيانات الاختبار والمجلد المؤقت بعد التحقق.

> ملاحظة: `vendor/` و`node_modules/` و`.git/` و`public/build/` و`storage/logs/` مستبعدة من الـ ZIP لتقليل حجمه (~0.5 ميجابايت)، لذلك يلزم `npm ci && npm run build` بعد الاستعادة.

## القيد المهم: النسخ على محرك E:
Apache يعمل كخدمة في Session 0، ومحرك `E:` المعاد توجيهه عبر RDP (`\\TSCLIENT\E`) ليس مشاركة SMB حقيقية، فلا تستطيع الخدمة الكتابة عليه. لذلك:
- الخدمة تكتب النسخة محليًا على `C:\Backups\emdadat` فقط.
- المستخدم ينسخها يدويًا لمحركه باستخدام `copy_latest_to_my_pc.bat` (اختصار على سطح المكتب اختياريًا).

تم التحقق فعليًا: `Test-Path E:\` أعاد `False` من dentro الخدمة، ورسالة «محرك E: غير متاح...» تظهر في الواجهة.

## نتائج الاختبار المُسجّلة
- إنشاء ZIP صالح: نجح (302 ملفًا، ~522 كيلوبايت).
- احتواء SQL + `.env` + ملفات التطبيق: نجح.
- استبعاد `vendor` / `node_modules` / `.git` / `public/build`: نجح.
- استيراد SQL في قاعدة اختبار ومطابقة عدد الصفوف: نجح.
- حذف نسخة قديمة وهمية (20 يومًا) عبر `prune()`: نجح.
- `status()` يعرض آخر نسخة وحجمها وعدد النسخ: نجح.
- أمر `backup:project`: نجح.
- صلاحية زر النسخ (المستخدم `admin` مسموح / أي مستخدم آخر مرفوض 403): نجح.
- التشغيل التلقائي مرة واحدة في اليوم: نجح.
