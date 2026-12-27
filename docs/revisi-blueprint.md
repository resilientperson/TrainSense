# Revisi Blueprint — Penyelarasan Dokumen dengan Implementasi TrainSense

Dokumen ini mencatat bagian-bagian pada `Blueprint Pengembangan Sistem Pelacakan Latihan & Rekomendasi Beban Adaptif Berbasis AI.docx` yang perlu diperbarui agar 100% selaras dengan kode aktual aplikasi **TrainSense**.

---

## 1. Basis Aturan Fuzzy: 27 Aturan (3 Input) vs 9 Aturan (2 Input)
- **Di Blueprint awal (Bab 2 & Bab 3.2)**: Fuzzy Tsukamoto dirancang dengan 2 input (Beban 7 Hari & Kelelahan) dan 9 aturan IF–THEN.
- **Implementasi aktual (`app/Services/FuzzyCoachService.php`)**: Ditingkatkan menjadi **3 input** (**Beban 7 Hari**, **ACWR**, dan **Tingkat Kelelahan**) dengan **27 aturan IF–THEN** (`3 × 3 × 3`) sesuai rancangan antarmuka simulasi (`docs/ui-reference/simulasi-fuzzy.html`).
- Pada data uji acuan (`Beban 7 Hari = 1.560 AU`, `ACWR = 1.28`, `Kelelahan = 7.0`, Level `Menengah`), 4 aturan aktif (`R14`, `R15`, `R17`, `R18`) menghasilkan skor tepat **`48.9`** (`ZONA EASY`), konsisten dengan target uji Blueprint Bab 5 (`48,89` / `48,9`).

---

## 2. Fungsi Keanggotaan & Fungsi Output Monoton Tsukamoto
Implementasi memakai kurva linear turun (`down`), naik (`up`), trapesium (`trap`), dan segitiga (`tri`):

1. **Beban 7 Hari** (berdasarkan rentang aktif `[lo, hi]`; default `Pemula: [600, 1200]`, `Menengah: [1200, 1800]`, `Lanjut: [1800, 2600]`):
   - `Rendah`: `down(x, lo - 400, lo + 200)`
   - `Menengah`: `trap(x, lo - 300, lo, hi, hi + 300)`
   - `Tinggi`: `up(x, hi, hi + 600)`
2. **ACWR** (`0.40–2.00`):
   - `Rendah`: `down(x, 0.6, 0.9)`
   - `Aman`: `trap(x, 0.7, 0.8, 1.2, 1.4)`
   - `Tinggi`: `up(x, 1.2, 1.5)`
3. **Tingkat Kelelahan** (`0.0–10.0`, rumus `0.6 × RPE + 0.4 × (10 − Tidur)`):
   - `Rendah`: `down(x, 3.0, 5.0)`
   - `Sedang`: `tri(x, 3.0, 5.5, 8.0)`
   - `Tinggi`: `up(x, 6.0, 9.0)`
4. **Output Monoton Tsukamoto (invers $z_i$ dari $\alpha_i$)**:
   - `R` (Kesiapan Rendah): $z = 60 - 40\alpha$
   - `S` (Kesiapan Sedang): $z = 38 + 30.5\alpha$
   - `T` (Kesiapan Tinggi): $z = 60 + 35\alpha$
5. **Defuzzifikasi**: $z^* = \frac{\sum (\alpha_i \times z_i)}{\sum \alpha_i}$, dipetakan ke zona `< 35` (`ISTIRAHAT`), `35–59.9` (`EASY`), `60–79.9` (`NORMAL`), `>= 80` (`INTENSIF`).

---

## 3. Aturan Data Belum Cukup (`< 21 Hari`) & Chronic Adaptif
- **Tambahan penting dari revisi**:
  - Umur data dihitung `selisih hari dari sesi pertama sampai hari ini + 1`.
  - Jika umur data **`< 21 hari`**: ACWR ditampilkan sebagai **"Data belum cukup"**, evaluasi fuzzy menggunakan nilai netral **`1.0`**, pengaman ACWR tidak dipicu, dan sistem memberi peringatan bila beban 7 hari melebihi batas atas level.
  - Jika umur data **`>= 21 hari`**: `chronic = total_28_hari / (min(umur_data, 28) / 7)`.
- **Aturan Pengaman Berbasis Hari Kalender**:
  - `ACWR > 1.50` (saat data cukup) → zona selalu diturunkan ke **`ISTIRAHAT`**.
  - Tidur `<= 4` selama **2 hari kalender berturut-turut** atau RPE `>= 8` selama **3 hari kalender berturut-turut** → zona dibatasi paling tinggi **`EASY`**.
  - Pengaman hanya boleh menurunkan zona (tidak pernah menaikkan); skor fuzzy asli tetap ditampilkan disertai alasan penurunan zona.

---

## 4. Penyesuaian Rentang Otomatis (`>= 28 Hari`)
- Setelah umur data mencapai **`>= 28 hari`**, sistem mengevaluasi `chronic_load_28d` terhadap rentang level `[baseLo, baseHi]`:
  - Jika `chronic` berada **di dalam rentang level** → rentang tidak diubah.
  - Jika `chronic > baseHi` atau `chronic < baseLo` → rentang digeser mengikuti `chronic` dengan **batas pergeseran maksimal ±20% dari batas level** dan **lebar rentang tetap**.
- Hasil penyesuaian disimpan pada kolom `users.weekly_load_target` dan `users.fuzzy_max_load`.

---

## 5. Nama Kolom Database Aktual (3 Tabel Utama)
| Tabel | Kolom di Blueprint Awal | Kolom Aktual di Migrasi |
|---|---|---|
| `users` | `fitness_level`, `primary_goal`, `weekly_load_target`, `fuzzy_max_load` | `level` (`Pemula`/`Menengah`/`Lanjut`), `dob`, `sex`, `weight_kg`, `height_cm`, `rhr` (nullable), `sports_json`, `weekly_target`, `weekly_load_target`, `fuzzy_max_load`, `goal`, `preferences_json`, `onboarding_completed` |
| `workout_logs` | `user_id`, `sport_type`, `workout_date`, `duration_min`, `rpe`, `sleep_quality`, `session_load`, `notes` | Identik (`sport_type`: `Lari`, `Gym`, `Sepeda`, `Renang`, `Futsal`, `Lainnya`; `session_load` otomatis dihitung di Model) |
| `coaching_recommendations` | `acute_7d`, `acwr`, `fatigue_input`, `readiness_score`, `zone_label`, `prescription_text`, `fuzzy_details` | `rec_date`, `acute_load_7d`, `chronic_load_28d`, `acwr`, `fatigue_index`, `readiness_score`, `zone` (`ISTIRAHAT`/`EASY`/`NORMAL`/`INTENSIF`), `prescription_text`, `fuzzy_trace_json` |

---

## 6. Versi Laravel & PHP
- **Di Blueprint awal (Bab 6)**: PHP `8.2+` dan Laravel `11`.
- **Implementasi aktual**: PHP **`8.3+`** (`platform.php: 8.3.0` di `composer.json`/`composer.lock`) dan Laravel **`13.x`** (`laravel/framework: ^13.17`).

---

## 7. Teknologi yang Benar-Benar Dipakai
- **Backend & Auth**: Laravel 13 dengan autentikasi custom (Login dengan *rate limiting*, Register, Lupa Kata Sandi via `MAIL_MAILER=log`, Onboarding, serta Login Akun Demo terkendali via `DEMO_LOGIN_ENABLED`), **tanpa** Laravel Breeze dan **tanpa** server Python.
- **Mesin AI**: 100% Pure PHP di `app/Services/FuzzyCoachService.php`, digunakan langsung oleh Dashboard, endpoint pratinjau Catat Latihan (`POST /catat-latihan/pratinjau`), dan endpoint simulasi (`POST /simulasi-fuzzy/hitung`) tanpa duplikasi rumus di JavaScript.
- **Frontend**: Laravel Blade + **CSS Variables murni** (`public/css/trainsense.css`, tanpa Tailwind CSS/Shadcn/Alpine/React/Vue) + **Vanilla JS** + **Chart.js v4** untuk grafik tren beban 7 & 28 hari.
- **Database**: MySQL / MariaDB (`trainsense_db`), 3 tabel utama + JSON trace.
