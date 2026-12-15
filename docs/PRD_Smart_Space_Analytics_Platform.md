# Product Requirements Document (PRD)
## Smart Space Analytics Platform (PBLIF3-PD08)

| | |
|---|---|
| **Status** | Final v1.3 (menggantikan v1.2), acuan finalisasi Sprint 3 dan rilis akhir |
| **Tanggal** | 8 Desember 2026 (v1.2: 18 Oktober 2026, v1.1: 15 Oktober 2026, v1.0: 9 Oktober 2026) |
| **Tim** | Rangga Surya Saputra (3312501036), Muradika Laksamana Putra (3312501059) |
| **Manajer Proyek / Klien** | Yeni Rokhayati, S.Si., M.Sc |
| **Institusi** | Program Studi Teknik Informatika, Politeknik Negeri Batam |
| **Proyek pendahulu** | Eco-Light & Space Optimizer (AIoT, selesai Juli 2026) |

## Perubahan dari v1.2 (8 Desember 2026)

1. *Transisi Sumber Data Evaluasi AI ke Data Riil TA 2025/2026:* Data evaluasi AI ditingkatkan dari data dummy menjadi data riil TA 2025/2026 (Ganjil dan Genap) dari rekap absensi perkuliahan TU (dianonimkan tanpa NIM dan nama mahasiswa sesuai NFR-04/UU PDP) serta data peminjaman ruangan PENRU, yang diproses ulang (*reprocessing*) ke skema tabel evaluasi (`tanggal`, `room_id`, `schedule_id`, `waktu_mulai`, `waktu_selesai`, `status_benar`, `penyebab`). Ditetapkan mitigasi jalur cadangan (**Plan B**): jika data riil belum diterima hingga **16 Desember 2026**, rilis tetap berjalan menggunakan arsitektur modular dengan dataset simulasi.
2. *Penetapan Jalur Impor Jadwal Resmi (`FR-03`):* Klarifikasi bahwa akses API dari Pak Anung memuat jadwal perkuliahan *online* di luar sistem internal Learning (tidak terkait ruangan fisik), sehingga modul impor berkas Excel (`.xlsx`) beserta koreksi manual Admin ditetapkan sebagai mekanisme resmi pengelolaan jadwal (`FR-03` Final).
3. *Tindak Lanjut Saran Penguji ATS terkait Penyesuaian Jadwal (`FR-10`):* Sistem dibatasi menyajikan rekomendasi/saran evaluasi pemanfaatan ruang bagi Admin berdasarkan hasil analitik (Tier 3), tanpa mengubah otomatis maupun menyinkronkan balik ke jadwal pusat di Learning. Perubahan jadwal internal tetap dilakukan manual oleh Admin melalui menu Kelola Jadwal dengan validasi anti-bentrok.
4. *Kenaikan Prioritas `FR-10` dan Penyelarasan 4 Sprint:* Prioritas `FR-10` dinaikkan menjadi **Must** dan roadmap diselaraskan menjadi 4 sprint (Sprint 1: Fondasi Web & Data Master; Sprint 2: Inti AI & Analitik; Sprint 3: Finalisasi Fitur, Integrasi, & Adaptor Data Riil; Sprint 4: Pengujian Terpadu, Stabilisasi Rilis, & Luaran Akhir).

## Perubahan dari v1.1 (18 Oktober 2026)

1. Model data & skema: Kunci unik `classification_results` ditetapkan pada (`room_id`, `tanggal`, `waktu_mulai`), unique index pada slot `schedules` (`room_id`, `hari`, `jam_mulai`, sudah di main lewat PR #57), serta kolom `rooms.status` diberi label "Kondisi ruangan" (`tersedia`/`tidak tersedia`). (Bagian 10)
2. Pemisahan database dev (`smart_space_ai_dev`, seed 1001) dan test (`smart_space_ai_test`, seed 2002) untuk mencegah kebocoran data, dengan isolasi pengujian otomatis di `smart_space_test`. Database aplikasi `smart_space` tidak dipakai generator. (Bagian 10)
3. Rentang data generator dummy diperluas menjadi satu semester penuh (7 September 2026 sampai 22 Januari 2027) menggantikan batasan hingga tanggal berjalan pada rencana awal. (Bagian 10, 15)
4. Klarifikasi pengamanan master ruangan FR-02: penghapusan ruangan ditolak bila masih memiliki jadwal atau riwayat (`occupancy_logs`, `classification_results`) (klarifikasi tim, belum divalidasi manpro). (Bagian 5)
5. Kemajuan implementasi: Autentikasi Admin (SS1-01, PR #53) dan CRUD ruangan (SS1-04, PR #54) diselesaikan lebih awal oleh Muradika sebelum ATS; SS1-07 (PR #55) dan SS1-10 (PR #56) telah selesai di `main`. (Bagian 15)

## Perubahan dari v1.0 (15 Oktober 2026)

1. Prioritas AI: Tier 2 dinaikkan menjadi Must untuk satu model klasifikasi (risiko sesi terjadwal kosong), karena materi matkul AI sudah mencakup ML dasar dan evaluasi. Tier 3 tetap setelah ATS. (Bagian 9)
2. FR-05: setiap hasil klasifikasi menyertakan aturan yang dipakai (rule_id) dan penjelasan singkat. (Bagian 5)
3. FR-11: dua ambang baru berstatus asumsi tim, yaitu durasi terisi minimum agar sesi tidak dianggap kosong dan durasi minimum pemakaian di luar jadwal. Divalidasi dengan manpro pada sprint review. (Bagian 5)
4. Model data: slot okupansi 10 menit; classification_results menjadi satu baris per ruang per sesi per tanggal. (Bagian 10)
5. Roadmap: AI diselesaikan sebelum ATS (2-13 Nov 2026); autentikasi Admin (SS1-01), CRUD ruangan (SS1-04), dashboard, laporan, dan finalisasi setelah ATS. Rincian di docs/ROADMAP.md dan docs/BACKLOG.md. (Bagian 15)
6. Risiko baru: label dari data simulasi, dan ruang terjadwal yang kosong lalu dipinjam lewat TU. (Bagian 11 dan 13)

Lingkup tidak berubah: tanpa IoT, sensor, kamera, kontrol hardware, booking ruang, dan aktor selain Admin dan Mahasiswa.


> Dokumen ini akan diperbarui setelah wawancara dengan manpro (rencana Senin) dan setelah dokumen RPP/Praktikum 3 difinalkan sepenuhnya. Item yang masih berstatus **TBD** ditandai eksplisit, bukan diasumsikan selesai.

---

## 1. Latar Belakang & Masalah

Pengelolaan ruang kelas/lab di Polibatam saat ini masih manual dan human-centric: aktivasi/deaktivasi perangkat berdasarkan sakelar fisik, tidak ada pencatatan digital pola pemakaian ruang, dan tidak ada visibilitas apakah ruangan benar-benar dipakai sesuai jadwal resmi. Admin fasilitas tidak punya data untuk audit pemanfaatan ruang secara objektif.

Smart Space Analytics Platform adalah **pengembangan lanjutan dari Eco-Light & Space Optimizer**, menggeser fokus dari kontrol hardware (lampu/AC) ke **analitik pemanfaatan ruang berbasis data okupansi dan jadwal resmi**.

## 2. Tujuan Produk

1. Memberi Admin visibilitas status pemanfaatan setiap ruangan (sesuai jadwal / kosong meski terjadwal / dipakai di luar jadwal).
2. Menghitung tingkat utilisasi ruangan secara terukur untuk mendukung keputusan berbasis data (data-driven decision making).
3. Memberi Mahasiswa akses cepat melihat ketersediaan ruang tanpa perlu datang langsung ke lokasi.

## 3. Scope & Non-Goals

**Masuk scope:**
- AI/analitik atas data okupansi dan jadwal resmi, menggunakan **data okupansi dummy** (karena tidak ada sensor fisik).
- Dua aktor: **Admin** (login) dan **Mahasiswa** (login pakai akun dummy simulasi Learning, lihat Bagian 4).
- Implementasi awal difokuskan pada **ruang kelas/lab Program Studi Teknik Informatika** (10 ruangan, lihat Bagian 8).

**Tegas di luar scope (non-goals):**
- Implementasi IoT, sensor fisik, kamera, atau kontrol hardware apapun (keputusan resmi manpro).
- Fitur transaksional seperti booking/reservasi ruang.
- Peta denah interaktif/visual gedung (didrop dari rencana awal — diganti card/list view).
- Aktor selain Admin dan Mahasiswa.

## 4. Pengguna & Model Akses

| Aktor | Akses | Catatan |
|---|---|---|
| **Admin** | Login wajib (akun terverifikasi) | Mengelola data master, jadwal, threshold, melihat dashboard & laporan |
| **Mahasiswa** | Login wajib (akun dummy simulasi Learning — NIM+password) | Hanya melihat status ketersediaan ruang. **Direvisi 5 Okt 2026**: awalnya read-only tanpa login, diubah manpro karena risiko disalahgunakan pihak luar yang bukan mahasiswa aktif |

## 5. Kebutuhan Fungsional (FR)

| Kode | Deskripsi | Status |
|---|---|---|
| FR-01 | Admin dapat login dan logout menggunakan akun terverifikasi. Mahasiswa login menggunakan akun data dummy seperti yang ada di Learning | Final (direvisi) |
| FR-02 | Admin dapat mengelola data master ruangan (tambah/ubah/hapus) | Final |
| FR-03 | Sistem dapat mengimpor jadwal resmi penggunaan ruangan melalui modul impor berkas Excel (`.xlsx`), dan Admin dapat melakukan koreksi/override (tambah/ubah/hapus) secara manual melalui menu Kelola Jadwal dengan validasi anti-bentrok | Final (v1.3) |
| FR-04 | Sistem dapat membangkitkan data dummy okupansi ruangan yang menyerupai pola data sensor nyata | Final |
| FR-05 | Sistem dapat mengklasifikasikan status tiap ruangan (sesuai jadwal / kosong meski terjadwal / dipakai di luar jadwal) menggunakan ambang batas yang dapat dikonfigurasi Admin (lihat FR-11). Setiap hasil menyertakan aturan yang dipakai (rule_id) dan penjelasan singkat dalam Bahasa Indonesia. Sesi dinilai setelah jam terjadwalnya berakhir | Final (direvisi v1.1) |
| FR-06 | Sistem dapat menghitung tingkat utilisasi tiap ruangan — formula: **(jam benar-benar terpakai ÷ jam terjadwal) × 100%** | Final |
| FR-07 | Admin dapat melihat dashboard analitik berisi ringkasan status okupansi dan utilisasi seluruh ruangan | Final |
| FR-08 | Admin dapat mengunduh laporan analitik dalam format PDF/Excel | Final |
| FR-09 | Mahasiswa dapat melihat status ketersediaan ruang (kosong/terisi) | Final (direvisi — login kini wajib, lihat FR-01) |
| FR-10 | Sistem dapat menandai (highlight) ruangan yang dipakai di luar jadwal serta menyajikan rekomendasi/saran evaluasi pemanfaatan ruang berbasis analitik (Tier 3) bagi Admin, tanpa mengubah jadwal otomatis atau menyinkronkan balik ke Learning | Final (Must, revisi v1.3) |
| FR-11 | Admin dapat mengatur ambang batas (threshold) klasifikasi: (a) durasi minimum ruang dianggap "kosong" meski terjadwal (dievaluasi setelah jam terjadwal benar-benar habis), (b) rentang persentase utilisasi (rendah 0-40%, sedang 41-80%, tinggi 81-100%), (c) durasi terisi minimum selama jam terjadwal agar sesi tidak dianggap kosong, nilai bawaan **20 menit** (disetujui Manajer Proyek pada 30 November 2026; nilai awal asumsi tim 10 menit), dan (d) durasi minimum episode pemakaian di luar jadwal agar ditandai, nilai awal 30 menit (asumsi tim) | Final (revisi v1.1, FR-11c disetujui 30 Nov 2026) |
| FR-12 | Admin dapat mengelola akun sendiri (ubah nama/email, ganti password) | Final |
| FR-13 | Sistem dapat memanfaatkan data peminjaman ruangan PENRU TA 2025/2026 melalui adaptor reprocessing untuk memperkaya informasi pada kategori status "dipakai di luar jadwal" dan evaluasi AI tanpa menambah kategori klasifikasi baru (dengan mitigasi Plan B dataset simulasi bila data riil belum diterima hingga 16 Desember 2026) | Final (v1.3) |

*Catatan klarifikasi FR-02 (18 Okt 2026)*: Penghapusan ruangan ditolak bila ruangan masih memiliki jadwal atau riwayat (`occupancy_logs`, `classification_results`). Kolom `rooms.status` diberi label "Kondisi ruangan" dengan nilai `tersedia`/`tidak tersedia` (data master, bukan status pemakaian harian). Ini merupakan klarifikasi tim dan belum divalidasi manpro.

## 6. Kebutuhan Non-Fungsional (NFR)

| Kode | Deskripsi |
|---|---|
| NFR-01 | Proses & tampilkan pembaruan data okupansi dummy maksimal 5 detik setelah data baru diterima |
| NFR-02 | Dashboard responsif, dapat diakses baik via desktop maupun mobile |
| NFR-03 | Enkripsi HTTPS pada seluruh komunikasi client-server |
| NFR-04 | Kepatuhan UU PDP dalam pengelolaan data terkait aktivitas individu di ruangan |
| NFR-05 | Bahasa antarmuka konsisten & mudah dipahami Admin maupun Mahasiswa |
| NFR-06 | Mekanisme backup data berkala |
| NFR-07 | Kode mengikuti standar clean code (capaian pembelajaran RPL Lanjut) |

## 7. Arsitektur Sistem

**Pola: Hybrid**, mengikuti preseden arsitektur Eco-Light (pemisahan backend utama dan AI service):

| Layer | Teknologi | Tanggung Jawab |
|---|---|---|
| Backend utama | Laravel + MySQL | CRUD ruangan/jadwal/threshold/akun, autentikasi Admin, API gateway |
| Frontend | Blade + TailwindCSS + Alpine.js + Chart.js | Dashboard, status ketersediaan ruang, laporan |
| **AI/Analytics Engine** | **Python (FastAPI)** | Rule engine klasifikasi (Tier 1), generator data dummy, model ML (Tier 2), logika rekomendasi (Tier 3) |
| Database | MySQL (shared) | Laravel = pemilik data master; Python = pemilik data hasil olahan (baca data master via koneksi yang sama) |

Pembagian kepemilikan data:
- **Laravel menulis**: `rooms`, `schedules`, `threshold_settings`, akun Admin, akun dummy Mahasiswa (simulasi Learning — NIM+password, lihat FR-01). Autentikasi memakai 2 guard terpisah (Admin & Mahasiswa) karena sumber akunnya berbeda.
- **Python menulis**: `occupancy_logs` (dummy), `classification_results`, (nanti) `ml_predictions`/`recommendations`.
- Masing-masing pihak lain hanya **membaca** tabel yang bukan miliknya — tidak ada duplikasi logika.

## 7a. Integrasi Sumber Data Eksternal (Diperbarui v1.3, 8 Desember 2026)

| Sumber | Pemilik Akses | Fungsi | Status |
|---|---|---|---|
| **API Learning** | Pak Anung | Awalnya direncanakan sebagai sumber jadwal resmi (FR-03) | **Tidak digunakan untuk ruang fisik**: hasil klarifikasi menunjukkan API hanya memuat jadwal perkuliahan *online* di luar sistem internal Learning. Impor resmi ditetapkan memakai modul Excel (`.xlsx`) dan koreksi manual Admin |
| **Data Riil TU & PENRU (TA 2025/2026)** | TU & PENRU (Pak Andri Betra) | Rekap absensi perkuliahan TU (dianonimkan tanpa NIM dan nama mahasiswa sesuai NFR-04/UU PDP) dan data peminjaman ruangan PENRU untuk evaluasi AI dan pengayaan kategori "dipakai di luar jadwal" (FR-13) | **Dalam transisi via adaptor reprocessing**: dipetakan ke skema tabel evaluasi (`tanggal`, `room_id`, `schedule_id`, `waktu_mulai`, `waktu_selesai`, `status_benar`, `penyebab`). **Plan B**: jika data belum diterima hingga 16 Desember 2026, rilis tetap berjalan dengan dataset simulasi |

Tidak ada ruangan yang boleh dipakai tanpa peminjaman (kecuali 3 ruangan open-space: GU 701, GU 705, GU 707: bebas dimasuki tetapi AC/TV tetap perlu pinjam remote ke TU).

**Keputusan v1.3:** Aplikasi dan pipeline AI dirancang modular sehingga dapat menggunakan dataset simulasi sebagai baseline maupun data riil TA 2025/2026 hasil adaptor reprocessing tanpa mengubah skema kontrak tabel inti.

## 8. Data Real: Ruangan & Jadwal Prodi IF

Sumber: jadwal resmi Prodi IF Semester Ganjil 2026/2027 (Reguler Pagi + Reguler Malam/Karyawan), mencakup kelas Semester 1, 3, dan 5.

**10 ruangan fisik:** GU 604, GU 701, GU 702, GU 704, GU 705, GU 706, GU 707, GU 805, TA 10.3, TA 11.5A

**102 blok jadwal** (48 pagi + 54 malam), lintas Senin-Jumat. Jam operasional riil: **07.00–23.00**, dengan ketentuan **jeda 17.00–17.10 dianggap ruangan "tutup"** (di luar jam operasional, tidak dievaluasi klasifikasi/okupansi pada rentang ini).

Sesi berstatus "Online" (tanpa ruangan fisik) sudah dikecualikan — tidak relevan untuk analitik ruang fisik.

File data: `rooms_if.csv`, `schedules_if_gabungan.csv`, `calendar_exceptions_ganjil2627.csv` (disertakan terpisah dari dokumen ini). Kalender akademik bersumber dari Kalender Akademik TA 2026/2027 Polibatam — mencakup hari libur (Natal, Tahun Baru, Isra Mi'raj), masa ujian ATS & AAS, dan minggu pengganti, untuk kebutuhan variasi skenario generator dummy (mitigasi HIRARC risiko #2).

## 9. Strategi AI / Analitik — Bertingkat

| Tier | Pendekatan | Prioritas | Fungsi |
|---|---|---|---|
| **Tier 1** | Rule-based / Expert System (IF-THEN, threshold) | **Must Have, Sprint 1** | Klasifikasi status ruangan (FR-05), deterministik, tidak ada training |
| **Tier 2** | ML klasifikasi (Decision Tree dan Logistic Regression dibanding baseline) | **Must Have, sebelum ATS** (satu model: risiko sesi terjadwal kosong) | Memprediksi sesi terjadwal yang berisiko tidak dipakai; dievaluasi dengan confusion matrix, precision, recall, F1, ROC-AUC |
| **Tier 3** | Rekomendasi berbasis templat + hasil Tier 1/2 (FR-10) | **Must Have, Sprint 3** | Narasi kesimpulan dan saran evaluasi pemanfaatan ruang bagi Admin tanpa mengubah jadwal otomatis atau sinkron balik ke Learning |

Tier 2 dibatasi pada satu model klasifikasi agar sesuai lingkup RPP (analisis dan klasifikasi tingkat pemanfaatan ruang dan estimasi statistik efisiensi). Regresi, Isolation Forest, K-Means, scraping, dan dataset publik tidak dikerjakan sebelum ATS. Mao dkk. 2024 dan Aliero dkk. 2022 tetap menjadi rujukan. Tier 3 bukan syarat MVP.

## 10. Model Data (ringkas)

| Tabel | Pemilik | Field Utama |
|---|---|---|
| `admin_accounts` | Laravel | id, nama, email, password_hash |
| `mahasiswa_accounts` | Laravel | id, nim, password_hash (akun dummy simulasi Learning — **baru**, akibat revisi FR-01) |
| `rooms` | Laravel | id, nama_ruangan, kapasitas, lokasi, status (label "Kondisi ruangan", nilai: `tersedia`/`tidak tersedia`, data master) |
| `schedules` | Laravel | id, room_id, hari, jam_mulai, jam_selesai, mata_kuliah (unique index: `room_id`, `hari`, `jam_mulai` — sudah di main lewat PR #57) |
| `threshold_settings` | Laravel | key, value, keterangan (FR-11). Kunci tambahan v1.1: `empty_min_occupied_minutes` (20, disetujui Manajer Proyek 30 Nov 2026) dan `outside_schedule_min_minutes` (30) |
| `calendar_exceptions` | Laravel (seed dari data real) | tanggal_mulai, tanggal_selesai, tipe (`libur`/`ujian`/`kegiatan_khusus`), keterangan |
| `occupancy_logs` | Python | id, room_id, slot_mulai (slot 10 menit), is_occupied, source='dummy'; unik pada room_id + slot_mulai |
| `classification_results` | Python | id, room_id, schedule_id (kosong untuk pemakaian di luar jadwal), tanggal, waktu_mulai, waktu_selesai, status, menit_terjadwal, menit_terpakai, utilisasi_pct (kosong bila menit_terjadwal = 0), rule_id, penjelasan, computed_at; unik pada (`room_id`, `tanggal`, `waktu_mulai`); satu baris per ruang per sesi per tanggal, atau per episode pemakaian di luar jadwal |

Catatan v1.1: utilisasi per periode (hari, minggu, semester berjalan) dihitung saat query dari classification_results. Rincian di docs/DATA_CONTRACT.md (kartu SS1-07).
Catatan v1.2: Dua database terpisah digunakan untuk generator dummy: `smart_space_ai_dev` (seed 1001) dan `smart_space_ai_test` (seed 2002) untuk evaluasi tanpa kebocoran data. `smart_space_test` dipakai terisolasi untuk unit test otomatis. Database aplikasi `smart_space` tidak dipakai generator. Rentang data generator mencakup satu semester penuh (7 Sep 2026 s.d. 22 Jan 2027).

## 11. Risiko Utama (ringkas dari HIRARC)

| Risiko | Tingkat | Mitigasi |
|---|---|---|
| Akurasi rendah akibat variasi data dummy terbatas | Sedang | Pola dummy realistis (jam sibuk/sepi), divalidasi sebelum demo |
| Overfitting pada pola dummy buatan sendiri | Sedang | Variasi skenario, pisah data evaluasi sejak awal (relevan untuk Tier 2) |
| Beban kerja tim (2 orang, 1 semester) | **Tinggi** | Prioritas MVP ketat, fitur Could Have ditunda |
| Data leakage saat evaluasi | Sedang-Tinggi | Split kronologis train/test (khusus Tier 2, belum berlaku untuk Tier 1) |
| ~~Threshold klasifikasi berbasis asumsi sepihak tim~~ | Sedang | **Resolved** — sudah divalidasi manpro (wawancara 5 Okt): lihat FR-11 |
| Keterbatasan data simulasi dan ketergantungan jadwal rilis data riil TU/PENRU TA 2025/2026 | Sedang | Adaptor reprocessing modular ke skema ground truth dengan batas go/no-go **16 Desember 2026**; Plan B tetap merilis dengan dataset simulasi apabila data riil belum tersedia |
| Label berasal dari simulasi buatan sendiri, sehingga model bisa hanya mempelajari aturan generator | Sedang | Baseline wajib, split kronologis, set dev dan test dengan seed terpisah, keterbatasan dinyatakan terbuka di laporan |
| Ruang terjadwal yang kosong lalu dipinjam kegiatan lain lewat TU tampak sebagai terisi dan tidak terdeteksi tanpa data PENRU | Rendah-Sedang | Dicatat sebagai keterbatasan dan disimulasikan di generator; FR-13 (PENRU) dapat memperjelas kelak, tanpa menambah kategori status |

## 12. Tim & Peran

| Nama | Peran praktis (harian) | Peran formal (dokumen Working Agreement) |
|---|---|---|
| Rangga Surya Saputra | Product Owner (praktik), Dev | Development Team |
| Muradika Laksamana Putra | Scrum Master (praktik), Dev | Development Team |
| Yeni Rokhayati, S.Si., M.Sc | Manpro/Klien | Product Owner (formal) |
| Agung Riyadi, S.Si., M.Kom | Dosen Agile | Scrum Master (formal) |

## 13. Pertanyaan Terbuka & Keterbatasan yang Diketahui (v1.3)

1. **Ketersediaan Data Riil TA 2025/2026 (TU & PENRU):** Apabila berkas rekap absensi TU dan peminjaman ruangan PENRU belum diterima hingga **16 Desember 2026**, proyek menjalankan **Plan B** (rilis menggunakan arsitektur modular dengan dataset simulasi). Data riil yang diproses wajib dianonimkan (menghapus NIM dan nama mahasiswa sesuai NFR-04/UU PDP).
2. **Batasan FR-03 dan FR-10:** Impor jadwal resmi menggunakan berkas Excel (`.xlsx`) dan koreksi manual Admin karena API Learning hanya berisi jadwal perkuliahan *online*. Rekomendasi AI (Tier 3 / FR-10) hanya bersifat saran evaluasi bagi Admin, tidak mengubah jadwal otomatis dan tidak menyinkronkan balik ke Learning.
3. **Ambang Batas Klasifikasi (FR-11):** `empty_min_occupied_minutes` disetujui Manajer Proyek menjadi 20 menit pada 30 November 2026; `outside_schedule_min_minutes` tetap 30 menit.
4. **Klarifikasi FR-02:** Penghapusan ruangan ditolak bila memiliki jadwal atau riwayat (`occupancy_logs`, `classification_results`), dan ruangan berkondisi master `tidak tersedia` tetap dicatat pada data master.

## 14. Aturan & Ritme Kerja Tim (Sprint 1)

Berdasarkan arahan matkul Proyek Inovasi Agile Minggu 4-5:

**Git dan Clean Code:**
- Tidak boleh commit langsung ke branch `main`. Setiap kartu backlog dikerjakan di branch terpisah dengan pola nama `feature/kode-backlog-ringkasan`, misalnya `feature/ss1-01-autentikasi-admin`.
- Setiap fitur selesai dibuka sebagai Pull Request, direview oleh pasangan tim (bukan self-merge), minimal 1 approval sebelum merge ke `main`.
- Penamaan variabel, fungsi, dan file mengikuti standar clean code (deskriptif, konsisten), sesuai NFR-07.
- Hindari kode mati (dead code) dan duplikasi sebelum merge.

**Ritme Kerja:**
- Daily Standup Sync berpasangan: progres kemarin, target hari ini, kendala (blockers). Idealnya tiap awal sesi kerja, bukan cuma pas kelas.
- WIP limit: maksimal 1 kartu berstatus In Progress per mahasiswa di Siap PBL. Selesaikan atau pindahkan dulu sebelum menarik kartu baru.
- Status kartu bergerak: Backlog → Sprint Backlog → In Progress → Testing/Ready for Review → Done, konsisten dengan board Siap PBL.

**Pelaporan (Tugas P3):**
- Bukti tangkapan layar minimal 2 Pull Request yang saling direview dan disetujui antar pasangan.
- Riwayat commit harus menunjukkan kontribusi seimbang dari kedua akun anggota tim.
- Status board Siap PBL harus mencerminkan progres aktual sebelum pertemuan Minggu 6.

## 15. Roadmap Tingkat Tinggi 4 Sprint (v1.3, rinci di `docs/ROADMAP.md`)

- **Sprint 1 (Fondasi Web & Data Master):** setup database dan migrasi, autentikasi Admin (`SS1-01`), autentikasi Mahasiswa (`SS1-02`), master ruangan (`SS1-04`), seeder jadwal awal (`SS1-05`), serta pengelolaan jadwal manual oleh Admin (`SS1-06`).
- **Sprint 2 (Inti AI & Analitik):** kontrak data dan migrasi AI (`SS1-07`/`SS2-01`), generator data dummy (`SS1-08`/`SS2-02`), sistem pakar Tier 1 (`SS1-09`/`SS2-03`), utilisasi dan statistik (`SS1-10`/`SS2-04`), FastAPI (`SS1-11`/`SS2-05`), validasi akurasi (`SS1-12`/`SS2-06`), dokumen rancangan AI (`SS1-13`/`SS2-07`), model ML risiko sesi kosong (`SS1-14`/`SS2-08`), dan CI GitHub Actions (`SS2-09`).
- **Sprint 3 (Finalisasi Fitur, Integrasi, & Adaptor Data Riil):** fondasi UI (`SS3-01`), jembatan Laravel-AI (`SS3-02`), dashboard analitik (`SS3-03`), status ruang Mahasiswa (`SS3-04`), insight otomatis Tier 3 (`SS3-05`), pengaturan ambang batas (`SS3-06`), laporan PDF/Excel (`SS3-07`), pengaturan akun Admin (`SS3-12`), simulasi okupansi berjalan (`SS3-13`), detail ruangan dialog (`SS3-14`), impor jadwal `.xlsx` (`SS3-15`), serta adaptor cleaning & reprocessing data riil TA 2025/2026 (TU & PENRU) dengan go/no-go 16 Desember 2026.
- **Sprint 4 (Pengujian Terpadu, Stabilisasi Rilis, & Luaran Akhir):** paket deployment produksi Docker Compose/HTTPS/backup (`SS3-08`), UAT terpadu & audit keamanan kode (`SS3-09`), serta penyelesaian seluruh dokumen luaran RPP (`SS3-10` dan `SS3-11`).

## 16. Riwayat Versi

| Versi | Tanggal | Ringkasan Perubahan |
|---|---|---|
| 1.0 | 9 Okt 2026 | Draf awal PRD Smart Space Analytics Platform |
| 1.1 | 15 Okt 2026 | Kenaikan prioritas Tier 2, penjelasan `rule_id` pada FR-05, penambahan ambang FR-11c/d, dan penyesuaian model data slot 10 menit |
| 1.2 | 18 Okt 2026 | Pemisahan database dev/test (`smart_space_ai_dev`/`smart_space_ai_test`), rentang generator satu semester penuh, dan klarifikasi FR-02 |
| 1.3 | 8 Des 2026 | Transisi sumber data evaluasi AI ke data riil TA 2025/2026 (TU & PENRU) dengan Plan B 16 Des 2026, penetapan impor Excel `.xlsx` untuk FR-03, pembatasan FR-10 sebagai saran evaluasi (Must), serta penyelarasan roadmap 4 sprint |

---
*Dokumen ini dibuat berdasarkan RPP PBLIF3-PD08, Praktikum 3 (FR/NFR/Use Case), hasil bimbingan Manajer Proyek (8 Desember 2026), dan data jadwal real Prodi IF. Diperbarui ke v1.3 pada 8 Desember 2026.*
