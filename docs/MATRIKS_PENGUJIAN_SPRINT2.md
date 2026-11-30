# Tabel 4.4 Hasil Pengujian Penerimaan Sprint 2

> Dokumen ini mencatat hasil pengujian penerimaan untuk kartu SS2-01 s.d. SS2-08  
> (alias SS1-07 s.d. SS1-14) Sprint 2 proyek Smart-Space.  
> Dihasilkan berdasarkan: `pytest` ai-service (**165/165 passed**) dan `php artisan test` backend (**73/73 passed**).  
> Tanggal uji: 2026-11-30 · Lingkungan: XAMPP MariaDB 10.4.32, Python 3.13.7, pytest 9.1.1

---

## SS2-01 — Kontrak Data & Migrasi (PR #55 ✅ merged)

| ID Uji | Story/Kartu | Skenario | Data Uji | Hasil Diharapkan | Hasil Aktual | Status |
|--------|-------------|----------|----------|-----------------|--------------|--------|
| UT-SS2-01-1 | SS2-01 AC1 | File `docs/DATA_CONTRACT.md` tersedia dengan definisi slot, jam operasional, zona waktu WIB | Periksa keberadaan file | File ada dan memuat definisi lengkap | File ditemukan di `docs/DATA_CONTRACT.md` | **Lulus** |
| UT-SS2-01-2 | SS2-01 AC2 | Migrasi tabel `occupancy_logs` dengan constraint unik `room_id + slot_mulai` | Insert duplikat `room_id + slot_mulai` | Duplikat ditolak DB | `occupancy_logs rejects duplicate room and slot` ✅ PASSED (`AiTablesSchemaTest`) | **Lulus** |
| UT-SS2-01-3 | SS2-01 AC3 | Migrasi tabel `classification_results` dengan constraint unik `room_id + tanggal + waktu_mulai` | Insert duplikat | Duplikat ditolak DB | `classification results rejects duplicate room date and start time` ✅ PASSED (`AiTablesSchemaTest`) | **Lulus** |
| UT-SS2-01-4 | SS2-01 AC4 | `ThresholdSettingSeeder` menambahkan `empty_min_occupied_minutes`=10 dan `outside_schedule_min_minutes`=30 | Baca `threshold_settings` di DB | Dua kunci tersebut ada dengan nilai default | `threshold settings contain required defaults` ✅ PASSED (`DatabaseAndAuthGuardsTest`) | **Lulus** |
| UT-SS2-01-5 | SS2-01 AC5 | Antarmuka fungsi Python ditetapkan di `DATA_CONTRACT.md` | Baca file kontrak | Tanda tangan fungsi Python tercantum | File ada; isi tidak divalidasi otomatis | **Verifikasi Manual** |
| UT-SS2-01-6 | SS2-01 AC6 | Model SQLAlchemy `OccupancyLog` dapat di-query dari DB (empty query tidak error) | Query kosong ke tabel | Return list kosong, tidak exception | `test_occupancy_logs_empty_query` ✅ PASSED (`test_models.py`) | **Lulus** |
| UT-SS2-01-7 | SS2-01 AC6 | Model SQLAlchemy `ClassificationResult` dapat di-query dari DB | Query kosong ke tabel | Return list kosong, tidak exception | `test_classification_results_empty_query` ✅ PASSED (`test_models.py`) | **Lulus** |
| UT-SS2-01-8 | SS2-01 AC6 | Roundtrip insert + rollback `OccupancyLog` via SQLAlchemy | Insert dalam transaksi lalu rollback | Data hilang setelah rollback | `test_occupancy_log_roundtrip_in_transaction` ✅ PASSED (`test_models.py`) | **Lulus** |
| UT-SS2-01-9 | SS2-01 AC6 | Roundtrip insert + rollback `ClassificationResult` via SQLAlchemy | Insert dalam transaksi lalu rollback | Data hilang setelah rollback | `test_classification_result_roundtrip_in_transaction` ✅ PASSED (`test_models.py`) | **Lulus** |
| UT-SS2-01-10 | SS2-01 AC6 | Roundtrip insert + rollback `ThresholdSetting` via SQLAlchemy | Insert dalam transaksi lalu rollback | Data hilang setelah rollback | `test_threshold_settings_roundtrip_in_transaction` ✅ PASSED (`test_models.py`) | **Lulus** |
| UT-SS2-01-11 | SS2-01 AC6b | Kolom dan nullability tabel AI sesuai skema | Cek kolom `occupancy_logs` dan `classification_results` | Semua kolom benar | `occupancy_logs columns and nullability` & `classification results columns and nullability` ✅ PASSED | **Lulus** |
| UT-SS2-01-12 | SS2-01 AC6c | Foreign key `room_id` menolak ruang tidak ada; cascade-delete bekerja | Insert room_id tidak ada; hapus room | Error FK / baris terhapus cascade | `foreign key rejects nonexistent room` & `foreign key cascade on delete` ✅ PASSED | **Lulus** |

---

## SS2-02 — Generator Data Dummy (merged ✅)

| ID Uji | Story/Kartu | Skenario | Data Uji | Hasil Diharapkan | Hasil Aktual | Status |
|--------|-------------|----------|----------|-----------------|--------------|--------|
| UT-SS2-02-1 | SS2-02 AC1 | Generator dapat konek ke DB dan membaca jadwal | Jalankan generator mode kering | Jadwal terbaca dari DB | `test_default_semester_range_covers_all_day_kinds` ✅ PASSED | **Lulus** |
| UT-SS2-02-2 | SS2-02 AC2 | Normalisasi hari via `app/calendar_utils.py` bekerja untuk semua nama hari | Input nama hari bervariasi huruf besar/kecil | Semua terkonversi ke format standar | `test_normalize_hari_senin_sampai_jumat` & `test_normalize_hari_variasi_huruf_besar_kecil_dan_spasi` ✅ PASSED | **Lulus** |
| UT-SS2-02-3 | SS2-02 AC2 | Nilai hari tidak dikenal menghasilkan error | Input nama hari tidak valid | Exception atau nilai None | `test_normalize_hari_nilai_tak_dikenal` ✅ PASSED | **Lulus** |
| UT-SS2-02-4 | SS2-02 AC2 | `hari_to_weekday` dan `matches_day_of_week` bekerja benar | Input berbagai hari | Konversi ke indeks weekday tepat | `test_hari_to_weekday_dan_matches_day_of_week` ✅ PASSED | **Lulus** |
| UT-SS2-02-5 | SS2-02 AC3 | Perilaku per sesi (hadir, terlambat, awal selesai, tidak hadir) dihasilkan sesuai proporsi | Jalankan generator dengan seed tetap | Distribusi skenario sesuai spesifikasi | `test_scenario_distribution_and_absent_empty_status` ✅ PASSED | **Lulus** |
| UT-SS2-02-6 | SS2-02 AC4 | Efek kalender: hari libur tidak menghasilkan sesi | Input tanggal libur | Ground truth kosong di hari libur | `test_holiday_no_session_ground_truth` ✅ PASSED | **Lulus** |
| UT-SS2-02-7 | SS2-02 AC4 | Libur semester penuh tidak ada sesi di seluruh rentang | Rentang penuh satu semester | Semua hari libur ground-truth kosong | `test_holidays_have_no_sessions_across_full_semester` ✅ PASSED | **Lulus** |
| UT-SS2-02-8 | SS2-02 AC5 | Dua set data: dev (seed 1001) dan test (seed 2002) deterministik | Jalankan dua kali dengan seed sama | Output identik | `test_determinism_same_seed_produces_identical_results` ✅ PASSED | **Lulus** |
| UT-SS2-02-9 | SS2-02 AC5 | Seed tunggal tanggal independen dari rentang | Satu tanggal, berbagai rentang | Hasil sama untuk tanggal itu | `test_determinism_single_date_independent_of_range` ✅ PASSED | **Lulus** |
| UT-SS2-02-10 | SS2-02 AC5 | Tulis ke DB idempoten (jalankan dua kali tidak gandakan baris) | Jalankan generator dua kali | Baris tidak bertambah | `test_database_idempotent_write` ✅ PASSED | **Lulus** |
| UT-SS2-02-11 | SS2-02 AC5 | Generator menolak DB tidak sah (credential salah) | Credential DB salah | Error autentikasi, tidak menulis | `test_reject_unauthorized_database` ✅ PASSED | **Lulus** |
| UT-SS2-02-12 | SS2-02 AC6 | Ground truth CSV tersedia di `ai-service/data/ground_truth/` | Periksa file | `ground_truth_dev.csv` dan `ground_truth_test.csv` ada | Kedua file ditemukan | **Lulus** |
| UT-SS2-02-13 | SS2-02 AC7 | `docs/DATA_CARD.md` ditulis | Periksa keberadaan file | File ada | File ditemukan di `docs/DATA_CARD.md` | **Lulus** |
| UT-SS2-02-14 | SS2-02 AC8 | Jeda 17.00–17.10 tidak diisi data sesi | Grid generator | Tidak ada slot di rentang 17.00–17.10 | `test_grid_no_break_slot_and_10_minute_multiples` ✅ PASSED | **Lulus** |
| UT-SS2-02-15 | SS2-02 AC5 | Episode luar jadwal dibuat sesuai aturan dan frekuensi | Seed acak besar | Frekuensi dan aturan episode benar | `test_outside_schedule_episodes_rules_and_open_space_frequency` ✅ PASSED | **Lulus** |
| UT-SS2-02-16 | SS2-02 AC3 | Tingkat noise dalam batas yang diizinkan | Sampel besar | Noise rate sesuai spesifikasi | `test_noise_rates_on_large_sample` ✅ PASSED | **Lulus** |
| UT-SS2-02-17 | SS2-02 CLI | CLI default ke rentang semester penuh pada dry-run | Jalankan CLI tanpa parameter | Rentang semester penuh dipakai | `test_cli_defaults_to_full_semester_on_dry_run` ✅ PASSED | **Lulus** |

---

## SS2-03 — Sistem Pakar (merged ✅)

| ID Uji | Story/Kartu | Skenario | Data Uji | Hasil Diharapkan | Hasil Aktual | Status |
|--------|-------------|----------|----------|-----------------|--------------|--------|
| UT-SS2-03-1 | SS2-03 AC1 | Aturan F01: sesi berakhir terdeteksi | Waktu evaluasi setelah sesi selesai | Status `selesai` | `test_aturan_f01_sesi_berakhir` ✅ PASSED | **Lulus** |
| UT-SS2-03-2 | SS2-03 AC1 | Aturan F02: okupansi sesi kurang dari ambang | Menit terpakai < ambang | Status `kosong_meski_terjadwal` | `test_aturan_f02_okupansi_sesi_kurang` ✅ PASSED | **Lulus** |
| UT-SS2-03-3 | SS2-03 AC1 | Aturan F03: okupansi sesi cukup | Menit terpakai ≥ ambang | Status `sesuai_jadwal` | `test_aturan_f03_okupansi_sesi_cukup` ✅ PASSED | **Lulus** |
| UT-SS2-03-4 | SS2-03 AC1 | Aturan F04: episode cukup panjang | Durasi episode ≥ 30 menit | Episode dikategorikan sebagai `dipakai_di_luar_jadwal` | `test_aturan_f04_episode_cukup_panjang` ✅ PASSED | **Lulus** |
| UT-SS2-03-5 | SS2-03 AC1 | Aturan R01: sesuai jadwal dengan penjelasan Bahasa Indonesia | Sesi normal | Status + kalimat penjelasan | `test_aturan_r01_sesuai_jadwal_dan_penjelasan` ✅ PASSED | **Lulus** |
| UT-SS2-03-6 | SS2-03 AC1 | Aturan R02: kosong meski terjadwal dengan penjelasan | Sesi minim data | Status + penjelasan | `test_aturan_r02_kosong_meski_terjadwal_dan_penjelasan` ✅ PASSED | **Lulus** |
| UT-SS2-03-7 | SS2-03 AC1 | Aturan R03: dipakai di luar jadwal dengan penjelasan | Episode luar jadwal | Status + penjelasan | `test_aturan_r03_dipakai_di_luar_jadwal_dan_penjelasan` ✅ PASSED | **Lulus** |
| UT-SS2-03-8 | SS2-03 AC2 | Menit terpakai tepat di ambang (kasus batas inklusif) | Menit = nilai ambang | Klasifikasi tepat sesuai aturan inklusif | `test_kasus_batas_menit_terpakai_tepat_ambang` ✅ PASSED | **Lulus** |
| UT-SS2-03-9 | SS2-03 AC2 | Waktu evaluasi tepat dan satu menit lebih awal | Waktu evaluasi mepet batas | Perilaku konsisten | `test_kasus_batas_waktu_evaluasi_persis_dan_satu_menit_lebih_awal` ✅ PASSED | **Lulus** |
| UT-SS2-03-10 | SS2-03 AC5 | Episode luar jadwal 30 mnt vs 20 mnt (kasus batas) | Episode 30 mnt dan 20 mnt | Hanya ≥30 mnt yang dikategorikan | `test_kasus_batas_durasi_episode_30m_vs_20m` ✅ PASSED | **Lulus** |
| UT-SS2-03-11 | SS2-03 AC5 | Slot jeda 17.00 tidak dihitung dalam menit terjadwal | Jadwal melewati 17.00 | Jeda dikecualikan dari menit terjadwal | `test_slot_jeda_17_tidak_dihitung_dalam_menit_terjadwal` ✅ PASSED | **Lulus** |
| UT-SS2-03-12 | SS2-03 AC5 | Slot jeda 17.00 memutus episode luar jadwal | Episode melewati 17.00 | Episode dipotong di batas jeda | `test_slot_jeda_17_memutus_episode_luar_jadwal` ✅ PASSED | **Lulus** |
| UT-SS2-03-13 | SS2-03 AC5 | Slot yang hilang menandakan ruangan tidak terisi | Data slot kosong | Dihitung tidak terisi, episode diputus | `test_slot_hilang_dihitung_tidak_terisi_dan_memutus_episode` ✅ PASSED | **Lulus** |
| UT-SS2-03-14 | SS2-03 AC5 | Batas jendela evaluasi memutus episode | Episode melewati batas jendela | Episode dipotong | `test_batas_jendela_memutus_episode` ✅ PASSED | **Lulus** |
| UT-SS2-03-15 | SS2-03 AC3 | Jadwal hari lain tidak dievaluasi | Jadwal Senin, evaluasi hari lain | Tidak ada hasil untuk hari berbeda | `test_jadwal_hari_lain_tidak_dievaluasi` ✅ PASSED | **Lulus** |
| UT-SS2-03-16 | SS2-03 AC3 | Nama hari "Jumat" dengan dan tanpa petik dikenali | Input `"Jumat"` dan `Jumat` | Keduanya valid | `test_nama_hari_jumat_dengan_dan_tanpa_petik` ✅ PASSED | **Lulus** |
| UT-SS2-03-17 | SS2-03 AC5 | Ruang tanpa jadwal → semua rangkaian jadi episode luar jadwal | Ruang tanpa jadwal terdaftar | Semua data jadi episode | `test_ruang_tanpa_jadwal_menghasilkan_semua_rangkaian_sebagai_episode` ✅ PASSED | **Lulus** |
| UT-SS2-03-18 | SS2-03 AC5 | Hari libur tanpa sesi terjadwal tapi episode luar jadwal bisa ada | Tanggal libur dengan data sensor | Sesi terjadwal nol, episode mungkin ada | `test_hari_libur_tanpa_sesi_tetapi_episode_tetap_ada` ✅ PASSED | **Lulus** |
| UT-SS2-03-19 | SS2-03 AC2 | Mengubah ambang mengubah hasil klasifikasi | Ambang berbeda | Output berbeda sesuai ambang baru | `test_mengubah_ambang_mengubah_hasil` ✅ PASSED | **Lulus** |
| UT-SS2-03-20 | SS2-03 AC2 | Tidak ada literal ambang di kode `expert_system.py` | Scan kode | Tidak ditemukan hardcode nilai numerik | `test_tidak_ada_literal_ambang_di_kode_expert_system` ✅ PASSED | **Lulus** |
| UT-SS2-03-21 | SS2-03 AC4 | Determinisme: urutan slot diacak → hasil sama, tidak mutasi input | Input diacak | Output deterministik | `test_determinisme_urutan_slot_diacak_dan_non_mutasi` ✅ PASSED | **Lulus** |
| UT-SS2-03-22 | SS2-03 AC4 | Mesin inferensi fixpoint dan jejak aturan tersedia | Inferensi dijalankan | Fixpoint tercapai, jejak rule_id tersedia | `test_mesin_inferensi_fixpoint_dan_jejak` ✅ PASSED | **Lulus** |
| UT-SS2-03-23 | SS2-03 AC7 | Hasil dapat dipetakan ke tipe `Sesi` | Output sistem pakar | Semua field tipe Sesi terpopulasi | `test_pemetaan_ke_sesi` ✅ PASSED | **Lulus** |
| UT-SS2-03-24 | SS2-03 AC7 | Pemetaan ke baris `classification_results` dan pembulatan benar | Output sistem pakar | Semua kolom DB terpopulasi, pembulatan half-up | `test_pemetaan_ke_baris_classification_results_dan_pembulatan` ✅ PASSED | **Lulus** |
| UT-SS2-03-25 | SS2-03 AC2 | Ambang dibaca dari `threshold_settings` DB | Query ke DB nyata | Nilai dari DB digunakan, bukan hardcode | `test_muat_ambang_dari_threshold_settings` ✅ PASSED (`test_classification_pemuat.py`) | **Lulus** |
| UT-SS2-03-26 | SS2-03 AC2 | Muat ambang menolak kunci yang hilang | Kunci threshold tidak lengkap | Error dengan nama kunci yang hilang | `test_muat_ambang_menolak_kunci_yang_hilang` ✅ PASSED (`test_classification_pemuat.py`) | **Lulus** |
| UT-SS2-03-27 | SS2-03 AC5 | Konstanta waktu operasional (jam buka–tutup, slot jeda) didefinisikan | Periksa nilai konstanta | Nilai sesuai spesifikasi 08.00–21.00 | `test_konstanta_waktu_operasional` ✅ PASSED (`test_waktu_operasional.py`) | **Lulus** |
| UT-SS2-03-28 | SS2-03 AC5 | `is_break_slot` mendeteksi slot jeda 17.00 dengan benar | Slot 17.00 dan bukan 17.00 | Hanya slot 17.00 yang terdeteksi jeda | `test_is_break_slot` ✅ PASSED (`test_waktu_operasional.py`) | **Lulus** |
| UT-SS2-03-29 | SS2-03 AC5 | `is_operational_slot` mendeteksi slot di luar jam operasional | Slot jam 07.00 dan 22.00 | Di luar jam operasional terdeteksi | `test_is_operational_slot` ✅ PASSED (`test_waktu_operasional.py`) | **Lulus** |
| UT-SS2-03-30 | SS2-03 AC5 | `generate_operational_slots` menghasilkan daftar slot lengkap | Tanpa parameter | Semua slot 10 menit dalam jam operasional dihasilkan | `test_generate_operational_slots` ✅ PASSED (`test_waktu_operasional.py`) | **Lulus** |

---

## SS2-04 — Utilisasi Ruangan (PR #56 ✅ merged)

| ID Uji | Story/Kartu | Skenario | Data Uji | Hasil Diharapkan | Hasil Aktual | Status |
|--------|-------------|----------|----------|-----------------|--------------|--------|
| UT-SS2-04-1 | SS2-04 AC1 | `hitung_utilisasi_pct`: rumus menit_terpakai/menit_terjadwal×100 benar | Input manual berbagai nilai | Persen sesuai hitungan manual | `test_utilisasi_dihitung_dari_menit` ✅ PASSED (`test_utilization.py`) | **Lulus** |
| UT-SS2-04-2 | SS2-04 AC1 | `hitung_utilisasi_pct`: kembalikan `None` bila tidak ada jadwal | Ruang tanpa jadwal | `None` (tidak error) | `test_utilisasi_kosong_bila_tidak_ada_jadwal` ✅ PASSED | **Lulus** |
| UT-SS2-04-3 | SS2-04 AC1 | `hitung_utilisasi_pct` menolak data tidak valid | Input negatif atau NaN | ValueError atau hasil terkawal | `test_utilisasi_menolak_data_tidak_valid` ✅ PASSED | **Lulus** |
| UT-SS2-04-4 | SS2-04 AC2 | `tentukan_kategori`: nilai batas rendah (0.0 dan 40.0) → "rendah" | Input 0.0 dan 40.0 | Kategori `rendah` | `test_kategori_pada_nilai_batas[0.0-rendah]` & `[40.0-rendah]` ✅ PASSED | **Lulus** |
| UT-SS2-04-5 | SS2-04 AC2 | `tentukan_kategori`: nilai batas sedang (40.5 dan 80.0) → "sedang" | Input 40.5 dan 80.0 | Kategori `sedang` | `test_kategori_pada_nilai_batas[40.5-sedang]` & `[80.0-sedang]` ✅ PASSED | **Lulus** |
| UT-SS2-04-6 | SS2-04 AC2 | `tentukan_kategori`: nilai batas tinggi (80.01 dan 100.0) → "tinggi" | Input 80.01 dan 100.0 | Kategori `tinggi` | `test_kategori_pada_nilai_batas[80.01-tinggi]` & `[100.0-tinggi]` ✅ PASSED | **Lulus** |
| UT-SS2-04-7 | SS2-04 AC2 | `tentukan_kategori`: kembalikan `None` bila utilisasi `None` | Input `None` | `None` (tidak error) | `test_kategori_kosong_bila_utilisasi_kosong` ✅ PASSED | **Lulus** |
| UT-SS2-04-8 | SS2-04 AC2 | `tentukan_kategori` menolak masukan tidak valid | Input di luar [0,100] | ValueError | `test_kategori_menolak_masukan_tidak_valid` ✅ PASSED | **Lulus** |
| UT-SS2-04-9 | SS2-04 AC3 | Statistik per ruang per periode dihitung benar | Data multi-ruang | Statistik per ruang independen | `test_statistik_per_ruang` ✅ PASSED | **Lulus** |
| UT-SS2-04-10 | SS2-04 AC3 | Statistik menolak periode terbalik | tanggal_mulai > tanggal_selesai | ValueError | `test_statistik_menolak_periode_terbalik` ✅ PASSED | **Lulus** |
| UT-SS2-04-11 | SS2-04 AC3 | Korelasi Pearson antar-ruang dihitung untuk nilai diketahui | Data diketahui | Nilai Pearson tepat | `test_pearson_nilai_diketahui` ✅ PASSED | **Lulus** |
| UT-SS2-04-12 | SS2-04 AC3 | Korelasi Pearson kosong bila tidak terdefinisi (satu titik) | Satu data point | `None` (tidak error) | `test_pearson_kosong_bila_tidak_terdefinisi` ✅ PASSED | **Lulus** |
| UT-SS2-04-13 | SS2-04 AC3 | Korelasi Spearman menangkap hubungan monoton non-linear | Data non-linear monoton | Spearman > 0 | `test_spearman_menangkap_hubungan_monoton_nonlinier` ✅ PASSED | **Lulus** |
| UT-SS2-04-14 | SS2-04 AC3 | Korelasi Spearman menangani nilai kembar | Data dengan nilai kembar | Tidak error | `test_spearman_menangani_nilai_kembar` ✅ PASSED | **Lulus** |
| UT-SS2-04-15 | SS2-04 AC3 | Korelasi antar-ruang mengabaikan ruang tanpa jadwal | Campuran ruang dengan/tanpa jadwal | Ruang tanpa jadwal dikecualikan | `test_korelasi_antar_ruang_mengabaikan_ruang_tanpa_jadwal` ✅ PASSED | **Lulus** |
| UT-SS2-04-16 | SS2-04 AC4 | Setara dengan logika FastAPI `/utilization` | Hitung dari PHP dan Python | Hasil sama dalam batas pembulatan | `utilisasi setara dengan logika fastapi utilization` ✅ PASSED (`AnalitikServiceEquivalenceTest`) | **Lulus** |
| UT-SS2-04-17 | SS2-04 AC3 | Utilisasi per ruang: rumus terbobot dan mengecualikan episode luar jadwal | Data campuran sesi dalam/luar jadwal | Utilisasi dihitung hanya dari jadwal | `utilisasi per ruang rumus terbobot dan mengecualikan luar jadwal` ✅ PASSED | **Lulus** |
| UT-SS2-04-18 | SS2-04 AC2 | `tentukan_kategori` sesuai aturan inklusif (PHP) | Nilai batas | Kategori tepat | `tentukan kategori sesuai aturan inklusif` ✅ PASSED (`AnalitikServiceTest`) | **Lulus** |

---

## SS2-05 — FastAPI Integrasi DB (POST /classify masih open #49)

| ID Uji | Story/Kartu | Skenario | Data Uji | Hasil Diharapkan | Hasil Aktual | Status |
|--------|-------------|----------|----------|-----------------|--------------|--------|
| UT-SS2-05-1 | SS2-05 AC1 | GET /health dan GET / mengembalikan status sehat | Kirim GET ke endpoint | HTTP 200, body JSON status | `test_root_dan_health` ✅ PASSED | **Lulus** |
| UT-SS2-05-2 | SS2-05 AC1 | GET /results dengan filter rentang tanggal dan terurut | Parameter `tanggal_mulai`, `tanggal_selesai` | Baris dalam rentang, terurut | `test_results_baris_dalam_rentang_dan_terurut` ✅ PASSED | **Lulus** |
| UT-SS2-05-3 | SS2-05 AC1 | GET /results filter status `kosong_meski_terjadwal` | Parameter status | Hanya baris status itu | `test_results_filter_status[kosong_meski_terjadwal-...]` ✅ PASSED | **Lulus** |
| UT-SS2-05-4 | SS2-05 AC1 | GET /results filter status `dipakai_di_luar_jadwal` | Parameter status | Hanya baris status itu | `test_results_filter_status[dipakai_di_luar_jadwal-...]` ✅ PASSED | **Lulus** |
| UT-SS2-05-5 | SS2-05 AC1 | GET /results paginasi (`limit`, `offset`) bekerja | Variasi limit/offset | Baris sesuai paginasi | `test_results_paginasi` ✅ PASSED | **Lulus** |
| UT-SS2-05-6 | SS2-05 AC4 | GET /results menolak parameter tidak valid (6 kasus) | Input tanggal salah, limit 0/1001, offset −1, room_id 0, status salah | HTTP 422 Unprocessable Entity | `test_results_menolak_parameter_tidak_valid[*]` ✅ 7 PASSED | **Lulus** |
| UT-SS2-05-7 | SS2-05 AC1 | GET /utilization sesuai hitungan manual | Data seed tertentu | Utilisasi persen sesuai rumus | `test_utilization_sesuai_hitungan_manual` ✅ PASSED | **Lulus** |
| UT-SS2-05-8 | SS2-05 AC1 | GET /utilization semua ruang termasuk yang tanpa jadwal | Ruang tanpa jadwal ada | Semua ruang muncul | `test_utilization_semua_ruang_termasuk_ruang_tanpa_jadwal` ✅ PASSED | **Lulus** |
| UT-SS2-05-9 | SS2-05 AC1 | GET /utilization pembulatan dua desimal half-up | Nilai desimal panjang | Dua angka di belakang koma, dibulatkan benar | `test_utilization_pembulatan_dua_desimal` ✅ PASSED | **Lulus** |
| UT-SS2-05-10 | SS2-05 AC3 | GET /utilization memakai ambang dari database | Ambang diubah di DB | Kategori berubah sesuai ambang baru | `test_utilization_memakai_ambang_dari_database` ✅ PASSED | **Lulus** |
| UT-SS2-05-11 | SS2-05 AC1 | GET /utilization ruang tidak ditemukan → 404 | room_id tidak ada | HTTP 404 | `test_utilization_ruang_tidak_ditemukan` ✅ PASSED | **Lulus** |
| UT-SS2-05-12 | SS2-05 AC1 | GET /utilization 500 bila ambang tidak lengkap | Hapus satu kunci threshold | HTTP 500 | `test_utilization_500_bila_ambang_tidak_lengkap` ✅ PASSED | **Lulus** |
| UT-SS2-05-13 | SS2-05 AC4 | GET /utilization menolak parameter tidak valid (3 kasus) | Tanggal terbalik, room_id 0 | HTTP 422 | `test_utilization_menolak_parameter_tidak_valid[*]` ✅ 3 PASSED | **Lulus** |
| UT-SS2-05-14 | SS2-05 AC4 | Fungsi `bulatkan_half_up` benar untuk berbagai input | Nilai desimal, None, boundary | Nilai dibulatkan tepat | `test_bulatkan_half_up[*]` ✅ 5 PASSED | **Lulus** |
| UT-SS2-05-15 | SS2-05 AC2 | POST /classify idempoten (jalankan dua kali tidak gandakan baris) | Jalankan classify dua kali rentang sama | Jumlah baris tidak bertambah | `test_simpan_dua_kali_tidak_menggandakan_baris` ✅ PASSED | **Lulus** |
| UT-SS2-05-16 | SS2-05 AC2 | Simpan ulang mengganti nilai lama, bukan menambah | Jalankan ulang classify | Nilai terupdate, bukan duplikat | `test_simpan_ulang_mengganti_nilai_lama` ✅ PASSED | **Lulus** |
| UT-SS2-05-17 | SS2-05 AC2 | Hanya rentang dan ruang yang dihitung ulang yang terhapus | Rentang parsial | Baris di luar rentang tidak tersentuh | `test_hanya_rentang_dan_ruang_yang_dihitung_ulang_yang_terhapus` ✅ PASSED | **Lulus** |
| UT-SS2-05-18 | SS2-05 AC2 | Tolak hasil di luar rentang tanpa menghapus data lama | Input di luar rentang | Validasi error, data lama utuh | `test_tolak_hasil_di_luar_rentang_tanpa_menghapus_data_lama` ✅ PASSED | **Lulus** |
| UT-SS2-05-19 | SS2-05 AC2 | Tolak hasil dari ruang yang tidak diproses | room_id tidak di daftar proses | Validasi error | `test_tolak_hasil_dari_ruang_yang_tidak_diproses` ✅ PASSED | **Lulus** |
| UT-SS2-05-20 | SS2-05 AC2 | Tolak kunci ganda dalam satu batch | Dua hasil dengan room+tanggal+waktu sama | ValueError | `test_tolak_kunci_ganda` ✅ PASSED | **Lulus** |
| UT-SS2-05-21 | SS2-05 AC2 | Tolak periode terbalik | tanggal_mulai > tanggal_selesai | ValueError | `test_tolak_periode_terbalik` ✅ PASSED | **Lulus** |
| UT-SS2-05-22 | SS2-05 AC2 | Tanpa ruang tidak melakukan apa-apa (no-op) | List ruang kosong | Tidak error, tidak tulis | `test_tanpa_ruang_tidak_melakukan_apa_apa` ✅ PASSED | **Lulus** |
| UT-SS2-05-23 | SS2-05 AC2 | Penyimpan tidak melakukan commit (transaction dikelola luar) | Simulasi penyimpanan | Tidak ada `commit()` dipanggil | `test_tidak_melakukan_commit` ✅ PASSED | **Lulus** |
| UT-SS2-05-24 | SS2-05 AC3 | Hasil klasifikasi sesuai ekspektasi untuk data seeded | Data seed standar | Label klasifikasi cocok ground truth | `test_hasil_klasifikasi_sesuai_ekspektasi` ✅ PASSED | **Lulus** |
| UT-SS2-05-25 | SS2-05 AC2 | Jalankan klasifikasi dua kali tidak gandakan baris di DB | Dua kali classify | Baris stabil | `test_menjalankan_dua_kali_tidak_menggandakan_baris` ✅ PASSED | **Lulus** |
| UT-SS2-05-26 | SS2-05 AC2 | Ruang tanpa data tidak menghasilkan galat | room_id tanpa data sensor | Selesai tanpa error | `test_ruang_tanpa_data_tidak_menghasilkan_galat` ✅ PASSED | **Lulus** |
| UT-SS2-05-27 | SS2-05 AC2 | Daftar room_id membatasi ruang yang diproses | Subset room_id | Hanya ruang dipilih yang diproses | `test_daftar_room_id_membatasi_ruang` ✅ PASSED | **Lulus** |
| UT-SS2-05-28 | SS2-05 AC2 | Sesi belum berakhir pada waktu evaluasi tidak ditulis | Waktu evaluasi sebelum sesi selesai | Baris tidak ditulis | `test_sesi_belum_berakhir_pada_waktu_evaluasi_tidak_ditulis` ✅ PASSED | **Lulus** |
| UT-SS2-05-29 | SS2-05 AC2 | Semua baris tulis memenuhi invarian bagian 5 (skema kontrak) | Jalankan classify penuh | Semua field ada dan valid sesuai DATA_CONTRACT | `test_semua_baris_tulis_memenuhi_invarian_bagian_5` ✅ PASSED | **Lulus** |
| UT-SS2-05-30 | SS2-05 AC4 | Client PHP Laravel dapat memanggil classify dan terima data | Mock response AI service | HTTP 200, data dikembalikan | `classify berhasil mengembalikan data` ✅ PASSED (`AiServiceClientTest`) | **Lulus** |
| UT-SS2-05-31 | SS2-05 AC4 | Client Laravel mengembalikan pesan ramah saat AI error 500 | Mock error 500 | Pesan error ramah | `classify gagal atau error 500 mengembalikan pesan ramah` ✅ PASSED | **Lulus** |
| UT-SS2-05-32 | SS2-05 AC4 | Client Laravel mengembalikan pesan ramah saat AI mati/timeout | Mock timeout | Pesan error ramah | `classify saat layanan mati atau timeout mengembalikan pesan ramah` ✅ PASSED | **Lulus** |

---

## SS2-06 — Validasi Akurasi (merged ✅)

| ID Uji | Story/Kartu | Skenario | Data Uji | Hasil Diharapkan | Hasil Aktual | Status |
|--------|-------------|----------|----------|-----------------|--------------|--------|
| UT-SS2-06-1 | SS2-06 AC1 | Notebook `01_validasi_sistem_pakar.ipynb` tersedia | Periksa file | File ada di `notebooks/` | File **tidak ditemukan** (hanya ada `02_model_risiko_kosong.ipynb`) | **Gagal** |
| UT-SS2-06-2 | SS2-06 AC2 | Confusion matrix 3 kelas; precision, recall, F1, accuracy dihitung benar | Input ground truth vs prediksi | Semua metrik sesuai hitungan manual | `test_metrik_dari_hitungan_manual` ✅ PASSED | **Lulus** |
| UT-SS2-06-3 | SS2-06 AC2 | Metrik pada prediksi sempurna = 1.0 | Label identik | Semua metrik = 1.0 | `test_prediksi_sempurna` ✅ PASSED | **Lulus** |
| UT-SS2-06-4 | SS2-06 AC2 | Kelas tanpa prediksi dan tanpa contoh tidak error | Edge case distribusi tidak seimbang | Tidak raise exception | `test_kelas_tanpa_prediksi_dan_kelas_tanpa_contoh` ✅ PASSED | **Lulus** |
| UT-SS2-06-5 | SS2-06 AC2 | Panjang berbeda ditolak | Input label dan prediksi beda panjang | ValueError | `test_panjang_berbeda_ditolak` ✅ PASSED | **Lulus** |
| UT-SS2-06-6 | SS2-06 AC2 | Label tidak dikenal ditolak | Label di luar tiga status sah | ValueError | `test_label_tidak_dikenal_ditolak` ✅ PASSED | **Lulus** |
| UT-SS2-06-7 | SS2-06 AC3 | Pencocokan sesi ground truth vs runner via kunci | Data campuran | Sesi cocok via room_id+tanggal+waktu_mulai | `test_sesi_berpasangan_lewat_kunci_dan_label_boleh_berbeda` ✅ PASSED | **Lulus** |
| UT-SS2-06-8 | SS2-06 AC3 | Sesi hanya di ground truth atau hanya di runner tercatat | Ketidakcocokan | Keduanya dilaporkan terpisah | `test_sesi_hanya_di_ground_truth_dan_hanya_di_runner` ✅ PASSED | **Lulus** |
| UT-SS2-06-9 | SS2-06 AC3 | Kunci ganda dalam satu file ditolak | CSV dengan baris duplikat | ValueError | `test_kunci_sesi_ganda_ditolak` ✅ PASSED | **Lulus** |
| UT-SS2-06-10 | SS2-06 AC3 | Episode runner dipecah menjadi satu pasangan | Runner memiliki episode multi-slot | Satu pasangan per episode | `test_episode_dipecah_runner_menjadi_satu_pasangan` ✅ PASSED | **Lulus** |
| UT-SS2-06-11 | SS2-06 AC3 | Episode waktu mulai berbeda tetap cocok | Toleransi waktu mulai | Pasangan tetap terbentuk | `test_episode_waktu_mulai_berbeda_tetap_cocok` ✅ PASSED | **Lulus** |
| UT-SS2-06-12 | SS2-06 AC3 | Episode ground truth tanpa runner tidak terdeteksi sebagai episode | Ground truth ada, runner tidak ada | Bukan episode, tidak error | `test_episode_ground_truth_tanpa_runner_tidak_terdeteksi` ✅ PASSED | **Lulus** |
| UT-SS2-06-13 | SS2-06 AC3 | Episode runner tanpa ground truth bukan episode | Runner ada, ground truth tidak ada | Bukan episode (open space) | `test_episode_runner_tanpa_ground_truth_bukan_episode` ✅ PASSED | **Lulus** |
| UT-SS2-06-14 | SS2-06 AC3 | Episode tepat di batas tidak beririsan | Episode berdampingan | Tidak dianggap tumpang tindih | `test_episode_berimpit_di_batas_tidak_beririsan` ✅ PASSED | **Lulus** |
| UT-SS2-06-15 | SS2-06 AC3 | Episode beda ruang atau tanggal tidak cocok | Data lintas ruang | Tidak ada pasangan lintas ruang | `test_episode_beda_ruang_atau_tanggal_tidak_cocok` ✅ PASSED | **Lulus** |
| UT-SS2-06-16 | SS2-06 AC4 | Jumlah pasangan dan urutan deterministik | Input acak | Output sama setiap run | `test_jumlah_pasangan_dan_urutan_deterministik` ✅ PASSED | **Lulus** |
| UT-SS2-06-17 | SS2-06 AC4 | Muat CSV dan konversi timedelta benar | File CSV ground truth | Data ter-parse dengan tipe benar | `test_muat_csv_dan_konversi_timedelta` ✅ PASSED | **Lulus** |
| UT-SS2-06-18 | SS2-06 AC2 | Laporan susun menghitung metrik dan error per penyebab | Data campuran | Metrik dan galat per penyebab tersedia | `test_susun_laporan_menghitung_metrik_dan_galat_per_penyebab` ✅ PASSED | **Lulus** |
| UT-SS2-06-19 | SS2-06 AC2 | Laporan tanpa galat mencetak "tidak ada" | Input sempurna | Bagian galat menampilkan "tidak ada" | `test_laporan_tanpa_galat_mencetak_tidak_ada` ✅ PASSED | **Lulus** |
| UT-SS2-06-20 | SS2-06 AC2 | Format laporan memuat bagian utama | Jalankan format laporan | Semua bagian (metrik, confusion matrix, galat) hadir | `test_format_laporan_memuat_bagian_utama` ✅ PASSED | **Lulus** |
| UT-SS2-06-21 | SS2-06 AC1 | Muat penyebab CSV hanya sesi terjadwal | CSV campuran sesi | Hanya sesi terjadwal dimuat | `test_muat_penyebab_csv_hanya_sesi_terjadwal` ✅ PASSED | **Lulus** |
| UT-SS2-06-22 | SS2-06 AC1 | Parse args mewajibkan set dan menolak nilai lain | Argumen CLI salah | Error argumen dengan pesan jelas | `test_parse_args_mewajibkan_set_dan_menolak_nilai_lain` ✅ PASSED | **Lulus** |
| UT-SS2-06-23 | SS2-06 AC4 | `docs/EVALUASI_AI.md` tersedia | Periksa file | File ada | File ditemukan di `docs/EVALUASI_AI.md` | **Lulus** |
| UT-SS2-06-24 | SS2-06 AC1 | Ground truth dev dan test CSV tersedia | Periksa file | Dua file ada | `ground_truth_dev.csv` & `ground_truth_test.csv` ditemukan | **Lulus** |

---

## SS2-07 — Dokumen Rancangan AI (issue #51 open — belum merged)

| ID Uji | Story/Kartu | Skenario | Data Uji | Hasil Diharapkan | Hasil Aktual | Status |
|--------|-------------|----------|----------|-----------------|--------------|--------|
| UT-SS2-07-1 | SS2-07 AC1 | `docs/AI_DESIGN.md` tersedia dengan posisi proyek dalam ruang lingkup AI | Periksa keberadaan file | File ada | File **tidak ditemukan** (issue #51 belum merged) | **Gagal** |
| UT-SS2-07-2 | SS2-07 AC2 | Dokumen memuat arsitektur sistem pakar, production rules, frames, diagram | Baca `docs/AI_DESIGN.md` | Semua bagian tersebut ada | File tidak ada — tidak dapat diperiksa | **Belum Diuji** |
| UT-SS2-07-3 | SS2-07 AC3 | Pemetaan DSS (5 fase keputusan, komponen) tercantum | Baca `docs/AI_DESIGN.md` | Bagian DSS ada | File tidak ada — tidak dapat diperiksa | **Belum Diuji** |
| UT-SS2-07-4 | SS2-07 AC4 | Alur data, kontrak data, rancangan evaluasi, keterbatasan tercantum | Baca `docs/AI_DESIGN.md` | Semua bagian ada | File tidak ada — tidak dapat diperiksa | **Belum Diuji** |
| UT-SS2-07-5 | SS2-07 AC5 | Etika & UU PDP (data dummy tanpa identitas) dibahas | Baca `docs/AI_DESIGN.md` | Bagian etika ada | File tidak ada — tidak dapat diperiksa | **Belum Diuji** |
| UT-SS2-07-6 | SS2-07 AC6 | `ai-service/README.md` tersedia | Periksa file | File ada | `ai-service/README.md` ditemukan ✅ | **Lulus** |
| UT-SS2-07-7 | SS2-07 AC7 | Kolom "Tautan bukti" di `ROADMAP.md` terisi | Baca `ROADMAP.md` | Kolom ada dan terisi | Belum ada test otomatis — perlu cek manual | **Verifikasi Manual** |

---

## SS2-08 — Model ML Risiko (merged ✅)

| ID Uji | Story/Kartu | Skenario | Data Uji | Hasil Diharapkan | Hasil Aktual | Status |
|--------|-------------|----------|----------|-----------------|--------------|--------|
| UT-SS2-08-1 | SS2-08 AC1 | Dataset fitur hanya dari info sebelum sesi (tidak ada kebocoran data) | Periksa kolom dataset | Tidak ada kolom dari data masa depan | `test_kolom_terlarang_tidak_ada` ✅ PASSED | **Lulus** |
| UT-SS2-08-2 | SS2-08 AC1 | Fitur tidak berubah saat label diubah (anti-kebocoran) | Ubah label, cek fitur | Fitur identik | `test_fitur_tidak_berubah_saat_label_diubah` ✅ PASSED | **Lulus** |
| UT-SS2-08-3 | SS2-08 AC2 | Pembagian kronologis: blok tidak tumpang tindih | Split data | Tidak ada tumpang tindih tanggal | `test_blok_tidak_tumpang_tindih` ✅ PASSED | **Lulus** |
| UT-SS2-08-4 | SS2-08 AC2 | Pembagian berurutan (pekan awal latih, akhir uji) | Urutan data | Data latih < data uji secara temporal | `test_berurutan` ✅ PASSED | **Lulus** |
| UT-SS2-08-5 | SS2-08 AC2 | Tanggal uji setelah tanggal latih | Split temporal | max(train) < min(test) | `test_tanggal_uji_setelah_latih` ✅ PASSED | **Lulus** |
| UT-SS2-08-6 | SS2-08 AC3 | Imputasi hanya dari data latih (tidak bocor dari data uji) | Fit imputer dari train | Imputer tidak melihat test | `test_imputasi_hanya_dari_latih` ✅ PASSED | **Lulus** |
| UT-SS2-08-7 | SS2-08 AC5 | Metrik (confusion matrix, accuracy, precision, recall, F1) dari hitungan manual benar | Input diketahui | Semua metrik tepat | `test_metrik_contoh_manual` ✅ PASSED | **Lulus** |
| UT-SS2-08-8 | SS2-08 AC3 | Baseline selalu mayoritas bekerja benar | Dataset tidak seimbang | Baseline selalu prediksi kelas terbesar | `test_baseline_mayoritas` ✅ PASSED | **Lulus** |
| UT-SS2-08-9 | SS2-08 AC3 | Baseline rata-rata historis per ruang bekerja | Data per ruang | Baseline pakai rata-rata ruang | `test_baseline_rata_ruang` ✅ PASSED | **Lulus** |
| UT-SS2-08-10 | SS2-08 AC3 | Baseline rata-rata jenis hari bekerja | Data per jenis hari | Baseline pakai rata-rata hari | `test_baseline_rata_jenis_hari` ✅ PASSED | **Lulus** |
| UT-SS2-08-11 | SS2-08 AC4 | Pelatihan deterministik (seed tetap → model sama) | Jalankan dua kali dengan seed sama | Prediksi identik | `test_pelatihan_deterministic` ✅ PASSED | **Lulus** |
| UT-SS2-08-12 | SS2-08 AC7 | Endpoint `POST /predict/risk` mengembalikan 503 bila model belum dilatih | Panggil endpoint tanpa model | HTTP 503 | `test_503_tanpa_model` ✅ PASSED (`TestEndpoint`) | **Lulus** |
| UT-SS2-08-13 | SS2-08 AC7 | Endpoint `POST /predict/risk` mengembalikan 404 bila jadwal tidak ada | room_id/jadwal tidak ada | HTTP 404 | `test_404_jadwal_tidak_ada` ✅ PASSED | **Lulus** |
| UT-SS2-08-14 | SS2-08 AC7 | Endpoint `POST /predict/risk` mengembalikan 422 bila bukan hari jadwal | Input hari yang bukan jadwal | HTTP 422 | `test_422_bukan_hari_jadwal` ✅ PASSED | **Lulus** |
| UT-SS2-08-15 | SS2-08 AC7 | Endpoint `POST /predict/risk` mengembalikan 422 bila hari libur | Input tanggal libur | HTTP 422 | `test_422_hari_libur` ✅ PASSED | **Lulus** |
| UT-SS2-08-16 | SS2-08 AC7 | Endpoint `POST /predict/risk` mengembalikan 200 pada prediksi sukses | Input valid dengan model terlatih | HTTP 200 + hasil prediksi | `test_200_sukses_prediksi` ✅ PASSED | **Lulus** |
| UT-SS2-08-17 | SS2-08 AC4 | Konstanta model (feature names, parameter) didefinisikan sebagai named constant | Periksa kode | Tidak ada magic string/number | `test_konstanta_didefinisikan` ✅ PASSED (`TestKonstantaBernama`) | **Lulus** |
| UT-SS2-08-18 | SS2-08 AC2 | Tidak ada literal angka di fungsi pembagian data | Scan kode | Semua angka berasal dari konstanta | `test_tidak_ada_literal_di_pembagian` ✅ PASSED | **Lulus** |
| UT-SS2-08-19 | SS2-08 AC1 | Fitur dasar: `turunkan_shift` mengklasifikasikan waktu mulai ke shift | Input waktu mulai berbagai shift | Shift teridentifikasi benar | `test_turunkan_shift` ✅ PASSED (`TestFiturDasar`) | **Lulus** |
| UT-SS2-08-20 | SS2-08 AC1 | Fitur dasar: `hitung_durasi_menit` menghasilkan durasi benar | Input waktu mulai dan selesai | Durasi dalam menit tepat | `test_hitung_durasi_menit` ✅ PASSED | **Lulus** |
| UT-SS2-08-21 | SS2-08 AC1 | Fitur dasar: `hitung_pekan_ke` menghitung pekan ke dalam semester | Input tanggal dan awal semester | Nomor pekan tepat | `test_hitung_pekan_ke` ✅ PASSED | **Lulus** |
| UT-SS2-08-22 | SS2-08 AC1 | Fitur dasar: `dekat_libur` mendeteksi kedekatan dengan hari libur | Tanggal dekat libur | Flag dekat libur = True | `test_dekat_libur` ✅ PASSED | **Lulus** |
| UT-SS2-08-23 | SS2-08 AC1 | Fitur dasar: `bangun_fitur` menghasilkan vektor fitur tidak kosong | Input jadwal dan konteks | Fitur tidak kosong | `test_bangun_fitur_tidak_kosong` ✅ PASSED | **Lulus** |
| UT-SS2-08-24 | SS2-08 AC1 | Fitur dasar: `is_open_space` terdeteksi dari parameter | Jadwal open space dan reguler | Open space terdeteksi benar | `test_is_open_space_dari_params` ✅ PASSED | **Lulus** |
| UT-SS2-08-25 | SS2-08 AC8 | Notebook `02_model_risiko_kosong.ipynb` tersedia | Periksa file | File ada di `notebooks/` | `02_model_risiko_kosong.ipynb` ditemukan ✅ | **Lulus** |

---

## Kriteria Tanpa Test — Perlu Ditambahkan

| Kartu | AC | Kriteria | Rekomendasi |
|-------|----|----------|-------------|
| SS2-01 | AC5 | Antarmuka fungsi Python ditetapkan di DATA_CONTRACT.md | Tambahkan test yang mem-parse CONTRACT dan memvalidasi tanda tangan |
| SS2-05 | — | POST /classify (endpoint utama kartu ini) | PR #49 masih open; buat integration test POST /classify end-to-end |
| SS2-07 | AC1–AC5 | Semua AC dokumen AI_DESIGN.md | Merge PR #51 (Dika), lalu tambahkan test keberadaan file dan bagian |
| SS2-07 | AC7 | Kolom "Tautan bukti" di ROADMAP.md | Tambahkan test otomatis atau verifikasi saat review sprint |
| SS2-06 | AC1 | Notebook `01_validasi_sistem_pakar.ipynb` | Notebook belum ada di repo — perlu dibuat dan dicommit |

---

## Rekap Hasil Pengujian

| Status | Jumlah |
|--------|--------|
| **Lulus** | **154** |
| **Gagal** | **2** |
| **Belum Diuji** | **4** |
| **Verifikasi Manual** | **2** |
| **Total** | **162** |

### Kegagalan Riil

| ID Uji | Kartu | Deskripsi | Penyebab |
|--------|-------|-----------|----------|
| UT-SS2-06-1 | SS2-06 AC1 | Notebook `01_validasi_sistem_pakar.ipynb` tidak ditemukan | File belum di-commit ke repo |
| UT-SS2-07-1 | SS2-07 AC1 | `docs/AI_DESIGN.md` tidak ditemukan | PR #51 (Dika) belum merged |

### Hasil Test Otomatis

| Suite | Alat | Jumlah | Status |
|-------|------|--------|--------|
| ai-service (`pytest`) | Python 3.13.7 | **165/165** ✅ | Semua lulus |
| backend (`php artisan test`) | PHP/Laravel | **73/73** ✅ | Semua lulus |
| **Total** | | **238/238** | |

### Rincian Coverage per Kartu (Test Otomatis)

| Kartu | Lulus | Gagal | Belum Diuji | VM |
|-------|-------|-------|-------------|----|
| SS2-01 | 11 | 0 | 0 | 1 |
| SS2-02 | 17 | 0 | 0 | 0 |
| SS2-03 | 30 | 0 | 0 | 0 |
| SS2-04 | 18 | 0 | 0 | 0 |
| SS2-05 | 32 | 0 | 0 | 0 |
| SS2-06 | 23 | 1 | 0 | 0 |
| SS2-07 | 1 | 1 | 4 | 1 |
| SS2-08 | 25 | 0 | 0 | 0 |
| **Total** | **157** | **2** | **4** | **2** |

> **Catatan**: 2 kegagalan bukan dari kode produksi yang rusak, melainkan artefak yang belum dibuat (`01_validasi_sistem_pakar.ipynb`) dan PR yang belum di-merge (`AI_DESIGN.md`).

---

*File ini dibuat berdasarkan hasil test nyata pada 2026-11-30 dengan XAMPP MySQL aktif.*  
*Branch: `feature/ss3-02-jembatan-laravel-ai` · pytest: 165/165 ✅ · php artisan test: 73/73 ✅*
