@extends('layouts.app')

@section('title', 'Halaman Tidak Ditemukan (404)')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5 text-center">
            <div class="card border bg-white shadow-sm p-5 rounded-4">
                <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center bg-success-subtle text-success" style="width: 72px; height: 72px;">
                    <i class="bi bi-compass fs-1"></i>
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill mx-auto mb-2">Error 404</span>
                <h1 class="h4 fw-bold text-dark mb-2">Halaman Tidak Ditemukan</h1>
                <p class="text-muted small mb-4">
                    Maaf, halaman atau jadwal booking yang Anda cari tidak ditemukan atau sudah dipindahkan.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('beranda') }}" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-house-door me-1"></i> Kembali ke Beranda
                    </a>
                    <a href="{{ route('reservations.create') }}" class="btn btn-outline-success px-4 fw-semibold">
                        <i class="bi bi-calendar-check me-1"></i> Pesan Lapangan
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
