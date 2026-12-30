# دليل نشر نظام كبسولة (Pharmacy-Notify) على سيرفر حقيقي

> الدليل مكتوب على **Ubuntu 22.04 / 24.04** و **Nginx** و **PHP 8.3** و **MySQL**، ومعاه خدمة واتساب (Node).
> غيّر `example.com` لدومينك، و`kabsula` لاسم المستخدم اللي تحبه.
> كل الأوامر بتتنفذ على السيرفر بالـ SSH. الأوامر اللي بتبدأ بـ `sudo` محتاجة صلاحيات root.

---

## 0) النظام بيتكوّن من إيه؟ (اقرأ دي الأول)

النظام مش موقع PHP عادي بس. فيه **5 حاجات لازم تشتغل مع بعض**، ولو واحدة وقفت جزء من النظام بيقف:

| # | المكوّن | بيعمل إيه | لو وقف |
|---|---|---|---|
| 1 | **Nginx + PHP-FPM** | بيعرض الموقع والداشبورد | الموقع كله يقع |
| 2 | **MySQL** | قاعدة البيانات | الموقع كله يقع |
| 3 | **Queue worker** (`php artisan queue:work`) | بيبعت رسائل واتساب من الطابور | الرسائل تفضل "في الانتظار" ومتتبعتش |
| 4 | **Scheduler** (cron كل دقيقة) | بيشغّل تذكير الأدوية المزمنة يومياً 10:00 | مفيش تذكيرات تلقائية |
| 5 | **خدمة واتساب** (Node + Baileys على بورت 3001) | بتتصل بواتساب كل صيدلية وبتبعت الرسائل | الربط والإرسال يقفوا |

```
المستخدم ──HTTPS──► Nginx ──► PHP-FPM (Laravel) ──► MySQL
                                   │
                                   ├─► جدول jobs (الطابور) ◄── Queue worker ──HTTP──► خدمة واتساب (127.0.0.1:3001) ──► WhatsApp
                                   └─► Scheduler (cron) يضيف تذكيرات الأدوية المزمنة للطابور
```

**مهم:** خدمة واتساب محتاجة Node ومعالج شغّال طول الوقت، فمش هتشتغل على استضافة مشتركة (cPanel). محتاج **VPS** (بداية: 2 vCPU / 2 GB RAM / 40 GB كفاية لعدد صيدليات صغير ومتوسط).

---

## 1) تجهيز السيرفر

### 1.1 تحديث وأدوات أساسية
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server git unzip curl supervisor ufw certbot python3-certbot-nginx
```

### 1.2 PHP 8.3 وإضافاته
على Ubuntu 22.04 ضيف مستودع `ondrej/php` الأول (على 24.04 مش لازم):
```bash
sudo apt install -y software-properties-common && sudo add-apt-repository ppa:ondrej/php -y && sudo apt update
```
```bash
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
                    php8.3-zip php8.3-gd php8.3-bcmath php8.3-intl
php -v
```
> إضافة `zip` ضرورية (استيراد ملفات الإكسل للأدوية والأسعار)، و`gd` للصور.

ظبّط حدود الرفع (لوجو الصيدليات، إيصالات الدفع، ملفات الاستيراد):
```bash
sudo nano /etc/php/8.3/fpm/php.ini
```
غيّر السطرين دول:
```
upload_max_filesize = 20M
post_max_size = 25M
```
```bash
sudo systemctl restart php8.3-fpm
```

### 1.3 Composer
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
composer --version
```

### 1.4 Node.js 20 (لبناء الواجهة ولخدمة واتساب)
خدمة واتساب بتطلب **Node 20.6 أو أحدث**:
```bash
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
node -v && npm -v
```

### 1.5 قاعدة البيانات
```bash
sudo mysql_secure_installation        # اتبع الأسئلة: باسورد root قوي، وامسح المستخدم المجهول
sudo mysql
```
جوه MySQL (غيّر الباسورد!):
```sql
CREATE DATABASE kabsula CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kabsula'@'localhost' IDENTIFIED BY 'ضع_باسورد_قوي_هنا';
GRANT ALL PRIVILEGES ON kabsula.* TO 'kabsula'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 1.6 الجدار الناري
```bash
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```
> **متفتحش بورت 3001 للخارج.** خدمة واتساب لازم تفضل على `127.0.0.1` فقط، ولارفيل بس هو اللي بيكلمها.

---

## 2) رفع الكود

اختار طريقة واحدة:

**أ) من Git (الأفضل لو الريبو جاهز):**
```bash
sudo mkdir -p /var/www/kabsula && sudo chown $USER:$USER /var/www/kabsula
cd /var/www/kabsula
git clone https://github.com/TorpedoDev/Pharmacy-Notify.git .
```

**ب) من ملف zip:**
```bash
sudo mkdir -p /var/www/kabsula && sudo chown $USER:$USER /var/www/kabsula
# ارفع الملف بـ scp من جهازك:  scp pharmacy-notify.zip user@SERVER_IP:/tmp/
cd /var/www/kabsula && unzip /tmp/pharmacy-notify.zip && mv pharmacy-notify/* pharmacy-notify/.[!.]* . 2>/dev/null; rmdir pharmacy-notify
```

بعد رفع الكود **طبّق ملفات التعديلات (الـ zips) اللي اتسلّمتلك بالترتيب** وامسح الملفات المذكورة في `DELETE-THESE.txt` (دي حاجات اتشالت زي وحدة الصرف):
```bash
rm -f app/Models/Dispensation.php app/Models/DispensationItem.php app/Http/Controllers/User/DispensationController.php
rm -rf resources/views/user/dispensations
```

---

## 3) ملف البيئة `.env` (أهم خطوة)

```bash
cd /var/www/kabsula
cp .env.example .env
nano .env
```
اضبط القيم دي (باقي القيم سيبها زي ما هي):

```ini
APP_NAME="كبسولة"
APP_ENV=production
APP_DEBUG=false                 # لازم false في الإنتاج، true بيكشف أسرار وأخطاء
APP_URL=https://example.com
APP_LOCALE=ar
APP_FALLBACK_LOCALE=en
APP_TIMEZONE=Africa/Cairo       # التذكيرات اليومية بتتحسب بالتوقيت ده

LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kabsula
DB_USERNAME=kabsula
DB_PASSWORD=الباسورد_اللي_عملته_فوق

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true      # بعد تفعيل HTTPS
QUEUE_CONNECTION=database
CACHE_STORE=database

# --- واتساب ---
WHATSAPP_ENABLED=true
WHATSAPP_SERVICE_URL=http://127.0.0.1:3001
WHATSAPP_SERVICE_KEY=           # هتملاه في الخطوة 9 (نفس مفتاح خدمة واتساب)
WHATSAPP_COUNTRY_CODE=20
WHATSAPP_MESSAGE_LOCALE=ar

# --- الفوترة (اختياري، دي القيم الافتراضية) ---
BILLING_TRIAL_DAYS=14
BILLING_TRIAL_MESSAGES=50
# رقم الانستا باي بيتغيّر من لوحة الأدمن (إعدادات الدفع) فمش لازم تحطه هنا

# --- الإيميل (لو هتستخدمه، وإلا سيبه log) ---
MAIL_MAILER=log
```
> `WHATSAPP_SERVICE_KEY` و`APP_KEY` بيتولّدوا في الخطوات الجاية، متحطش قيم من عندك.

---

## 4) تثبيت المشروع

```bash
cd /var/www/kabsula
composer install --no-dev --optimize-autoloader      # بدون حزم التطوير
php artisan key:generate                              # يولّد APP_KEY
php artisan migrate --force                           # يبني الجداول
php artisan db:seed --class=AdminSeeder --force       # ينشئ حساب الأدمن
php artisan storage:link                              # عشان صور اللوجو والإيصالات تظهر
```

> ⚠️ **لو الداتابيز فيها بيانات من قبل** (ترقية مش تركيب جديد): خد **نسخة احتياطية الأول** (الخطوة 12). فيه migration بتمسح جداول الصرف (`dispensations`) وأعمدة الحالة والكمية الموصوفة نهائياً، وملهاش رجوع.

### حساب الأدمن الافتراضي — غيّره فوراً
الـ seeder بيعمل أدمن بالبيانات دي (معروفة ومكتوبة في الكود):
- الإيميل: `admin@pharma.com`
- الباسورد: `Admin@12345`

**قبل ما تفتح الموقع للناس:** سجّل دخول على `https://example.com/admin/login` وغيّر الإيميل والباسورد، أو من التيرمنال:
```bash
php artisan tinker
>>> $a = \App\Models\Admin::first();
>>> $a->email = 'you@yourdomain.com';
>>> $a->password = 'باسورد_طويل_وقوي';   // بيتشفّر تلقائياً
>>> $a->save();
>>> exit
```

### بناء الواجهة (Vite)
الصفحة الرئيسية (welcome) وصفحات سياسة الخصوصية بتستخدم `@vite`، فلازم تبني الملفات:
```bash
npm ci
npm run build
```
> لو ظهرت رسالة `Vite manifest not found` يبقى البناء ما اتعملش. تأكد كمان إن ملف `public/hot` **مش موجود** على السيرفر (ده ملف تطوير): `rm -f public/hot`.

### الكاش (لسرعة الإنتاج)
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
> بعد أي تعديل في `.env` أو الراوتات أو الـ views لازم تعيد الأوامر دي (أو `php artisan optimize:clear` ثم تاني).

### الصلاحيات
```bash
sudo chown -R www-data:www-data /var/www/kabsula/storage /var/www/kabsula/bootstrap/cache
sudo chmod -R ug+rwx /var/www/kabsula/storage /var/www/kabsula/bootstrap/cache
```

---

## 5) إعداد Nginx

```bash
sudo nano /etc/nginx/sites-available/kabsula
```
```nginx
server {
    listen 80;
    server_name example.com www.example.com;
    root /var/www/kabsula/public;
    index index.php;

    client_max_body_size 25M;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # امنع الوصول للملفات المخفية (.env وغيره)
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
```bash
sudo ln -s /etc/nginx/sites-available/kabsula /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

### شهادة HTTPS (مجانية)
اتأكد إن الدومين (سجلات A) موجّه لـ IP السيرفر الأول، وبعدين:
```bash
sudo certbot --nginx -d example.com -d www.example.com
```
Certbot بيجدد الشهادة تلقائياً. اختبر التجديد: `sudo certbot renew --dry-run`.

افتح `https://example.com` وتأكد إن الصفحة الرئيسية بتظهر.

---

## 6) الـ Queue worker (إرسال رسائل واتساب)

من غيره، الرسائل بتتسجل لكن **مبتتبعتش**.

```bash
sudo nano /etc/supervisor/conf.d/kabsula-queue.conf
```
```ini
[program:kabsula-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/kabsula/artisan queue:work --tries=4 --sleep=3 --max-time=3600
directory=/var/www/kabsula
user=www-data
numprocs=1
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
redirect_stderr=true
stdout_logfile=/var/www/kabsula/storage/logs/queue.log
stopwaitsecs=3600
```
```bash
sudo supervisorctl reread && sudo supervisorctl update
sudo supervisorctl status          # لازم تشوف kabsula-queue RUNNING
```
> `numprocs=1` مقصود: رسائل واتساب بتتبعت بفاصل زمني بين كل رسالة، ومحتاجش أكتر من عامل واحد في البداية.

---

## 7) الـ Scheduler (تذكير الأدوية المزمنة)

بيشغّل أمر `whatsapp:send-refill-reminders` كل يوم الساعة **10:00 صباحاً بتوقيت القاهرة**.
```bash
sudo crontab -u www-data -e
```
ضيف السطر ده:
```
* * * * * cd /var/www/kabsula && php artisan schedule:run >> /dev/null 2>&1
```
اختبار يدوي بدون انتظار 10 الصبح:
```bash
sudo -u www-data php artisan whatsapp:send-refill-reminders
```

---

## 8) خدمة واتساب (Node)

```bash
cd /var/www/kabsula/whatsapp-service
npm install --omit=dev
cp .env.example .env
```

### ⚠️ ولّد مفتاح جديد
ملف `.env.example` في المشروع فيه مفتاح `API_KEY` جاهز **ظاهر في الكود**، فمتستخدموش. ولّد واحد جديد:
```bash
openssl rand -hex 32
```
حط الناتج في ملفين **بنفس القيمة**:
- `whatsapp-service/.env` ← `API_KEY=<القيمة>`
- `/var/www/kabsula/.env` ← `WHATSAPP_SERVICE_KEY=<نفس القيمة>`

وتأكد إن `HOST=127.0.0.1` و`PORT=3001` في `whatsapp-service/.env`.

### تشغيله بشكل دائم بـ systemd
```bash
sudo nano /etc/systemd/system/kabsula-whatsapp.service
```
```ini
[Unit]
Description=Kabsula WhatsApp gateway
After=network.target

[Service]
Type=simple
User=www-data
WorkingDirectory=/var/www/kabsula/whatsapp-service
ExecStart=/usr/bin/node --env-file=.env index.js
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```
```bash
sudo chown -R www-data:www-data /var/www/kabsula/whatsapp-service
sudo systemctl daemon-reload
sudo systemctl enable --now kabsula-whatsapp
sudo systemctl status kabsula-whatsapp          # active (running)
curl http://127.0.0.1:3001/health               # لازم يرد
```
بعد ما حطيت `WHATSAPP_SERVICE_KEY` في `.env` بتاع لارفيل:
```bash
cd /var/www/kabsula && php artisan config:cache && sudo supervisorctl restart kabsula-queue:*
```

### مجلد `data/` (مهم جداً)
فولدر `whatsapp-service/data` فيه **جلسات واتساب بتاعة كل الصيدليات**:
- لو اتمسح الصيدليات كلها لازم تعمل ربط QR من الأول.
- أي حد يوصله يقدر يستخدم أرقام الصيدليات، فخليه خاص (`chmod 700`) وخد منه نسخة احتياطية (الخطوة 12).

> تنبيه: واتساب الغير رسمي (Baileys) ممكن يتعمل له حظر لو الأرقام بتبعت رسائل كتير أو لناس ما طلبوهاش. الخدمة بتحط فاصل 2–5 ثواني بين الرسائل. وجّه الصيدليات تبعت لمرضاها بس.

---

## 9) أول تشغيل: قائمة الفحص

افتح `https://example.com/admin/login` ونفّذ بالترتيب:

1. ☐ سجّل دخول بحساب الأدمن **وغيّر الباسورد** (لو لسه معملتش).
2. ☐ **إعدادات الدفع** (Payment settings): ضع رقم/عنوان الانستا باي واسم الحساب. ده اللي بيظهر للصيدليات عند الاشتراك.
3. ☐ **الباقات**: أنشئ الباقات (السعر، عدد المستخدمين، المدة) وحدد **عدد الرسائل الشهرية** لكل باقة. لو سيبته فاضي = رسائل غير محدودة.
4. ☐ **باقات الرسائل** (Message packs): أنشئ باقات الرسائل الإضافية اللي تتشترى فوق الاشتراك.
5. ☐ **أسعار الأدوية**: ارفع ملف الأسعار لو عندك.
6. ☐ سجّل صيدلية تجريبية من `https://example.com/pharmacy/register` (فترة تجريبية 14 يوم و50 رسالة).
7. ☐ من حساب الصيدلية: صفحة **واتساب** ← "ربط واتساب" ← امسح الـ QR من موبايل الصيدلية.
8. ☐ أنشئ مريض برقم واتساب ليك وروشتة، وتأكد إن الرسالة وصلت.
9. ☐ اتأكد إن الرسالة اتبعتت فعلاً (مش واقفة): `sudo supervisorctl status` و`tail -f storage/logs/queue.log`.
10. ☐ جرّب دورة اشتراك كاملة: الصيدلية ترفع إيصال ← الأدمن يراجع ويوافق من صفحة المدفوعات ← الاشتراك يتفعّل.

---

## 10) تحديث النظام بعد النشر (كل مرة تعدّل فيها حاجة)

```bash
cd /var/www/kabsula
php artisan down                                   # وضع الصيانة
# 1) خد نسخة احتياطية للداتابيز (الخطوة 12) قبل أي migration
# 2) ارفع/طبّق الملفات الجديدة (git pull أو فك الـ zip فوق المشروع)
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build                            # لو اتغيرت ملفات الواجهة
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo supervisorctl restart kabsula-queue:*         # عشان الـ worker يقرأ الكود الجديد
sudo systemctl restart kabsula-whatsapp            # فقط لو اتغيّر كود whatsapp-service
php artisan up
```
> الـ queue worker بيحمّل الكود في الذاكرة. **لو نسيت تعمل له restart هيفضل يشتغل بالكود القديم.**

---

## 11) نسخ احتياطي يومي

```bash
sudo mkdir -p /var/backups/kabsula && sudo nano /usr/local/bin/kabsula-backup.sh
```
```bash
#!/bin/bash
set -e
D=/var/backups/kabsula
T=$(date +%F)
mysqldump --single-transaction -u kabsula -p'الباسورد' kabsula | gzip > $D/db-$T.sql.gz
tar -czf $D/wa-sessions-$T.tar.gz -C /var/www/kabsula/whatsapp-service data
tar -czf $D/uploads-$T.tar.gz -C /var/www/kabsula/storage/app public
find $D -type f -mtime +14 -delete        # يحتفظ بآخر 14 يوم
```
```bash
sudo chmod 700 /usr/local/bin/kabsula-backup.sh
sudo crontab -e      # ضيف:  30 3 * * * /usr/local/bin/kabsula-backup.sh
```
> **انسخ النسخ لمكان خارج السيرفر** (جهازك أو تخزين سحابي) من وقت للتاني. نسخة على نفس السيرفر مش كفاية لو السيرفر اتعطل.

استرجاع الداتابيز: `gunzip < db-2026-12-30.sql.gz | mysql -u kabsula -p kabsula`

---

## 12) متابعة المشاكل (Troubleshooting)

| المشكلة | السبب المحتمل | الحل |
|---|---|---|
| صفحة بيضاء / Error 500 | صلاحيات أو `.env` غلط | `tail -n 50 storage/logs/laravel.log` ، وراجع صلاحيات `storage` |
| `Vite manifest not found` | ما اتعملش `npm run build` أو فيه `public/hot` | `rm -f public/hot && npm run build` |
| الصور واللوجو مبتظهرش | `storage:link` ما اتعملش | `php artisan storage:link` |
| الرسائل "في الانتظار" ومبتتبعتش | الـ queue worker واقف | `sudo supervisorctl status` ثم `restart kabsula-queue:*` |
| الرسالة بتفشل | واتساب الصيدلية مش مربوط، أو الرصيد خلص، أو المفتاح غلط | صفحة واتساب للصيدلية، ورصيد رسائلها، ومطابقة `API_KEY` و`WHATSAPP_SERVICE_KEY` |
| صفحة واتساب بتقول الخدمة غير متاحة | خدمة Node واقفة | `sudo systemctl status kabsula-whatsapp` و`journalctl -u kabsula-whatsapp -n 50` |
| مفيش تذكيرات مزمنة | الـ cron مش شغال | `sudo crontab -u www-data -l` وجرّب الأمر يدوياً (الخطوة 7) |
| غيّرت `.env` ومفيش أثر | الكاش | `php artisan config:cache` وأعد تشغيل الـ queue |
| `413 Request Entity Too Large` | حدود الرفع | `client_max_body_size` في Nginx و`upload_max_filesize` في PHP |
| QR الواتساب بيختفي أو الجلسة بتفصل | موبايل الصيدلية أوفلاين أو تم تسجيل الخروج من الموبايل | من صفحة واتساب: "فصل" ثم "ربط" من جديد |

أماكن اللوجات:
```bash
tail -f /var/www/kabsula/storage/logs/laravel.log     # أخطاء التطبيق
tail -f /var/www/kabsula/storage/logs/queue.log       # الـ queue
journalctl -u kabsula-whatsapp -f                     # خدمة واتساب
tail -f /var/log/nginx/error.log                      # Nginx
```

---

## 13) قائمة الأمان قبل الإطلاق

- ☐ `APP_DEBUG=false` و`APP_ENV=production`
- ☐ غيّرت إيميل وباسورد الأدمن الافتراضي
- ☐ مفتاح واتساب جديد (مش اللي في `.env.example`)
- ☐ بورت 3001 مش مفتوح للخارج (`sudo ufw status`)
- ☐ HTTPS شغال و`SESSION_SECURE_COOKIE=true`
- ☐ مفيش ملف `public/hot` ولا `.env` ظاهر من المتصفح (جرّب `https://example.com/.env` لازم 404/403)
- ☐ النسخ الاحتياطي شغال وجرّبت استرجاع واحدة
- ☐ مجلد `whatsapp-service/data` خاص (`chmod 700`) ومحصّن بنسخة احتياطية
- ☐ تحديثات السيرفر الأمنية مفعّلة: `sudo apt install unattended-upgrades`

---

## 14) ملاحظات خاصة بحالة النظام الحالية

- **تأكد من الاختبارات قبل النشر:** `php artisan test` (فيه حوالي 22 اختبار قديم من Breeze/ExampleTest بيفشلوا لأسباب قديمة ومش مرتبطة بالتعديلات، وده معروف).
- **الباقات القديمة:** الباقات اللي اتعملت قبل ميزة حدود الرسائل هتعتبر **رسائل غير محدودة** لحد ما تحدد لها عدد من لوحة الأدمن.
- **التذكيرات:** بتعتمد على وجود روشتة مرتبطة بالدواء المزمن. أدوية مزمنة قديمة من غير روشتة مش هتوصلها تذكيرات (قرار مقصود).
- **Tailwind:** الواجهة بتحمّل Tailwind من CDN (`cdn.tailwindcss.com`) وSweetAlert من jsDelivr، يعني المتصفح محتاج إنترنت. ده شغال لكن مش الأفضل للإنتاج الكبير؛ لو حبيت بعدين نحوّلها لبناء محلي.
- **استضافة بسيطة بدون Node:** لو ما فيش VPS، النظام هيشتغل كله ما عدا ربط واتساب وإرسال الرسائل.
