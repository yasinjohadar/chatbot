# النشر على Coolify

صورة واحدة (`Dockerfile`) تعمل بثلاث خدمات في `docker-compose.yml`:

| الخدمة | ماذا تفعل |
|---|---|
| `app` | Nginx + PHP-FPM 8.4 على المنفذ 8080. تشغّل migrate و storage:link وكاش الإعدادات عند كل إقلاع |
| `horizon` | عمّال الطوابير عبر Laravel Horizon: مشرف `whatsapp` (أولوية، timeout 180s) ومشرف `background` لـ `default` و `storage-sync` (timeout 900s) |
| `scheduler` | `schedule:work`: النسخ الاحتياطي المجدول، مزامنة مصادر المعرفة، التنظيف |

الخدمات الثلاث تتشارك Volume اسمه `app-storage` على `storage/`، فالملفات المرفوعة والنسخ الاحتياطية تبقى بعد كل نشر.

## الخطوات

1. **قاعدة البيانات:** في نفس المشروع على Coolify أنشئ *New Resource → Database → MySQL 8*، ثم *Redis 7*. احفظ الـ internal host وكلمات المرور.
2. **التطبيق:** *New Resource → Public/Private Git Repository*، اختر الفرع، وفي *Build Pack* اختر **Docker Compose** (الملف `docker-compose.yml`).
3. **متغيرات البيئة:** انسخ محتوى `.env.production.example` إلى تبويب *Environment Variables* واملأ القيم:
   - `APP_KEY`: ناتج `php artisan key:generate --show`
   - `APP_URL`: الدومين مع `https://`
   - `DB_HOST` / `REDIS_HOST`: الـ internal host لخدمات Coolify، **وليس** `localhost`
4. **الدومين:** في إعدادات خدمة `app` ضع الدومين بالصيغة `https://chatbot.example.com:8080`. المنفذ هنا هو منفذ الحاوية، وCoolify يتولى HTTPS.
5. **Deploy.** أول نشر يشغّل الـ migrations تلقائياً. بعده أنشئ المستخدم/الأدوار إن لزم:
   ```bash
   # من Terminal خدمة app في Coolify
   php artisan db:seed --force
   ```
6. افتح `/horizon` بحساب له دور `admin` لمراقبة الطوابير.

## ملاحظات

- **Webhook الواتساب (Evolution):** حدّث رابط الـ webhook إلى الدومين الجديد.
- **النسخ الاحتياطي:** يستخدم `mysqldump` من عميل MariaDB المثبت في الصورة، ويحفظ في `storage/` داخل الـ Volume. Coolify ينسخ قاعدة MySQL احتياطياً بشكل مستقل أيضاً.
- **تغيير الكود:** كل Deploy يبني صورة جديدة. Horizon يُستبدل بإشارة SIGTERM وينهي المهام الجارية أولاً (حتى 200 ثانية).
- **تطوير محلي على Windows:** Horizon يحتاج `pcntl` غير المتوفر على Windows، فـ `composer dev` يبقى على `queue:listen`. عند `composer install` محلياً:
  ```bash
  composer install --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix --ignore-platform-req=ext-ftp
  ```
