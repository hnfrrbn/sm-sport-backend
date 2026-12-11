@extends('layouts.app')

@section('title', 'Login Admin - SM Sport Center')

@section('content')
<div class="container py-12 my-10 login-page-shell">
    <div class="row justify-content-center w-100 mx-0">
        <div class="col-11 col-sm-10 col-md-8 col-lg-6 col-xl-5 px-0">
            <!-- Card Login Modern Centered -->
            <div class="card shadow-sm border bg-white rounded-4 login-card p-8 sm:p-10">

                <!-- Tautan Kembali di Bagian Atas Kartu Login -->
                <div class="mb-4 text-start">
                    <a href="{{ route('beranda') }}"
                       class="login-back-link inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 hover:text-emerald-800 text-decoration-none">
                        <svg class="login-back-link-icon w-4 h-4 flex-shrink-0"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="m12 19-7-7 7-7" />
                            <path d="M19 12H5" />
                        </svg>
                        <span>Kembali ke Pemesanan Lapangan</span>
                    </a>
                </div>

                <!-- Header Card -->
                <div class="text-center mb-6">
                    <div class="brand-monogram mx-auto mb-3" style="width: 54px; height: 54px; font-size: 1.35rem; border-radius: 14px;">
                        SM
                    </div>
                    <h1 class="h5 fw-bold text-dark mb-2">Login Admin SM Sport Center</h1>
                    <p class="text-muted small mb-0">Masuk untuk mengelola jadwal, konfirmasi pembayaran, dan laporan keuangan.</p>
                </div>

                @if(session('error'))
                    <div class="alert alert-danger py-2.5 px-3 small mb-6 border-0 shadow-sm d-flex align-items-center gap-2" style="background-color: #FEF2F2; border-left: 4px solid #EF4444 !important; color: #991B1B;" role="alert">
                        <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
                        <div>{{ session('error') }}</div>
                    </div>
                @endif

                @if(session('success'))
                    <div class="alert alert-success py-2.5 px-3 small mb-6 border-0 shadow-sm d-flex align-items-center gap-2" style="background-color: #ECFDF5; border-left: 4px solid #059669 !important; color: #065F46;" role="alert">
                        <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                        <div>{{ session('success') }}</div>
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" novalidate>
                    @csrf

                    <div class="space-y-5 login-fields-stack">
                        <!-- Input Email -->
                        <div>
                            <label for="email" class="form-label small fw-bold text-dark mb-2">
                                Alamat Email Admin
                            </label>
                            <div class="position-relative">
                                <span class="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted d-inline-flex align-items-center" style="pointer-events: none; z-index: 5;">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input type="email" 
                                       name="email" 
                                       id="email" 
                                       class="form-control py-2.5 @error('email') is-invalid @enderror"
                                       style="padding-left: 2.75rem;"
                                       value="{{ old('email') }}" 
                                       placeholder="admin@smsport.com" 
                                       required 
                                       autofocus>
                            </div>
                            @error('email')
                                <div class="text-danger small mt-1.5 d-flex align-items-center gap-1">
                                    <i class="bi bi-exclamation-circle-fill"></i>
                                    <span>{{ $message }}</span>
                                </div>
                            @enderror
                        </div>

                        <!-- Input Password dengan Toggle Lihat/Sembunyikan -->
                        <div>
                            <label for="password" class="form-label small fw-bold text-dark mb-2">
                                Password
                            </label>
                            <div class="position-relative">
                                <span class="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted d-inline-flex align-items-center" style="pointer-events: none; z-index: 5;">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" 
                                       name="password" 
                                       id="password" 
                                       class="form-control py-2.5 @error('password') is-invalid @enderror"
                                       style="padding-left: 2.75rem; padding-right: 2.75rem;"
                                       placeholder="••••••••" 
                                       required>
                                <button class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted text-decoration-none px-3" 
                                        type="button" 
                                        id="togglePasswordBtn" 
                                        style="z-index: 5;"
                                        aria-label="Lihat / Sembunyikan Password"
                                        title="Tampilkan / Sembunyikan Password">
                                    <i class="bi bi-eye" id="togglePasswordIcon"></i>
                                </button>
                            </div>
                            @error('password')
                                <div class="text-danger small mt-1.5 d-flex align-items-center gap-1">
                                    <i class="bi bi-exclamation-circle-fill"></i>
                                    <span>{{ $message }}</span>
                                </div>
                            @enderror
                        </div>

                        <!-- Ingat Saya -->
                        <div class="d-flex align-items-center justify-content-between pt-1">
                            <div class="form-check">
                                <input type="checkbox" name="remember" id="remember" class="form-check-input" {{ old('remember') ? 'checked' : '' }}>
                                <label class="form-check-label small text-muted user-select-none" for="remember">
                                    Ingat sesi login saya
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Masuk -->
                    <button type="submit" class="btn btn-primary w-100 py-2.5 fw-bold shadow-sm mt-6 login-submit-btn">
                        <i class="bi bi-box-arrow-in-right me-1.5"></i> Masuk ke Dashboard Admin
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .login-page-shell.py-12.my-10 {
        padding-top: 3rem !important;
        padding-bottom: 3rem !important;
        margin-top: 2.5rem !important;
        margin-bottom: 2.5rem !important;
        min-height: calc(100vh - 15rem);
        display: flex;
        align-items: center;
    }

    .login-card.p-8 {
        padding: 2rem !important;
    }

    @media (min-width: 640px) {
        .login-card.sm\:p-10 {
            padding: 2.5rem !important;
        }
    }

    .login-card .mb-6 {
        margin-bottom: 1.5rem !important;
    }

    .login-fields-stack.space-y-5 > * + * {
        margin-top: 1.25rem !important;
    }

    .login-submit-btn.mt-6 {
        margin-top: 1.5rem !important;
    }

    .login-back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        font-size: 0.875rem;
        line-height: 1.25rem;
        font-weight: 500;
        color: #047857;
        transition: color 0.15s ease;
    }

    .login-back-link:hover {
        color: #065F46;
    }

    .login-back-link-icon {
        width: 1rem;
        height: 1rem;
        display: block;
        flex-shrink: 0;
        transition: transform 0.15s ease;
    }

    .login-back-link:hover .login-back-link-icon {
        transform: translateX(-2px);
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const passwordInput = document.getElementById('password');
    const icon = document.getElementById('togglePasswordIcon');

    if (toggleBtn && passwordInput && icon) {
        toggleBtn.addEventListener('click', function () {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            if (isPassword) {
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    }
});
</script>
@endpush
