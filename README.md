# 💰 Kas Kelas — Aplikasi Pengelolaan Uang Kas Kelas

Aplikasi web modern berbasis **Laravel 11**, **Inertia.js**, dan **React** untuk mempermudah Wali Kelas dan Bendahara dalam mengelola iuran kas, pencatatan absensi penagihan, pelacakan tunggakan/hutang siswa otomatis, pembukuan arus kas (pemasukan & pengeluaran), serta laporan keuangan secara real-time.

---

## 🚀 Fitur Utama

- **Dashboard Finansial Real-Time**: Ringkasan saldo kas, total pemasukan, pengeluaran, hutang aktif, dan grafik perkembangan bulanan.
- **Sesi Penagihan (Billing Session)**: Generate tagihan kas mingguan/bulanan untuk seluruh siswa dengan status `paid`, `unpaid`, atau `absent`.
- **Pelacakan Tunggakan Otomatis (Debt Tracking)**: Siswa yang absen otomatis tercatat memiliki hutang sesuai pengali tarif kas, lengkap dengan fitur pelunasan (settlement).
- **Pembukuan Kas (Transactions)**: Pencatatan pemasukan dan pengeluaran operasional kelas.
- **Manajemen Siswa (Students)**: Daftar siswa beserta nomor absen, statistik kedisiplinan bayar, dan riwayat setoran.
- **Laporan & Ekspor PDF**: Peringkat siswa paling disiplin, grafik tren kas bulanan, dan laporan PDF.
- **Keamanan Login**: Proteksi login dengan rate limiting dan riwayat login.

---

## 🛠️ Tech Stack & Prasyarat

- **Backend**: Laravel 11 (`PHP ^8.2`, Composer)
- **Frontend**: React 18, Inertia.js v2, Tailwind CSS, Vite (`Node.js & npm`)
- **Database**: MySQL / MariaDB

---

## 📦 Panduan Clone & Instalasi Lokal (Copy-Paste Terminal)

Repository ini bersifat **public** dan siap di-clone. Ikuti langkah berikut di terminal:

### 1. Clone, Install Dependensi & Setup `.env`
```bash
git clone https://github.com/133111/kas-kelas-v2.git
cd kas-kelas-v2
composer install
npm install
cp .env.example .env
php artisan key:generate
```
> **Pengguna Windows CMD**: Ganti perintah `cp .env.example .env` dengan `copy .env.example .env`.

### 2. Konfigurasi Database
Buat database kosong bernama `kas_kelas` di MySQL/Laragon/phpMyAdmin, lalu pastikan konfigurasi di file `.env` sudah sesuai:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kas_kelas
DB_USERNAME=root   {default}
DB_PASSWORD=    {default}
```

### 3. Migrasi, Seeder & Jalankan Aplikasi
```bash
php artisan migrate --seed
```

Setelah migrasi selesai, jalankan server lokal:
```bash
# Opsi 1: Jalankan backend & frontend sekaligus
composer run dev
```
Atau jalankan di **2 terminal terpisah**:
```bash
# Terminal 1 (Vite dev server)
npm run dev

# Terminal 2 (Laravel server)
php artisan serve
```
Buka aplikasi di browser melalui `http://127.0.0.1:8000`.

---

## 🔑 Akun & Kredensial Default

Setelah menjalankan `php artisan migrate --seed`, aplikasi menyediakan akun admin default sebagai berikut:

- **URL Login**: `/login`
- **Username**: `XII TKJ 1`
- **Password**: `impen ngawi`

### 📍 Lokasi File Kredensial di Source Code
Kredensial default di atas diset di dalam seeder berikut jika Anda ingin melihat atau mengubahnya langsung dari kode sumber:
- **`database/seeders/DatabaseSeeder.php`** (baris `16–21`, pada bagian `'name'`, `'username'`, dan `'password'`). -> {bisa gunakan dir command untuk cek 1 per 1}

File seeder terkait lainnya yang bisa disesuaikan:
- **`database/seeders/SettingSeeder.php`** — Pengaturan awal (`class_name`, `school_name`, `academic_year`, tarif kas).
- **`database/seeders/StudentSeeder.php`** — Daftar data siswa awal.

---

## ✏️ Cara Mengganti Nama `XII TKJ 1` & Password Sesuai Preferensi

Anda bisa memilih salah satu dari dua cara di bawah ini:

### Cara 1: Langsung dari UI Aplikasi (Paling Mudah)
1. Login ke aplikasi menggunakan akun default (`XII TKJ 1` / `impen ngawi`).
2. Masuk ke halaman **Pengaturan Profil** (`/profile`).
3. Ubah **Nama Tampilan** dan **Username Login** dari `XII TKJ 1` menjadi nama kelas atau preferensi Anda (contoh: `XII RPL 1`), lalu klik **Simpan Profil**.
4. Pada halaman yang sama, perbarui juga **Password** agar akun Anda aman.

### Cara 2: Ubah di Source Code Sebelum Seeding
1. Buka file **`database/seeders/DatabaseSeeder.php`**.
2. Ganti `'name'`, `'username'`, dan `'password'` sesuai keinginan Anda:
   ```php
   User::create([
       'name' => 'Nama Kelas Anda',
       'username' => 'Username Anda',
       'password' => Hash::make('password-baru-anda'),
       'role' => 'admin',
   ]);
   ```
3. *(Opsional)* Sesuaikan juga `class_name`, `school_name`, dan `academic_year` di **`database/seeders/SettingSeeder.php`**.
4. Jalankan ulang migrasi & seeder:
   ```bash
   php artisan migrate:fresh --seed
   ```
   > **Catatan**: Jika Anda mengubah username default di `DatabaseSeeder.php` dan ingin menjalankan `php artisan test`, sesuaikan juga username `'XII TKJ 1'` pada `tests/Feature/KasKelasFeatureTest.php`.

---

## 🌐 Deployment Production & Testing
gunakan shared hosting (lebih mudah dan simpel) atau VPS (custom tinggi)
### Build & Optimasi Production
```bash
npm run build
php artisan migrate --force --seed
php artisan optimize
```
Pastikan di `.env` production telah diatur `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL=https://domain-anda.com`. Untuk server Linux/VPS, pastikan izin tulis tersedia pada folder `storage` dan `bootstrap/cache`:
```bash
chmod -R 775 storage bootstrap/cache
```

### Pengujian (Automated Testing)
```bash
php artisan test
```

---

## 📄 Lisensi & Hak Cipta

Proyek ini bersifat open-source dan dilisensikan di bawah **MIT License**.

**Copyright © 2026 — by: Ahnaf Fathir Raihan**