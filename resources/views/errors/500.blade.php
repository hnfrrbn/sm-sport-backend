@extends('layouts.app')

@section('title', 'Gangguan Server (500)')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5 text-center">
            <div class="card border bg-white shadow-sm p-5 rounded-4">
                <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center bg-danger-subtle text-danger" style="width: 72px; height: 72px;">
                    <i class="bi bi-exclamation-triangle fs-1"></i>
                </div>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill mx-auto mb-2">Error 500</span>
                <h1 class="h4 fw-bold text-dark mb-2">Terjadi Gangguan Sistem</h1>
                <p class="text-muted small mb-4">
                    Mohon maaf atas ketidaknyamanannya. Silakan muat ulang halaman atau hubungi Admin via WhatsApp jika kendala berlanjut.
                </p>
                <a href="{{ route('beranda') }}" class="btn btn-primary px-4 fw-semibold">
                    <i class="bi bi-house-door me-1"></i> Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
