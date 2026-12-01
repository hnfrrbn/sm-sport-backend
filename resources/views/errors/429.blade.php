@extends('layouts.app')

@section('title', 'Terlalu Banyak Permintaan (429)')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5 text-center">
            <div class="card border bg-white shadow-sm p-5 rounded-4">
                <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center bg-warning-subtle text-warning-emphasis" style="width: 72px; height: 72px;">
                    <i class="bi bi-shield-exclamation fs-1"></i>
                </div>
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-1 rounded-pill mx-auto mb-2">Error 429</span>
                <h1 class="h4 fw-bold text-dark mb-2">Terlalu Banyak Permintaan</h1>
                <p class="text-muted small mb-4">
                    Sistem mendeteksi terlalu banyak permintaan dalam waktu singkat. Mohon tunggu 1 menit lalu coba kembali.
                </p>
                <a href="{{ route('beranda') }}" class="btn btn-primary px-4 fw-semibold">
                    <i class="bi bi-house-door me-1"></i> Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
