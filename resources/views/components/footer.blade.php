@props(['venueSettings' => []])

<!-- FOOTER BERSIH HALAMAN PUBLIK -->
<footer class="site-footer">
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
        <div class="pt-3 mt-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 small text-muted">
            <div class="text-center text-sm-start">
                &copy; {{ date('Y') }} <strong>{{ $venueSettings['venue_name'] ?? 'SM Sport Center' }}</strong>. Sistem Booking Lapangan Olahraga.
            </div>
            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-sm-end gap-3">
                @if(!request()->routeIs('login') && (!auth()->check() || !auth()->user()->isAdmin()))
                    <a href="https://wa.me/{{ $venueSettings['admin_whatsapp'] ?? '6281384665386' }}?text=Halo%20Admin%20SM%20Sport%20Center%20Pasar%20Minggu%2C%20saya%20ingin%20bertanya%20seputar%20jadwal%20lapangan"
                       class="btn btn-success btn-sm rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-2 text-white shadow-sm"
                       style="background-color: #059669; border-color: #059669;"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="Chat WhatsApp Admin">
                        <i class="bi bi-whatsapp"></i>
                        <span>Chat Admin</span>
                    </a>
                @endif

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
