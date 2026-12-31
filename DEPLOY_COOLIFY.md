# النشر على Coolify

كل شيء داخل `docker-compose.yml`. لا حاجة لإنشاء قاعدة بيانات أو Redis أو أي إعداد يدوي.

| الخدمة | ماذا تفعل |
|---|---|
| `app` | Nginx + PHP-FPM 8.4 على المنفذ 8080. عند كل إقلاع: migrate، storage:link، كاش الإعدادات، ثم `ProductionSeeder` |
| `horizon` | الطوابير عبر Laravel Horizon: مشرف `whatsapp` (أولوية، timeout 180s) ومشرف `background` لـ `default` و `storage-sync` (timeout 900s) |
| `scheduler` | `schedule:work`: النسخ الاحتياطي المجدول، مزامنة مصادر المعرفة، التنظيف |
| `mysql` | MySQL 8.4 بـ utf8mb4، بياناته في Volume `mysql-data` |
| `redis` | Redis 7 بكلمة مرور و AOF، بياناته في Volume `redis-data` |

الملفات المرفوعة والنسخ الاحتياطية في Volume `app-storage`، فتبقى بعد كل نشر.

## ما يُنشأ تلقائياً

Coolify يولّد هذه القيم عند أول Deploy ويحفظها بين عمليات النشر، وتجدها في تبويب **Environment Variables**:

| المتغير | الاستخدام |
|---|---|
| `SERVICE_URL_APP` | الدومين (يولّد Coolify دوميناً تلقائياً، ويمكنك تغييره) |
| `SERVICE_PASSWORD_APPKEY` | `APP_KEY` |
| `SERVICE_USER_MYSQL` / `SERVICE_PASSWORD_MYSQL` / `SERVICE_PASSWORD_MYSQLROOT` | MySQL |
| `SERVICE_PASSWORD_REDIS` | Redis |
| `SERVICE_PASSWORD_ADMIN` | **كلمة مرور حساب المدير** (`admin@admin.com` أو قيمة `ADMIN_EMAIL`) |
| `SERVICE_PASSWORD_DEMO` | كلمة مرور الحساب التجريبي المعبّأ تلقائياً في صفحة الدخول |

`ProductionSeeder` يعمل بعد كل migrate دون أي ضرر عند تكراره:
- يزامن الصلاحيات والأدوار.
- ينشئ حساب المدير إن لم يكن موجوداً، ولا يغيّر كلمة مروره لاحقاً.
- يضع إعدادات الذكاء الاصطناعي الافتراضية فقط إذا كانت القاعدة جديدة، فلا يمسح تعديلاتك.

## الخطوات

1. في Coolify: **New Resource → Public/Private Repository** واختر الريبو والفرع `main`.
2. **Build Pack: Docker Compose** (الملف `docker-compose.yml`).
3. **Deploy.**
4. بعد أن تصبح `app` بحالة healthy: خذ كلمة المرور من `SERVICE_PASSWORD_ADMIN` وادخل بـ `admin@admin.com`.
5. لتغيير الدومين: في إعدادات خدمة `app` ضع `https://your-domain.com:8080`، ثم Redeploy.

## ملاحظات

- **Webhook الواتساب (Evolution):** حدّث رابط الـ webhook إلى دومين التطبيق.
- **تغيير القيم المولّدة بعد أول نشر:** لا تغيّر كلمة مرور MySQL من Coolify بعد إنشاء القاعدة، لأن MySQL يقرأها فقط عند أول تشغيل على Volume فارغ.
- **المفاتيح والرموز:** مفاتيح الذكاء الاصطناعي و Evolution والبريد والتخزين تُضاف من لوحة التحكم وتُحفظ مشفّرة في قاعدة البيانات، فلا تحتاج إلى متغيرات بيئة وتبقى بعد كل نشر.
- **المفتاح `APP_KEY`:** لا تغيّره بعد التشغيل، وإلا تتعطل البيانات المشفّرة (إعدادات التخزين، كلمات المرور المحفوظة، الجلسات).
- **النسخ الاحتياطي:** يستخدم `mysqldump`، وإن فشل يستعمل طريقة PHP تلقائياً. الملفات في `storage/` داخل الـ Volume.
- **إيقاف الحساب التجريبي:** أضف `LOGIN_DEMO_AUTOFILL=false` ثم Redeploy؛ تختفي التعبئة ويُعطَّل الحساب. ما دام مفعّلاً، يستطيع أي زائر الدخول كمدير.
- **إيقاف الـ seed التلقائي:** أضف `AUTORUN_PRODUCTION_SEED=false`.
- **تطوير محلي على Windows:** Horizon يحتاج `pcntl` غير المتوفر على Windows، فـ `composer dev` يبقى على `queue:listen`. عند `composer install` محلياً:
  ```bash
  composer install --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix --ignore-platform-req=ext-ftp
  ```
