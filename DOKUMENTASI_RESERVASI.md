# Dokumentasi Fitur Reservasi SM Sport Center

Dokumentasi ini menjelaskan alur, struktur, validasi, dan pengelolaan reservasi lapangan olahraga (Futsal & Badminton) di aplikasi **SM Sport Center** sesuai implementasi saat ini.

## 1. Ringkasan Alur Reservasi

### 1.1 Pemesanan Pelanggan (Guest Booking Tanpa Wajib Login)
1. **Profil Venue & Katalog Lapangan (`/`, `/beranda`):**
   - `/` (`about`) menampilkan profil venue, spesifikasi lapangan, fasilitas, tata tertib, dan tautan ke jadwal booking.
   - `/beranda` menampilkan kartu lapangan beserta sisa slot tersedia hari ini (`08:00 - 23:00 WIB`).
2. **Pemilihan Jadwal & Data Pemesan (`GET /reservations`, `GET /reservations/schedule`):**
   - Pelanggan memilih lapangan, tanggal bermain, serta satu atau beberapa slot jam berurutan (`08:00 - 23:00 WIB`).
   - Endpoint `ReservationController::schedule` mengembalikan daftar slot per jam dengan status `available`, `pending` (menunggu bayar), `booked` (terisi/lunas), `in_play` (sedang dimainkan), `past` (jam lewat WIB), atau `maintenance`. Nama pemesan pada slot publik disamarkan menggunakan `ReservationController::maskCustomerName()`.
   - Pelanggan mengisi **Nama Lengkap**, **Nomor WhatsApp aktif** (format Indonesia `08...`), dan catatan opsional.
3. **Pembuatan Reservasi & Pencegahan Double Booking (`POST /reservations`):**
   - Divalidasi oleh `StoreReservationRequest` (termasuk normalisasi nomor `+62`/`62` menjadi `08...` dan penolakan nomor dummy) serta pengecekan jam operasional (`08:00 - 23:00 WIB`), jam mulai belum lewat di timezone `Asia/Jakarta`, dan durasi minimal `30` menit.
   - Pengecekan bentrok slot (`Reservation::findOverlappingForField(..., onlySlotLocking: true)`) dan penyimpanan `Reservation` + `Transaction` dijalankan di dalam `DB::transaction()` dengan `Field::lockForUpdate()`.
   - Kode booking unik (`RSV-YYMMDD-XXXX`) langsung diterbitkan, disimpan ke session `last_booking_code`, lalu diarahkan ke halaman rincian (`reservations.show`).
4. **Konfirmasi Pembayaran via WhatsApp & Auto-Expiry 10 Menit:**
   - Pada `resources/views/reservations/show.blade.php`, draft pesanan berstatus `pending` tanpa `wa_confirmed_at` ditahan sementara selama **10 menit** (ditampilkan dengan countdown `#paymentCountdown`).
   - Ketika pelanggan menekan tombol **Konfirmasi Pesanan via WhatsApp**, browser mengirim `POST /reservations/{reservation:booking_code}/confirm-wa` (`ReservationController::confirmWa`) sambil membuka tautan `wa.me` Admin yang sudah terisi detail pesanan.
   - Pesanan yang sudah memiliki `wa_confirmed_at` masuk antrean **Menunggu Konfirmasi Pembayaran** di dashboard admin dan mengikuti batas waktu `payment_expiry_minutes` (default `60` menit di tabel `settings`).
   - `Reservation::expireStalePending()` otomatis membatalkan pesanan `pending` yang melewati batas waktu tersebut dan mengubah status transaksi terkait menjadi `cancelled` agar slot jam terbuka kembali.
5. **Cek Status Pesanan & Cetak Struk (`GET|POST /cek-pesanan`, `GET /reservations/{reservation}/ticket`):**
   - Pelanggan dapat melacak status pesanan melalui `/cek-pesanan` (`ReservationController::checkOrder`) menggunakan **Kode Booking**, **Nama Pemesan**, atau **Nomor WhatsApp**.
   - Struk/tiket (`reservations.ticket`) hanya dapat diakses jika status reservasi sudah lunas (`paid`, `confirmed`, atau `lunas`) dan pengguna memiliki akses yang sah (admin, pemilik akun, query `?code=`, atau session `last_booking_code`).

### 1.2 Alur Admin & Kasir
- **Verifikasi Pembayaran:** Admin menyetujui atau menolak pesanan dari dashboard (`AdminController::verifyPayment` atau `ReservationController::updateStatus`) disertai pengecekan ulang bentrok slot lunas sebelum menyetujui.
- **Booking Manual Kasir & Member Rutin (`GET|POST /admin/manual-booking`):**
  - Mendukung walk-in (`WLK-...`) maupun jadwal berulang mingguan 1–8 minggu (`MBR-...`) dengan validasi anti-bentrok seluruh minggu di dalam `DB::transaction()`.
  - Jika `payment_status = paid`, reservasi langsung berstatus `confirmed` dan diarahkan ke struk/tiket (`reservations.ticket`).
  - Jika `payment_status = pending` (Belum Lunas / Bayar Nanti), `wa_confirmed_at` langsung diisi agar slot tidak hangus dalam 10 menit sebagai draft WA serta muncul di antrean verifikasi dashboard admin; untuk booking tunggal diarahkan ke `reservations.show`.
- **Reschedule (`PUT|POST /admin/reservations/{reservation}/reschedule`):**
  - `AdminController::rescheduleReservation` mengunci baris lapangan terkait secara terurut, mengecek bentrok via `Reservation::findOverlappingForField()`, menghitung ulang tarif dinamis (`Field::calculateDynamicPrice()`), dan menyinkronkan status `Transaction`.

## 2. Database & Model Utama

### 2.1 Tabel & Kolom Penting `reservations`
- `user_id` (nullable, mendukung guest booking tanpa akun)
- `field_id`, `reservation_date`, `start_time`, `end_time`, `duration_hours` (decimal)
- `total_price`, `status` (`pending`, `confirmed`, `completed`, `cancelled`, dll.)
- `payment_method` (nullable string), `payment_proof` (nullable string), `wa_confirmed_at` (nullable timestamp)
- `booking_code`, `customer_name`, `customer_phone`, `notes`
- `cancellation_reason`, `cancelled_at`

### 2.2 Model Terkait
- `app/Models/Reservation.php`
  - `scopeLocksSlot()` — menentukan reservasi yang mengunci slot (`paid`/`lunas`/`confirmed`/`dp`, atau `pending` yang sudah `wa_confirmed_at` atau masih dalam hold 10 menit).
  - `expireStalePending()` — membatalkan draft tanpa `wa_confirmed_at` > 10 menit atau `pending` yang melewati `payment_expiry_minutes`.
  - `findOverlappingForField()` — query deteksi bentrok slot dengan `lockForUpdate()`.
  - `getPaymentDeadlineAttribute()`, `getNormalizedWhatsappAttribute()`, `getAdminWhatsappUrlAttribute()`.
- `app/Models/Field.php`
  - `getHourlyRate()` & `calculateDynamicPrice()` — menghitung tarif per jam termasuk surcharge jam sibuk/akhir pekan jika dikonfigurasi di `settings`.
- `app/Models/Setting.php`
  - Menyimpan konfigurasi venue (`venue_name`, `venue_hours`, `admin_whatsapp`, `payment_expiry_minutes`, dll.).

## 3. Route & Otorisasi Endpoint Reservasi (`routes/web.php`)

### 3.1 Rute Publik & Pelanggan
- `GET /` → `about`
- `GET /beranda` → halaman katalog lapangan & sisa slot hari ini
- `GET /reservations` (`reservations.create`) → halaman pilih lapangan, tanggal, dan slot jam
- `GET /reservations/schedule` (`reservations.schedule`) → JSON slot jam `08:00 - 23:00 WIB`
- `POST /reservations` (`reservations.store`, middleware `throttle:15,1`) → simpan reservasi
- `GET /reservations/{reservation}` (`reservations.show`) → rincian & konfirmasi WA
- `POST /reservations/{reservation:booking_code}/confirm-wa` (`reservations.confirm-wa`) → catat `wa_confirmed_at`
- `POST /reservations/{reservation}/transaction` (`reservations.transaction.create`) → buat transaksi pending
- `POST /reservations/{reservation}/upload-proof` (`reservations.upload_proof`) → unggah bukti bayar
- `POST /reservations/{reservation}/cancel` (`reservations.cancel`) → batalkan reservasi
- `GET /reservations/{reservation}/ticket` (`reservations.ticket`) → cetak struk/tiket (khusus status Lunas)
- `GET|POST /cek-pesanan` (`reservations.check`, middleware `throttle:30,1`) → cari status pesanan

### 3.2 Otorisasi Akses Reservasi
`ReservationController::canAccessReservation()` membatasi akses/mutasi pada `show`, `createTransaction`, `uploadProof`, `cancel`, dan `ticket` hanya untuk:
1. Admin yang sedang login, atau
2. User pemilik `reservation->user_id`, atau
3. Tamu yang membawa `code` atau session `last_booking_code` yang cocok dengan `reservation->booking_code` (dibandingkan dengan `hash_equals()`).

### 3.3 Rute Admin (`prefix('admin')`, middleware `['auth', 'admin']`)
- `GET /admin/reservations` (`admin.reservations.index`)
- `GET /admin/reservations/{reservation}` (`admin.reservations.show`)
- `PUT|POST /admin/reservations/{reservation}/reschedule` (`admin.reservations.reschedule`)
- `POST /admin/reservations/{reservation}/status` (`admin.reservations.status`)
- `DELETE /admin/reservations/{reservation}` (`admin.reservations.destroy`)
- `GET|POST /admin/manual-booking` (`admin.manual_booking`, `admin.manual_booking.store`)

## 4. Pengujian Terkait
Jalankan seluruh test suite PHPUnit (menggunakan SQLite `:memory:` sesuai `phpunit.xml`):
```bash
php artisan test
```
File pengujian utama untuk alur reservasi:
- `tests/Feature/BerandaAndExpiryTest.php`
- `tests/Feature/ReservationDoubleBookingTest.php`
- `tests/Feature/ReservationPaymentFlowTest.php`
- `tests/Feature/AdminFieldManagementAndDashboardTest.php`
- `tests/Feature/SecurityEndpointsTest.php`
