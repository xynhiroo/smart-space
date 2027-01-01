# Hasil UAT dan Audit Teknis SS3-09
**Smart Space Analytics Platform (PBLIF3-PD08)**
- Repositori: `xynhiroo/smart-space`
- Branch / Commit Acuan: `main` (`8609474`, pasca-PR `#117`)
- Lingkungan Uji: Docker Compose lokal (5 container) + uji lintas perangkat via IPv4 LAN / tunnel sementara (Rp 0)
- Batasan Ruang Lingkup: Aplikasi web Laravel 12 + FastAPI + model/sistem pakar berbasis data simulasi; tanpa IoT, sensor fisik, kamera, APK, maupun fitur booking ruang.

## 1. Ringkasan Eksekusi Otomatis Terbaru
| Suite | Hasil | Durasi | Keterangan |
| :--- | :--- | :--- | :--- |
| `npm run build` (`backend/`) | Lulus (`EXIT=0`, 69 modul) | 12.23s | Build aset Vite bersih |
| `php artisan test --compact` (`backend/`) | 255 passed (1640 assertions), 0 failed | 140.30s | Dijalankan di luar sandbox (MySQL aktif) |
| `python -m pytest -v` (`ai-service/`) | 261 passed, 0 failed | 111.34s | Dijalankan berurutan setelah PHPUnit |

## 2. Skenario UAT Admin (10 Skenario)
| ID | Skenario | Data Uji | Ekspektasi | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| ADM-01 | Login Admin valid & redirect | Akun Admin terdaftar | Masuk ke `/admin/dashboard` | Sesuai ekspektasi (tercakup `BB-01` & uji manual) | Lulus |
| ADM-02 | Validasi kosong & kredensial salah | Form kosong / sandi salah | Pesan validasi & alert tanpa duplikasi | Sesuai ekspektasi (catatan: muncul pesan bawaan browser pada input kosong) | Lulus |
| ADM-03 | Rate limit login | Percobaan gagal berulang | Blokir sementara + hitung mundur | Tercakup `BB-03` & guard autentikasi | Lulus |
| ADM-04 | Isolasi guard Admin | Akses lintas peran / tamu | Redirect ke login guard tujuan | Tercakup `BB-04` & `DatabaseAndAuthGuardsTest` | Lulus |
| ADM-05 | Kelola Ruangan & dialog detail | Pencarian, filter, reset, detail | Daftar tersaring & `<dialog>` terbuka | Sesuai ekspektasi (tercakup `BB-05` & uji manual) | Lulus |
| ADM-06 | Kelola Jadwal & jeda 17:00-17:10 | Filter hari/ruang & jam batas | Menolak bentrok/jeda 17:00-17:10 | Sesuai ekspektasi (tercakup `BB-06` & uji manual) | Lulus |
| ADM-07 | Impor XLSX & drag-and-drop | Berkas `.xlsx` jadwal | Pratinjau baris valid/ditolak & simpan | Sesuai ekspektasi (tercakup `BB-07` & uji manual) | Lulus |
| ADM-08 | Filter periode Dashboard | `Hari Ini`, `7 Hari`, `Semester` | Kontainer analitik & kesimpulan berubah | Sesuai ekspektasi (tercakup uji manual) | Lulus |
| ADM-09 | Pengaturan Ambang Batas & Undo | Nilai batas & reset | Pratinjau validasi + Undo berfungsi | Tercakup `BB-08` & `AdminDashboardTest` | Lulus |
| ADM-10 | Laporan PDF/XLSX & Akun | Filter periode & profil Admin | Unduhan valid & pengaturan akun aktif | Tercakup `BB-13` & PR `#114` (`SS3-12`) | Lulus |

## 3. Skenario UAT Mahasiswa (5 Skenario)
| ID | Skenario | Data Uji | Ekspektasi | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| MHS-01 | Login Mahasiswa valid | Akun NIM + kata sandi | Masuk ke `/ruangan` | Sesuai ekspektasi (tercakup `BB-14` & uji manual) | Lulus |
| MHS-02 | Validasi kosong & tombol Back | Form kosong / navigasi Back | Validasi tampil & sesi aman | Sesuai ekspektasi (pesan bawaan browser saat kosong) | Lulus |
| MHS-03 | Isolasi guard Mahasiswa | Akses `/admin/dashboard` | Ditolak / redirect ke login | Tercakup `BB-04` | Lulus |
| MHS-04 | Daftar ruang & konteks libur/weekend | `/ruangan` (PR `#117`) | Tampil read-only + banner libur/weekend | Sesuai ekspektasi pada uji manual | Lulus |
| MHS-05 | Responsivitas 360 / 768 / 1280 px | Chrome, Firefox, HP fisik | Tanpa overflow horizontal | Lulus di seluruh target uji manual (tanpa bug baru) | Lulus |

## 4. Daftar Bug Berprioritas (PR `#102` & `#106`)
- Perbaikan `F-01` s.d. `F-15` pada PR `#102` (kecuali `F-04` dan `F-07` yang memang dikecualikan sesuai scope/AC): Tertutup (MERGED).
- Perbaikan kritis & UX pada PR `#106` (`POST /classify`, latensi `NFR-01`, redirect lintas-guard, jeda 17:00-17:10, skeleton & `prefers-reduced-motion`): Tertutup (MERGED).
- Temuan baru hasil uji manual pasca-`#117`: Tidak ada bug prioritas tinggi terbuka. Catatan teknis tunnel: saat uji via `trycloudflare.com` CSS sempat tidak termuat di HP, sehingga verifikasi HP dilakukan via IPv4 LAN (`192.168.1.159`).

## 5. Audit NFR-05, Keamanan Dasar, & Usability
- **NFR-05 (Bahasa Indonesia):** Spot-check PR `#109`-`#117` bersih dari placeholder/teks Inggris yang tertinggal (hanya istilah umum/serapan yang disengaja).
- **Keamanan Dasar:** `@csrf` aktif pada seluruh form `POST` baru/terubah; `trustProxies` (`X-Forwarded-Proto`) terkonfigurasi. Catatan: `.env` lokal masih memakai `APP_DEBUG` aktif untuk pengembangan, sehingga saat demo/staging `SS3-08` wajib diset `APP_ENV=production` dan `APP_DEBUG=false`.
- **Rekap SUS:** Skor rata-rata **81,75** dari **10 responden valid** (tanpa *dry run*).
- **Heuristik Nielsen & Aturan Emas Shneiderman:** Konsistensi status, umpan balik visual (`<dialog>` native, toast, skeleton terbatas pada area konten), pencegahan kesalahan (validasi & konfirmasi), serta aksesibilitas fokus/kontras terpenuhi; ruang perbaikan lanjutan adalah penyeragaman pesan validasi kosong agar tidak bergantung penuh pada tooltip bawaan browser.
- **Sesi UAT bersama Manpro (Bu Yeni):** Belum terlaksana hingga penguncian dokumen ini karena kendala penjadwalan Kaprodi/Manpro.