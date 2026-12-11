# Triply — Plan Your Trip, Enjoy The Journey

Platform perencanaan perjalanan wisata berbasis **Laravel**, **Tailwind CSS**, dan **OpenStreetMap (Leaflet.js)** untuk membantu traveler menyusun itinerary, mengelola anggaran & pengeluaran aktual, daftar barang bawaan, destinasi favorit, serta merencanakan liburan dengan **AI Travel Assistant**.

---

## Fitur Utama

- **Katalog & Detail Destinasi**: Pencarian, filter wilayah/kategori, peta interaktif OpenStreetMap (Leaflet), dan daftar destinasi favorit.
- **Perencanaan Perjalanan (Trips & Itinerary)**: CRUD rencana liburan, jadwal kegiatan harian, status kegiatan, dan peta rute perjalanan.
- **Public Shareable Itinerary**: Berbagi jadwal perjalanan secara publik (read-only) melalui link unik tanpa membocorkan data pribadi/sensitif pemilik.
- **Expense Tracker**: Pencatatan pengeluaran aktual per kategori dengan perbandingan anggaran otomatis.
- **Packing Checklist**: Daftar perlengkapan bawaan per kategori dengan progress bar kesiapan.
- **Export Itinerary PDF**: Unduh jadwal lengkap perjalanan dalam format PDF profesional.
- **AI Travel Assistant**: Generator itinerary otomatis berbasis *rule-based / heuristic engine* lokal (tidak memerlukan API key LLM eksternal) berdasarkan destinasi, durasi (maks. 14 hari), jumlah wisatawan, anggaran, dan gaya liburan, dilengkapi salin teks, pemulihan draft tamu setelah login/registrasi, serta simpan 1-klik ke akun.
- **Profil & Panel Admin**: Pengaturan akun, unggah foto profil, dan manajemen destinasi (termasuk koordinat peta) serta pengguna oleh Admin.

---

## Prasyarat Sistem

- **PHP** `^8.3` (disarankan `8.4`) dengan ekstensi `pdo_sqlite`/`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`
- **Composer** `>= 2.6`
- **Node.js** `>= 20` & **NPM** (untuk build Vite + Tailwind CSS v4)
- Koneksi internet untuk tile peta OpenStreetMap/Leaflet, Google Fonts, dan gambar Unsplash default.

---

## Panduan Instalasi & Deployment

Untuk checklist produksi lengkap, lihat [DEPLOYMENT.md](DEPLOYMENT.md).

### 1. Persiapan Environment & Dependensi

```bash
git clone https://github.com/marcelo03-hub/triply.git
cd triply

composer install --no-dev --optimize-autoloader
npm install
npm run build
```

### 2. Konfigurasi `.env` & App Key

```bash
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database, mail, dan `APP_URL` di file `.env`.

### 3. Migrasi Database & Seeding

```bash
php artisan migrate --force
# Opsional untuk data awal (pengembangan lokal):
php artisan db:seed
```

> **Akun Demo Seeder (Hanya untuk Pengembangan Lokal):**
> - Administrator: `admin@triply.id` / `password123`
> - Traveler: `traveler@triply.id` / `password123`
> - Demo User: `demo@triply.id` / `password`
>
> Jangan tampilkan kredensial demo di produksi (`APP_DEMO_CREDENTIALS=false`) dan segera ganti kata sandi admin pada server produksi.

### 4. Storage Link (WAJIB untuk Foto Profil & Gambar Destinasi)

Pastikan symbolic link antara `public/storage` dan `storage/app/public` sudah terbuat agar foto profil pengguna dan gambar destinasi yang diunggah dapat diakses publik:

```bash
php artisan storage:link
```

> **Catatan Deployment:** Jika memindahkan project ke server baru atau container produksi, selalu jalankan `php artisan storage:link` dan pastikan direktori `storage/` serta `bootstrap/cache/` memiliki izin tulis (*writable*).

### 5. Optimasi Produksi & Pengujian

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Menjalankan automated tests
php artisan test
```
