@extends('layouts.app')

@section('title', 'Dashboard Admin - SM Sport Center')

@section('content')
<style>
  .dash-header-wrap {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding-bottom: 18px;
    margin-bottom: 18px;
    border-bottom: 1px solid #e2e8f0;
  }
  .dash-header-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
  }
  .dash-export-form {
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    gap: 8px;
    margin: 0;
  }
  @media (max-width: 991.98px) {
    .dash-header-actions {
      width: 100%;
      justify-content: flex-start;
    }
  }
  @media (max-width: 575.98px) {
    .dash-manual-btn,
    .dash-pdf-btn,
    .dash-fields-btn,
    .dash-logs-btn {
      width: 100%;
    }
    .dash-export-form {
      width: 100%;
      flex-wrap: wrap;
    }
    .dash-export-form .dash-month-input {
      flex: 1 1 170px;
      width: auto !important;
    }
    .dash-export-form .dash-export-btn {
      flex: 0 0 auto;
    }
  }
  .dash-kpi-grid-3 {
    display: grid;
    grid-template-columns: 1fr;
    gap: 14px;
    margin-bottom: 14px;
    width: 100%;
  }
  .dash-kpi-grid-2 {
    display: grid;
    grid-template-columns: 1fr;
    gap: 14px;
    margin-bottom: 20px;
    width: 100%;
  }
  @media (min-width: 640px) {
    .dash-kpi-grid-3 {
      grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    .dash-kpi-grid-2 {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  .dash-kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 16px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
    min-width: 0;
  }
  .dash-kpi-label {
    font-size: 10.5px;
    font-weight: 600;
    letter-spacing: 0.03em;
    color: #475569;
    text-transform: uppercase;
    margin: 0;
    line-height: 1.3;
  }
  .dash-kpi-num {
    font-size: 21px;
    font-weight: 800;
    color: #0f172a;
    margin: 8px 0 6px 0;
    line-height: 1.2;
  }
  .dash-kpi-sub {
    font-size: 12px;
    color: #64748b;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 5px;
  }
  .dash-kpi-badge {
    width: 34px;
    height: 34px;
    min-width: 34px;
    border-radius: 9999px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .dash-kpi-badge svg {
    width: 17px;
    height: 17px;
  }
</style>

<div class="container py-3">

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3 small" style="background-color: #FEF2F2; border-left: 4px solid #EF4444 !important; color: #991B1B;" role="alert">
            <div class="d-flex align-items-center gap-2 mb-1">
                <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                <strong>Perhatian:</strong>
            </div>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- 1. HEADER ATAS (JUDUL KIRI + AKSI CEPAT & EXPORT DI KANAN) -->
    <div class="dash-header-wrap">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1 text-nowrap">
                <i class="bi bi-speedometer2 text-success me-2"></i>Dashboard Admin
            </h1>
            <p class="text-muted small mb-0">
                <i class="bi bi-calendar3 text-success me-1"></i> {{ $todayDateIndo ?? date('d M Y') }} • {{ $venueSettings['venue_name'] ?? 'SM Sport Center' }} Pasar Minggu
            </p>
        </div>
        <div class="dash-header-actions">
            <a href="{{ route('admin.manual_booking') }}" class="btn btn-primary px-3 py-2 text-xs sm:text-sm font-medium fw-semibold shadow-sm d-inline-flex align-items-center justify-content-center gap-1.5 text-nowrap whitespace-nowrap dash-manual-btn" style="height: 38px;">
                <i class="bi bi-plus-circle"></i>
                <span>+ Booking Manual</span>
            </a>
            <button type="button"
                    class="btn btn-outline-success px-3 py-2 text-xs sm:text-sm font-medium fw-semibold shadow-sm d-inline-flex align-items-center justify-content-center gap-1.5 text-nowrap whitespace-nowrap dash-fields-btn bg-white"
                    style="height: 38px; white-space: nowrap;"
                    data-bs-toggle="modal"
                    data-bs-target="#manageFieldsModal"
                    title="Kelola Nama, Harga & Status Lapangan">
                <i class="bi bi-sliders"></i>
                <span>Kelola Lapangan</span>
            </button>
            <button type="button"
                    class="btn btn-outline-secondary px-3 py-2 text-xs sm:text-sm font-medium fw-semibold shadow-sm d-inline-flex align-items-center justify-content-center gap-1.5 text-nowrap whitespace-nowrap dash-logs-btn bg-white"
                    style="height: 38px; white-space: nowrap;"
                    data-bs-toggle="modal"
                    data-bs-target="#activityLogModal"
                    title="Lihat 20 Log Aktivitas Admin Terbaru">
                <i class="bi bi-clock-history"></i>
                <span>Log Aktivitas</span>
            </button>
            <form action="{{ route('admin.export_excel') }}" method="GET" class="dash-export-form">
                <input type="month"
                       name="month"
                       value="{{ substr($scheduleDate ?? date('Y-m-d'), 0, 7) }}"
                       class="form-control form-control-sm fw-semibold dash-month-input text-sm"
                       style="width: 190px; height: 38px; padding: 0.375rem 0.75rem;"
                       title="Pilih Bulan & Tahun Export Excel"
                       required>
                <button type="submit" class="btn btn-success px-3 py-2 text-xs sm:text-sm font-medium fw-semibold shadow-sm d-inline-flex align-items-center justify-content-center gap-1.5 text-nowrap whitespace-nowrap dash-export-btn" style="height: 38px; white-space: nowrap;">
                    <i class="bi bi-file-earmark-excel-fill"></i>
                    <span>Export Excel</span>
                </button>
            </form>
            <button type="button"
                    class="btn btn-danger px-3 py-2 text-xs sm:text-sm font-medium fw-semibold shadow-sm d-inline-flex align-items-center justify-content-center gap-1.5 text-nowrap whitespace-nowrap dash-pdf-btn"
                    style="height: 38px; white-space: nowrap;"
                    data-bs-toggle="modal"
                    data-bs-target="#exportPdfModal"
                    title="Export Laporan Keuangan PDF">
                <i class="bi bi-file-earmark-pdf-fill"></i>
                <span>Export PDF</span>
            </button>
        </div>
    </div>

    <!-- 2. RINGKASAN STATISTIK (3 KARTU PENDAPATAN ATAS + 2 KARTU OPERASIONAL BAWAH) -->
    <div class="dash-kpi-grid-3">
        <!-- 1. Pendapatan Hari Ini -->
        <div class="dash-kpi-card">
            <div style="min-width: 0; flex: 1;">
                <p class="dash-kpi-label">{{ $isScheduleToday ? 'PENDAPATAN HARI INI' : 'PENDAPATAN ' . strtoupper($scheduleDateIndoShort) }}</p>
                <div class="dash-kpi-num">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</div>
                <p class="dash-kpi-sub"><i class="bi bi-calendar-check text-success"></i> {{ $scheduleDateIndoShort }}</p>
            </div>
            <div class="dash-kpi-badge" style="background-color: #ECFDF5; color: #059669;">
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>

        <!-- 2. Pendapatan Bulanan -->
        <div class="dash-kpi-card">
            <div style="min-width: 0; flex: 1;">
                <p class="dash-kpi-label">PENDAPATAN BULANAN</p>
                <div class="dash-kpi-num">Rp {{ number_format($monthlyRevenue, 0, ',', '.') }}</div>
                <p class="dash-kpi-sub"><i class="bi bi-calendar-month text-info"></i> {{ $selectedMonthLabel }}</p>
            </div>
            <div class="dash-kpi-badge" style="background-color: #F0F9FF; color: #0284C7;">
                <i class="bi bi-graph-up-arrow"></i>
            </div>
        </div>

        <!-- 3. Pendapatan Tahunan -->
        <div class="dash-kpi-card">
            <div style="min-width: 0; flex: 1;">
                <p class="dash-kpi-label">PENDAPATAN TAHUNAN</p>
                <div class="dash-kpi-num">Rp {{ number_format($yearlyRevenue, 0, ',', '.') }}</div>
                <p class="dash-kpi-sub"><i class="bi bi-trophy text-primary"></i> {{ $selectedYearLabel }}</p>
            </div>
            <div class="dash-kpi-badge" style="background-color: #EFF6FF; color: #2563EB;">
                <i class="bi bi-wallet2"></i>
            </div>
        </div>
    </div>

    <div class="dash-kpi-grid-2">
        <!-- 4. Jadwal Hari Ini -->
        <div class="dash-kpi-card">
            <div style="min-width: 0; flex: 1;">
                <p class="dash-kpi-label">{{ $isScheduleToday ? 'JADWAL HARI INI' : 'JADWAL ' . strtoupper($scheduleDateIndoShort) }}</p>
                <div class="dash-kpi-num">{{ $todayPlayingCount }} <span style="font-size: 14px; font-weight: 500; color: #64748b;">Sesi</span></div>
                <p class="dash-kpi-sub"><i class="bi bi-geo-alt text-primary"></i> {{ $isScheduleToday ? 'Pemakaian hari ini' : 'Pemakaian tanggal ini' }}</p>
            </div>
            <div class="dash-kpi-badge" style="background-color: #EFF6FF; color: #2563EB;">
                <i class="bi bi-calendar2-check"></i>
            </div>
        </div>

        <!-- 5. Menunggu Bayar -->
        <div class="dash-kpi-card">
            <div style="min-width: 0; flex: 1;">
                <p class="dash-kpi-label">MENUNGGU BAYAR</p>
                <div class="dash-kpi-num" style="color: {{ $pendingReservations->count() > 0 ? '#D97706' : '#0f172a' }};">{{ $pendingReservations->count() }} <span style="font-size: 14px; font-weight: 500; color: #64748b;">Pesanan</span></div>
                <p class="dash-kpi-sub"><i class="bi bi-chat-dots text-warning"></i> Butuh konfirmasi WA</p>
            </div>
            <div class="dash-kpi-badge" style="background-color: #FFFBEB; color: #D97706;">
                <i class="bi bi-whatsapp"></i>
            </div>
        </div>
    </div>

    <!-- 3. BAGIAN 1: STATUS & JADWAL LAPANGAN (REAL-TIME & VISUAL) -->
    <div class="card bg-white border shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
            <div>
                <h2 class="h6 fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                    <i class="bi bi-grid-3x3-gap-fill text-success"></i> Status & Jadwal Lapangan
                </h2>
                <div class="d-flex align-items-center gap-2 small text-muted">
                    <span><i class="bi bi-calendar-check text-success me-1"></i>{{ $scheduleDateIndo }}</span>
                    @if($isScheduleToday)
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5" style="font-size: 0.7rem;">Hari Ini</span>
                    @endif
                </div>
            </div>

            <!-- Pemilih Tanggal Singkat -->
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="btn-group btn-group-sm" role="group">
                    <a href="{{ route('admin.dashboard', ['schedule_date' => $todayStr]) }}" class="btn {{ $isScheduleToday ? 'btn-success fw-bold text-white' : 'btn-outline-secondary' }}">
                        Hari Ini
                    </a>
                    <a href="{{ route('admin.dashboard', ['schedule_date' => $tomorrowStr]) }}" class="btn {{ $scheduleDate === $tomorrowStr ? 'btn-success fw-bold text-white' : 'btn-outline-secondary' }}">
                        Besok
                    </a>
                </div>
                <div class="input-group input-group-sm" style="width: auto;">
                    <span class="input-group-text bg-white text-muted border-end-0"><i class="bi bi-calendar3"></i></span>
                    <input type="date" 
                           class="form-control form-control-sm border-start-0" 
                           value="{{ $scheduleDate }}" 
                           min="{{ $todayStr }}" 
                           onchange="window.location.href='{{ route('admin.dashboard') }}?schedule_date=' + this.value" 
                           title="Pilih Tanggal Kalender">
                </div>
            </div>
        </div>

        <!-- Panduan Kode Warna Slot -->
        <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 small">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="text-muted fw-semibold me-1" style="font-size: 0.75rem;">Status Slot:</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 0.72rem;">
                    <i class="bi bi-plus-circle me-1"></i> Hijau: Tersedia (Klik untuk Booking)
                </span>
                <span class="badge bg-primary text-white px-2 py-1" style="font-size: 0.72rem; background-color: #2563EB !important;">
                    <i class="bi bi-play-circle-fill me-1"></i> Biru: Sedang Dimainkan
                </span>
                <span class="badge bg-danger text-white px-2 py-1" style="font-size: 0.72rem;">
                    <i class="bi bi-lock-fill me-1"></i> Merah: Terisi (Lunas)
                </span>
                <span class="badge bg-warning text-dark px-2 py-1" style="font-size: 0.72rem;">
                    <i class="bi bi-clock-history me-1"></i> Oranye: Menunggu Bayar WA
                </span>
                <span class="badge bg-secondary-subtle text-muted border px-2 py-1" style="font-size: 0.72rem;">
                    <i class="bi bi-dash-circle me-1"></i> Abu-abu: Jam Lewat
                </span>
            </div>
            <div class="text-muted" style="font-size: 0.72rem;">
                <i class="bi bi-info-circle me-1 text-primary"></i> Klik slot hijau untuk booking manual, atau klik slot merah/oranye untuk edit &amp; reschedule.
            </div>
        </div>

        <div class="card-body p-0">
            @foreach($courtMonitoring as $item)
                @php
                    $field = $item['field'];
                    $rt = $item['realtime'];
                    $slots = $item['slots'];
                @endphp
                <div class="p-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                    <!-- Baris Atas: Info Lapangan & Badge Status Real-Time -->
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold text-dark fs-6">{{ $field->name }}</span>
                            @if(strtolower($field->type) === 'futsal')
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5" style="font-size: 0.7rem;">Futsal</span>
                            @else
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-0.5" style="font-size: 0.7rem;">Badminton</span>
                            @endif
                            <span class="text-muted small">Rp {{ number_format($field->price_per_hour, 0, ',', '.') }}/jam</span>
                        </div>

                        <!-- Badge Status Lapangan Real-Time -->
                        <div>
                            @if($rt['state'] === 'maintenance')
                                <span class="badge bg-secondary text-white py-1 px-2.5">
                                    <i class="bi bi-slash-circle me-1"></i> Tutup / Maintenance
                                </span>
                            @elseif($rt['state'] === 'playing')
                                <span class="badge text-white border-0 fw-semibold py-1 px-2.5 shadow-sm d-inline-flex align-items-center gap-1" style="background-color: #2563EB !important;" title="Sedang dimainkan saat ini oleh {{ $rt['customer'] }} ({{ $rt['time'] }} WIB)">
                                    <i class="bi bi-play-circle-fill me-1"></i>
                                    <span>Sedang Dimainkan:</span>
                                    <strong class="d-inline-block text-truncate truncate max-w-[150px]" style="max-width: 150px; vertical-align: bottom;">{{ $rt['customer'] }}</strong>
                                    <span>({{ $rt['time'] }} WIB)</span>
                                </span>
                            @elseif($rt['state'] === 'in_use')
                                <span class="badge bg-warning text-dark border border-warning fw-semibold py-1 px-2.5 d-inline-flex align-items-center gap-1" title="Sesi booking sedang berlangsung (Menunggu Bayar) oleh {{ $rt['customer'] }} ({{ $rt['time'] }} WIB)">
                                    <i class="bi bi-clock-history me-1"></i>
                                    <span>Menunggu Bayar:</span>
                                    <strong class="d-inline-block text-truncate truncate max-w-[150px]" style="max-width: 150px; vertical-align: bottom;">{{ $rt['customer'] }}</strong>
                                    <span>• {{ $rt['time'] }} WIB</span>
                                </span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold py-1 px-2.5">
                                    <i class="bi bi-check-circle-fill me-1"></i> Tersedia / Kosong Sekarang
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Baris Bawah: Deretan Kotak Slot Jam (08:00 - 22:00) -->
                    <div class="d-flex flex-nowrap overflow-x-auto gap-1.5 pt-1 pb-1 schedule-slots-track" style="-webkit-overflow-scrolling: touch; scrollbar-width: thin;">
                        @foreach($slots as $slot)
                            @if($slot['status'] === 'in_play')
                                <button type="button" 
                                        class="slot-box slot-in-play border-0 d-flex flex-column align-items-center justify-content-center" 
                                        data-bs-toggle="tooltip" 
                                        data-bs-html="true" 
                                        title="<strong>{{ e($slot['customer_name']) }}</strong> (SEDANG DIMAINKAN)<br>Kode: {{ $slot['booking_code'] }}<br>Jam: {{ $slot['start'] }} - {{ $slot['end'] }} WIB<br><em>Klik untuk rincian</em>"
                                        onclick="showSlotDetail('{{ $slot['booking_code'] }}', '{{ addslashes($slot['customer_name']) }}', '{{ $slot['customer_phone'] }}', '{{ addslashes($field->name) }}', '{{ $scheduleDateIndo }}', '{{ $slot['start'] }} - {{ $slot['end'] }} WIB', 'Sedang Dimainkan (Lunas)', '{{ number_format($slot['total_price'], 0, ',', '.') }}', '{{ $slot['res_id'] }}', 'in_play', '{{ addslashes($slot['notes'] ?? '') }}')">
                                    <span class="slot-time fw-bold text-white">{{ $slot['start'] }}</span>
                                    <span class="slot-sub text-white"><i class="bi bi-play-circle-fill"></i></span>
                                </button>
                            @elseif($slot['status'] === 'available')
                                <a href="{{ route('admin.manual_booking', ['field_id' => $field->id, 'reservation_date' => $scheduleDate, 'start_time' => $slot['start'], 'end_time' => $slot['end']]) }}" 
                                   class="slot-box slot-available text-decoration-none d-flex flex-column align-items-center justify-content-center"
                                   data-bs-toggle="tooltip" 
                                   data-bs-placement="top" 
                                   title="Tersedia: {{ $slot['start'] }} - {{ $slot['end'] }} WIB. Klik untuk booking manual.">
                                    <span class="slot-time fw-bold">{{ $slot['start'] }}</span>
                                    <span class="slot-sub text-success small"><i class="bi bi-plus"></i></span>
                                </a>
                            @elseif($slot['status'] === 'booked')
                                @if($slot['res_status'] === 'confirmed')
                                    <button type="button" 
                                            class="slot-box slot-booked-confirmed border-0 d-flex flex-column align-items-center justify-content-center" 
                                            data-bs-toggle="tooltip" 
                                            data-bs-html="true" 
                                            title="<strong>{{ e($slot['customer_name']) }}</strong> (LUNAS)<br>Kode: {{ $slot['booking_code'] }}<br>Jam: {{ $slot['start'] }} - {{ $slot['end'] }} WIB<br><em>Klik untuk edit &amp; reschedule</em>"
                                            data-id="{{ $slot['res_id'] }}"
                                            data-code="{{ $slot['booking_code'] }}"
                                            data-name="{{ $slot['customer_name'] }}"
                                            data-phone="{{ $slot['customer_phone'] !== '-' ? $slot['customer_phone'] : '' }}"
                                            data-field-id="{{ $field->id }}"
                                            data-date="{{ $slot['booking_date'] ?? $scheduleDate }}"
                                            data-start="{{ $slot['booking_start'] ?? $slot['start'] }}"
                                            data-duration="{{ $slot['duration_hours'] ?? 1 }}"
                                            data-status="confirmed"
                                            data-notes="{{ $slot['notes'] ?? '' }}"
                                            onclick="openRescheduleModal(this)">
                                        <span class="slot-time fw-bold text-white">{{ $slot['start'] }}</span>
                                        <span class="slot-sub text-white-50"><i class="bi bi-lock-fill"></i></span>
                                    </button>
                                @else
                                    <button type="button" 
                                            class="slot-box slot-booked-pending border-0 d-flex flex-column align-items-center justify-content-center" 
                                            data-bs-toggle="tooltip" 
                                            data-bs-html="true" 
                                            title="<strong>{{ e($slot['customer_name']) }}</strong> (MENUNGGU BAYAR)<br>Kode: {{ $slot['booking_code'] }}<br>Jam: {{ $slot['start'] }} - {{ $slot['end'] }} WIB<br><em>Klik untuk edit &amp; reschedule</em>"
                                            data-id="{{ $slot['res_id'] }}"
                                            data-code="{{ $slot['booking_code'] }}"
                                            data-name="{{ $slot['customer_name'] }}"
                                            data-phone="{{ $slot['customer_phone'] !== '-' ? $slot['customer_phone'] : '' }}"
                                            data-field-id="{{ $field->id }}"
                                            data-date="{{ $slot['booking_date'] ?? $scheduleDate }}"
                                            data-start="{{ $slot['booking_start'] ?? $slot['start'] }}"
                                            data-duration="{{ $slot['duration_hours'] ?? 1 }}"
                                            data-status="pending"
                                            data-notes="{{ $slot['notes'] ?? '' }}"
                                            onclick="openRescheduleModal(this)">
                                        <span class="slot-time fw-bold text-dark">{{ $slot['start'] }}</span>
                                        <span class="slot-sub text-dark-50"><i class="bi bi-clock-history"></i></span>
                                    </button>
                                @endif
                            @else
                                @if(!empty($slot['booking_code']))
                                    <button type="button" 
                                            class="slot-box slot-past border-0 d-flex flex-column align-items-center justify-content-center" 
                                            data-bs-toggle="tooltip" 
                                            data-bs-html="true" 
                                            title="<strong>{{ e($slot['customer_name']) }}</strong> (SELESAI / LEWAT)<br>Kode: {{ $slot['booking_code'] }}<br>Jam: {{ $slot['start'] }} - {{ $slot['end'] }} WIB<br><em>Klik untuk rincian</em>"
                                            onclick="showSlotDetail('{{ $slot['booking_code'] }}', '{{ addslashes($slot['customer_name']) }}', '{{ $slot['customer_phone'] }}', '{{ addslashes($field->name) }}', '{{ $scheduleDateIndo }}', '{{ $slot['start'] }} - {{ $slot['end'] }} WIB', 'Selesai (Jam Lewat)', '{{ number_format($slot['total_price'], 0, ',', '.') }}', '{{ $slot['res_id'] }}', 'past', '{{ addslashes($slot['notes'] ?? '') }}')">
                                        <span class="slot-time text-muted">{{ $slot['start'] }}</span>
                                        <span class="slot-sub text-muted" style="font-size: 0.65rem;">Lewat</span>
                                    </button>
                                @else
                                    <div class="slot-box slot-past d-flex flex-column align-items-center justify-content-center" 
                                         data-bs-toggle="tooltip" 
                                         data-bs-placement="top" 
                                         title="Jam telah lewat ({{ $slot['start'] }} - {{ $slot['end'] }} WIB)">
                                        <span class="slot-time text-muted">{{ $slot['start'] }}</span>
                                        <span class="slot-sub text-muted" style="font-size: 0.65rem;">Lewat</span>
                                    </div>
                                @endif
                            @endif
                        @endforeach
                    </div>

                    <!-- Daftar Blok Jadwal Terisi Presisi Menit (contoh: 10:15 - 12:15 • Budi) -->
                    @if(!empty($item['booked_blocks']))
                        <div class="mt-2 pt-2 border-top d-flex flex-wrap align-items-center gap-1.5">
                            <span class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-clock-fill text-secondary me-1"></i>Terisi:</span>
                            @foreach($item['booked_blocks'] as $blk)
                                <button type="button"
                                        class="badge border px-2 py-1 fw-semibold {{ $blk['res_status'] === 'confirmed' ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-warning-subtle text-warning-emphasis border-warning-subtle' }}"
                                        style="font-size: 0.72rem; cursor: pointer;"
                                        onclick="showSlotDetail('{{ $blk['booking_code'] }}', '{{ addslashes($blk['customer_name']) }}', '{{ $blk['customer_phone'] }}', '{{ addslashes($field->name) }}', '{{ $scheduleDateIndo }}', '{{ $blk['start'] }} - {{ $blk['end'] }} WIB', '{{ $blk['res_status'] === 'confirmed' ? 'Lunas / Terkonfirmasi' : 'Menunggu Pembayaran via WhatsApp' }}', '{{ number_format($blk['total_price'], 0, ',', '.') }}', '{{ $blk['res_id'] }}', '{{ $blk['res_status'] }}', '{{ addslashes($blk['notes'] ?? '') }}')">
                                    {{ $blk['start'] }} - {{ $blk['end'] }} • {{ $blk['customer_name'] }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- 4. BAGIAN 2: MENUNGGU KONFIRMASI PEMBAYARAN -->
    @if($pendingReservations->isNotEmpty())
        <div class="card bg-white border shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-warning text-dark px-2.5 py-1 fw-bold rounded-pill">{{ $pendingReservations->count() }}</span>
                    <h2 class="h6 fw-bold text-dark mb-0">
                        <i class="bi bi-whatsapp text-success me-1"></i> Menunggu Konfirmasi Pembayaran
                    </h2>
                </div>
                <small class="text-muted">Konfirmasi pesanan setelah pembayaran via WhatsApp diterima.</small>
            </div>

            <div class="table-responsive overflow-x-auto">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>KODE BOOKING</th>
                            <th>PEMESAN & WHATSAPP</th>
                            <th>LAPANGAN</th>
                            <th>JADWAL MAIN</th>
                            <th>TOTAL TAGIHAN</th>
                            <th>WAKTU KONFIRMASI</th>
                            <th class="text-center" style="min-width: 200px;">AKSI CEPAT</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        @foreach($pendingReservations as $rsv)
                            @php
                                $cName = trim($rsv->customer_name ?? '');
                                if (empty($cName) || strcasecmp($cName, 'admin') === 0) {
                                    $cName = ($rsv->user && !$rsv->user->isAdmin() && strcasecmp($rsv->user->name, 'admin') !== 0) ? $rsv->user->name : 'Pelanggan Tamu';
                                }
                                $cPhone = trim($rsv->customer_phone ?? '');
                                if (empty($cPhone) || $cPhone === '-') {
                                    $cPhone = ($rsv->user && !$rsv->user->isAdmin()) ? ($rsv->user->phone ?? '-') : '-';
                                }
                                $cleanPhone = preg_replace('/[^0-9]/', '', $cPhone);

                                $indoDaysShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
                                $indoMonthsShort = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                                $rDate = \Carbon\Carbon::parse($rsv->reservation_date);
                                $dateStr = $indoDaysShort[$rDate->dayOfWeek] . ', ' . $rDate->day . ' ' . $indoMonthsShort[$rDate->month] . ' ' . $rDate->year;
                                $timeStr = \Carbon\Carbon::parse($rsv->start_time)->format('H:i') . ' - ' . \Carbon\Carbon::parse($rsv->end_time)->format('H:i') . ' WIB';
                                $confirmDt = ($rsv->wa_confirmed_at ?? $rsv->created_at)->copy()->timezone('Asia/Jakarta');
                                $waTimeLabel = sprintf('%02d %s %04d, %s WIB', $confirmDt->day, $indoMonthsShort[$confirmDt->month], $confirmDt->year, $confirmDt->format('H:i'));
                                $hangusTimeLabel = $confirmDt->copy()->addMinutes(10)->format('H:i') . ' WIB';
                                $waUrl = $rsv->admin_whatsapp_url;
                            @endphp
                            <tr>
                                <td>
                                    <span class="fw-bold font-monospace text-dark fs-6">{{ $rsv->code }}</span>
                                    @if($rsv->notes)
                                        <div class="text-muted" style="font-size: 0.72rem;" title="{{ $rsv->notes }}">
                                            <i class="bi bi-chat-left-text me-1"></i>{{ Str::limit($rsv->notes, 25) }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <strong class="text-dark d-block">{{ $cName }}</strong>
                                    @if($waUrl)
                                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="text-success text-decoration-none fw-semibold" style="font-size: 0.78rem;" title="Kirim pesan WhatsApp otomatis ke {{ $cName }}">
                                            <i class="bi bi-whatsapp me-1"></i> {{ $cPhone }}
                                        </a>
                                    @else
                                        <span class="text-muted" style="font-size: 0.78rem;">-</span>
                                    @endif
                                </td>
                                <td>
                                    <strong class="text-dark">{{ $rsv->field->name }}</strong>
                                    <span class="badge bg-light text-dark border ms-1" style="font-size: 0.68rem;">{{ ucfirst($rsv->field->type) }}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $dateStr }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $timeStr }}</div>
                                </td>
                                <td>
                                    <strong class="text-success fs-6">Rp {{ number_format($rsv->total_price, 0, ',', '.') }}</strong>
                                    <div class="text-muted" style="font-size: 0.72rem;">({{ $rsv->duration_hours }} Jam)</div>
                                </td>
                                <td class="text-muted" style="font-size: 0.75rem;">
                                    <div class="fw-semibold text-dark">{{ $waTimeLabel }}</div>
                                    <div class="text-danger fw-semibold" style="font-size: 0.72rem;">
                                        <i class="bi bi-hourglass-bottom me-1"></i>Hangus pukul {{ $hangusTimeLabel }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    @php $isPendingPast = $rsv->isPastSchedule(); @endphp
                                    <div class="d-flex justify-content-center align-items-center gap-1.5">
                                        @if(!$isPendingPast)
                                            <!-- Tombol Konfirmasi Lunas -->
                                            <form action="{{ route('admin.reservations.status', $rsv->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Konfirmasi LUNAS pesanan {{ $rsv->code }} dan kunci jadwal?')">
                                                @csrf
                                                <input type="hidden" name="status" value="confirmed">
                                                <button type="submit" class="btn btn-sm btn-success fw-bold px-2.5 py-1 shadow-sm d-flex align-items-center gap-1" title="Tandai Lunas">
                                                    <i class="bi bi-check-circle-fill"></i> Lunas
                                                </button>
                                            </form>

                                            <!-- Tombol Batalkan -->
                                            <form action="{{ route('admin.reservations.status', $rsv->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Batalkan pesanan {{ $rsv->code }} dan buka slot jam?')">
                                                @csrf
                                                <input type="hidden" name="status" value="cancelled">
                                                <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold px-2 py-1" title="Batalkan Pesanan">
                                                    <i class="bi bi-x-circle"></i> Batal
                                                </button>
                                            </form>

                                            <!-- Tombol Edit / Reschedule -->
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline-warning text-dark px-2 py-1" 
                                                    title="Edit / Reschedule"
                                                    data-id="{{ $rsv->id }}"
                                                    data-code="{{ $rsv->code }}"
                                                    data-name="{{ $cName }}"
                                                    data-phone="{{ $cPhone !== '-' ? $cPhone : '' }}"
                                                    data-field-id="{{ $rsv->field_id }}"
                                                    data-date="{{ \Carbon\Carbon::parse($rsv->reservation_date)->format('Y-m-d') }}"
                                                    data-start="{{ \Carbon\Carbon::parse($rsv->start_time)->format('H:i') }}"
                                                    data-duration="{{ $rsv->duration_hours ?: $rsv->calculateDuration() }}"
                                                    data-status="{{ $rsv->status }}"
                                                    data-total="{{ (int)$rsv->total_price }}"
                                                    data-notes="{{ $rsv->notes ?? '' }}"
                                                    onclick="openRescheduleModal(this)">
                                                <i class="bi bi-pencil-square text-warning-emphasis"></i>
                                            </button>
                                        @else
                                            <span class="badge bg-light text-muted border fw-normal py-1 px-2" title="Jadwal sudah lewat">
                                                <i class="bi bi-clock-history me-1"></i>Jadwal sudah lewat
                                            </span>
                                        @endif

                                        <!-- Tombol Struk -->
                                        <a href="{{ route('reservations.ticket', $rsv->id) }}?code={{ $rsv->code }}" target="_blank" class="btn btn-sm btn-outline-secondary px-2 py-1" title="Cetak Struk PDF">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- Keadaan Kosong Ringkas (1 Baris Teks Kecil Saja) -->
        <div class="p-3 bg-white rounded-3 border shadow-sm text-muted small mb-4 d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
            <span>Tidak ada pesanan yang menunggu pembayaran saat ini. Semua reservasi telah terkonfirmasi lunas atau selesai.</span>
        </div>
    @endif

    <!-- 4. BAGIAN 2: DAFTAR RESERVASI & JADWAL MAIN -->
    <div class="card bg-white border shadow-sm">
        <div class="card-header bg-white border-bottom py-3 d-flex flex-column gap-3">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <div>
                    <h2 class="h6 fw-bold text-dark mb-0">
                        <i class="bi bi-calendar2-range text-success me-1.5"></i> Daftar Reservasi & Jadwal Main
                    </h2>
                    <small class="text-muted">Cari, filter, konfirmasi lunas, batalkan, atau hapus data reservasi.</small>
                </div>
                <!-- Filter Cepat: Semua / Hari Ini -->
                <div class="btn-group p-1 bg-light border rounded-3" role="group" aria-label="Filter Reservasi">
                    <button type="button" class="btn btn-sm btn-outline-secondary active rsv-tab-btn" data-filter="all">
                        Semua ({{ $recentReservations->count() }})
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary rsv-tab-btn" data-filter="today">
                        Hari Ini ({{ $recentReservations->filter(fn($r) => \Carbon\Carbon::parse($r->reservation_date)->isToday())->count() }})
                    </button>
                </div>
            </div>

            <!-- Bar Kontrol Pencarian & Filter (Kode/Nama/WA, Status, Tanggal Main) -->
            <div class="row g-2 align-items-center bg-light p-2.5 rounded-3 border">
                <div class="col-12 col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" id="rsvSearchInput" class="form-control border-start-0 ps-0" placeholder="Cari Kode Booking, Nama Pemesan, atau No. WA...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select id="rsvStatusFilter" class="form-select form-select-sm">
                        <option value="all">Semua Status</option>
                        <option value="confirmed">Lunas</option>
                        <option value="pending">Menunggu Bayar</option>
                        <option value="cancelled">Batal</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <input type="date" id="rsvDateFilter" class="form-control form-control-sm" title="Filter Tanggal Main">
                </div>
                <div class="col-12 col-md-1 d-grid">
                    <button type="button" id="rsvResetFilterBtn" class="btn btn-sm btn-outline-secondary" title="Reset Pencarian & Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Area Scroll Internal Daftar Reservasi (Max 380px) -->
        <div class="rsv-scroll-container max-h-[380px] overflow-y-auto divide-y divide-slate-100 border border-slate-200 rounded-xl m-3 mt-0">
            <!-- Tampilan Tabel Desktop (>= 992px / lg:) -->
            <div class="table-responsive overflow-x-auto d-none d-lg-block hidden lg:block">
                <table class="table table-hover align-middle mb-0" id="reservationsTable">
                    <thead class="table-light small text-muted sticky top-0 z-10 bg-slate-50" style="position: sticky; top: 0; z-index: 10; background-color: #F8FAFC;">
                        <tr>
                            <th class="whitespace-nowrap">KODE</th>
                            <th>PEMESAN & WHATSAPP</th>
                            <th>LAPANGAN</th>
                            <th class="whitespace-nowrap">TANGGAL & JAM MAIN</th>
                            <th>STATUS</th>
                            <th class="whitespace-nowrap">TOTAL</th>
                            <th class="text-end" style="min-width: 170px;">AKSI</th>
                        </tr>
                    </thead>
                <tbody class="small">
                    @forelse($recentReservations as $rsv)
                        @php
                            $cName = trim($rsv->customer_name ?? '');
                            if (empty($cName) || strcasecmp($cName, 'admin') === 0) {
                                $cName = ($rsv->user && !$rsv->user->isAdmin() && strcasecmp($rsv->user->name, 'admin') !== 0) ? $rsv->user->name : 'Pelanggan Tamu';
                            }
                            $cPhone = trim($rsv->customer_phone ?? '');
                            if (empty($cPhone) || $cPhone === '-') {
                                $cPhone = ($rsv->user && !$rsv->user->isAdmin()) ? ($rsv->user->phone ?? '-') : '-';
                            }
                            $cleanPhone = preg_replace('/[^0-9]/', '', $cPhone);

                            $indoDaysShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
                            $indoMonthsShort = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                            $rDate = \Carbon\Carbon::parse($rsv->reservation_date);
                            $isToday = $rDate->isToday();
                            $dateYmd = $rDate->format('Y-m-d');
                            $dateStr = $indoDaysShort[$rDate->dayOfWeek] . ', ' . $rDate->day . ' ' . $indoMonthsShort[$rDate->month] . ' ' . $rDate->year;
                            $timeStr = \Carbon\Carbon::parse($rsv->start_time)->format('H:i') . ' - ' . \Carbon\Carbon::parse($rsv->end_time)->format('H:i') . ' WIB';
                            $normalizedStatus = in_array(strtolower($rsv->status), ['confirmed', 'paid', 'lunas']) ? 'confirmed' : (strtolower($rsv->status) === 'cancelled' ? 'cancelled' : 'pending');
                            $searchKeywords = strtolower($rsv->code . ' ' . $cName . ' ' . $cPhone);
                            $waUrl = $rsv->admin_whatsapp_url;
                            $isPastSchedule = $rsv->isPastSchedule();
                        @endphp
                        <tr class="rsv-row-item"
                            data-today="{{ $isToday ? '1' : '0' }}"
                            data-status="{{ $normalizedStatus }}"
                            data-date="{{ $dateYmd }}"
                            data-search="{{ e($searchKeywords) }}">
                            <td>
                                <strong class="font-monospace text-dark">{{ $rsv->code }}</strong>
                            </td>
                            <td>
                                <strong class="text-dark d-block">{{ $cName }}</strong>
                                @if($waUrl)
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="text-success text-decoration-none fw-semibold" style="font-size: 0.78rem;" title="Kirim pesan WhatsApp otomatis ke {{ $cName }}">
                                        <i class="bi bi-whatsapp me-1"></i> {{ $cPhone }}
                                    </a>
                                @else
                                    <span class="text-muted" style="font-size: 0.78rem;">-</span>
                                @endif
                            </td>
                            <td>
                                <strong class="text-dark">{{ $rsv->field->name }}</strong>
                                <span class="badge bg-light text-dark border ms-1" style="font-size: 0.68rem;">{{ ucfirst($rsv->field->type) }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $dateStr }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $timeStr }} ({{ $rsv->formatted_duration }} Jam)</div>
                            </td>
                            <td>
                                @if($rsv->status === 'confirmed')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2">
                                        <i class="bi bi-patch-check-fill me-1"></i> Lunas
                                    </span>
                                @elseif($rsv->status === 'cancelled')
                                    <span class="badge bg-danger-subtle text-danger border border-danger py-1 px-2">
                                        <i class="bi bi-x-circle me-1"></i> Batal
                                    </span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-1 px-2">
                                        <i class="bi bi-clock-history me-1"></i> Menunggu
                                    </span>
                                @endif
                            </td>
                            <td>
                                <strong class="text-dark">Rp {{ number_format($rsv->total_price, 0, ',', '.') }}</strong>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1.5 align-items-center flex-shrink-0">
                                    @if(!$isPastSchedule)
                                        @if($rsv->status === 'pending')
                                            <form action="{{ route('admin.reservations.status', $rsv->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Konfirmasi Lunas pesanan {{ $rsv->code }}?')">
                                                @csrf
                                                <input type="hidden" name="status" value="confirmed">
                                                <button type="submit" class="btn btn-sm btn-success p-0 d-inline-flex align-items-center justify-content-center w-7 h-7 btn-icon-sm" title="Tandai Lunas">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                        @endif

                                        <button type="button" 
                                                class="p-0 d-inline-flex align-items-center justify-content-center w-7 h-7 rounded-lg bg-amber-50 border border-amber-200 text-amber-600 hover:bg-amber-100 btn-icon-sm" 
                                                style="background-color: #FFFBEB; border-color: #FDE68A; color: #D97706; border-radius: 0.5rem;"
                                                title="Edit / Reschedule"
                                                data-id="{{ $rsv->id }}"
                                                data-code="{{ $rsv->code }}"
                                                data-name="{{ $cName }}"
                                                data-phone="{{ $cPhone !== '-' ? $cPhone : '' }}"
                                                data-field-id="{{ $rsv->field_id }}"
                                                data-date="{{ \Carbon\Carbon::parse($rsv->reservation_date)->format('Y-m-d') }}"
                                                data-start="{{ \Carbon\Carbon::parse($rsv->start_time)->format('H:i') }}"
                                                data-duration="{{ $rsv->duration_hours ?: $rsv->calculateDuration() }}"
                                                data-status="{{ $rsv->status }}"
                                                data-total="{{ (int)$rsv->total_price }}"
                                                data-notes="{{ $rsv->notes ?? '' }}"
                                                onclick="openRescheduleModal(this)">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        @if($rsv->status !== 'cancelled')
                                            <form action="{{ route('admin.reservations.status', $rsv->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Batalkan pesanan {{ $rsv->code }}? Slot jam akan dibuka kembali dan tidak dihitung ke pendapatan.')">
                                                @csrf
                                                <input type="hidden" name="status" value="cancelled">
                                                <button type="submit" class="btn btn-sm btn-outline-danger p-0 d-inline-flex align-items-center justify-content-center w-7 h-7 btn-icon-sm" title="Batalkan Pesanan">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="badge bg-light text-muted border fw-normal py-1 px-2" title="Jadwal sudah lewat">
                                            <i class="bi bi-clock-history me-1"></i>Jadwal sudah lewat
                                        </span>
                                    @endif

                                    <a href="{{ route('reservations.ticket', $rsv->id) }}?code={{ $rsv->code }}" class="btn btn-sm btn-outline-secondary p-0 d-inline-flex align-items-center justify-content-center w-7 h-7 btn-icon-sm" target="_blank" title="Cetak Struk PDF">
                                        <i class="bi bi-ticket-detailed"></i>
                                    </a>

                                    @if(!$isPastSchedule)
                                        <form action="{{ route('admin.reservations.destroy', $rsv->id) }}" method="POST" class="d-inline" onsubmit="return confirm('YAKIN HAPUS PERMANEN pesanan {{ $rsv->code }} ({{ $cName }})? Data yang dihapus tidak dapat dipulihkan.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger p-0 d-inline-flex align-items-center justify-content-center w-7 h-7 btn-icon-sm" title="Hapus Reservasi">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada data reservasi tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Tampilan Kartu Ringkas 2 Baris (< 992px / HP & Half-screen) -->
        <div class="d-block d-lg-none block lg:hidden divide-y divide-slate-100" id="reservationsMobileList">
            @forelse($recentReservations as $rsv)
                @php
                    $cName = trim($rsv->customer_name ?? '');
                    if (empty($cName) || strcasecmp($cName, 'admin') === 0) {
                        $cName = ($rsv->user && !$rsv->user->isAdmin() && strcasecmp($rsv->user->name, 'admin') !== 0) ? $rsv->user->name : 'Pelanggan Tamu';
                    }
                    $cPhone = trim($rsv->customer_phone ?? '');
                    if (empty($cPhone) || $cPhone === '-') {
                        $cPhone = ($rsv->user && !$rsv->user->isAdmin()) ? ($rsv->user->phone ?? '-') : '-';
                    }
                    $cleanPhone = preg_replace('/[^0-9]/', '', $cPhone);

                    $indoDaysShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
                    $indoMonthsShort = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                    $rDate = \Carbon\Carbon::parse($rsv->reservation_date);
                    $isToday = $rDate->isToday();
                    $dateYmd = $rDate->format('Y-m-d');
                    $dateShort = $indoDaysShort[$rDate->dayOfWeek] . ', ' . $rDate->day . ' ' . $indoMonthsShort[$rDate->month];
                    $timeShort = \Carbon\Carbon::parse($rsv->start_time)->format('H:i') . '-' . \Carbon\Carbon::parse($rsv->end_time)->format('H:i');
                    $normalizedStatus = in_array(strtolower($rsv->status), ['confirmed', 'paid', 'lunas']) ? 'confirmed' : (strtolower($rsv->status) === 'cancelled' ? 'cancelled' : 'pending');
                    $searchKeywords = strtolower($rsv->code . ' ' . $cName . ' ' . $cPhone);
                    $waUrl = $rsv->admin_whatsapp_url;
                    $isPastSchedule = $rsv->isPastSchedule();
                @endphp
                <div class="p-3 space-y-1.5 bg-white border-bottom rsv-card-item"
                     data-today="{{ $isToday ? '1' : '0' }}"
                     data-status="{{ $normalizedStatus }}"
                     data-date="{{ $dateYmd }}"
                     data-search="{{ e($searchKeywords) }}">
                    <!-- Baris 1: Nama Pemesan + WA hijau kecil di kiri, Badge Status di kanan -->
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1.5">
                        <div class="d-flex align-items-center gap-2 min-w-0 flex-wrap">
                            <span class="font-semibold text-sm text-slate-800 fw-semibold text-dark text-truncate" style="max-width: 150px;">{{ $cName }}</span>
                            @if($waUrl)
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="text-success text-decoration-none fw-semibold" style="font-size: 0.72rem;" title="Kirim pesan WhatsApp otomatis ke {{ $cName }}">
                                    <i class="bi bi-whatsapp"></i> {{ $cPhone }}
                                </a>
                            @endif
                        </div>
                        <div class="flex-shrink-0">
                            @if($rsv->status === 'confirmed')
                                <span class="badge bg-success-subtle text-success border border-success-subtle py-0.5 px-2" style="font-size: 0.7rem;">Lunas</span>
                            @elseif($rsv->status === 'cancelled')
                                <span class="badge bg-danger-subtle text-danger border border-danger py-0.5 px-2" style="font-size: 0.7rem;">Batal</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-0.5 px-2" style="font-size: 0.7rem;">Menunggu</span>
                            @endif
                        </div>
                    </div>

                    <!-- Baris 2: Jadwal 1 baris, Nominal, dan Deretan Ikon Aksi Kecil (w-7 h-7) -->
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0 overflow-hidden">
                            <span class="text-xs text-slate-600 text-muted whitespace-nowrap text-truncate" style="font-size: 0.75rem;">
                                {{ $rsv->field->name }} • {{ $dateShort }} • {{ $timeShort }}
                            </span>
                            <span class="font-bold text-xs text-emerald-700 fw-bold text-success whitespace-nowrap" style="font-size: 0.75rem;">
                                Rp {{ number_format($rsv->total_price, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0 d-inline-flex align-items-center gap-1 flex-shrink-0">
                            @if(!$isPastSchedule)
                                @if($rsv->status === 'pending')
                                    <form action="{{ route('admin.reservations.status', $rsv->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Konfirmasi Lunas {{ $rsv->code }}?')">
                                        @csrf
                                        <input type="hidden" name="status" value="confirmed">
                                        <button type="submit" class="btn btn-sm btn-success p-0 d-inline-flex align-items-center justify-content-center w-7 h-7 btn-icon-sm" title="Tandai Lunas">
                                            <i class="bi bi-check-lg" style="font-size: 0.78rem;"></i>
                                        </button>
                                    </form>
                                @endif
                                <button type="button" 
                                        class="p-0 d-inline-flex align-items-center justify-content-center w-7 h-7 rounded-lg bg-amber-50 border border-amber-200 text-amber-600 hover:bg-amber-100 btn-icon-sm"
                                        style="background-color: #FFFBEB; border-color: #FDE68A; color: #D97706; border-radius: 0.5rem;"
                                        title="Edit / Reschedule"
                                        data-id="{{ $rsv->id }}"
                                        data-code="{{ $rsv->code }}"
                                        data-name="{{ $cName }}"
                                        data-phone="{{ $cPhone !== '-' ? $cPhone : '' }}"
                                        data-field-id="{{ $rsv->field_id }}"
                                        data-date="{{ \Carbon\Carbon::parse($rsv->reservation_date)->format('Y-m-d') }}"
                                        data-start="{{ \Carbon\Carbon::parse($rsv->start_time)->format('H:i') }}"
                                        data-duration="{{ $rsv->duration_hours ?: $rsv->calculateDuration() }}"
                                        data-status="{{ $rsv->status }}"
                                        data-total="{{ (int)$rsv->total_price }}"
                                        data-notes="{{ $rsv->notes ?? '' }}"
                                        onclick="openRescheduleModal(this)">
                                    <i class="bi bi-pencil-square" style="font-size: 0.78rem;"></i>
                                </button>
                                @if($rsv->status !== 'cancelled')
                                    <form action="{{ route('admin.reservations.status', $rsv->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Batalkan pesanan {{ $rsv->code }}?')">
                                        @csrf
                                        <input type="hidden" name="status" value="cancelled">
                                        <button type="submit" class="btn btn-sm btn-outline-danger p-0 d-inline-flex align-items-center justify-content-center w-7 h-7 btn-icon-sm" title="Batalkan Pesanan">
                                            <i class="bi bi-x-circle" style="font-size: 0.78rem;"></i>
                                        </button>
                                    </form>
                                @endif
                            @else
                                <span class="badge bg-light text-muted border fw-normal py-0.5 px-1.5" style="font-size: 0.68rem;" title="Jadwal sudah lewat">
                                    Jadwal sudah lewat
                                </span>
                            @endif
                            <a href="{{ route('reservations.ticket', $rsv->id) }}?code={{ $rsv->code }}" target="_blank" class="btn btn-sm btn-outline-secondary p-0 d-inline-flex align-items-center justify-content-center w-7 h-7 btn-icon-sm" title="Cetak Struk PDF">
                                <i class="bi bi-ticket-detailed" style="font-size: 0.78rem;"></i>
                            </a>
                            @if(!$isPastSchedule)
                                <form action="{{ route('admin.reservations.destroy', $rsv->id) }}" method="POST" class="d-inline" onsubmit="return confirm('YAKIN HAPUS PERMANEN {{ $rsv->code }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger p-0 d-inline-flex align-items-center justify-content-center w-7 h-7 btn-icon-sm" title="Hapus Reservasi">
                                        <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-4 small">Belum ada data reservasi tercatat.</div>
            @endforelse
        </div>
        </div>
    </div>

    <!-- Modal Rincian Booking Slot -->
    <div class="modal fade" id="slotDetailModal" tabindex="-1" aria-labelledby="slotDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom py-3 px-4">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" id="slotDetailModalLabel">
                        <i class="bi bi-ticket-detailed text-success"></i> Rincian Pesanan Slot
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
                        <div>
                            <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.72rem;">Kode Booking</small>
                            <span class="fs-5 fw-bold font-monospace text-dark" id="modalBookingCode">-</span>
                        </div>
                        <span id="modalStatusBadge" class="badge bg-success-subtle text-success border border-success-subtle py-1.5 px-2.5 fw-semibold">-</span>
                    </div>

                    <div class="row g-3 small">
                        <div class="col-6">
                            <span class="text-muted d-block">Nama Pemesan:</span>
                            <strong class="text-dark fs-6" id="modalCustomerName">-</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">No. WhatsApp:</span>
                            <span id="modalCustomerPhone" class="fs-6">-</span>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Lapangan:</span>
                            <strong class="text-dark" id="modalFieldName">-</strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Total Tarif:</span>
                            <strong class="text-success fs-6" id="modalTotalPrice">-</strong>
                        </div>
                        <div class="col-12">
                            <span class="text-muted d-block">Jadwal Main:</span>
                            <strong class="text-dark" id="modalScheduleTime">-</strong>
                        </div>
                        <div class="col-12" id="modalNotesContainer" style="display: none;">
                            <span class="text-muted d-block mb-1">Catatan Pesanan:</span>
                            <div class="p-2.5 rounded bg-light border text-muted small" id="modalNotes">-</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light d-flex justify-content-between">
                    <a href="#" id="modalWaBtn" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm fw-semibold">
                        <i class="bi bi-whatsapp me-1"></i> Hubungi WhatsApp
                    </a>
                    <div class="d-flex gap-2" id="modalActionButtons">
                        <a href="#" id="modalTicketBtn" target="_blank" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-printer me-1"></i> Cetak Bukti
                        </a>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit & Reschedule (Pindah Jadwal) Pesanan -->
    <div class="modal fade" id="rescheduleModal" tabindex="-1" aria-labelledby="rescheduleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header bg-light border-bottom py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-warning-subtle text-warning-emphasis p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-calendar-event fs-5"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0" id="rescheduleModalLabel">
                                Edit & Pindah Jadwal Pesanan
                            </h5>
                            <small class="text-muted">Kode Pesanan: <strong class="font-monospace text-primary" id="rescheduleModalCode">-</strong></small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                
                <form id="rescheduleForm" action="" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="modal-body p-4">
                        <div class="alert alert-info py-2.5 px-3 small d-flex align-items-center gap-2 mb-3 border-0" style="background-color: #EFF6FF; border-left: 4px solid #3B82F6 !important; color: #1E40AF;">
                            <i class="bi bi-info-circle-fill flex-shrink-0 fs-5"></i>
                            <div>
                                Anda dapat memperbarui data kontak pemesan, memindahkan lapangan, tanggal, jam main, serta durasi. Sistem otomatis memvalidasi bentrok jadwal dan menghitung ulang total tagihan.
                            </div>
                        </div>

                        <div class="row g-3">
                            <!-- Data Pemesan -->
                            <div class="col-md-6">
                                <label for="edit_customer_name" class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-person text-success me-1"></i> Nama Pemesan <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="customer_name" id="edit_customer_name" class="form-control" placeholder="Nama Lengkap" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_customer_phone" class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-whatsapp text-success me-1"></i> No. WhatsApp <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="customer_phone" id="edit_customer_phone" class="form-control" placeholder="081234567890" required>
                            </div>

                            <div class="col-12"><hr class="my-1 text-muted"></div>

                            <!-- Pilihan Lapangan & Tanggal -->
                            <div class="col-md-6">
                                <label for="edit_field_id" class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-geo-alt text-success me-1"></i> Pilihan Lapangan <span class="text-danger">*</span>
                                </label>
                                <select name="field_id" id="edit_field_id" class="form-select fw-semibold" required onchange="calculateRescheduleTotal()">
                                    @foreach($fieldsForSchedule ?? $availableFields as $f)
                                        <option value="{{ $f->id }}" data-price="{{ $f->price_per_hour }}">
                                            {{ $f->name }} ({{ ucfirst($f->type) }}) — Rp {{ number_format($f->price_per_hour, 0, ',', '.') }} / jam
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            @php
                                $modalTodayWib = $todayStr ?? \Carbon\Carbon::now('Asia/Jakarta')->toDateString();
                                $modalNowWibHm = $currentWibTime ?? \Carbon\Carbon::now('Asia/Jakarta')->format('H:i');
                                $modalTimeOptions = [];
                                for ($mh = 8; $mh <= 22; $mh++) {
                                    $modalTimeOptions[] = sprintf('%02d:00', $mh);
                                    $modalTimeOptions[] = sprintf('%02d:30', $mh);
                                }
                            @endphp
                            <div class="col-md-6">
                                <label for="edit_reservation_date" class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-calendar3 text-success me-1"></i> Tanggal Main <span class="text-danger">*</span>
                                </label>
                                <input type="date" name="reservation_date" id="edit_reservation_date" class="form-control fw-semibold" min="{{ $modalTodayWib }}" required onchange="updateRescheduleTimeOptions()">
                            </div>

                            <!-- Jam Mulai & Durasi -->
                            <div class="col-md-6">
                                <label for="edit_start_time" class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-clock text-success me-1"></i> Jam Mulai Main <span class="text-danger">*</span>
                                </label>
                                <select name="start_time" id="edit_start_time" class="form-select fw-semibold" required onchange="calculateRescheduleTotal()">
                                    @foreach($modalTimeOptions as $optTime)
                                        @php $isPastOpt = ($optTime <= $modalNowWibHm); @endphp
                                        <option value="{{ $optTime }}"
                                                data-base-time="{{ $optTime }}"
                                                {{ $isPastOpt ? 'disabled' : '' }}
                                                style="{{ $isPastOpt ? 'color: #94a3b8; background-color: #f1f5f9;' : '' }}">
                                            {{ $optTime }} WIB{{ $isPastOpt ? ' (Jam Lewat)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="edit_duration_hours" class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-hourglass-split text-success me-1"></i> Durasi Jam Bermain <span class="text-danger">*</span>
                                </label>
                                <input type="number" name="duration_hours" id="edit_duration_hours" class="form-control fw-semibold" min="0.5" max="12" step="any" placeholder="Contoh: 1, 1.5, 2" required oninput="calculateRescheduleTotal()" onchange="calculateRescheduleTotal()">
                            </div>

                            <!-- Status Pembayaran & Estimasi Baru -->
                            <div class="col-md-6">
                                <label for="edit_status" class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-cash-coin text-success me-1"></i> Status Pembayaran <span class="text-danger">*</span>
                                </label>
                                <select name="status" id="edit_status" class="form-select fw-semibold" required>
                                    <option value="pending">Menunggu Pembayaran</option>
                                    <option value="confirmed">Lunas (Terkonfirmasi)</option>
                                    <option value="cancelled">Dibatalkan</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-calculator text-success me-1"></i> Estimasi Jam & Total Biaya Baru
                                </label>
                                <div class="p-2.5 rounded border bg-light d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="small text-muted" id="edit_time_range_label">-</div>
                                        <div class="fw-bold text-success fs-6" id="edit_total_price_label">Rp 0</div>
                                    </div>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle small">Otomatis Dihitung</span>
                                </div>
                            </div>

                            <!-- Catatan Tambahan -->
                            <div class="col-12">
                                <label for="edit_notes" class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-sticky text-muted me-1"></i> Catatan Tambahan / Alasan Reschedule
                                </label>
                                <textarea name="notes" id="edit_notes" class="form-control" rows="2" placeholder="Contoh: Permintaan pelanggan pindah dari Futsal 1 ke Futsal 2"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-between">
                        <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">
                            Batal
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold shadow-sm d-flex align-items-center gap-1.5">
                            <i class="bi bi-check-circle-fill"></i> Simpan Perubahan Jadwal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Export Laporan Keuangan PDF -->
    @php
        $pdfDefaultRef = \Carbon\Carbon::parse($scheduleDate ?? \Carbon\Carbon::now('Asia/Jakarta')->toDateString(), 'Asia/Jakarta');
        $pdfDefaultStart = $pdfDefaultRef->copy()->startOfMonth()->toDateString();
        $pdfDefaultEnd = $pdfDefaultRef->copy()->endOfMonth()->toDateString();
    @endphp
    <div class="modal fade" id="exportPdfModal" tabindex="-1" aria-labelledby="exportPdfModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header bg-light border-bottom py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-file-earmark-pdf-fill fs-5"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0" id="exportPdfModalLabel">
                                Export Laporan Keuangan PDF
                            </h5>
                            <small class="text-muted">Rekap transaksi lunas berdasarkan tanggal main</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <form action="{{ route('admin.export_pdf') }}" method="GET" id="exportPdfForm">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <span class="form-label small fw-bold text-dark d-block mb-1.5">Pilih Cepat Periode</span>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setPdfDateRange('today')">Hari Ini</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setPdfDateRange('7days')">7 Hari Terakhir</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setPdfDateRange('month')">Bulan Ini</button>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="pdf_start_date" class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-calendar-event text-success me-1"></i> Tanggal Mulai
                                </label>
                                <input type="date" name="start_date" id="pdf_start_date" value="{{ $pdfDefaultStart }}" class="form-control fw-semibold" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="pdf_end_date" class="form-label small fw-bold text-dark mb-1">
                                    <i class="bi bi-calendar-check text-success me-1"></i> Tanggal Akhir
                                </label>
                                <input type="date" name="end_date" id="pdf_end_date" value="{{ $pdfDefaultEnd }}" class="form-control fw-semibold" required>
                            </div>
                        </div>

                        <div id="pdfDateRangeError" class="alert alert-danger py-2 px-3 small mt-3 mb-0 d-none" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            Tanggal akhir tidak boleh lebih awal dari tanggal mulai.
                        </div>
                    </div>

                    <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-between flex-wrap gap-2">
                        <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">
                            Batal
                        </button>
                        <div class="d-flex gap-2">
                            <button type="submit" name="inline" value="1" formtarget="_blank" class="btn btn-outline-danger btn-sm px-3 fw-semibold d-inline-flex align-items-center gap-1.5">
                                <i class="bi bi-eye"></i> Preview PDF
                            </button>
                            <button type="submit" name="inline" value="0" class="btn btn-danger btn-sm px-4 fw-bold shadow-sm d-inline-flex align-items-center gap-1.5">
                                <i class="bi bi-download"></i> Download PDF
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Kelola Lapangan -->
    <div class="modal fade" id="manageFieldsModal" tabindex="-1" aria-labelledby="manageFieldsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header bg-light border-bottom py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-success-subtle text-success p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-sliders fs-5"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0" id="manageFieldsModalLabel">Kelola Lapangan</h5>
                            <small class="text-muted">Ubah nama, tarif per jam, dan status aktif/maintenance tiap lapangan.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="d-flex flex-column gap-3">
                        @forelse($fieldsForSchedule ?? [] as $fieldItem)
                            <form action="{{ route('admin.fields.update', $fieldItem) }}" method="POST" class="p-3 rounded-3 border bg-white shadow-sm">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="type" value="{{ $fieldItem->type }}">
                                <input type="hidden" name="capacity" value="{{ $fieldItem->capacity }}">
                                <input type="hidden" name="description" value="{{ $fieldItem->description }}">
                                <input type="hidden" name="redirect_to" value="dashboard">

                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5 pb-2 border-bottom">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge {{ strtolower($fieldItem->type) === 'futsal' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-info-subtle text-info-emphasis border border-info-subtle' }}">
                                            {{ ucfirst($fieldItem->type) }}
                                        </span>
                                        <strong class="text-dark small">{{ $fieldItem->name }}</strong>
                                    </div>
                                    <span class="badge {{ $fieldItem->status === 'available' ? 'bg-success-subtle text-success border border-success-subtle' : ($fieldItem->status === 'maintenance' ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle') }}">
                                        {{ $fieldItem->status === 'available' ? 'Aktif' : ($fieldItem->status === 'maintenance' ? 'Maintenance' : 'Tidak Tersedia') }}
                                    </span>
                                </div>

                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-md-4">
                                        <label for="field_name_{{ $fieldItem->id }}" class="form-label small fw-semibold text-muted mb-1">Nama Lapangan</label>
                                        <input type="text"
                                               id="field_name_{{ $fieldItem->id }}"
                                               name="name"
                                               value="{{ $fieldItem->name }}"
                                               class="form-control form-control-sm fw-semibold"
                                               required>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label for="field_price_{{ $fieldItem->id }}" class="form-label small fw-semibold text-muted mb-1">Harga / Jam (Rp)</label>
                                        <input type="number"
                                               id="field_price_{{ $fieldItem->id }}"
                                               name="price_per_hour"
                                               value="{{ (int) $fieldItem->price_per_hour }}"
                                               min="0"
                                               step="1000"
                                               class="form-control form-control-sm fw-semibold"
                                               required>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label for="field_status_{{ $fieldItem->id }}" class="form-label small fw-semibold text-muted mb-1">Status</label>
                                        <select id="field_status_{{ $fieldItem->id }}" name="status" class="form-select form-select-sm fw-semibold" required>
                                            <option value="available" @selected($fieldItem->status === 'available')>Aktif (Tersedia)</option>
                                            <option value="maintenance" @selected($fieldItem->status === 'maintenance')>Maintenance</option>
                                            <option value="unavailable" @selected($fieldItem->status === 'unavailable')>Tidak Tersedia</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-2 d-grid">
                                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                                            <i class="bi bi-check-lg me-1"></i> Simpan
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @empty
                            <div class="text-center text-muted py-4 small">Belum ada data lapangan.</div>
                        @endforelse
                    </div>
                </div>

                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-between flex-wrap gap-2">
                    <a href="{{ route('admin.fields.index') }}" class="btn btn-outline-success btn-sm fw-semibold">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Halaman Daftar Lapangan
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Log Aktivitas (20 Catatan Terbaru) -->
    <div class="modal fade" id="activityLogModal" tabindex="-1" aria-labelledby="activityLogModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header bg-light border-bottom py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-secondary-subtle text-dark p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="bi bi-clock-history fs-5"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0" id="activityLogModalLabel">Log Aktivitas</h5>
                            <small class="text-muted">Menampilkan maksimal 20 catatan aktivitas terbaru pada sistem.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body p-0">
                    @php
                        $logMonthsShort = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                    @endphp
                    <div class="table-responsive overflow-x-auto">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th class="ps-4">WAKTU</th>
                                    <th>ADMIN</th>
                                    <th>AKSI</th>
                                    <th class="pe-4">DESKRIPSI PERUBAHAN</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @forelse($activityLogs ?? [] as $log)
                                    @php
                                        $logTime = $log->created_at ? $log->created_at->copy()->timezone('Asia/Jakarta') : null;
                                        $logTimeStr = $logTime
                                            ? sprintf('%02d %s %04d, %s WIB', $logTime->day, $logMonthsShort[$logTime->month], $logTime->year, $logTime->format('H:i'))
                                            : '-';
                                        $actionLower = strtolower((string) $log->action);
                                        $actionBadgeClass = match ($actionLower) {
                                            'create', 'approve' => 'bg-success-subtle text-success border border-success-subtle',
                                            'update' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                            'delete', 'reject' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                            default => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="ps-4 text-nowrap text-muted">{{ $logTimeStr }}</td>
                                        <td class="fw-semibold text-dark text-nowrap">{{ $log->user?->name ?? 'Sistem' }}</td>
                                        <td>
                                            <span class="badge {{ $actionBadgeClass }} text-uppercase" style="font-size: 0.68rem;">
                                                {{ $log->action }}
                                            </span>
                                        </td>
                                        <td class="pe-4 text-dark">{{ $log->description ?: ($log->model_type . ' #' . $log->model_id) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">Belum ada catatan aktivitas tercatat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer bg-light border-top py-2.5 px-4">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

</div>

<style>
.schedule-slots-track::-webkit-scrollbar {
    height: 4px;
}
.schedule-slots-track::-webkit-scrollbar-track {
    background: #F1F5F9;
}
.schedule-slots-track::-webkit-scrollbar-thumb {
    background: #CBD5E1;
    border-radius: 4px;
}
.slot-box {
    min-width: 54px;
    width: 54px;
    height: 44px;
    border-radius: 8px;
    padding: 3px 2px;
    text-align: center;
    transition: all 0.15s ease;
    flex-shrink: 0;
    user-select: none;
}
.slot-time {
    font-size: 0.72rem;
    line-height: 1.15;
    display: block;
}
.slot-sub {
    font-size: 0.65rem;
    line-height: 1;
    display: block;
}
.slot-in-play {
    background: #2563EB !important;
    border: 1px solid #1D4ED8 !important;
    color: #FFFFFF !important;
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.25);
    animation: pulsePlay 2s infinite ease-in-out;
}
.slot-in-play:hover {
    background: #1D4ED8 !important;
    transform: translateY(-2px);
    box-shadow: 0 3px 8px rgba(37, 99, 235, 0.4) !important;
}
@keyframes pulsePlay {
    0%, 100% {
        box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.5);
    }
    50% {
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0);
    }
}
.slot-available {
    background: #ECFDF5;
    border: 1px solid #A7F3D0;
    color: #065F46;
}
.slot-available:hover {
    background: #10B981;
    border-color: #059669;
    color: #FFFFFF !important;
    transform: translateY(-2px);
    box-shadow: 0 3px 6px rgba(16, 185, 129, 0.25);
}
.slot-available:hover .slot-sub {
    color: #FFFFFF !important;
}
.slot-booked-confirmed {
    background: #EF4444;
    border: 1px solid #DC2626;
    color: #FFFFFF;
}
.slot-booked-confirmed:hover {
    background: #DC2626;
    transform: translateY(-2px);
    box-shadow: 0 3px 6px rgba(239, 68, 68, 0.3);
}
.slot-booked-pending {
    background: #F59E0B;
    border: 1px solid #D97706;
    color: #111827;
}
.slot-booked-pending:hover {
    background: #D97706;
    color: #FFFFFF !important;
    transform: translateY(-2px);
    box-shadow: 0 3px 6px rgba(245, 158, 11, 0.3);
}
.slot-booked-pending:hover .slot-time,
.slot-booked-pending:hover .slot-sub {
    color: #FFFFFF !important;
}
.slot-past {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    color: #94A3B8;
    opacity: 0.75;
}
.header-actions-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.5rem;
}
.kpi-grid-5 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
}
@media (min-width: 640px) {
    .kpi-grid-5 {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}
@media (min-width: 992px) {
    .kpi-grid-5 {
        grid-template-columns: repeat(5, minmax(0, 1fr));
    }
}
.rsv-scroll-container {
    max-height: 380px;
    overflow-y: auto;
    border: 1px solid #E2E8F0;
    border-radius: 0.75rem;
}
.btn-icon-sm {
    width: 28px !important;
    height: 28px !important;
    min-height: 28px !important;
}
</style>

@push('scripts')
<script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Pencarian & Filter Terpadu untuk Daftar Reservasi
    const filterButtons = document.querySelectorAll('.rsv-tab-btn');
    const tableRows = document.querySelectorAll('.rsv-row-item');
    const mobileCards = document.querySelectorAll('.rsv-card-item');
    const searchInput = document.getElementById('rsvSearchInput');
    const statusFilter = document.getElementById('rsvStatusFilter');
    const dateFilter = document.getElementById('rsvDateFilter');
    const resetBtn = document.getElementById('rsvResetFilterBtn');
    let activeTabFilter = 'all';

    function applyReservationFilters() {
        const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const statusVal = statusFilter ? statusFilter.value : 'all';
        const dateVal = dateFilter ? dateFilter.value : '';

        const matchItem = (el) => {
            const isToday = el.dataset.today === '1';
            const rowStatus = el.dataset.status || '';
            const rowDate = el.dataset.date || '';
            const rowSearch = el.dataset.search || '';

            const matchTab = (activeTabFilter === 'all') || (activeTabFilter === 'today' && isToday);
            const matchSearch = (!query) || rowSearch.includes(query);
            const matchStatus = (statusVal === 'all') || (rowStatus === statusVal);
            const matchDate = (!dateVal) || (rowDate === dateVal);

            el.style.display = (matchTab && matchSearch && matchStatus && matchDate) ? '' : 'none';
        };

        tableRows.forEach(matchItem);
        mobileCards.forEach(matchItem);
    }

    filterButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            filterButtons.forEach(b => {
                b.classList.remove('active');
                b.classList.remove('btn-primary');
                b.classList.add('btn-outline-secondary');
            });
            this.classList.add('active');
            activeTabFilter = this.dataset.filter || 'all';
            applyReservationFilters();
        });
    });

    if (searchInput) searchInput.addEventListener('input', applyReservationFilters);
    if (statusFilter) statusFilter.addEventListener('change', applyReservationFilters);
    if (dateFilter) dateFilter.addEventListener('change', applyReservationFilters);
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (statusFilter) statusFilter.value = 'all';
            if (dateFilter) dateFilter.value = '';
            activeTabFilter = 'all';
            filterButtons.forEach(b => {
                b.classList.remove('active');
                if (b.dataset.filter === 'all') b.classList.add('active');
            });
            applyReservationFilters();
        });
    }

    // 2. Inisialisasi Tooltip Bootstrap untuk setiap slot
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Export Excel 2 Sheet Sinkron dengan Dashboard Admin
function exportDashboardExcel() {
    if (typeof XLSX === 'undefined') {
        alert('Library Export Excel sedang dimuat, silakan coba beberapa saat lagi.');
        return;
    }

    const reservations = @json($exportReservations ?? []);
    const summaryByField = @json($exportSummaryByField ?? []);
    const monthLabel = @json(($selectedMonthName ?? '') . ' ' . ($selectedYear ?? ''));
    const monthlyRevenue = {{ (float) ($monthlyRevenue ?? 0) }};

    const formatRupiah = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');

    // Sheet 1: Rekap_Reservasi
    const sheet1Rows = [
        [
            'Kode Booking',
            'Tanggal Main',
            'Nama Pemesan',
            'No. WhatsApp',
            'Lapangan',
            'Kategori',
            'Jam Main',
            'Durasi (Jam)',
            'Tarif/Jam',
            'Total Tagihan',
            'Status Bayar'
        ]
    ];

    let totalPaidDuration = 0;
    let totalPaidRevenue = 0;

    reservations.forEach(item => {
        if (item.is_paid) {
            totalPaidDuration += Number(item.duration || 0);
            totalPaidRevenue += Number(item.total_price || 0);
        }
        sheet1Rows.push([
            item.code,
            item.date,
            item.customer_name,
            item.customer_phone,
            item.field_name,
            item.category,
            item.time_range,
            Number(item.duration || 0),
            formatRupiah(item.rate),
            formatRupiah(item.total_price),
            item.status
        ]);
    });

    sheet1Rows.push([
        'TOTAL KESELURUHAN (LUNAS)',
        '',
        '',
        '',
        '',
        '',
        '',
        totalPaidDuration,
        '',
        formatRupiah(monthlyRevenue),
        'Lunas'
    ]);

    const ws1 = XLSX.utils.aoa_to_sheet(sheet1Rows);
    ws1['!cols'] = [
        { wch: 18 }, { wch: 14 }, { wch: 22 }, { wch: 16 },
        { wch: 15 }, { wch: 12 }, { wch: 18 }, { wch: 13 },
        { wch: 15 }, { wch: 18 }, { wch: 16 }
    ];

    // Sheet 2: Ringkasan_Omzet
    const sheet2Rows = [
        [
            'Lapangan',
            'Kategori',
            'Jumlah Sesi Lunas',
            'Total Jam Terpakai',
            'Total Pendapatan Lunas'
        ]
    ];

    let sumSessions = 0;
    let sumHours = 0;
    let sumFieldRevenue = 0;

    summaryByField.forEach(f => {
        sumSessions += Number(f.paid_sessions || 0);
        sumHours += Number(f.total_hours || 0);
        sumFieldRevenue += Number(f.total_revenue || 0);
        sheet2Rows.push([
            f.field_name,
            f.category,
            Number(f.paid_sessions || 0),
            Number(f.total_hours || 0),
            formatRupiah(f.total_revenue)
        ]);
    });

    sheet2Rows.push([
        'TOTAL KESELURUHAN',
        '',
        sumSessions,
        sumHours,
        formatRupiah(sumFieldRevenue)
    ]);

    const ws2 = XLSX.utils.aoa_to_sheet(sheet2Rows);
    ws2['!cols'] = [
        { wch: 18 }, { wch: 14 }, { wch: 20 }, { wch: 20 }, { wch: 24 }
    ];

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws1, 'Rekap_Reservasi');
    XLSX.utils.book_append_sheet(wb, ws2, 'Ringkasan_Omzet');

    const safeFileName = 'Laporan_SM_Sport_' + monthLabel.replace(/\s+/g, '_') + '.xlsx';
    XLSX.writeFile(wb, safeFileName);
}

// 3. Fungsi Tampilkan Modal Rincian Booking Slot
function showSlotDetail(code, customer, phone, field, dateStr, timeStr, status, price, resId, resStatus, notes) {
    document.getElementById('modalBookingCode').textContent = code;
    document.getElementById('modalCustomerName').textContent = customer;
    document.getElementById('modalFieldName').textContent = field;
    document.getElementById('modalScheduleTime').textContent = dateStr + ' • ' + timeStr;
    document.getElementById('modalTotalPrice').textContent = 'Rp ' + price;

    const normalizeWaPhone = (raw) => {
        const digits = raw ? raw.replace(/[^0-9]/g, '') : '';
        if (!digits || digits.length < 8) return '';
        if (digits.startsWith('620')) return '62' + digits.slice(3);
        if (digits.startsWith('0')) return '62' + digits.slice(1);
        if (digits.startsWith('8')) return '62' + digits;
        return digits;
    };

    const cleanPhone = normalizeWaPhone(phone);
    const phoneEl = document.getElementById('modalCustomerPhone');
    const waBtn = document.getElementById('modalWaBtn');
    if (cleanPhone) {
        const waMsg = 'Halo ' + customer + ', kami dari Admin SM Sport Center menginformasikan rincian pesanan Anda:\n'
            + '- Kode Booking: ' + code + '\n'
            + '- Lapangan: ' + field + '\n'
            + '- Jadwal Main: ' + dateStr + ', ' + timeStr + '\n'
            + '- Total Tagihan: Rp ' + price + '\n'
            + 'Terima kasih.';
        const waHref = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent(waMsg);
        phoneEl.innerHTML = '<a href="' + waHref + '" target="_blank" rel="noopener noreferrer" class="fw-semibold text-success"><i class="bi bi-whatsapp me-1"></i>' + phone + '</a>';
        waBtn.href = waHref;
        waBtn.style.display = 'inline-flex';
    } else {
        phoneEl.textContent = phone || '-';
        waBtn.style.display = 'none';
    }

    const badge = document.getElementById('modalStatusBadge');
    if (resStatus === 'in_play') {
        badge.className = 'badge text-white py-1.5 px-2.5 fw-semibold border-0';
        badge.style.backgroundColor = '#2563EB';
        badge.innerHTML = '<i class="bi bi-play-circle-fill me-1"></i> Sedang Dimainkan (Lunas)';
    } else if (resStatus === 'confirmed') {
        badge.className = 'badge bg-success-subtle text-success border border-success-subtle py-1.5 px-2.5 fw-semibold';
        badge.style.backgroundColor = '';
        badge.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Lunas / Terkonfirmasi';
    } else if (resStatus === 'past') {
        badge.className = 'badge bg-secondary-subtle text-secondary border border-secondary-subtle py-1.5 px-2.5 fw-semibold';
        badge.style.backgroundColor = '';
        badge.innerHTML = '<i class="bi bi-dash-circle me-1"></i> Selesai (Jam Lewat)';
    } else {
        badge.className = 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-1.5 px-2.5 fw-semibold';
        badge.style.backgroundColor = '';
        badge.innerHTML = '<i class="bi bi-clock-history me-1"></i> Menunggu Bayar WA';
    }

    const notesContainer = document.getElementById('modalNotesContainer');
    const notesEl = document.getElementById('modalNotes');
    if (notes && notes.trim() !== '') {
        notesContainer.style.display = 'block';
        notesEl.textContent = notes;
    } else {
        notesContainer.style.display = 'none';
    }

    document.getElementById('modalTicketBtn').href = '/reservations/' + resId + '/ticket?code=' + code;

    var detailModal = new bootstrap.Modal(document.getElementById('slotDetailModal'));
    detailModal.show();
}

const RESCHEDULE_SERVER_TODAY_WIB = @json($todayStr ?? \Carbon\Carbon::now('Asia/Jakarta')->toDateString());
const RESCHEDULE_SERVER_NOW_HM = @json($currentWibTime ?? \Carbon\Carbon::now('Asia/Jakarta')->format('H:i'));
const RESCHEDULE_CLIENT_LOAD_MS = Date.now();

function getCurrentWibDateAndTime() {
    const [y, m, d] = RESCHEDULE_SERVER_TODAY_WIB.split('-').map(Number);
    const [hh, mm] = RESCHEDULE_SERVER_NOW_HM.split(':').map(Number);
    const serverBaseUtcMs = Date.UTC(y, m - 1, d, hh, mm, 0);
    const elapsedMs = Math.max(0, Date.now() - RESCHEDULE_CLIENT_LOAD_MS);
    const nowShifted = new Date(serverBaseUtcMs + elapsedMs);
    const curY = nowShifted.getUTCFullYear();
    const curM = String(nowShifted.getUTCMonth() + 1).padStart(2, '0');
    const curD = String(nowShifted.getUTCDate()).padStart(2, '0');
    const curH = String(nowShifted.getUTCHours()).padStart(2, '0');
    const curMin = String(nowShifted.getUTCMinutes()).padStart(2, '0');
    return {
        todayStr: `${curY}-${curM}-${curD}`,
        timeHm: `${curH}:${curMin}`
    };
}

function updateRescheduleTimeOptions(preferredTime = null) {
    const dateInput = document.getElementById('edit_reservation_date');
    const startSelect = document.getElementById('edit_start_time');
    if (!dateInput || !startSelect) return;

    const { todayStr, timeHm } = getCurrentWibDateAndTime();
    dateInput.min = todayStr;
    if (!dateInput.value || dateInput.value < todayStr) {
        dateInput.value = todayStr;
    }

    startSelect.querySelectorAll('option[data-custom-time="1"]').forEach(opt => opt.remove());

    if (preferredTime) {
        const exists = Array.from(startSelect.options).some(opt => opt.value === preferredTime);
        if (!exists) {
            const customOpt = document.createElement('option');
            customOpt.value = preferredTime;
            customOpt.setAttribute('data-base-time', preferredTime);
            customOpt.setAttribute('data-custom-time', '1');
            customOpt.textContent = preferredTime + ' WIB';
            const insertBeforeOpt = Array.from(startSelect.options).find(opt => opt.value > preferredTime);
            startSelect.insertBefore(customOpt, insertBeforeOpt || null);
        }
    }

    const selectedDate = dateInput.value;
    const isTodaySelected = (selectedDate === todayStr);
    const isPastDateSelected = (selectedDate < todayStr);

    Array.from(startSelect.options).forEach(opt => {
        const baseTime = opt.getAttribute('data-base-time') || opt.value;
        const isPast = isPastDateSelected || (isTodaySelected && baseTime <= timeHm);
        opt.disabled = isPast;
        opt.style.color = isPast ? '#94a3b8' : '';
        opt.style.backgroundColor = isPast ? '#f1f5f9' : '';
        opt.textContent = isPast ? `${baseTime} WIB (Jam Lewat)` : `${baseTime} WIB`;
    });

    if (preferredTime) {
        const targetOpt = Array.from(startSelect.options).find(opt => opt.value === preferredTime);
        if (targetOpt && !targetOpt.disabled) {
            startSelect.value = preferredTime;
        }
    }

    if (startSelect.selectedIndex === -1 || startSelect.options[startSelect.selectedIndex]?.disabled) {
        const firstEnabled = Array.from(startSelect.options).find(opt => !opt.disabled);
        if (firstEnabled) {
            startSelect.value = firstEnabled.value;
        }
    }

    calculateRescheduleTotal();
}

// 4. Fungsi Tampilkan Modal Edit & Reschedule Pesanan
function openRescheduleModal(btn) {
    if (window.bootstrap && bootstrap.Tooltip) {
        const tooltipInstance = bootstrap.Tooltip.getInstance(btn);
        if (tooltipInstance) tooltipInstance.hide();
    }
    const id = btn.getAttribute('data-id');
    const code = btn.getAttribute('data-code');
    const name = btn.getAttribute('data-name');
    const phone = btn.getAttribute('data-phone');
    const fieldId = btn.getAttribute('data-field-id');
    const date = btn.getAttribute('data-date');
    const start = btn.getAttribute('data-start');
    const duration = btn.getAttribute('data-duration');
    const status = btn.getAttribute('data-status');
    const notes = btn.getAttribute('data-notes');

    const { todayStr } = getCurrentWibDateAndTime();
    const dateInput = document.getElementById('edit_reservation_date');

    document.getElementById('rescheduleModalCode').textContent = code;
    document.getElementById('rescheduleForm').action = '/admin/reservations/' + id + '/reschedule';
    document.getElementById('edit_customer_name').value = name || '';
    document.getElementById('edit_customer_phone').value = phone || '';
    document.getElementById('edit_field_id').value = fieldId;
    dateInput.min = todayStr;
    dateInput.value = (date && date >= todayStr) ? date : todayStr;
    
    // Normalisasi jam mulai ke format HH:MM
    let startTime = '08:00';
    if (start) {
        const parts = start.split(':');
        const h = parseInt(parts[0], 10);
        const m = parseInt(parts[1] || '0', 10);
        startTime = (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m;
    }
    document.getElementById('edit_duration_hours').value = duration || '1';
    document.getElementById('edit_status').value = status || 'confirmed';
    document.getElementById('edit_notes').value = notes || '';

    updateRescheduleTimeOptions(startTime);

    var rescheduleModalEl = document.getElementById('rescheduleModal');
    var modalInstance = bootstrap.Modal.getInstance(rescheduleModalEl) || new bootstrap.Modal(rescheduleModalEl);
    modalInstance.show();
}

// 5. Hitung Estimasi Rentang Jam & Total Biaya Baru
function calculateRescheduleTotal() {
    const fieldSelect = document.getElementById('edit_field_id');
    const selectedOption = fieldSelect ? fieldSelect.options[fieldSelect.selectedIndex] : null;
    const pricePerHour = selectedOption ? parseFloat(selectedOption.getAttribute('data-price') || 0) : 0;
    
    const durationInput = document.getElementById('edit_duration_hours');
    const duration = Math.max(0.5, parseFloat(durationInput ? durationInput.value : 1) || 1);

    const startTimeInput = document.getElementById('edit_start_time');
    const startVal = startTimeInput ? (startTimeInput.value || '08:00') : '08:00';
    const startParts = startVal.split(':');
    const startH = parseInt(startParts[0], 10) || 8;
    const startM = parseInt(startParts[1] || '0', 10) || 0;
    const endTotalMinutes = (startH * 60) + startM + Math.round(duration * 60);
    const endH = Math.floor(endTotalMinutes / 60);
    const endM = endTotalMinutes % 60;
    const endStr = (endH < 10 ? '0' : '') + endH + ':' + (endM < 10 ? '0' : '') + endM;

    const total = Math.round(pricePerHour * duration);

    const timeLabel = document.getElementById('edit_time_range_label');
    const priceLabel = document.getElementById('edit_total_price_label');
    if (timeLabel) {
        timeLabel.textContent = startVal + ' - ' + endStr + ' WIB (' + duration + ' Jam)';
    }
    if (priceLabel) {
        priceLabel.textContent = 'Rp ' + total.toLocaleString('id-ID');
    }
}

// 6. Preset & Validasi Rentang Tanggal Export PDF
function setPdfDateRange(preset) {
    const startInput = document.getElementById('pdf_start_date');
    const endInput = document.getElementById('pdf_end_date');
    const errEl = document.getElementById('pdfDateRangeError');
    if (!startInput || !endInput) return;

    const todayStr = @json($todayStr ?? date('Y-m-d'));
    const parts = todayStr.split('-').map(Number);
    const baseDate = new Date(parts[0], parts[1] - 1, parts[2]);
    const fmt = (d) => {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    };

    if (preset === 'today') {
        startInput.value = todayStr;
        endInput.value = todayStr;
    } else if (preset === '7days') {
        const start7 = new Date(baseDate);
        start7.setDate(baseDate.getDate() - 6);
        startInput.value = fmt(start7);
        endInput.value = todayStr;
    } else if (preset === 'month') {
        const firstDay = new Date(baseDate.getFullYear(), baseDate.getMonth(), 1);
        const lastDay = new Date(baseDate.getFullYear(), baseDate.getMonth() + 1, 0);
        startInput.value = fmt(firstDay);
        endInput.value = fmt(lastDay);
    }

    if (errEl) errEl.classList.add('d-none');
}

document.addEventListener('DOMContentLoaded', function () {
    const pdfForm = document.getElementById('exportPdfForm');
    if (!pdfForm) return;
    pdfForm.addEventListener('submit', function (e) {
        const startVal = document.getElementById('pdf_start_date')?.value || '';
        const endVal = document.getElementById('pdf_end_date')?.value || '';
        const errEl = document.getElementById('pdfDateRangeError');
        if (startVal && endVal && endVal < startVal) {
            e.preventDefault();
            if (errEl) errEl.classList.remove('d-none');
        } else if (errEl) {
            errEl.classList.add('d-none');
        }
    });
});
</script>
@endpush
@endsection
