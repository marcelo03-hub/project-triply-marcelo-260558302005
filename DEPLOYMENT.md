# Panduan Deployment Produksi — Triply

## 1. Persyaratan Server
- PHP `>= 8.3` (disarankan PHP `8.4`) dengan ekstensi: `pdo`, `pdo_mysql` atau `pdo_sqlite`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd` (untuk DomPDF & upload gambar).
- Composer `>= 2.6`
- Node.js `>= 20` & NPM (untuk build aset produksi Vite + Tailwind CSS v4)
- Web server (Nginx / Apache) dengan **Document Root** diarahkan ke folder `public/` di dalam direktori proyek Laravel.

## 2. Konfigurasi `.env` Produksi
Salin `.env.example` menjadi `.env`, lalu pastikan nilai berikut diatur untuk produksi:

```env
APP_NAME=Triply
APP_ENV=production
APP_DEBUG=false
APP_DEMO_CREDENTIALS=false
APP_URL=https://domain-anda.com

# Database (contoh MySQL; atau tetap sqlite jika skala kecil dengan backup rutin)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=triply_prod
DB_USERNAME=triply_user
DB_PASSWORD=GANTI_DENGAN_PASSWORD_KUAT

# Session & Cache
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database

# SMTP untuk Reset Password
MAIL_MAILER=smtp
MAIL_HOST=smtp.provider-anda.com
MAIL_PORT=587
MAIL_USERNAME=email@domain-anda.com
MAIL_PASSWORD=GANTI_DENGAN_APP_PASSWORD
MAIL_FROM_ADDRESS="noreply@domain-anda.com"
MAIL_FROM_NAME="${APP_NAME}"
```

## 3. Langkah Build & Deploy
Jalankan perintah berikut di direktori proyek Laravel (folder yang berisi `artisan`):

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build

php artisan key:generate --force   # Hanya saat instalasi pertama
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

> **Catatan Seeder:** Hanya jalankan `php artisan db:seed --class=DestinationSeeder --force` jika ingin mengisi katalog destinasi awal. **Jangan** gunakan akun default dari `UserSeeder` (`password123`) di produksi tanpa segera mengganti kata sandi administrator.

## 4. Verifikasi Pasca-Deploy
1. Buka `https://domain-anda.com/up` — pastikan status HTTP `200`.
2. Pastikan halaman `/login` **tidak** menampilkan kredensial demo.
3. Uji alur: Registrasi/Login, Katalog Destinasi + Peta, AI Travel Assistant, CRUD Trip/Itinerary/Expense/Packing, Ekspor PDF, dan Link Berbagi Publik (`/share/{token}`).
4. Pastikan folder `storage/` dan `bootstrap/cache/` dapat ditulis oleh user web server (`www-data` / `nginx`).
