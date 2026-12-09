@extends('layouts.app')

@section('title', 'Tentang Kami - SM Sport Center')

@section('content')
<style>
    .about-grid-3 {
        display: grid;
        grid-template-columns: 1fr;
        gap: 14px;
    }
    .about-grid-2 {
        display: grid;
        grid-template-columns: 1fr;
        gap: 18px;
    }
    .about-grid-4 {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    .about-spec-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 18px;
    }
    @media (min-width: 640px) {
        .about-grid-3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .about-grid-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 768px) {
        .about-grid-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 992px) {
        .about-spec-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (min-width: 1024px) {
        .about-grid-4 {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
    .about-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .about-hero-card {
        background: linear-gradient(135deg, #ffffff 0%, #ffffff 55%, rgba(236, 253, 245, 0.7) 100%);
        border-top: 4px solid #0d8a53 !important;
    }
    .about-highlight-box {
        background-color: rgba(236, 253, 245, 0.6);
        border: 1px solid #d1fae5;
        border-radius: 14px;
        padding: 16px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .about-highlight-box:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
    }
    .about-spec-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        display: flex;
        flex-direction: column;
        height: 100%;
        transition: transform 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
    }
    .about-spec-card:hover {
        transform: translateY(-4px);
        border-color: #6ee7b7;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
    }
    .about-photo-frame {
        position: relative;
        width: 100%;
        height: 224px;
        border-radius: 12px;
        overflow: hidden;
        background: #f8fafc;
        flex-shrink: 0;
    }
    .about-photo-frame img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.5s ease;
    }
    .about-spec-card:hover .about-photo-frame img {
        transform: scale(1.05);
    }
    .about-facility-card {
        position: relative;
        overflow: hidden;
        border-radius: 16px;
        border: 1px solid rgba(226, 232, 240, 0.9);
        background: linear-gradient(180deg, #ffffff 0%, rgba(236, 253, 245, 0.35) 100%);
        padding: 24px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        transition: transform 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
    }
    .about-facility-card::after {
        content: "";
        position: absolute;
        bottom: 0;
        left: 0;
        height: 4px;
        width: 0;
        background-color: #0d8a53;
        transition: width 0.3s ease;
    }
    .about-facility-card:hover {
        transform: translateY(-6px);
        border-color: #34d399;
        box-shadow: 0 12px 24px -8px rgba(6, 78, 59, 0.12);
    }
    .about-facility-card:hover::after {
        width: 100%;
    }
    .about-facility-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background-color: rgba(209, 250, 229, 0.85);
        color: #0d8a53;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.3s ease, background-color 0.3s ease, color 0.3s ease;
    }
    .about-facility-card:hover .about-facility-icon {
        transform: scale(1.1);
        background-color: #0d8a53;
        color: #ffffff;
    }
    .about-rule-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #ffffff;
        padding: 16px;
        transition: border-color 0.3s ease, background-color 0.3s ease;
    }
    .about-rule-card:hover {
        border-color: #6ee7b7;
        background-color: rgba(236, 253, 245, 0.3);
    }
    .about-rule-num {
        width: 28px;
        height: 28px;
        border-radius: 9999px;
        background-color: #ecfdf5;
        color: #0d8a53;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: background-color 0.3s ease, color 0.3s ease;
    }
    .about-rule-card:hover .about-rule-num {
        background-color: #0d8a53;
        color: #ffffff;
    }
    .about-location-card {
        background: linear-gradient(90deg, rgba(236, 253, 245, 0.9) 0%, #ffffff 55%, rgba(240, 253, 250, 0.7) 100%);
        border: 1px solid #a7f3d0 !important;
    }
    .about-cta-arrow {
        transition: transform 0.25s ease;
    }
    .about-cta-btn:hover .about-cta-arrow {
        transform: translateX(4px);
    }
    .reveal-section {
        opacity: 0;
        transform: translateY(16px);
        transition: opacity 0.7s ease-out, transform 0.7s ease-out;
    }
    .reveal-section.is-visible {
        opacity: 1;
        transform: translateY(0);
    }
    .about-sections-stack > section + section {
        margin-top: 1.5rem;
    }
</style>

<div class="about-sections-stack max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6" style="max-width: 72rem; margin-left: auto; margin-right: auto; padding-top: 2rem; padding-bottom: 2rem;">

    <!-- BAGIAN 1: HERO PROFIL -->
    <section class="about-card about-hero-card reveal-section rounded-2xl border border-slate-200 bg-gradient-to-br from-white via-white to-emerald-50/70 border-t-4 border-t-[#0d8a53] p-6 sm:p-8 shadow-sm opacity-0 translate-y-4 transition-all duration-700 ease-out" style="padding: 24px 28px;">
        <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3" style="background-color: #ecfdf5; border: 1px solid #a7f3d0; color: #0d8a53; font-size: 0.78rem; font-weight: 600;">
            <i class="bi bi-building"></i>
            <span>Profil Venue Olahraga</span>
        </div>

        <h1 class="h2 fw-bold text-dark mb-2" style="color: #0f172a;">
            Tentang {{ $venueSettings['venue_name'] ?? 'SM Sport Center' }}
        </h1>
        <p class="text-muted mb-4" style="max-width: 760px; line-height: 1.7; font-size: 0.96rem;">
            SM Sport Center adalah fasilitas olahraga futsal dan badminton yang berlokasi di Jati Padang, Pasar Minggu, Jakarta Selatan. Kami menyediakan lapangan yang terawat, pencahayaan yang memadai, serta sistem pemesanan jadwal daring agar pengunjung dapat melihat ketersediaan jam bermain secara langsung tanpa harus datang ke lokasi terlebih dahulu.
        </p>

        <div class="mb-4 d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('beranda') }}" class="btn btn-primary about-cta-btn fw-semibold shadow-sm d-inline-flex align-items-center gap-2" style="background-color: #0d8a53 !important; border-color: #0d8a53 !important; border-radius: 10px; padding: 10px 20px;">
                <span>Lihat Jadwal &amp; Booking Sekarang</span>
                <span class="about-cta-arrow" aria-hidden="true">→</span>
            </a>
        </div>

        <!-- 3 Kartu Angka Ringkas -->
        <div class="about-grid-3">
            <div class="about-highlight-box bg-emerald-50/60 border border-emerald-100 hover:-translate-y-0.5 hover:shadow-sm transition duration-300">
                <div class="fw-bold mb-1" style="font-size: 1.25rem; color: #0d8a53;">5 Lapangan Standar</div>
                <div class="small text-muted">Pilihan lapangan futsal dan badminton untuk latihan rutin maupun pertandingan komunitas.</div>
            </div>
            <div class="about-highlight-box bg-emerald-50/60 border border-emerald-100 hover:-translate-y-0.5 hover:shadow-sm transition duration-300">
                <div class="fw-bold mb-1" style="font-size: 1.25rem; color: #0d8a53;">Operasional {{ $venueSettings['venue_hours'] ?? '08:00 - 23:00 WIB' }}</div>
                <div class="small text-muted">Buka setiap hari dari pagi hingga malam, termasuk akhir pekan dan hari libur.</div>
            </div>
            <div class="about-highlight-box bg-emerald-50/60 border border-emerald-100 hover:-translate-y-0.5 hover:shadow-sm transition duration-300">
                <div class="fw-bold mb-1" style="font-size: 1.25rem; color: #0d8a53;">Konfirmasi Booking Cepat</div>
                <div class="small text-muted">Jadwal diperbarui otomatis dan konfirmasi pembayaran dilayani langsung melalui WhatsApp Admin.</div>
            </div>
        </div>
    </section>

    <!-- BAGIAN 2: SPESIFIKASI LAPANGAN & FOTO ASLI -->
    <section class="about-card reveal-section rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm opacity-0 translate-y-4 transition-all duration-700 ease-out" style="padding: 24px 28px;">
        <div class="mb-4">
            <h2 class="h5 fw-bold mb-1" style="color: #0f172a;">Spesifikasi Lapangan</h2>
            <p class="small text-muted mb-0">Permukaan lapangan dirawat berkala agar nyaman dan aman digunakan bermain.</p>
        </div>

        <div class="about-spec-grid grid grid-cols-1 lg:grid-cols-3">
            <!-- Kartu Futsal 1: Interlock Vinyl FIFA -->
            <div class="about-spec-card group rounded-xl border border-slate-200 bg-white p-5 transition-all duration-300 hover:-translate-y-1 hover:border-emerald-300 hover:shadow-md">
                <div class="about-photo-frame overflow-hidden rounded-xl mb-3">
                    <img src="{{ asset('images/futsal-arena.jpg') }}" alt="Lapangan Futsal 1 Interlock Vinyl FIFA SM Sport Center" class="w-full h-56 object-cover rounded-xl transition duration-500 group-hover:scale-105">
                </div>
                <div class="mb-2">
                    <h3 class="h6 fw-bold mb-2" style="color: #0f172a;">Lapangan Futsal 1</h3>
                    <span class="d-inline-block rounded-pill fw-semibold" style="background-color: #ecfdf5; color: #0d8a53; font-size: 0.72rem; padding: 4px 10px;">
                        Interlock Vinyl FIFA
                    </span>
                </div>
                <div class="small fw-semibold mb-2" style="color: #0d8a53;">
                    <i class="bi bi-rulers me-1"></i> Standar FIFA • 25m × 15m (10 Pemain / 5 vs 5)
                </div>
                <p class="small text-muted mb-0" style="line-height: 1.65;">
                    Menggunakan lantai <strong>Interlock Vinyl standar FIFA</strong> dengan daya cengkeram stabil dan pantulan bola merata, ideal untuk permainan cepat dan akurat.
                </p>
            </div>

            <!-- Kartu Futsal 2: Rumput Sintetis Premium -->
            <div class="about-spec-card group rounded-xl border border-slate-200 bg-white p-5 transition-all duration-300 hover:-translate-y-1 hover:border-emerald-300 hover:shadow-md">
                <div class="about-photo-frame overflow-hidden rounded-xl mb-3">
                    <img src="{{ asset('images/futsal-sintetis.jpg') }}" alt="Lapangan Futsal 2 Rumput Sintetis Premium SM Sport Center" class="w-full h-56 object-cover rounded-xl transition duration-500 group-hover:scale-105">
                </div>
                <div class="mb-2">
                    <h3 class="h6 fw-bold mb-2" style="color: #0f172a;">Lapangan Futsal 2</h3>
                    <span class="d-inline-block rounded-pill fw-semibold" style="background-color: #ecfdf5; color: #0d8a53; font-size: 0.72rem; padding: 4px 10px;">
                        Rumput Sintetis Premium
                    </span>
                </div>
                <div class="small fw-semibold mb-2" style="color: #0d8a53;">
                    <i class="bi bi-rulers me-1"></i> Standar FIFA • 25m × 15m (10 Pemain / 5 vs 5)
                </div>
                <p class="small text-muted mb-0" style="line-height: 1.65;">
                    Dilapisi <strong>Rumput Sintetis Premium</strong> dengan bantalan empuk peredam cedera untuk kenyamanan ekstra saat berlari, berbelok, dan bertanding 5 vs 5.
                </p>
            </div>

            <!-- Kartu Badminton: Karpet Vinyl Standar BWF -->
            <div class="about-spec-card group rounded-xl border border-slate-200 bg-white p-5 transition-all duration-300 hover:-translate-y-1 hover:border-emerald-300 hover:shadow-md">
                <div class="about-photo-frame overflow-hidden rounded-xl mb-3">
                    <img src="{{ asset('images/badminton-arena.jpg') }}" alt="Lapangan Badminton Karpet Vinyl Standar BWF SM Sport Center" class="w-full h-56 object-cover rounded-xl transition duration-500 group-hover:scale-105">
                </div>
                <div class="mb-2">
                    <h3 class="h6 fw-bold mb-2" style="color: #0f172a;">Lapangan Badminton</h3>
                    <span class="d-inline-block rounded-pill fw-semibold" style="background-color: #eff6ff; color: #1d4ed8; font-size: 0.72rem; padding: 4px 10px;">
                        Karpet Vinyl Standar BWF
                    </span>
                </div>
                <div class="small fw-semibold mb-2" style="color: #1d4ed8;">
                    <i class="bi bi-rulers me-1"></i> Standar BWF • 13,40m × 6,10m (Ganda / Tunggal)
                </div>
                <p class="small text-muted mb-0" style="line-height: 1.65;">
                    Menggunakan <strong>Karpet Vinyl Standar BWF</strong> anti-selip dengan garis lapangan yang jelas (5,18m tunggal), jarak antar-lapangan lega, serta tata lampu yang tidak menyilaukan.
                </p>
            </div>
        </div>
    </section>

    <!-- BAGIAN 3: FASILITAS VENUE -->
    <section class="about-card reveal-section rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm opacity-0 translate-y-4 transition-all duration-700 ease-out" style="padding: 24px 28px;">
        <div>
            <h2 class="h5 fw-bold mb-1" style="color: #0f172a;">Fasilitas Venue</h2>
            <p class="small text-muted mb-0">Fasilitas penunjang yang tersedia untuk kenyamanan pemain dan pengunjung.</p>
        </div>

        <div class="about-grid-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-6" style="margin-top: 24px;">
            <div class="about-facility-card group relative overflow-hidden rounded-2xl border border-slate-200/90 bg-gradient-to-b from-white to-emerald-50/30 p-6 transition-all duration-300 hover:-translate-y-1.5 hover:border-emerald-400 hover:shadow-lg hover:shadow-emerald-900/5 after:absolute after:bottom-0 after:left-0 after:h-1 after:w-0 after:bg-[#0d8a53] after:transition-all after:duration-300 group-hover:after:w-full">
                <div class="about-facility-icon h-12 w-12 rounded-xl bg-emerald-100/80 text-[#0d8a53] flex items-center justify-center transition-all duration-300 group-hover:scale-110 group-hover:bg-[#0d8a53] group-hover:text-white">
                    <i class="bi bi-p-circle fs-5"></i>
                </div>
                <div>
                    <h3 class="h6 fw-bold mb-1" style="color: #0f172a;">Parkir Gratis</h3>
                    <p class="small text-muted mb-0">Area parkir luas untuk motor maupun mobil tanpa biaya tambahan bagi penyewa.</p>
                </div>
            </div>

            <div class="about-facility-card group relative overflow-hidden rounded-2xl border border-slate-200/90 bg-gradient-to-b from-white to-emerald-50/30 p-6 transition-all duration-300 hover:-translate-y-1.5 hover:border-emerald-400 hover:shadow-lg hover:shadow-emerald-900/5 after:absolute after:bottom-0 after:left-0 after:h-1 after:w-0 after:bg-[#0d8a53] after:transition-all after:duration-300 group-hover:after:w-full">
                <div class="about-facility-icon h-12 w-12 rounded-xl bg-emerald-100/80 text-[#0d8a53] flex items-center justify-center transition-all duration-300 group-hover:scale-110 group-hover:bg-[#0d8a53] group-hover:text-white">
                    <i class="bi bi-droplet fs-5"></i>
                </div>
                <div>
                    <h3 class="h6 fw-bold mb-1" style="color: #0f172a;">Toilet &amp; Ruang Ganti</h3>
                    <p class="small text-muted mb-0">Kamar mandi, toilet, dan ruang ganti bersih untuk persiapan sebelum maupun sesudah main.</p>
                </div>
            </div>

            <div class="about-facility-card group relative overflow-hidden rounded-2xl border border-slate-200/90 bg-gradient-to-b from-white to-emerald-50/30 p-6 transition-all duration-300 hover:-translate-y-1.5 hover:border-emerald-400 hover:shadow-lg hover:shadow-emerald-900/5 after:absolute after:bottom-0 after:left-0 after:h-1 after:w-0 after:bg-[#0d8a53] after:transition-all after:duration-300 group-hover:after:w-full">
                <div class="about-facility-icon h-12 w-12 rounded-xl bg-emerald-100/80 text-[#0d8a53] flex items-center justify-center transition-all duration-300 group-hover:scale-110 group-hover:bg-[#0d8a53] group-hover:text-white">
                    <i class="bi bi-moon-stars fs-5"></i>
                </div>
                <div>
                    <h3 class="h6 fw-bold mb-1" style="color: #0f172a;">Mushola</h3>
                    <p class="small text-muted mb-0">Tersedia ruang ibadah yang bersih dan tenang lengkap dengan tempat wudhu.</p>
                </div>
            </div>

            <div class="about-facility-card group relative overflow-hidden rounded-2xl border border-slate-200/90 bg-gradient-to-b from-white to-emerald-50/30 p-6 transition-all duration-300 hover:-translate-y-1.5 hover:border-emerald-400 hover:shadow-lg hover:shadow-emerald-900/5 after:absolute after:bottom-0 after:left-0 after:h-1 after:w-0 after:bg-[#0d8a53] after:transition-all after:duration-300 group-hover:after:w-full">
                <div class="about-facility-icon h-12 w-12 rounded-xl bg-emerald-100/80 text-[#0d8a53] flex items-center justify-center transition-all duration-300 group-hover:scale-110 group-hover:bg-[#0d8a53] group-hover:text-white">
                    <i class="bi bi-cup-hot fs-5"></i>
                </div>
                <div>
                    <h3 class="h6 fw-bold mb-1" style="color: #0f172a;">Kantin</h3>
                    <p class="small text-muted mb-0">Menyediakan air mineral, minuman dingin, dan makanan ringan di area istirahat.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- BAGIAN 4: TATA TERTIB & CARA BOOKING -->
    <section class="about-card reveal-section rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm opacity-0 translate-y-4 transition-all duration-700 ease-out" style="padding: 24px 28px;">
        <h2 class="h5 fw-bold mb-1" style="color: #0f172a;">Tata Tertib &amp; Ketentuan Booking</h2>
        <p class="small text-muted mb-3">Beberapa hal yang perlu diperhatikan bersama demi kenyamanan seluruh pemain.</p>

        <div class="about-grid-2">
            <div class="about-rule-card group d-flex align-items-start gap-3 transition-all duration-300 hover:border-emerald-300 hover:bg-emerald-50/30">
                <span class="about-rule-num fw-bold group-hover:bg-[#0d8a53] group-hover:text-white transition-colors duration-300">1</span>
                <div>
                    <div class="fw-semibold small text-dark mb-0.5">Sepatu Olahraga yang Sesuai</div>
                    <div class="small text-muted">Gunakan sepatu futsal (IC/TF) atau sepatu badminton bersol karet non-marking. Dilarang memakai sepatu pul besi atau sepatu kotor dari luar.</div>
                </div>
            </div>

            <div class="about-rule-card group d-flex align-items-start gap-3 transition-all duration-300 hover:border-emerald-300 hover:bg-emerald-50/30">
                <span class="about-rule-num fw-bold group-hover:bg-[#0d8a53] group-hover:text-white transition-colors duration-300">2</span>
                <div>
                    <div class="fw-semibold small text-dark mb-0.5">Ketepatan Waktu Bermain</div>
                    <div class="small text-muted">Mohon hadir minimal 10 menit sebelum jam main dimulai. Waktu bermain berakhir tepat sesuai jadwal agar penyewa berikutnya dapat masuk tepat waktu.</div>
                </div>
            </div>

            <div class="about-rule-card group d-flex align-items-start gap-3 transition-all duration-300 hover:border-emerald-300 hover:bg-emerald-50/30">
                <span class="about-rule-num fw-bold group-hover:bg-[#0d8a53] group-hover:text-white transition-colors duration-300">3</span>
                <div>
                    <div class="fw-semibold small text-dark mb-0.5">Menjaga Kebersihan Area</div>
                    <div class="small text-muted">Buang sampah botol dan kemasan pada tempat yang disediakan. Dilarang merokok maupun membawa makanan ke dalam area lapangan.</div>
                </div>
            </div>

            <div class="about-rule-card group d-flex align-items-start gap-3 transition-all duration-300 hover:border-emerald-300 hover:bg-emerald-50/30">
                <span class="about-rule-num fw-bold group-hover:bg-[#0d8a53] group-hover:text-white transition-colors duration-300">4</span>
                <div>
                    <div class="fw-semibold small text-dark mb-0.5">Konfirmasi DP &amp; Pelunasan</div>
                    <div class="small text-muted">Setelah mengisi formulir pemesanan, segera lakukan konfirmasi pembayaran DP atau lunas melalui WhatsApp Admin dalam batas waktu <strong>10 menit</strong> sebelum slot kedaluwarsa dan terlepas otomatis.</div>
                </div>
            </div>
        </div>
    </section>

    <!-- BAGIAN 5: LOKASI & CTA -->
    <section class="about-card about-location-card reveal-section rounded-2xl border border-emerald-200 bg-gradient-to-r from-emerald-50/90 via-white to-teal-50/70 p-6 sm:p-8 shadow-sm opacity-0 translate-y-4 transition-all duration-700 ease-out" style="padding: 24px 28px;">
        <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
            <div>
                <h2 class="h5 fw-bold mb-1" style="color: #0f172a;">Lokasi {{ $venueSettings['venue_name'] ?? 'SM Sport Center' }}</h2>
                <p class="small text-muted mb-1">
                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                    {{ $venueSettings['venue_address'] ?? 'Jati Padang, RT/RW 006/003, Pasar Minggu, Jakarta Selatan' }}
                </p>
                <p class="small text-muted mb-0">
                    <i class="bi bi-clock text-success me-1"></i>
                    Jam Operasional: <strong>{{ $venueSettings['venue_hours'] ?? '08:00 - 23:00 WIB' }}</strong>
                </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ $venueSettings['maps_url'] ?? 'https://www.google.com/maps/search/?api=1&query=Jati+Padang+Pasar+Minggu+Jakarta+Selatan' }}"
                   target="_blank" rel="noopener noreferrer"
                   class="btn btn-outline-secondary px-3 py-2 fw-semibold text-sm d-inline-flex align-items-center gap-1.5 bg-white">
                    <i class="bi bi-map"></i>
                    <span>Buka di Google Maps</span>
                </a>
            </div>
        </div>
    </section>

</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sections = document.querySelectorAll('.reveal-section');
    const showSection = (el) => {
        el.classList.add('is-visible');
        el.classList.remove('opacity-0', 'translate-y-4');
    };

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    showSection(entry.target);
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });

        sections.forEach((sec, idx) => {
            if (idx === 0) {
                requestAnimationFrame(() => showSection(sec));
            } else {
                observer.observe(sec);
            }
        });
    } else {
        sections.forEach(showSection);
    }
});
</script>
@endpush
@endsection
