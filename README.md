# 🏆 SM Sport Center

> **Sistem Reservasi & Manajemen Lapangan Olahraga (Futsal & Badminton)** berbasis web menggunakan Laravel 12 dengan dukungan pemesanan pelanggan tanpa wajib registrasi akun, validasi anti-bentrok (*double booking*), auto-expiry slot 10 menit, manajemen jadwal admin, serta ekspor laporan keuangan PDF & Excel.

![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?logo=mysql&logoColor=white)
![Timezone](https://img.shields.io/badge/Timezone-Asia%2FJakarta%20(WIB)-emerald)
![License](https://img.shields.io/badge/License-MIT-blue)

---

## 📌 Ringkasan & Fitur Utama

### 👥 Sisi Pelanggan (Reservasi Lapangan Futsal & Badminton)
- **⚡ Pemesanan Instan Tanpa Wajib Login:** Pelanggan dapat langsung memilih lapangan (Futsal 1 Interlock Vinyl, Futsal 2 Rumput Sintetis, maupun Badminton 1–3), memilih tanggal dan slot jam (`08:00 - 23:00 WIB`), lalu mengisi Nama dan Nomor WhatsApp aktif.
- **🕒 Validasi Jadwal Real-Time (`Asia/Jakarta`):** Slot jam yang sudah lewat pada hari ini otomatis dinonaktifkan di antarmuka maupun ditolak di sisi server agar pelanggan hanya dapat memesan jam yang masih tersedia.
- **🔒 Validasi Anti-Bentrok (*Double Booking Prevention*):** Pengecekan tumpang tindih jam dan penyimpanan reservasi dijalankan di dalam transaksi database (`DB::transaction`) dengan *row locking* (`lockForUpdate()`) pada baris lapangan terkait.
- **⏳ Pelepasan Otomatis Slot Belum Dibayar (10 Menit):** Draft reservasi yang belum dikonfirmasi melalui WhatsApp dalam 10 menit otomatis dibatalkan (`Reservation::expireStalePending()`) dan slot jam langsung dilepas kembali untuk pelanggan lain.
- **📲 Konfirmasi WhatsApp & Cek Pesanan Mandiri:** Pesanan diteruskan ke WhatsApp Admin dengan format otomatis, dapat dilacak di halaman `/cek-pesanan`, serta dilengkapi cetak tiket/struk resmi (`reservations.ticket`) dan invoice PDF (`transactions.pdf`).

### 🛡️ Sisi Admin (Manajemen Operasional & Keuangan)
- **📊 Matriks Jadwal Lapangan Interaktif:** Pemantauan status slot per lapangan (*Tersedia*, *Sedang Dimainkan*, *Terisi / Lunas*, *Menunggu Bayar WA*, dan *Jam Lewat*).
- **💳 Kasir Booking Manual & Member Rutin:** Input reservasi walk-in maupun jadwal berulang mingguan (1–8 minggu) dari dashboard kasir dengan kalkulasi tarif otomatis.
- **🔄 Manajemen Reservasi, Verifikasi 1-Klik & Reschedule:** Admin dapat memverifikasi pembayaran, membatalkan, menghapus, maupun memindahkan lapangan/tanggal/jam main (*reschedule*) beserta validasi anti-bentrok dan sinkronisasi status transaksi.
- **📄 Cetak PDF Laporan Keuangan & Bukti Booking:** Ekspor laporan keuangan transaksi lunas sesuai rentang tanggal (*Preview* inline maupun *Download* PDF A4) serta invoice PDF menggunakan **`barryvdh/laravel-dompdf`**, ditambah ekspor **Excel (`.xlsx`)** 2-sheet via **`phpoffice/phpspreadsheet`**.

---

## 🛠️ Teknologi yang Digunakan

| Komponen | Teknologi / Paket | Versi / Keterangan |
| :--- | :--- | :--- |
| **Bahasa & Runtime** | PHP | `^8.2` |
| **Backend Framework** | `laravel/framework` | `^12.0` (plus `laravel/tinker` `^2.10.1`) |
| **Database** | MySQL / MariaDB | Database utama (`sm_sport_center`); SQLite `:memory:` untuk PHPUnit |
| **PDF Generator** | `barryvdh/laravel-dompdf` | `^3.1` (laporan keuangan PDF & invoice transaksi PDF) |
| **Spreadsheet Export** | `phpoffice/phpspreadsheet` & SheetJS | Ekspor laporan rekap reservasi & omzet `.xlsx` |
| **Frontend UI** | Blade, Bootstrap 5.3, Bootstrap Icons | Antarmuka responsif berbasis Blade & Bootstrap CDN |
| **Asset & Dev Tooling** | Vite, Tailwind CSS Vite Plugin, Axios, Concurrently | `vite` `^7.0.7`, `@tailwindcss/vite` `^4.0.0`, `tailwindcss` `^4.0.0`, `laravel-vite-plugin` `^2.0.0`, `axios` `^1.11.0`, `concurrently` `^9.0.1` |
| **Testing & Quality** | PHPUnit, Faker, Mockery, Laravel Pint | `phpunit/phpunit` `^11.5.50`, `fakerphp/faker` `^1.23`, `mockery/mockery` `^1.6`, `laravel/pint` `^1.24` |

---

## 🚀 Panduan Instalasi Lokal

Ikuti langkah-langkah berikut secara berurutan untuk menjalankan proyek di komputer lokal Anda:

### 1. Clone Repositori & Masuk ke Direktori Proyek
```bash
git clone https://github.com/hnfrrbn/sm-sport-backend.git
cd sm-sport-backend
```

### 2. Instal Dependensi Composer
```bash
composer install
```

### 3. Salin `.env.example` ke `.env`
```bash
# Linux / macOS
cp .env.example .env

# Windows (PowerShell / Command Prompt)
copy .env.example .env
```

### 4. Generate Application Key
```bash
php artisan key:generate
```

### 5. Konfigurasi Database `sm_sport_center` & Zona Waktu di `.env`
Pastikan server MySQL sudah berjalan dan buat database kosong bernama `sm_sport_center`, lalu sesuaikan `.env`:
```env
APP_NAME="SM Sport Center"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sm_sport_center
DB_USERNAME=root
DB_PASSWORD=
```

### 6. Buat Symlink Storage Publik
```bash
php artisan storage:link
```

### 7. Jalankan Migrasi Database & Seeder
Perintah ini akan membuat seluruh tabel (`users`, `fields`, `reservations`, `transactions`, `activity_logs`, `payment_attempts`, `settings`, dll.) serta mengisi data awal:
```bash
php artisan migrate --seed
```

### 8. Jalankan Server Pengembangan
```bash
php artisan serve
```

Aplikasi dapat diakses melalui browser pada **`http://localhost:8000`**.

---

## 🔑 Akun Seeder (`database/seeders/UserSeeder.php`)

Seeder otomatis membuat akun demo berikut (login melalui `/login`):

| Peran | Nama | Email | Password |
| :--- | :--- | :--- | :--- |
| **Admin** | Admin | `admin@gmail.com` | `password` |
| **Pelanggan** | Budi Santoso | `budi@email.com` | `password` |
| **Pelanggan** | Siti Nurhaliza | `siti@email.com` | `password` |
| **Pelanggan** | Ahmad Wijaya | `ahmad@email.com` | `password` |
| **Pelanggan** | Rini Handayani | `rini@email.com` | `password` |
| **Pelanggan** | Doni Pratama | `doni@email.com` | `password` |

Selain akun pengguna, seeder juga mengisi 5 lapangan awal (`Futsal 1`, `Futsal 2`, `Badminton 1`, `Badminton 2`, `Badminton 3`) melalui `FieldSeeder`, 1 data reservasi awal (`ReservationSeeder`), dan 2 data transaksi contoh (`TransactionSeeder`).

---

## 🧪 Pengujian Otomatis

Konfigurasi `phpunit.xml` menjalankan seluruh pengujian pada database SQLite in-memory (`:memory:`), sehingga aman dijalankan tanpa memengaruhi data MySQL lokal Anda:

```bash
php artisan test
```

---

## 🔒 Keamanan & Praktik Terbaik

- **Proteksi Environment:** `.env` diabaikan oleh `.gitignore` dan tidak di-commit; `.env.example` hanya memuat placeholder konfigurasi tanpa `APP_KEY` atau password asli.
- **Anti-Double-Booking & Concurrency:** Pengecekan bentrok slot dan penyimpanan reservasi menggunakan `DB::transaction()` + `lockForUpdate()`.
- **Proteksi CSRF & Query ORM:** Seluruh form mutasi dilindungi token CSRF dan akses data memakai Eloquent ORM parameter binding.
- **Konsistensi Waktu WIB (`Asia/Jakarta`):** Validasi slot jam lewat, auto-expiry draft 10 menit, jadwal operasional, serta pelaporan menggunakan zona waktu `Asia/Jakarta`.

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah lisensi [MIT License](LICENSE).
