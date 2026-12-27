---
title: TrainSense
emoji: ⚡
colorFrom: blue
colorTo: indigo
sdk: docker
app_port: 7860
---

# TrainSense

**TrainSense** adalah aplikasi web **Asisten Pelatih Pribadi berbasis AI** (Single-User) untuk membantu memantau beban latihan multi-olahraga (*Lari, Gym, Sepeda, Renang, Futsal, Lainnya*), memantau rasio lonjakan beban (ACWR), dan memberikan rekomendasi latihan adaptif menggunakan **Fuzzy Logic Metode Tsukamoto** (100% Pure PHP, tanpa server Python).

> **Catatan Penting:** TrainSense **bukan saran medis**. Indikator rasio beban (ACWR) dan skor kesiapan hanya bertujuan membantu memantau beban latihan secara terukur, bukan diagnosis medis atau jaminan bebas cedera.

---

## Fitur Utama

- **Pengaturan Awal Otomatis (`/onboarding`)**: Menyesuaikan rentang beban mingguan awal berdasarkan level kebugaran (`Pemula`, `Menengah`, `Lanjut`), tujuan latihan, dan target sesi mingguan.
- **Pelacakan Multi-Olahraga (`/catat-latihan` & Edit Sesi)**: Standarisasi beban menggunakan *Session-RPE* (`Durasi × Intensitas = AU`) dengan pratinjau server real-time (termasuk untuk tanggal lampau).
- **Otak AI Pure PHP (`App\Services\FuzzyCoachService`)**:
  - 3 input: **Beban 7 Hari**, **ACWR** (dengan proteksi data `< 21 hari` memakai nilai netral `1.0`), dan **Tingkat Kelelahan** (`0.6 × RPE + 0.4 × (10 − Tidur)`).
  - **27 aturan IF–THEN Fuzzy Tsukamoto** + defuzzifikasi rata-rata terbobot.
  - **Aturan Pengaman Berbasis Hari Kalender**: ACWR `> 1.5` → `ISTIRAHAT`; tidur `<= 4` selama 2 hari kalender berturut-turut atau intensitas `>= 8` selama 3 hari kalender berturut-turut → batas zona paling tinggi `EASY`.
  - **Penyesuaian Rentang Otomatis (`>= 28 hari`)**: Menggeser rentang beban normal hingga ±20% (lebar tetap) jika rata-rata beban 28 hari berada di luar rentang level.
- **Dashboard AI (`/dashboard`)**: Skor kesiapan, resep latihan kontekstual, grafik tren **7 Hari & 28 Hari (Chart.js)**, riwayat latihan responsif (tabel di desktop, kartu di HP).
- **Analisis & Simulasi (`/simulasi-fuzzy`)**: Simulator *What-If* berbasis server + panel rincian 27 aturan yang bisa dibuka/tutup.
- **Pengaturan Profil (`/profil`)**: Kelola profil, unduh riwayat ke CSV (dengan proteksi CSV injection), dan atur ulang data.

---

## Prasyarat

- PHP `>= 8.3`
- Composer
- MySQL / MariaDB (mis. XAMPP)

---

## Cara Instalasi Lokal

1. Masuk ke direktori proyek dan install dependensi:
   ```bash
   cd trainsense
   composer install
   ```
2. Salin file lingkungan dan buat application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Buat database MySQL/MariaDB bernama `trainsense_db`, lalu sesuaikan kredensial `DB_*` di `.env` jika perlu (default XAMPP: `127.0.0.1`, port `3306`, user `root`, password kosong).
4. Jalankan migrasi dan seeder akun demo:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
5. Jalankan server lokal:
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

---

## Akun Percobaan (Seeder)

Masuk secara manual melalui halaman `/login` dengan kredensial hasil seeder berikut:

- **Email**: `raka.pratama@mail.com`
- **Kata Sandi**: `password`
- **Profil**: Raka Pratama (Level Menengah, 14 sesi latihan selama 28 hari terakhir → Beban 7 Hari `1.560 AU`, ACWR `1.28`, Kelelahan `7.0`, Skor Kesiapan **`48.9`** / `ZONA EASY`).

Untuk reset kata sandi secara lokal (`MAIL_MAILER=log`), tautan reset tercatat otomatis di `storage/logs/laravel.log`.

---

## Menjalankan Pengujian

```bash
php artisan test
```

Pengujian mencakup unit test `FuzzyCoachServiceTest` (akurasi skor `48.9`, 4 zona, scaling level, aturan pengaman, penyesuaian rentang otomatis) dan feature test `TrainSenseFlowTest` (alur autentikasi, throttle login, lupa kata sandi, onboarding, CRUD latihan, pratinjau & simulasi server, ekspor CSV aman, dan reset data).
