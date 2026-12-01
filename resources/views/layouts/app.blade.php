<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="SM Sport Center - Booking Lapangan Futsal & Badminton Mudah, Cepat, dan Instan Tanpa Ribet.">
    <meta name="theme-color" content="#059669">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="{{ asset('images/icon-192.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/sm-sport-logo.svg') }}">
    <title>@yield('title', 'Booking Lapangan Futsal & Badminton') - SM Sport Center</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --bg-page: #F8FAFC;
            --bg-card: #FFFFFF;
            --text-heading: #0F172A;
            --text-body: #334155;
            --text-muted: #64748B;
            --primary-emerald: #059669;
            --primary-emerald-hover: #047857;
            --primary-emerald-light: #ECFDF5;
            --primary-emerald-border: #A7F3D0;
            --border-subtle: #E2E8F0;
            --font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }

        html, body {
            max-width: 100vw;
            overflow-x: clip !important;
        }

        body {
            background-color: var(--bg-page) !important;
            color: var(--text-body) !important;
            font-family: var(--font-family) !important;
            font-size: 0.935rem;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        h1, h2, h3, h4, h5, h6,
        .h1, .h2, .h3, .h4, .h5, .h6 {
            color: var(--text-heading);
            font-weight: 700;
            letter-spacing: -0.015em;
        }

        a {
            color: var(--primary-emerald);
            text-decoration: none;
        }

        a:hover {
            color: var(--primary-emerald-hover);
        }

        /* Navbar: Sticky, Bersih & Minimalis */
        .site-navbar {
            background-color: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-bottom: 1px solid #E2E8F0 !important;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06) !important;
            position: -webkit-sticky !important;
            position: sticky !important;
            top: 0 !important;
            z-index: 1040 !important;
        }

        @media (min-width: 768px) {
            .site-navbar .navbar-collapse {
                background: transparent !important;
                border: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin-top: 0 !important;
            }
        }

        @media (max-width: 991.98px) {
            .site-navbar .navbar-collapse {
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                z-index: 1050;
                background-color: #FFFFFF !important;
                border-top: 1px solid #E2E8F0;
                border-bottom: 1px solid #E2E8F0;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
                padding: 1rem;
            }
            .site-navbar .navbar-collapse .nav-link,
            .site-navbar .navbar-collapse .btn {
                width: 100%;
                display: flex;
                align-items: center;
                gap: 0.75rem;
                padding: 0.625rem 0.75rem;
                border-radius: 0.5rem;
                justify-content: flex-start;
            }
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.15rem;
            color: var(--text-heading) !important;
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .brand-monogram {
            width: 36px;
            height: 36px;
            background: var(--primary-emerald);
            color: #FFFFFF !important;
            font-weight: 800;
            font-size: 0.92rem;
            letter-spacing: -0.04em;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(5, 150, 105, 0.25);
            flex-shrink: 0;
            line-height: 1;
            user-select: none;
        }

        .brand-badge {
            width: 36px;
            height: 36px;
            background: var(--primary-emerald-light);
            border: 1px solid var(--primary-emerald-border);
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-emerald);
            font-size: 1.15rem;
        }

        .site-navbar .nav-link {
            color: var(--text-body) !important;
            font-weight: 500;
            font-size: 0.92rem;
            padding: 0.5rem 0.85rem !important;
            border-radius: 7px;
            transition: all 0.15s ease;
        }

        .site-navbar .nav-link:hover {
            color: var(--primary-emerald) !important;
            background-color: var(--primary-emerald-light);
        }

        .nav-uniform-item {
            height: 38px !important;
            padding: 0 14px !important;
            font-size: 14px !important;
            border-radius: 10px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 6px !important;
            line-height: 1 !important;
            white-space: nowrap !important;
        }

        /* Buttons & Touch Targets */
        .btn {
            font-weight: 600;
            border-radius: 8px;
            touch-action: manipulation;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
        }

        .btn-primary {
            background-color: var(--primary-emerald) !important;
            border-color: var(--primary-emerald) !important;
            color: #FFFFFF !important;
        }

        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--primary-emerald-hover) !important;
            border-color: var(--primary-emerald-hover) !important;
            transform: translateY(-1px);
        }

        .btn-outline-primary {
            color: var(--primary-emerald) !important;
            border-color: var(--primary-emerald) !important;
            background-color: transparent !important;
        }

        .btn-outline-primary:hover {
            background-color: var(--primary-emerald) !important;
            color: #FFFFFF !important;
        }

        .btn-outline-secondary {
            color: var(--text-body) !important;
            border-color: #CBD5E1 !important;
            background-color: #FFFFFF !important;
        }

        .btn-outline-secondary:hover {
            background-color: #F1F5F9 !important;
            border-color: #94A3B8 !important;
            color: var(--text-heading) !important;
        }

        /* Cards */
        .card {
            background-color: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            transition: all 0.2s ease;
        }

        /* Slot Jam Interaktif */
        .slot-btn {
            border-radius: 8px;
            padding: 8px 10px;
            font-size: 0.825rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            min-height: 44px;
            touch-action: manipulation;
            transition: all 0.15s ease;
            border: 1px solid var(--border-subtle);
            text-align: left;
            background-color: #FFFFFF;
            color: var(--text-heading);
        }

        .slot-btn.slot-available {
            border-color: #CBD5E1;
            cursor: pointer;
        }

        .slot-btn.slot-available:hover {
            background-color: var(--primary-emerald-light);
            border-color: var(--primary-emerald);
            color: var(--primary-emerald);
        }

        .slot-btn.slot-selected {
            background-color: var(--primary-emerald) !important;
            border-color: var(--primary-emerald) !important;
            color: #FFFFFF !important;
            box-shadow: 0 2px 6px rgba(5, 150, 105, 0.35);
        }

        .slot-btn.slot-selected .slot-badge {
            background: rgba(255, 255, 255, 0.25) !important;
            color: #FFFFFF !important;
        }

        .slot-btn.slot-booked {
            background-color: #F8FAFC !important;
            border-color: #E2E8F0 !important;
            color: #94A3B8 !important;
            cursor: not-allowed;
            opacity: 0.75;
        }

        /* Floating WhatsApp Button */
        .floating-whatsapp {
            position: fixed !important;
            bottom: 20px !important;
            right: 20px !important;
            z-index: 9999 !important;
            background: #059669;
            color: #FFFFFF !important;
            border-radius: 999px;
            padding: 10px 18px;
            font-weight: 600;
            font-size: 0.875rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 16px rgba(5, 150, 105, 0.4);
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .floating-whatsapp:hover {
            background: #047857;
            color: #FFFFFF !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(5, 150, 105, 0.5);
        }

        /* Safe padding bottom for mobile & desktop */
        main {
            padding-bottom: 6rem !important;
            flex: 1 0 auto;
        }

        .site-footer {
            background: #FFFFFF;
            border-top: 1px solid var(--border-subtle);
            padding: 2.5rem 0 6rem 0 !important;
            color: var(--text-muted);
            font-size: 0.875rem;
        }

        /* Mobile navbar explicit collapse */
        @media (min-width: 768px) {
            .site-navbar .navbar-collapse {
                background: transparent !important;
                border: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin-top: 0 !important;
            }
        }

        @media (max-width: 991.98px) {
            .site-navbar .navbar-collapse:not(.show) {
                display: none !important;
            }
        }

        @media (max-width: 767.98px) {
            .floating-whatsapp {
                bottom: 16px !important;
                right: 16px !important;
                padding: 8px 13px !important;
                font-size: 0.8rem !important;
                z-index: 1050 !important;
            }
            main {
                padding-bottom: 6rem !important;
            }
            .site-footer {
                padding-bottom: 6rem !important;
            }
            .btn {
                min-height: 42px;
            }
            .btn-sm {
                min-height: 38px;
            }
        }

        /* Back Navigation Pill Button */
        .back-pill-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border-radius: 9999px;
            border: 1px solid rgba(226, 232, 240, 0.9);
            background-color: rgba(255, 255, 255, 0.9);
            padding: 0.375rem 0.875rem;
            font-size: 0.75rem;
            line-height: 1rem;
            font-weight: 500;
            color: #475569;
            box-shadow: 0 1px 2px 0 rgba(15, 23, 42, 0.05);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            text-decoration: none;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .back-pill-btn:hover {
            border-color: #6EE7B7;
            background-color: rgba(236, 253, 245, 0.7);
            color: #047857;
            box-shadow: 0 1px 3px 0 rgba(15, 23, 42, 0.1), 0 1px 2px -1px rgba(15, 23, 42, 0.1);
        }

        .back-pill-btn:active {
            transform: scale(0.95);
        }

        .back-pill-icon {
            display: inline-flex;
            width: 1rem;
            height: 1rem;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            background-color: #F1F5F9;
            color: #64748B;
            flex-shrink: 0;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .back-pill-icon svg {
            width: 0.75rem;
            height: 0.75rem;
            display: block;
        }

        .back-pill-btn:hover .back-pill-icon {
            transform: translateX(-2px);
            background-color: #D1FAE5;
            color: #047857;
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-50 text-slate-800 overflow-x-clip">

    <!-- NAVBAR STICKY GLOBAL: Logo, Beranda, Cek Status, Login/Admin -->
    <nav class="navbar navbar-expand-lg site-navbar sticky top-0 z-40 w-full bg-white/95 backdrop-blur border-b border-slate-200 shadow-sm transition-all duration-300">
        <div class="container max-w-6xl mx-auto px-4 sm:px-6 h-16" style="display: flex; align-items: center; justify-content: space-between;">
            <a class="navbar-brand flex items-center gap-2.5 m-0" href="{{ url('/') }}">
                <span class="brand-monogram">SM</span>
                <span>SM Sport Center</span>
            </a>

            <!-- Mobile Toggle -->
            <button class="navbar-toggler border-0 shadow-none position-relative z-50" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list fs-3 text-dark"></i>
            </button>

            <div class="collapse navbar-collapse bg-white border-t border-slate-200 shadow-lg px-4 py-4 space-y-2 transition-all duration-200 ease-out md:static md:flex md:items-center md:gap-6 md:bg-transparent md:shadow-none md:border-0 md:p-0 md:mt-0" id="navbarContent">
                <ul class="navbar-nav ms-auto flex items-center gap-2 mb-0">
                    @if(request()->routeIs('about'))
                        <li class="nav-item flex items-center">
                            <a class="nav-link nav-uniform-item fw-semibold transition-all duration-200 ease-out active bg-emerald-50 text-emerald-700 border border-emerald-200" href="{{ route('about') }}">
                                <i class="bi bi-building"></i>
                                <span>Tentang Kami</span>
                            </a>
                        </li>
                    @endif
                    <li class="nav-item flex items-center">
                        <a class="nav-link nav-uniform-item fw-semibold transition-all duration-200 ease-out {{ request()->routeIs('beranda') ? 'active bg-[#0d8a53] text-white border border-[#0d8a53]' : 'bg-emerald-50 text-[#0d8a53] border border-emerald-200 hover:bg-[#0d8a53] hover:text-white' }}"
                           style="{{ request()->routeIs('beranda') ? 'background-color: #0d8a53 !important; color: #ffffff !important; border: 1px solid #0d8a53 !important;' : 'background-color: #ecfdf5 !important; color: #0d8a53 !important; border: 1px solid #a7f3d0 !important;' }}"
                           href="{{ route('beranda') }}">
                            <i class="bi bi-calendar-check"></i>
                            <span>Jadwal &amp; Booking Online</span>
                        </a>
                    </li>
                    <li class="nav-item flex items-center">
                        <a class="nav-link nav-uniform-item fw-semibold transition-all duration-200 ease-out {{ request()->routeIs('reservations.check') ? 'active bg-emerald-50 text-emerald-700 border border-emerald-200' : 'text-slate-700 hover:text-emerald-700' }}" href="{{ route('reservations.check') }}">
                            <i class="bi bi-search"></i>
                            <span>Cek Status Pesanan</span>
                        </a>
                    </li>
                    @auth
                        @if(auth()->user()->isAdmin())
                            <li class="nav-item flex items-center">
                                <a href="{{ route('admin.dashboard') }}" class="nav-uniform-item fw-semibold bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-600 hover:text-white transition-all duration-200 ease-out text-decoration-none">
                                    <i class="bi bi-speedometer2"></i>
                                    <span>Dashboard Admin</span>
                                </a>
                            </li>
                            <li class="nav-item flex items-center">
                                <form action="{{ route('logout') }}" method="POST" class="d-inline-flex align-items-center m-0">
                                    @csrf
                                    <button type="submit" class="nav-uniform-item fw-semibold bg-white border border-slate-200 text-slate-600 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50 transition-all duration-200 ease-out" title="Keluar dari Akun Admin">
                                        <i class="bi bi-box-arrow-right"></i>
                                        <span>Logout</span>
                                    </button>
                                </form>
                            </li>
                        @else
                            <li class="nav-item flex items-center">
                                <form action="{{ route('logout') }}" method="POST" class="d-inline-flex align-items-center m-0">
                                    @csrf
                                    <button type="submit" class="nav-uniform-item fw-semibold bg-white border border-slate-200 text-slate-600 hover:text-rose-600 hover:border-rose-200 hover:bg-rose-50 transition-all duration-200 ease-out">
                                        <i class="bi bi-box-arrow-right"></i>
                                        <span>Logout</span>
                                    </button>
                                </form>
                            </li>
                        @endif
                    @else
                        <li class="nav-item flex items-center">
                            <a href="{{ route('login') }}" class="nav-uniform-item fw-semibold bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-800 transition-all duration-200 ease-out text-decoration-none" title="Masuk ke Panel Pengelola">
                                <i class="bi bi-lock"></i>
                                <span>Login Admin</span>
                            </a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <!-- KONTEN UTAMA -->
    <main class="pb-24">
        @if(session('success'))
            <div class="container mt-3">
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2" style="background-color: #ECFDF5; border-left: 4px solid #059669 !important; color: #065F46;" role="alert">
                    <i class="bi bi-check-circle-fill text-success fs-5"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="container mt-3">
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2" style="background-color: #FEF2F2; border-left: 4px solid #EF4444 !important; color: #991B1B;" role="alert">
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @if(session('warning'))
            <div class="container mt-3">
                <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm d-flex align-items-center gap-2" style="background-color: #FFFBEB; border-left: 4px solid #F59E0B !important; color: #92400E;" role="alert">
                    <i class="bi bi-exclamation-circle-fill text-warning fs-5"></i>
                    <div>{{ session('warning') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- FOOTER SEDERHANA -->
    <footer class="site-footer pb-24">
        <div class="container">
            <div class="row g-3 align-items-center justify-content-between">
                <div class="col-md-6 text-center text-md-start">
                    <div class="fw-bold text-dark mb-1 d-flex align-items-center justify-content-center justify-content-md-start gap-2">
                        <span class="brand-monogram" style="width: 26px; height: 26px; font-size: 0.72rem; border-radius: 6px;">SM</span>
                        <span>{{ $venueSettings['venue_name'] ?? 'SM Sport Center' }}</span>
                    </div>
                    <div class="small text-muted d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2">
                        <span>
                            <i class="bi bi-geo-alt text-danger me-1"></i> {{ $venueSettings['venue_address'] ?? 'Jati Padang, RT/RW 006/003, Pasar Minggu, Jakarta Selatan' }}
                        </span>
                        <a href="{{ $venueSettings['maps_url'] ?? 'https://www.google.com/maps/search/?api=1&query=Jati+Padang+Pasar+Minggu+Jakarta+Selatan' }}"
                           target="_blank" rel="noopener noreferrer"
                           class="btn btn-outline-success btn-sm py-0 px-2 fw-semibold d-inline-flex align-items-center gap-1"
                           style="font-size: 0.72rem; border-radius: 6px;">
                            <i class="bi bi-map"></i>
                            <span>Buka di Google Maps</span>
                        </a>
                    </div>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <div class="small text-muted mb-1">
                        <i class="bi bi-clock text-success me-1"></i> Buka Setiap Hari: <strong>{{ $venueSettings['venue_hours'] ?? '08:00 - 23:00 WIB' }}</strong>
                    </div>
                    <div class="small">
                        <i class="bi bi-whatsapp text-success me-1"></i> Bantuan WhatsApp Admin: 
                        <a href="https://wa.me/{{ $venueSettings['admin_whatsapp'] ?? '6281384665386' }}?text=Halo%20Admin%20SM%20Sport%20Center%2C%20saya%20ingin%20bertanya%20seputar%20booking%20lapangan" target="_blank" rel="noopener noreferrer" class="fw-bold text-success">
                            {{ $venueSettings['admin_whatsapp_display'] ?? '0813-8466-5386' }}
                        </a>
                    </div>
                </div>
            </div>
            <div class="pt-3 mt-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-muted">
                <div>
                    &copy; {{ date('Y') }} <strong>SM Sport Center</strong>. Sistem Booking Lapangan Olahraga.
                </div>
                <div>
                    @auth
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="text-secondary text-decoration-none">
                                <i class="bi bi-shield-lock me-1"></i> Dashboard Admin
                            </a>
                        @else
                            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-link btn-sm text-secondary text-decoration-none p-0">Logout</button>
                            </form>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="text-secondary text-decoration-none" title="Masuk ke Panel Pengelola SM Sport Center">
                            <i class="bi bi-shield-lock me-1"></i> Portal Admin
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    @stack('scripts')

    <!-- TOMBOL FLOATING WHATSAPP (Langsung sebelum </body> agar fixed di semua halaman) -->
    @if(!auth()->check() || !auth()->user()->isAdmin())
        <a href="https://wa.me/{{ $venueSettings['admin_whatsapp'] ?? '6281384665386' }}?text=Halo%20Admin%20SM%20Sport%20Center%20Pasar%20Minggu%2C%20saya%20ingin%20bertanya%20seputar%20jadwal%20lapangan" class="floating-whatsapp fixed bottom-5 right-5 z-50" style="position: fixed !important; bottom: 20px !important; right: 20px !important; z-index: 9999 !important;" target="_blank" rel="noopener noreferrer" aria-label="Chat WhatsApp Admin">
            <i class="bi bi-whatsapp fs-5"></i>
            <span>Chat Admin</span>
        </a>
    @endif
</body>
</html>
