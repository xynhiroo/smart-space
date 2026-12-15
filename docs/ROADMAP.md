# Roadmap Smart Space Analytics Platform (PBLIF3-PD08)

Versi 1.3, 8 Desember 2026. Pemilik dokumen: Rangga Surya Saputra (PO praktik) dan Muradika Laksamana Putra (SM praktik).
Dokumen pendamping: `BACKLOG.md` (rincian kartu) dan `PRD_Smart_Space_Analytics_Platform.md` (v1.3).

## 1. Tujuan dan prinsip

Tujuan: menyelesaikan platform Smart Space Analytics secara utuh lintas 4 sprint: Sprint 1 (Fondasi Web & Data Master), Sprint 2 (Inti AI & Analitik), Sprint 3 (Finalisasi Fitur, Integrasi, & Adaptor Data Riil), serta Sprint 4 (Pengujian Terpadu, Stabilisasi Rilis, & Luaran Akhir).

Prinsip:
1. Lingkup mengikuti RPP bagian 3: modul AI berupa "algoritma analisis dan klasifikasi tingkat pemanfaatan ruang berdasarkan data okupansi dan jadwal resmi, dan estimasi statistik efisiensi", ditambah validasi keakuratan.
2. Tidak melebih-lebihkan fitur. Aturan penyaring: bila ragu sebuah fitur perlu atau tidak, cek RPP bagian 3. Bila tidak disebut di sana, tunda.
3. Di luar lingkup (keputusan resmi manpro): IoT, sensor fisik, kamera, kontrol hardware, booking ruang, peta denah interaktif, dan aktor selain Admin dan Mahasiswa.
4. Kepatuhan privasi data (NFR-04 / UU PDP): dataset simulasi tanpa identitas individu, serta anonimisasi penuh (tanpa NIM dan nama mahasiswa) apabila data riil TU & PENRU TA 2025/2026 diproses.

## 2. Alur AI yang dibangun

```
Generator dummy -> occupancy_logs (slot 10 menit) -> Sistem pakar (aturan + ambang dari DB)
-> classification_results (status + rule_id + penjelasan) -> FastAPI
-> Validasi terhadap label kebenaran generator
-> Model ML risiko sesi terjadwal kosong (label dari classification_results)
```

## 3. Keputusan final (15 Okt 2026)

| No | Hal | Keputusan |
|---|---|---|
| 1 | Penilaian ATS | Dianggap menilai AI yang sudah berjalan; hasil dimaksimalkan (lihat bagian 1) |
| 2 | Definisi "kosong meski terjadwal" | Sesi dinilai setelah jam terjadwal berakhir. Kosong bila menit terisi < `empty_min_occupied_minutes` (awal 10 menit; kini 20 menit, disetujui manpro 30 Nov 2026). Nilai awal adalah asumsi tim dan dapat diubah Admin |
| 3 | Ruang terjadwal kosong yang dipinjam lewat TU | Tidak menambah kategori status (sesuai FR-13). Tanpa data PENRU, pemakaian seperti itu tampak sebagai terisi. Dicatat sebagai keterbatasan, disimulasikan di generator, dan penjelasan status kosong menyebut ruang berpotensi dimanfaatkan lewat peminjaman di TU (informasi saja, bukan booking) |
| 4 | Pemakaian di luar jadwal | Ditandai bila episode okupansi di luar jadwal berdurasi >= `outside_schedule_min_minutes` (awal 30 menit), agar noise sensor tidak membanjiri Admin. Asumsi tim |
| 5 | Granularitas `classification_results` | Satu baris per ruang per sesi per tanggal; episode di luar jadwal menjadi baris dengan `schedule_id` kosong; utilisasi periode dihitung saat query |
| 6 | Rentang data generator | Satu semester penuh (7 Sep 2026 sampai 22 Jan 2027), dapat dikonfigurasi; historis sekali jalan. Simulasi berjalan (NFR-01) setelah ATS |
| 7 | Penjelasan hasil klasifikasi | Ditambahkan: `rule_id` dan teks penjelasan Bahasa Indonesia |
| 8 | Slot okupansi | 10 menit (selaras dengan jeda 17.00-17.10) |
| 9 | Model ML | Satu model klasifikasi (Decision Tree dan Logistic Regression dibanding baseline) |
| 10 | Pemisahan database dev dan test | Dua database terpisah dengan skema identik: `smart_space_ai_dev` (seed 1001) untuk perancangan/tuning aturan dan `smart_space_ai_test` (seed 2002) untuk evaluasi performa tanpa kebocoran data. Test otomatis memakai `smart_space_test`. Database aplikasi `smart_space` tidak dipakai generator |
| 11 | Antarmuka analitik SS1-10 | Modul `app/analytics/utilization.py` mengimplementasikan fungsi murni (`hitung_utilisasi_pct`, `tentukan_kategori`, `hitung_statistik_ruang`, dsb.) dengan konvensi Bahasa Indonesia. Ambang dinamis dikirim lewat argumen `batas_rendah` dan `batas_sedang` dari `threshold_settings` |
| 12 | Format nama hari di database | Nama hari disimpan dengan format berpetik: `Senin, Selasa, Rabu, Kamis, Jum'at`. Modul bersama `app/calendar_utils.py` dipakai untuk menormalkan variasi format nama hari |
| 13 | Pengamanan master ruangan | Hapus ruangan ditolak bila ruangan masih memiliki jadwal atau riwayat (`occupancy_logs`, `classification_results`). Kolom `rooms.status` bermakna "Kondisi ruangan" (`tersedia`/`tidak tersedia`, data master, bukan status pemakaian) |
| 14 | Penetapan impor jadwal resmi (8 Des 2026) | API Learning dari Pak Anung hanya memuat jadwal perkuliahan *online* (tidak terkait ruangan fisik). Impor resmi ditetapkan memakai berkas Excel (`.xlsx`, `SS3-15`) dan koreksi manual Admin (`SS1-06`) |
| 15 | Batasan rekomendasi Tier 3 / FR-10 (8 Des 2026) | Prioritas FR-10 dinaikkan menjadi **Must**. Sistem hanya menyajikan rekomendasi/saran evaluasi pemanfaatan ruang bagi Admin tanpa mengubah otomatis atau menyinkronkan balik ke Learning |
| 16 | Adaptor Data Riil TA 2025/2026 & Plan B (8 Des 2026) | Data evaluasi AI ditingkatkan ke data riil TU & PENRU TA 2025/2026 (dianonimkan sesuai UU PDP) via adaptor reprocessing. **Plan B**: jika data belum diterima hingga 16 Desember 2026, rilis tetap berjalan dengan dataset simulasi |

Asumsi tim (nomor 2 dan 4) serta klarifikasi nomor 13 (termasuk validasi apakah ruangan berkondisi "tidak tersedia" dikecualikan dari analitik — belum diputuskan, belum diimplementasikan) divalidasi dengan manpro pada sprint review Kamis 29 Okt.

## 4. Pembagian kerja

| Pemilik | Kartu |
|---|---|
| Rangga (jalur kritis AI) | SS1-07 kontrak data dan migrasi, SS1-08 generator dummy, SS1-09 sistem pakar, SS1-14 model ML |
| Dika (tidak memblokir jalur kritis) | SS1-10 utilisasi dan statistik, SS1-11 FastAPI dan integrasi DB, SS1-12 validasi |
| Berdua | SS1-13 dokumen rancangan AI dan bahan presentasi (masing-masing menulis bagiannya) |

Alasan: data, sistem pakar, dan model adalah inti yang dinilai dan saling bergantung. Kartu Dika dikerjakan terhadap antarmuka fungsi yang ditetapkan di SS1-07, sehingga tidak menunggu kode Rangga. SS1-01, SS1-04, dan SS1-06 diparkir ke Sprint 2. SS1-05 (impor jadwal) sudah dicakup seeder SS1-03.

### Pemetaan nomor kartu ke issue GitHub

Penomoran mengikuti issue yang sudah ada di repo (judul issue berbentuk `[SS-S1-NN]`). Kartu baru dimulai dari SS1-09.

| Kartu | Issue GitHub | Tindakan |
|---|---|---|
| SS1-01 Autentikasi Admin | #34 | Selesai di main (PR #53), dikerjakan Muradika lebih awal |
| SS1-04 Data master ruangan | #37 | Selesai di main (PR #54), dikerjakan Muradika lebih awal; pengaman hapus dan label kondisi ruangan sudah di main lewat PR #57 |
| SS1-05 Impor data jadwal real | #38 | Selesai di main lewat PR #57 (idempotensi seeder dan unique index jadwal) |
| SS1-06 Pengelolaan jadwal oleh Admin | #39 | Pasca-ATS |
| SS1-07 Kontrak data dan migrasi tabel AI | #40 | Selesai di main (PR #55) |
| SS1-08 Generator data dummy | #41 | Menunggu PR (selesai di branch `feature/ss1-08-generator-dummy-okupansi` pada 18 Okt, lebih awal dari rencana) |
| SS1-10 Utilisasi dan statistik | #48 | Selesai di main (PR #56) |
| SS1-09, SS1-11 sampai SS1-14 | baru | Dibuat sebagai issue baru; isi siap tempel di `docs/GITHUB_ISSUES.md` |

Catatan: SS1-08 selesai lebih awal dari rencana (18 Okt) dan siap untuk review PR.

Aturan pengalihan (untuk disepakati di sinkron pertama): kartu tanpa commit sampai titik cek Kam 22 Okt dialihkan ke Rangga, dan Dika tetap mereview. Review PR maksimal 24 jam karena merge membutuhkan approval pasangan.

## 5. Linimasa

| Kapan | Rangga | Dika | Titik kontrol |
|---|---|---|---|
| Rab 14 - Jum 16 Okt | Sinkron 45 menit; PR docs; isi board; SS1-07 (PR Jum 16) | Setup lokal; review PR #43 dan PR docs; commit pertama; baca PRD Bagian 5, 9, 10 | Jum 16: keputusan bagian 3 tercatat; commit pertama Dika |
| Minggu 7 (19-23 Okt) | SS1-07 merge (Sen 19); SS1-08 (PR Rab 21, merge Kam 22); mulai SS1-09 (Kam 22) | SS1-10 (mulai Rab 21, PR Jum 23); draf bagian SS1-13 | Kam 22: cek bersama dan aturan pengalihan; Jum 23: PR SS1-10 dibuka |
| Minggu 8 (26-30 Okt) | SS1-09 (PR Sen 26, merge Sel 27); SS1-14 (Sel 27 - Kam 29, merge Jum 30); bagian SS1-13 | SS1-10 merge (Sen 26); SS1-11 (PR Rab 28, merge Kam 29); SS1-12 (PR Kam 29, merge Jum 30) | Sen 26: titik pengaman; Kam 29: sprint review dengan manpro; Jum 30: AI dibekukan |
| ATS 2-13 Nov | Cadangan 2-6 Nov: kartu yang molor, SS1-13 final, latihan presentasi | sama | Tanpa kartu baru |

Catatan pembaruan 18 Okt: SS1-01 (PR #53) dan SS1-04 (PR #54) telah selesai di main lebih awal dikerjakan Dika; SS1-07 (PR #55) dan SS1-10 (PR #56) telah ter-merge di main; SS1-08 selesai lebih awal (18 Okt) siap review PR; perbaikan seeder jadwal SS1-05 dan pengaman hapus ruangan sudah selesai di main lewat PR #57.

Titik pengaman Sen 26 Okt: bila SS1-07 sampai SS1-09 belum merged, SS1-14 dipersempit menjadi satu model plus baseline. Kartu Rangga yang selesai PR dipindah ke Ready for Review sebelum kartu berikutnya dimulai (WIP maksimal 1 kartu In Progress per orang).
Tanggal adalah rencana kerja. Asumsi penomoran minggu: Minggu 1 = 7 Sep 2026.

## 6. Ritme komunikasi

- Satu sumber kebenaran: dokumen ini, `docs/BACKLOG.md`, dan board (Siap PBL dan GitHub Projects).
- Standup asinkron di WA tiap hari kerja, tiga baris: kemarin, hari ini, kendala.
- Sinkron 30 menit dua kali seminggu (usul: Senin dan Kamis). Kamis 29 Okt diganti sprint review dengan manpro.
- Kendala yang belum selesai dalam 24 jam: telepon, jangan menunggu balasan chat.
- Review PR maksimal 24 jam. Satu kartu satu PR. Merge dengan merge commit.
- Keputusan baru dicatat di bagian 3 dokumen ini.

## 7. Definisi selesai (DoD) kartu AI

1. Kode mengikuti clean code (penamaan deskriptif, tanpa dead code dan duplikasi).
2. Unit test lulus (`pytest` untuk ai-service, `php artisan test` untuk backend).
3. Dokumentasi singkat (docstring dan README bila perlu).
4. PR di-approve pasangan, branch dihapus setelah merge.
5. Kartu dipindah ke Done di Siap PBL dan GitHub Projects.

## 8. Matriks keterlacakan: materi matkul AI (minggu 1 sampai 6) ke bukti di PBL

Kolom "Tautan bukti" diisi saat kartu selesai (berkas atau PR).

| Pertemuan | Konsep yang diajarkan | Penerapan di PBL | Kartu | Tautan bukti |
|---|---|---|---|---|
| AI1 Pengantar | Definisi AI, ruang lingkup (AI, ML, DL), AI tidak sama dengan ML | Proyek memadukan sistem pakar (knowledge-based) dan ML dalam satu aplikasi; dijelaskan di dokumen evaluasi dan arsitektur | SS1-13 / SS2-07 | [EVALUASI_AI.md](./EVALUASI_AI.md), [PRD](./PRD_Smart_Space_Analytics_Platform.md) |
| AI2 Representasi pengetahuan | Logika, jaringan semantik, production rules, frames | Aturan klasifikasi sebagai production rules IF-THEN; Ruang dan Sesi sebagai frames; diagram jaringan semantik ruang-jadwal-okupansi-status | SS1-09 / SS2-03, SS1-13 / SS2-07 | [`basis_pengetahuan.py`](../ai-service/app/expert_system/basis_pengetahuan.py), [`frames.py`](../ai-service/app/expert_system/frames.py) |
| AI3 DSS | Fase keputusan (intelligence, design, choice, implementation, monitoring), jenis DSS (pasif, aktif), taksonomi (data-driven, model-driven, knowledge-driven), komponen | Platform dipetakan sebagai DSS: dashboard dan laporan bersifat pasif, penanda "dipakai di luar jadwal" dan saran evaluasi FR-10 bersifat aktif | SS1-13 / SS2-07, SS3-03, SS3-05 | [`DashboardController.php`](../backend/app/Http/Controllers/Admin/DashboardController.php), [`AnalitikService.php`](../backend/app/Services/AnalitikService.php) |
| AI3 MCDM | Metode AHP, TOPSIS, dan lainnya | Tidak dipakai untuk produksi; rekomendasi Tier 3 (SS3-05) berbasis templat deterministik dan hasil analitik | SS3-05 | [`AnalitikService.php`](../backend/app/Services/AnalitikService.php) |
| AI4 Sistem pakar | Basis pengetahuan, mesin inferensi (forward chaining, deterministik), mekanisme penjelasan, rekayasa pengetahuan | Aturan terpisah dari mesin inferensi; forward chaining; setiap hasil membawa rule_id dan penjelasan; ambang divalidasi manpro (20 dan 30 menit) | SS1-09 / SS2-03 | [`mesin_inferensi.py`](../ai-service/app/expert_system/mesin_inferensi.py), [`penjelasan.py`](../ai-service/app/expert_system/penjelasan.py) |
| AI5 ML dasar | Supervised vs unsupervised; klasifikasi (Decision Tree, Logistic Regression, dan lainnya) | Model klasifikasi "sesi terjadwal berisiko kosong": Decision Tree dan Logistic Regression dibanding baseline | SS1-14 / SS2-08 | [`model.py`](../ai-service/app/ml/model.py), [`fitur.py`](../ai-service/app/ml/fitur.py) |
| AI6 Evaluasi ML | Overfitting dan underfitting, confusion matrix, accuracy, precision, recall, F1, ROC-AUC, metrik regresi, korelasi Pearson dan Spearman, memilih metrik saat kelas tidak seimbang | Confusion matrix dan metrik per kelas untuk sistem pakar (SS1-12/SS2-06) dan model ML (SS1-14/SS2-08); tabel error latih vs uji; korelasi jam terjadwal vs terpakai (SS1-10/SS2-04) | SS1-10 / SS2-04, SS1-12 / SS2-06, SS1-14 / SS2-08 | [`utilization.py`](../ai-service/app/analytics/utilization.py), [`metrik.py`](../ai-service/app/evaluation/metrik.py), [`evaluasi.py`](../ai-service/app/ml/evaluasi.py), [`EVALUASI_AI.md`](./EVALUASI_AI.md) |
| AI8 Etika | Etika AI dan kepatuhan privasi | Data simulasi tanpa identitas individu, anonimisasi penuh (tanpa NIM/nama) pada adaptor data riil TU & PENRU (NFR-04/UU PDP), keterbatasan dinyatakan terbuka | SS1-13 / SS2-07 | [`DATA_CARD.md`](./DATA_CARD.md), [`DATA_CONTRACT.md`](./DATA_CONTRACT.md) |
| Capaian umum matkul | Standar coding, konfigurasi lingkungan, rancangan dari kebutuhan, hubungan database, pengujian, dokumentasi, presentasi ke klien | requirements.txt dan .env.example, kontrak data, SQLAlchemy ke MySQL, unit test, CI GitHub Actions, sprint review dengan manpro | SS1-07 / SS2-01, SS1-11 / SS2-05, SS2-09 | [`models.py`](../ai-service/app/models.py), [`rute.py`](../ai-service/app/api/rute.py), [`ci.yml`](../.github/workflows/ci.yml) |

Kalimat jawaban bila ditanya "apakah tim PBL sudah menerapkan materi matkul AI":

> Ya. Kami menerapkan sistem pakar (representasi pengetahuan berupa production rules dan frames, mesin inferensi forward chaining, dan mekanisme penjelasan), memetakan platform sebagai Decision Support System, dan melatih serta mengevaluasi model klasifikasi dengan baseline, confusion matrix, precision, recall, F1, ROC-AUC, serta analisis overfitting. Seluruhnya terhubung ke database dan API, didokumentasikan, dan dipresentasikan ke klien. Data yang dipakai adalah simulasi, dan kami menyatakannya sebagai keterbatasan.

## 9. Risiko utama menuju ATS

| Risiko | Penanganan |
|---|---|
| Jalur kritis menumpuk pada satu orang | Pipeline kartu (PR dibuka lalu lanjut kartu berikut); SS1-14 yang pertama dipersempit bila molor |
| Review PR lambat menahan merge | Batas review 24 jam; PR kecil; dibicarakan di sinkron |
| Model hanya mempelajari aturan generator | Baseline, split kronologis, seed dev dan test terpisah, keterbatasan dinyatakan di laporan |
| Ambang awal (10 dan 30 menit) adalah asumsi tim | Disetel pada set dev, divalidasi manpro 29 Okt, dapat diubah Admin |
| Kontribusi commit timpang (syarat P3) | Kartu Dika SS1-10, SS1-11, SS1-12 dan bagian SS1-13; review silang di semua PR |

## 10. Peta 4 Sprint & Penutupan Rilis (v1.3, 8 Desember 2026)

| Sprint | Periode | Fokus & Status |
|---|---|---|
| **Sprint 1** | Fondasi Web & Data Master | **Done**: Setup DB & migrasi (`SS1-03`), Auth Admin (`SS1-01`), Auth Mahasiswa (`SS1-02`), Master Ruangan (`SS1-04`), Seeder Jadwal (`SS1-05`), Kelola Jadwal Admin (`SS1-06`). |
| **Sprint 2** | Inti AI & Analitik | **Done**: Kontrak data (`SS1-07`/`SS2-01`), Generator dummy (`SS1-08`/`SS2-02`), Sistem pakar (`SS1-09`/`SS2-03`), Utilisasi (`SS1-10`/`SS2-04`), FastAPI (`SS1-11`/`SS2-05`), Validasi akurasi (`SS1-12`/`SS2-06`), Dokumen & bahan presentasi AI (`SS1-13`/`SS2-07`), Model ML (`SS1-14`/`SS2-08`), CI GitHub Actions (`SS2-09`). |
| **Sprint 3** | Finalisasi Fitur, Integrasi, & Adaptor Data Riil | **Fitur UI & integrasi Done** (`SS3-01` s.d. `SS3-07`, `SS3-12` s.d. `SS3-15`). **Tugas teknis tersisa**: Adaptor Cleaning & Reprocessing Data Riil TA 2025/2026 (TU & PENRU) dengan batas go/no-go **16 Desember 2026** (Plan B: dataset simulasi). |
| **Sprint 4** | Pengujian Terpadu, Stabilisasi Rilis, & Luaran Akhir | **In Progress / Target Rilis**: Paket Docker Compose produksi, HTTPS/reverse proxy & skrip backup/restore NFR-06 (`SS3-08`), UAT terpadu & audit keamanan kode (`SS3-09`), pembaruan dokumen & 9 luaran RPP bagian Rangga (`SS3-10`), serta Manual Book, Poster, Video Demo, Slide, BAST bagian Muradika/Tim (`SS3-11`). |

Perincian kartu dan status terkini ada di `BACKLOG.md`.
