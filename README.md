# Smart Space Analytics Platform (PBLIF3-PD08)

[![CI](https://github.com/xynhiroo/smart-space/actions/workflows/ci.yml/badge.svg)](https://github.com/xynhiroo/smart-space/actions/workflows/ci.yml)

Platform analitik pemanfaatan dan utilisasi ruang kelas/lab berbasis arsitektur **Hybrid**:
- **Backend Utama**: Laravel (REST API, CRUD Master Data Ruangan, Jadwal, Threshold, dan Autentikasi Multi-Guard).
- **AI & Analytics Engine**: Python FastAPI (Rule engine klasifikasi okupansi, generator data okupansi simulasi, analisis utilisasi).
- **Database**: MySQL (Shared database untuk kedua service).

---

## 🚀 Prasyarat Sistem

1. **PHP**: >= 8.2 (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `curl`)
2. **Composer**: >= 2.x
3. **Node.js dan npm**: gunakan versi aktif proyek untuk asset frontend Vite/Tailwind
4. **Python**: >= 3.10
5. **MySQL / MariaDB**: v10.4+ (misal via XAMPP di port 3306)

---

## ⚙️ Panduan Setup & Menjalankan Service

### 1. Persiapan Database (MySQL)
Pastikan MySQL service telah aktif (misal melalui XAMPP Control Panel), lalu buat database:
```sql
CREATE DATABASE smart_space_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

---

### 2. Backend Service (Laravel)

1. Masuk ke direktori `backend/`:
   ```bash
   cd backend
   ```
2. Pastikan file `.env` sudah terkonfigurasi:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=smart_space
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Install dependensi dan generate application key (jika baru di-clone):
   ```bash
   copy .env.example .env # Windows (PowerShell/CMD)
   # cp .env.example .env     # Linux / macOS
   composer install
   npm install
   php artisan key:generate
   ```
   Lalu buat token autentikasi internal untuk komunikasi Laravel <-> FastAPI:
   ```bash
   openssl rand -hex 32
   ```
   Isi nilai token yang sama ke `AI_SERVICE_TOKEN` pada `backend/.env` dan `ai-service/.env`. Untuk deployment production, wajib atur `APP_ENV=production` di kedua service.
4. Jalankan migrasi dan seeder:
   ```bash
   php artisan migrate:fresh --seed
   ```
   > **Catatan Seeder**:
   > - Mengimpor 10 ruangan fisik dari `backend/database/seed-data/rooms_if.csv`.
   > - Mengimpor 102 blok jadwal kuliah dari `backend/database/seed-data/schedules_if_gabungan.csv` (terhubung ke tabel `rooms`).
   > - Mengimpor 8 kalender akademik/pengecualian dari `backend/database/seed-data/calendar_exceptions_ganjil2627.csv`.
   > - Mengonfigurasi ambang batas final pada `threshold_settings` (rendah 0-40%, sedang 41-80%, tinggi 81-100%, evaluasi status kosong setelah slot jadwal selesai).
   > - Menginisialisasi akun awal untuk guard `admin` dan `mahasiswa`.
5. Jalankan server lokal:
   ```bash
   php artisan serve
   ```
   Aplikasi backend berjalan di: `http://127.0.0.1:8000`

6. Jalankan asset frontend untuk pengembangan:
   ```bash
   npm run dev
   ```
   Untuk build produksi:
   ```bash
   npm run build
   ```

7. Menjalankan pengujian otomatis:
   ```bash
   php artisan test
   ```

---

### 3. AI & Analytics Engine (Python FastAPI)

1. Masuk ke direktori `ai-service/`:
   ```bash
   cd ai-service
   ```
2. Buat virtual environment dan aktifkan:
   - **Windows (PowerShell)**:
     ```powershell
     python -m venv venv
     .\venv\Scripts\Activate.ps1
     ```
   - **Linux / macOS**:
     ```bash
     python3 -m venv venv
     source venv/bin/activate
     ```
3. Install dependensi:
   ```bash
   pip install -r requirements.txt
   ```
4. Pastikan file `.env` sudah sesuai (termasuk `AI_SERVICE_TOKEN` yang sama persis dengan `backend/.env` dan `APP_ENV=production` saat deploy ke server production):
   ```env
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=smart_space
   DB_USERNAME=root
   DB_PASSWORD=
   DATABASE_URL=mysql+pymysql://root:@127.0.0.1:3306/smart_space
   APP_ENV=local
   AI_SERVICE_TOKEN=
   ```
5. Uji koneksi & skema bersama dengan `pytest` (pastikan database `smart_space_test` sudah dimigrasi):
   ```bash
   pytest -q
   ```
6. Jalankan API server FastAPI:
   ```bash
   uvicorn app.main:app --reload --port 8001
   ```
   AI service berjalan di: `http://127.0.0.1:8001` (Dokumentasi Swagger di: `http://127.0.0.1:8001/docs`)

---

## 🐳 Deployment & Menjalankan dengan Docker Compose (Lokal / VPS)

Arsitektur produksi berjalan dalam 5 container di jaringan internal `smart_space_internal`:
- `proxy` (`caddy:2-alpine`) — satu-satunya service yang mengekspos port `80` dan `443` ke host.
- `app` (`nginx:1.27-alpine`) — menyajikan berkas statis `public/` dan meneruskan request PHP ke `backend:9000`.
- `backend` (Laravel PHP-FPM 8.3) — aplikasi utama & REST API.
- `ai-service` (Python 3.12 FastAPI Uvicorn) — hanya dapat diakses secara internal melalui `AI_SERVICE_TOKEN`.
- `db` (`mysql:8.0`) — database persisten dengan volume `mysql_data` dan `healthcheck`.

### 1. Konfigurasi Environment Produksi
1. Salin template environment di root repositori:
   ```bash
   cp .env.production.example .env
   ```
2. Hasilkan `APP_KEY` dan `AI_SERVICE_TOKEN`:
   ```bash
   echo "base64:$(openssl rand -base64 32)"
   openssl rand -hex 32
   ```
3. Lengkapi `.env` dengan nilai produksi yang kuat:
   - `APP_KEY` (diawali `base64:`)
   - `DB_PASSWORD` dan `DB_ROOT_PASSWORD`
   - `AI_SERVICE_TOKEN` (minimal 32 karakter)
   - `ADMIN_SEED_EMAIL`, `ADMIN_SEED_PASSWORD` (min. 12 karakter), dan `MAHASISWA_SEED_PASSWORD` (min. 12 karakter)
   - `APP_URL` dan `SITE_ADDRESS`

### 2. Mode IP vs Domain HTTPS Otomatis (`NFR-03`)
- **Mode Domain HTTPS Otomatis:** Isi `SITE_ADDRESS=domain-anda.ac.id` dan `APP_URL=https://domain-anda.ac.id` (pastikan DNS A record sudah mengarah ke IP VPS serta port `80` & `443` terbuka). Caddy otomatis menerbitkan sertifikat Let's Encrypt dan mengaktifkan redirect HTTP ke HTTPS.
- **Mode IP / Lokal Tanpa Domain:** Isi `SITE_ADDRESS=:80` (atau `http://<IP_VPS>`) dan `APP_URL=http://<IP_VPS>`. Caddy melayani HTTP pada port `80` tanpa mencoba penerbitan sertifikat ACME.
  > **Catatan `NFR-03`:** Selama aplikasi dijalankan menggunakan alamat IP tanpa domain, koneksi masih menggunakan HTTP sehingga pemenuhan penuh `NFR-03` (enkripsi HTTPS/TLS) berstatus tertunda hingga domain aktif dipasang pada `SITE_ADDRESS`.

### 3. Build, Jalankan & Inisialisasi Data
```bash
docker compose up -d --build
chmod +x deploy/scripts/*.sh
./deploy/scripts/init-data.sh
```
Skrip `init-data.sh` bersifat idempoten: menunggu MySQL siap, menjalankan `php artisan migrate --force` dan `php artisan db:seed --force`, membangkitkan data okupansi simulasi di `ai-service`, lalu menjalankan klasifikasi awal melalui `php artisan analitik:klasifikasi`.

### 4. Backup Harian, Cron & Pemulihan Database
- **Backup manual:**
  ```bash
  ./deploy/scripts/backup-db.sh
  ```
  Berkas terkompresi disimpan ke `backups/smart_space_YYYYMMDD_HHMMSS.sql.gz` dengan retensi otomatis 7 hari dan log di `backups/backup.log`. Blok opsional `rclone` / `rsync` tersedia di dalam skrip untuk sinkronisasi off-site.
- **Jadwal cron harian (pukul 02:00):**
  ```cron
  0 2 * * * /bin/bash /opt/smart-space/deploy/scripts/backup-db.sh >> /opt/smart-space/backups/cron.log 2>&1
  ```
- **Pemulihan (Restore):**
  ```bash
  ./deploy/scripts/restore-db.sh backups/smart_space_YYYYMMDD_HHMMSS.sql.gz
  ```
  Gunakan flag `--yes` untuk melewati konfirmasi interaktif saat otomasi, dan skrip otomatis memverifikasi jumlah tabel hasil pemulihan.

---

## 🔐 Akun Default untuk Pengujian Guard Autentikasi

> Akun dummy mahasiswa hanya disediakan untuk kebutuhan pengembangan dan pengujian lokal.

| Guard | Identifier | Password Default | Keterangan |
|---|---|---|---|
| **Admin** | `admin@smartspace.polibatam.ac.id` | `admin12345` | Guard `admin`, provider `admin_accounts` |
| **Mahasiswa** | `3312501036` | `password123` | Guard `mahasiswa`, provider `mahasiswa_accounts` |
| **Mahasiswa** | `3312501059` | `password123` | Guard `mahasiswa`, provider `mahasiswa_accounts` |
| **Mahasiswa** | `3312501001` | `password123` | Guard `mahasiswa`, provider `mahasiswa_accounts` |

---

## 🗄️ Skema Tabel Basis Data (Sprint 1)

1. `admin_accounts`: Akun administrator (`id`, `nama`, `email`, `password_hash`, timestamps).
2. `mahasiswa_accounts`: Akun simulasi mahasiswa (`id`, `nim`, `password_hash`, timestamps).
3. `rooms`: Master data ruangan (`id`, `nama_ruangan`, `kapasitas`, `lokasi`, `status`, timestamps).
4. `schedules`: Jadwal kuliah terhubung ke ruangan (`id`, `room_id`, `hari`, `jam_mulai`, `jam_selesai`, `mata_kuliah`, `kelas`, `dosen`, `shift`, timestamps).
5. `threshold_settings`: Konfigurasi ambang batas analitik (`id`, `key`, `value`, `keterangan`, timestamps).
6. `calendar_exceptions`: Pengecualian kalender akademik (`id`, `tanggal_mulai`, `tanggal_selesai`, `tipe`, `keterangan`, timestamps).
