@extends('layouts.app')

@section('title', 'Pilih Jadwal & Pesan Lapangan - SM Sport Center')

@section('content')
<div class="container overflow-x-clip max-w-6xl mx-auto px-4 sm:px-6 py-3 pb-28" style="max-width: 72rem; margin-left: auto; margin-right: auto; padding-bottom: 7rem !important;">

    <!-- Header & Tombol Kembali -->
    <div class="mb-4">
        <div class="back-btn-wrap mb-4">
            <x-back-button :href="url('/beranda')" label="Kembali ke Daftar Lapangan" />
        </div>
        <h1 class="h4 fw-bold text-dark mb-1">Booking Lapangan</h1>
        <p class="text-muted small mb-0">Pilih lapangan, tanggal, dan jam main.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger p-3 mb-4 small border-0 shadow-sm" style="background-color: #FEF2F2; border-left: 4px solid #EF4444 !important; color: #991B1B;">
            <div class="d-flex align-items-center gap-2 mb-1">
                <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                <strong>Perhatian:</strong>
            </div>
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('reservations.store') }}" method="POST" id="bookingForm" autocomplete="off">
        @csrf
        <input type="hidden" name="start_time" id="hiddenStartTime" value="{{ old('start_time') }}">
        <input type="hidden" name="end_time" id="hiddenEndTime" value="{{ old('end_time') }}">

        <div class="row g-4">
            <!-- Kolom Kiri: Langkah 1 & Langkah 2 -->
            <div class="col-lg-7 col-xl-8 min-w-0">

                <!-- LANGKAH 1: PILIH JADWAL -->
                <div class="card mb-4 shadow-sm border border-slate-200 bg-white scroll-mt-20 transition-all duration-200 ease-out" id="stepPilihJadwal">
                    <div class="card-header bg-white border-bottom py-3">
                        <h2 class="h6 fw-bold mb-0 text-dark">1. Pilih Jadwal</h2>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <!-- 1.1 Grid Kartu Pilihan Lapangan -->
                        @php
                            $selectedFieldId = old('field_id', request('field_id'));
                            if (!$selectedFieldId && $fields->isNotEmpty()) {
                                $selectedFieldId = $fields->first()->id;
                            }
                        @endphp
                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-dark mb-2">
                                Pilih Lapangan
                            </label>
                            <input type="hidden" name="field_id" id="fieldIdInput" value="{{ $selectedFieldId }}" required>
                            <div class="field-cards-grid" id="fieldCardsGrid">
                                @foreach($fields as $f)
                                    @php
                                        $isActiveField = (string)$selectedFieldId === (string)$f->id;
                                        $isFutsal = strtolower($f->type) === 'futsal';
                                        $isMaintenance = $f->status !== 'available';
                                    @endphp
                                    <button type="button"
                                            class="field-card-btn {{ $isActiveField ? 'active' : '' }}"
                                            data-id="{{ $f->id }}"
                                            data-name="{{ $f->name }}"
                                            data-type="{{ ucfirst($f->type) }}"
                                            data-price="{{ $f->price_per_hour }}">
                                        <div style="min-width: 0; flex: 1;">
                                            <div style="display: flex; align-items-center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                                                <span style="font-size: 16px; font-weight: 700; color: #0f172a; line-height: 1.2;">{{ $f->name }}</span>
                                                <span style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.03em; padding: 2px 8px; border-radius: 9999px; {{ $isFutsal ? 'background-color: #dcfce7; color: #166534;' : 'background-color: #dbeafe; color: #1e40af;' }}">
                                                    {{ strtoupper($f->type) }}
                                                </span>
                                                @if($isMaintenance)
                                                    <span style="font-size: 10.5px; font-weight: 700; padding: 2px 8px; border-radius: 9999px; background-color: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1;">
                                                        Maintenance
                                                    </span>
                                                @endif
                                            </div>
                                            <div style="font-size: 13.5px; font-weight: 700; color: #059669;">
                                                Rp {{ number_format($f->price_per_hour, 0, ',', '.') }} / jam
                                            </div>
                                        </div>
                                        <div class="field-selected-badge" style="display: {{ $isActiveField ? 'inline-flex' : 'none' }}; align-items: center; gap: 4px; background-color: #059669; color: #FFFFFF; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 9999px; white-space: nowrap; flex-shrink: 0;">
                                            <i class="bi bi-check-lg"></i>
                                            <span>Dipilih</span>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- 1.2 Barisan Kotak Tanggal Horizontal -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label small fw-semibold text-dark mb-0">
                                    Pilih Tanggal
                                </label>
                                <button type="button" class="btn btn-link btn-sm text-decoration-none text-success p-0 small fw-semibold" id="btnToggleDatePicker">
                                    Kalender Lengkap
                                </button>
                            </div>

                            <!-- Horizontal Scroll Bar Tanggal -->
                            @php
                                $indoDays = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
                                $indoMonths = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                                $todayWib = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
                                $todayWibStr = $todayWib->format('Y-m-d');
                                $initialDate = old('reservation_date', request('date', $todayWibStr));
                            @endphp
                            <div class="date-scroll-container pb-2" id="dateScrollContainer">
                                @for($i = 0; $i < 14; $i++)
                                    @php
                                        $d = $todayWib->copy()->addDays($i);
                                        $dVal = $d->format('Y-m-d');
                                        $dayOfWeek = $indoDays[$d->dayOfWeek];
                                        $dayNum = $d->format('d');
                                        $monthName = $indoMonths[$d->month];
                                        $labelTop = ($i === 0) ? 'Hari Ini' : (($i === 1) ? 'Besok' : $dayOfWeek);
                                        $isActive = ($dVal === $initialDate);
                                    @endphp
                                    <button type="button" 
                                            class="date-card-btn {{ $isActive ? 'active' : '' }}" 
                                            data-date="{{ $dVal }}">
                                        <span class="date-day">{{ $labelTop }}</span>
                                        <span class="date-num">{{ $dayNum }}</span>
                                        <span class="date-month">{{ $monthName }}</span>
                                    </button>
                                @endfor
                            </div>

                            <!-- Input Date Fallback / Custom Date Picker -->
                            @php
                                $maxQuickDateStr = $todayWib->copy()->addDays(13)->format('Y-m-d');
                                $showCustomPickerInit = ($initialDate > $maxQuickDateStr);
                            @endphp
                            <div id="customDatePickerWrapper" class="mt-2 {{ $showCustomPickerInit ? '' : 'd-none' }}">
                                <div class="input-group input-group-sm" style="max-width: 260px;">
                                    <span class="input-group-text bg-white"><i class="bi bi-calendar"></i></span>
                                    <input type="date" 
                                           name="reservation_date" 
                                           id="dateInput" 
                                           class="form-control" 
                                           value="{{ $initialDate }}" 
                                           min="{{ $todayWibStr }}" 
                                           required>
                                </div>
                            </div>
                            <input type="hidden" id="hiddenDateVal" value="{{ $initialDate }}">
                        </div>

                        <!-- 1.3 Grid Kotak Slot Jam (08:00 - 23:00 WIB) -->
                        <div class="mb-2">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label small fw-semibold text-dark mb-0">Pilih Jam Main</label>
                                <span class="text-xs text-slate-500">Operasional 08:00 – 23:00 WIB</span>
                            </div>

                            <!-- Legenda Status Pill (Menyamakan Admin Dashboard) -->
                            <div class="flex flex-wrap items-center gap-2 mb-3.5 text-xs" style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
                                <span class="text-slate-500 font-semibold me-1">Status Slot:</span>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 border border-emerald-400 text-emerald-800 text-xs font-semibold" style="display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; flex-shrink: 0; padding: 4px 12px; border-radius: 9999px; background-color: #D1FAE5; border: 1px solid #34D399; color: #065F46;">
                                    <i class="bi bi-plus-circle"></i> Hijau: Tersedia (Klik untuk Pilih)
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-700 text-white text-xs font-semibold" style="display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; flex-shrink: 0; padding: 4px 12px; border-radius: 9999px; background-color: #047857; color: #FFFFFF;">
                                    <i class="bi bi-check-circle-fill"></i> Hijau Tua: Dipilih
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-600 text-white text-xs font-semibold" style="display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; flex-shrink: 0; padding: 4px 12px; border-radius: 9999px; background-color: #2563EB; color: #FFFFFF;">
                                    <i class="bi bi-play-circle-fill"></i> Biru: Sedang Dimainkan
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-600 text-white text-xs font-semibold" style="display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; flex-shrink: 0; padding: 4px 12px; border-radius: 9999px; background-color: #DC2626; color: #FFFFFF;">
                                    <i class="bi bi-lock-fill"></i> Merah: Terisi
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-400 text-slate-900 text-xs font-semibold" style="display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; flex-shrink: 0; padding: 4px 12px; border-radius: 9999px; background-color: #FBBF24; color: #0F172A;">
                                    <i class="bi bi-clock-history"></i> Oranye: Menunggu Bayar
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-200 text-slate-600 text-xs font-semibold" style="display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; flex-shrink: 0; padding: 4px 12px; border-radius: 9999px; background-color: #E2E8F0; color: #475569;">
                                    <i class="bi bi-dash-circle"></i> Abu-abu: Jam Lewat
                                </span>
                            </div>

                            <!-- Grid Kotak Slot Jam -->
                            <div id="slotGridContainer" class="slot-jam-grid">
                                <div class="col-span-full text-center py-4 text-xs text-slate-400">
                                    Memuat jadwal slot...
                                </div>
                            </div>

                            <!-- Baris Ringkasan Jadwal Terisi di Bawah Grid Slot -->
                            <div id="bookedSummaryRow" class="mt-3 pt-2.5 border-t border-slate-200 flex flex-wrap items-center gap-1.5 text-xs" style="display: none; flex-wrap: wrap; align-items: center; gap: 6px;"></div>

                            <!-- Tooltip Gelap Interaktif Slot Terisi / Sedang Main -->
                            <div id="slotTooltip" class="bg-slate-900 text-white rounded-xl shadow-xl px-3.5 py-2.5 text-xs pointer-events-none" style="position: fixed; z-index: 9998; background-color: #0f172a; color: #ffffff; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.35); padding: 10px 14px; display: none; max-width: 250px; pointer-events: none;"></div>

                            <!-- Alert Box Validasi Pemilihan Jam -->
                            <div id="slotAlertBox" class="alert alert-danger py-2 px-3 small d-none mt-3 mb-0"></div>
                        </div>
                    </div>
                </div>

                <!-- LANGKAH 2: DATA PEMESAN -->
                <div class="card mb-4 shadow-sm border border-slate-200 bg-white scroll-mt-20 transition-all duration-200 ease-out" id="stepDataPemesan">
                    <div class="card-header bg-white border-bottom py-3">
                        <h2 class="h6 fw-bold mb-0 text-dark">2. Data Pemesan</h2>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        @if(!auth()->check() || auth()->user()->isAdmin())
                            @if(auth()->check() && auth()->user()->isAdmin())
                                <div class="alert alert-info py-2 px-3 small mb-3 border-0 bg-info bg-opacity-10 text-info-emphasis d-flex align-items-center gap-2">
                                    <i class="bi bi-shield-check fs-5"></i>
                                    <div>
                                        <strong>Mode Booking Admin:</strong> Masukkan nama dan nomor WhatsApp pelanggan yang akan bermain di lapangan.
                                    </div>
                                </div>
                            @endif
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="customer_name" class="form-label small fw-semibold text-dark mb-1">
                                        Nama Lengkap <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" 
                                           name="customer_name" 
                                           id="customer_name" 
                                           class="form-control @error('customer_name') is-invalid @enderror" 
                                           placeholder="Contoh: Budi Santoso" 
                                           value="{{ old('customer_name') }}" 
                                           autocomplete="new-password"
                                           required>
                                    @error('customer_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label for="customer_phone" class="form-label small fw-semibold text-dark mb-1">
                                        Nomor WhatsApp <span class="text-danger">*</span>
                                    </label>
                                    <input type="tel" 
                                           name="customer_phone" 
                                           id="customer_phone" 
                                           class="form-control @error('customer_phone') is-invalid @enderror" 
                                           placeholder="Contoh: 081234567890" 
                                           value="{{ old('customer_phone') }}" 
                                           autocomplete="new-password"
                                           required>
                                    @error('customer_phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @else
                                        <div class="form-text" style="font-size: 0.72rem;">Gunakan nomor WhatsApp aktif Indonesia (diawali 08).</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <label for="notes" class="form-label small fw-semibold text-dark mb-1">
                                        Catatan Tambahan (Opsional)
                                    </label>
                                    <input type="text" 
                                           name="notes" 
                                           id="notes" 
                                           class="form-control" 
                                           placeholder="Contoh: Sewa bola / rompi tim" 
                                           value="{{ old('notes') }}"
                                           autocomplete="off">
                                </div>
                            </div>
                        @else
                            <div class="p-3 bg-light rounded border mb-3 small">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-person-check-fill text-success fs-5"></i>
                                    <div>
                                        <div class="text-dark fw-bold">Memesan sebagai Akun Terdaftar:</div>
                                        <div class="text-muted">{{ auth()->user()->name }} ({{ auth()->user()->phone ?? auth()->user()->email }})</div>
                                    </div>
                                </div>
                                <input type="hidden" name="customer_name" value="{{ auth()->user()->name }}">
                                <input type="hidden" name="customer_phone" value="{{ auth()->user()->phone ?? '' }}">
                            </div>

                            <div class="mb-0">
                                <label for="notes_auth" class="form-label small fw-bold text-dark mb-1">
                                    Catatan Tambahan (Opsional)
                                </label>
                                <input type="text" 
                                       name="notes" 
                                       id="notes_auth" 
                                       class="form-control" 
                                       placeholder="Contoh: Sewa bola / rompi tim" 
                                       value="{{ old('notes') }}">
                            </div>
                        @endif

                        <!-- Informasi Alur Pembayaran WhatsApp Admin -->
                        <div class="mt-4 pt-3 border-top">
                            <input type="hidden" name="payment_method" value="whatsapp">
                            <div class="p-3 rounded-3 border bg-light d-flex align-items-start gap-3">
                                <div class="rounded-circle bg-success text-white p-2 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                                    <i class="bi bi-whatsapp fs-5"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                        <strong class="text-dark small">Konfirmasi &amp; Pembayaran via WhatsApp Admin ({{ $venueSettings['admin_whatsapp_display'] ?? '0813-8466-5386' }})</strong>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fw-semibold" style="font-size: 0.72rem;">
                                            <i class="bi bi-clock-history me-1"></i> Tahan Slot 10 Menit
                                        </span>
                                    </div>
                                    <span class="text-muted d-block" style="font-size: 0.76rem; line-height: 1.5;">
                                        Setelah formulir dikirim, Kode Booking resmi langsung terbit dan pesanan ditahan selama <strong>10 menit</strong> untuk konfirmasi pembayaran ke WhatsApp Admin ({{ $venueSettings['admin_whatsapp_display'] ?? '0813-8466-5386' }}).
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Kolom Kanan: Ringkasan Booking Desktop -->
            <div class="col-lg-5 col-xl-4 min-w-0">
                <div class="card shadow-sm border border-slate-200 bg-white lg:sticky lg:top-20 scroll-mt-20 transition-all duration-200 ease-out" style="z-index: 1020;">
                    <div class="card-header bg-white border-bottom py-3">
                        <h2 class="h6 fw-bold mb-0 text-dark">
                            <i class="bi bi-receipt text-success me-1"></i> Ringkasan Pesanan
                        </h2>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <div class="mb-2 pb-2 border-bottom">
                            <small class="text-muted d-block">Lapangan Dipilih:</small>
                            <strong class="text-dark fs-6" id="summaryFieldName">-</strong>
                            <span class="badge bg-light text-dark border ms-1" id="summaryFieldType">-</span>
                        </div>

                        <div class="mb-2 pb-2 border-bottom">
                            <small class="text-muted d-block">Tanggal Bermain:</small>
                            <strong class="text-dark" id="summaryDate">-</strong>
                        </div>

                        <div class="mb-3 pb-2 border-bottom">
                            <small class="text-muted d-block">Jam Main:</small>
                            <div id="summaryHours" class="text-dark fw-bold">
                                <span class="text-muted fw-normal fst-italic">Pilih slot jam di samping</span>
                            </div>
                        </div>

                        <!-- Perhitungan Biaya -->
                        <div class="p-2.5 rounded border mb-3 bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-1 small">
                                <span class="text-muted">Tarif Lapangan:</span>
                                <span class="text-dark fw-semibold" id="summaryRate">Rp 0 / jam</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-1 small">
                                <span class="text-muted">Durasi Bermain:</span>
                                <span class="text-dark fw-semibold" id="summaryDurationText">0 Jam</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-1.5 border-top small">
                                <span class="text-muted">Subtotal:</span>
                                <span class="font-monospace text-dark fw-bold" id="summaryCalculationText">0 Jam × Rp 0</span>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-baseline mb-4">
                            <span class="fw-bold text-dark fs-6">Total Biaya:</span>
                            <span class="fw-bold fs-4 text-success" id="summaryTotalPrice">Rp 0</span>
                        </div>

                        <!-- Tombol Submit Utama di Desktop -->
                        <button type="submit" id="btnSubmitBooking" class="btn btn-primary w-100 py-2.5 fw-bold shadow-sm" disabled>
                            Pilih Slot Jam Dahulu
                        </button>

                        <div class="p-2.5 rounded border mt-3 small" style="background-color: #ECFDF5; border-color: #A7F3D0 !important;">
                            <span class="text-muted" style="font-size: 0.75rem; line-height: 1.45;">
                                <i class="bi bi-shield-check text-success me-1"></i> Kode Booking resmi langsung diterbitkan setelah formulir dikirim.
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </form>
</div>

@push('styles')
<style>
    /* Grid Kartu Pilihan Lapangan */
    .field-cards-grid {
        display: grid !important;
        grid-template-columns: 1fr !important;
        gap: 12px !important;
        width: 100% !important;
    }
    @media (min-width: 640px) {
        .field-cards-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
    }
    .field-card-btn {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 12px !important;
        width: 100% !important;
        padding: 14px 16px !important;
        border-radius: 14px !important;
        border: 1px solid #E2E8F0 !important;
        background-color: #FFFFFF !important;
        text-align: left !important;
        cursor: pointer !important;
        transition: all 0.15s ease !important;
    }
    .field-card-btn:hover {
        border-color: #10B981 !important;
        background-color: #F8FAFC !important;
    }
    .field-card-btn.active {
        border: 2px solid #059669 !important;
        background-color: #ECFDF5 !important;
    }

    /* Barisan Tanggal Horizontal ala AYO */
    .date-scroll-container {
        display: flex;
        gap: 8px;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: #CBD5E1 transparent;
    }
    .date-scroll-container::-webkit-scrollbar {
        height: 6px;
    }
    .date-scroll-container::-webkit-scrollbar-thumb {
        background-color: #CBD5E1;
        border-radius: 999px;
    }

    .date-card-btn {
        flex: 0 0 76px;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        background: #FFFFFF;
        padding: 8px 6px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        color: #334155;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        touch-action: manipulation;
    }
    .date-card-btn:hover {
        border-color: #059669;
        background: #F0FDF4;
        color: #059669;
    }
    .date-card-btn.active {
        background: #059669 !important;
        border-color: #059669 !important;
        color: #FFFFFF !important;
        box-shadow: 0 2px 8px rgba(5, 150, 105, 0.35);
    }
    .date-card-btn .date-day {
        font-size: 0.72rem;
        font-weight: 500;
        text-transform: capitalize;
        line-height: 1.2;
    }
    .date-card-btn .date-num {
        font-size: 1.25rem;
        font-weight: 700;
        line-height: 1.2;
        margin: 2px 0;
    }
    .date-card-btn .date-month {
        font-size: 0.72rem;
        font-weight: 500;
        line-height: 1.2;
    }
    .date-card-btn.active .date-day,
    .date-card-btn.active .date-num,
    .date-card-btn.active .date-month {
        color: #FFFFFF !important;
    }

    /* Slot Jam Grid ala AYO */
    .slot-ayo-card {
        border: 1px solid #CBD5E1;
        border-radius: 10px;
        background: #FFFFFF;
        padding: 10px 8px;
        text-align: center;
        cursor: pointer;
        transition: all 0.15s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 64px;
        width: 100%;
        touch-action: manipulation;
        position: relative;
    }
    .slot-ayo-card:hover:not(:disabled) {
        border-color: #059669;
        background: #F0FDF4;
    }
    .slot-ayo-card .slot-time {
        font-size: 0.85rem;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.2;
    }
    .slot-ayo-card .slot-price {
        font-size: 0.75rem;
        font-weight: 600;
        color: #059669;
        margin-top: 2px;
    }
    .slot-ayo-card.slot-selected {
        background: #059669 !important;
        border-color: #059669 !important;
        box-shadow: 0 2px 8px rgba(5, 150, 105, 0.35);
    }
    .slot-ayo-card.slot-selected .slot-time,
    .slot-ayo-card.slot-selected .slot-price {
        color: #FFFFFF !important;
    }
    .slot-ayo-card.slot-selected::after {
        content: '✓ Terpilih';
        position: absolute;
        bottom: -6px;
        background: #047857;
        color: #FFFFFF;
        font-size: 0.62rem;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 999px;
    }
    .slot-ayo-card.slot-past {
        background: #F8FAFC !important;
        border-color: #E2E8F0 !important;
        color: #94A3B8 !important;
        cursor: not-allowed;
        opacity: 0.65;
    }
    .slot-ayo-card.slot-past .slot-time {
        color: #94A3B8 !important;
        text-decoration: line-through;
    }
    .slot-ayo-card.slot-past .slot-price {
        color: #94A3B8 !important;
        font-weight: 500;
    }
    .slot-ayo-card.slot-booked {
        background: #FEF2F2 !important;
        border-color: #FECACA !important;
        color: #DC2626 !important;
        cursor: not-allowed;
        opacity: 0.9;
    }
    .slot-ayo-card.slot-booked .slot-time {
        color: #991B1B !important;
        text-decoration: line-through;
    }
    .slot-ayo-card.slot-booked .slot-price {
        color: #DC2626 !important;
        font-weight: 700;
    }
    .slot-ayo-card.slot-in-play {
        background: #EFF6FF !important;
        border-color: #BFDBFE !important;
        color: #1D4ED8 !important;
        cursor: not-allowed;
        opacity: 0.95;
    }
    .slot-ayo-card.slot-in-play .slot-time {
        color: #1E40AF !important;
        font-weight: 700;
    }
    .slot-ayo-card.slot-in-play .slot-price {
        color: #2563EB !important;
        font-weight: 700;
    }
    .slot-ayo-card.slot-pending {
        background: #FFFBEB !important;
        border-color: #FDE68A !important;
        color: #D97706 !important;
        cursor: not-allowed;
        opacity: 0.95;
    }
    .slot-ayo-card.slot-pending .slot-time {
        color: #92400E !important;
        text-decoration: line-through;
    }
    .slot-ayo-card.slot-pending .slot-price {
        color: #B45309 !important;
        font-weight: 700;
    }

    /* Sticky Bottom Bar Ala AYO */
    .sticky-bottom-bar {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        z-index: 1040;
        background: #FFFFFF;
        border-top: 1px solid #E2E8F0;
        box-shadow: 0 -4px 18px rgba(0, 0, 0, 0.08);
        padding: 12px 0;
        animation: slideUpBar 0.25s ease-out;
    }
    @keyframes slideUpBar {
        from { transform: translateY(100%); }
        to { transform: translateY(0); }
    }

    /* Grid Kotak Slot Jam (3 kolom HP, 5 kolom Desktop) */
    .slot-jam-grid {
        display: grid !important;
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        gap: 10px !important;
        width: 100% !important;
    }
    @media (min-width: 640px) {
        .slot-jam-grid {
            grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
        }
    }
    .slot-jam-btn {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        width: 100% !important;
        min-height: 60px !important;
        padding: 8px 6px !important;
        border-radius: 12px !important;
        text-align: center !important;
    }

    /* Fallback warna eksplisit untuk 6 status kotak slot jam */
    .slot-grid-btn.slot-available {
        background-color: #ECFDF5 !important;
        border: 2px solid #34D399 !important;
        color: #064E3B !important;
    }
    .slot-grid-btn.slot-available:hover {
        background-color: #D1FAE5 !important;
    }
    .slot-grid-btn.slot-selected {
        background-color: #047857 !important;
        border: 2px solid #065F46 !important;
        color: #FFFFFF !important;
    }
    .slot-grid-btn.slot-booked {
        background-color: #DC2626 !important;
        border: 2px solid #B91C1C !important;
        color: #FFFFFF !important;
        opacity: 1 !important;
    }
    .slot-grid-btn.slot-pending {
        background-color: #FBBF24 !important;
        border: 2px solid #F59E0B !important;
        color: #020617 !important;
        opacity: 1 !important;
    }
    .slot-grid-btn.slot-inplay {
        background-color: #2563EB !important;
        border: 2px solid #1D4ED8 !important;
        color: #FFFFFF !important;
        opacity: 1 !important;
    }
    .slot-grid-btn.slot-past {
        background-color: #F1F5F9 !important;
        border: 1px solid #CBD5E1 !important;
        color: #94A3B8 !important;
        opacity: 1 !important;
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fieldIdInput = document.getElementById('fieldIdInput');
    const fieldCardButtons = document.querySelectorAll('.field-card-btn');
    const dateInput = document.getElementById('dateInput');
    const hiddenDateVal = document.getElementById('hiddenDateVal');
    const dateButtons = document.querySelectorAll('.date-card-btn');
    const btnToggleDatePicker = document.getElementById('btnToggleDatePicker');
    const customDatePickerWrapper = document.getElementById('customDatePickerWrapper');
    // Summary Elements (Desktop)
    const summaryFieldName = document.getElementById('summaryFieldName');
    const summaryFieldType = document.getElementById('summaryFieldType');
    const summaryDate = document.getElementById('summaryDate');
    const summaryHours = document.getElementById('summaryHours');
    const summaryDurationText = document.getElementById('summaryDurationText');
    const summaryCalculationText = document.getElementById('summaryCalculationText');
    const summaryRate = document.getElementById('summaryRate');
    const summaryTotalPrice = document.getElementById('summaryTotalPrice');

    // Form inputs & button
    const bookingForm = document.getElementById('bookingForm');
    const hiddenStartTime = document.getElementById('hiddenStartTime');
    const hiddenEndTime = document.getElementById('hiddenEndTime');
    const btnSubmitBooking = document.getElementById('btnSubmitBooking');

    const slotGridContainer = document.getElementById('slotGridContainer');
    const bookedSummaryRow = document.getElementById('bookedSummaryRow');
    const slotTooltip = document.getElementById('slotTooltip');
    const slotAlertBox = document.getElementById('slotAlertBox');

    let hourlySlots = [];
    let bookedIntervals = [];
    let selectedHours = [];
    const oldStart = "{{ old('start_time', '') }}";
    const oldEnd = "{{ old('end_time', '') }}";
    let initialOldRestored = false;

    const formatRp = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
    const padHour = (h) => String(h).padStart(2, '0') + ':00';
    const escapeHtml = (str) => String(str || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

    // Field Card Button Click
    fieldCardButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            fieldCardButtons.forEach(b => {
                b.classList.remove('active');
                const badge = b.querySelector('.field-selected-badge');
                if (badge) badge.style.display = 'none';
            });
            this.classList.add('active');
            const activeBadge = this.querySelector('.field-selected-badge');
            if (activeBadge) activeBadge.style.display = 'inline-flex';
            if (fieldIdInput) fieldIdInput.value = this.dataset.id;
            selectedHours = [];
            loadSchedule();
        });
    });

    // Date Card Button Click
    dateButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            dateButtons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const pickedDate = this.dataset.date;
            dateInput.value = pickedDate;
            hiddenDateVal.value = pickedDate;
            selectedHours = [];
            loadSchedule();
        });
    });

    if (btnToggleDatePicker && customDatePickerWrapper) {
        btnToggleDatePicker.addEventListener('click', function () {
            customDatePickerWrapper.classList.toggle('d-none');
        });
    }

    if (dateInput) {
        dateInput.addEventListener('change', function () {
            hiddenDateVal.value = this.value;
            dateButtons.forEach(b => {
                b.classList.toggle('active', b.dataset.date === this.value);
            });
            selectedHours = [];
            loadSchedule();
        });
    }

    function loadSchedule() {
        const fieldId = fieldIdInput ? fieldIdInput.value : '';
        const date = hiddenDateVal ? hiddenDateVal.value : (dateInput ? dateInput.value : '');
        if (!fieldId || !date) return;

        slotGridContainer.innerHTML = `<div class="col-span-full text-center py-4 text-xs text-slate-400">Memuat jadwal slot...</div>`;

        fetch(`{{ route('reservations.schedule') }}?field_id=${encodeURIComponent(fieldId)}&date=${encodeURIComponent(date)}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(res => res.json())
            .then(data => {
                hourlySlots = (data && Array.isArray(data.slots)) ? data.slots : [];
                bookedIntervals = (data && Array.isArray(data.booked_intervals)) ? data.booked_intervals : [];

                if (!initialOldRestored && oldStart && oldEnd) {
                    initialOldRestored = true;
                    const sH = parseInt(oldStart.split(':')[0], 10);
                    const eH = parseInt(oldEnd.split(':')[0], 10);
                    if (!isNaN(sH) && !isNaN(eH) && eH > sH) {
                        const candidate = [];
                        for (let h = sH; h < eH; h++) {
                            const slotObj = hourlySlots.find(s => parseInt(s.start.split(':')[0], 10) === h);
                            if (slotObj && slotObj.status === 'available') {
                                candidate.push(h);
                            }
                        }
                        if (candidate.length === (eH - sH)) {
                            selectedHours = candidate;
                        }
                    }
                }

                renderSlotGrid();
                renderBookedSummary();
                updateSummary();
            })
            .catch(err => {
                console.error('Error fetching schedule:', err);
                hourlySlots = [];
                bookedIntervals = [];
                slotGridContainer.innerHTML = `<div class="col-span-full text-center py-4 text-xs text-rose-500">Gagal memuat jadwal. Silakan muat ulang halaman.</div>`;
                renderBookedSummary();
                updateSummary();
            });
    }

    function showSlotTooltip(btn) {
        if (!slotTooltip) return;
        const name = btn.dataset.customerName || 'Pelanggan';
        const statusText = btn.dataset.statusUpper || '';
        const bStart = btn.dataset.bookingStart || '';
        const bEnd = btn.dataset.bookingEnd || '';
        slotTooltip.innerHTML = `
            <div style="font-weight: 700; font-size: 12px; margin-bottom: 2px;">${escapeHtml(name)} (${escapeHtml(statusText)})</div>
            <div style="font-size: 11px; color: #cbd5e1;">Jam: ${escapeHtml(bStart)} - ${escapeHtml(bEnd)} WIB</div>
        `;
        slotTooltip.style.display = 'block';
        const rect = btn.getBoundingClientRect();
        const tipRect = slotTooltip.getBoundingClientRect();
        let top = rect.top - tipRect.height - 8;
        if (top < 12) top = rect.bottom + 8;
        let left = rect.left + (rect.width / 2) - (tipRect.width / 2);
        left = Math.max(12, Math.min(window.innerWidth - tipRect.width - 12, left));
        slotTooltip.style.top = top + 'px';
        slotTooltip.style.left = left + 'px';
    }

    function hideSlotTooltip() {
        if (slotTooltip) slotTooltip.style.display = 'none';
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.slot-has-tooltip')) {
            hideSlotTooltip();
        }
    });

    function renderBookedSummary() {
        if (!bookedSummaryRow) return;
        if (!bookedIntervals || bookedIntervals.length === 0) {
            bookedSummaryRow.style.display = 'none';
            bookedSummaryRow.innerHTML = '';
            return;
        }
        const pills = bookedIntervals.map(item => {
            const cName = escapeHtml(item.customer_name || 'Pelanggan');
            let pillStyle = 'background-color: #FFF1F2; color: #BE123C; border: 1px solid #FECDD3;';
            if (item.status === 'in_play') {
                pillStyle = 'background-color: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE;';
            } else if (item.status === 'pending') {
                pillStyle = 'background-color: #FFFBEB; color: #92400E; border: 1px solid #FDE68A;';
            }
            return `<span class="inline-flex items-center px-2.5 py-1 rounded-full font-semibold" style="${pillStyle} padding: 3px 10px; border-radius: 9999px; font-size: 11.5px; white-space: nowrap;">${escapeHtml(item.start)} - ${escapeHtml(item.end)} • ${cName}</span>`;
        }).join('');
        bookedSummaryRow.innerHTML = `<span class="text-slate-500 font-semibold me-1">Terisi:</span>${pills}`;
        bookedSummaryRow.style.display = 'flex';
    }

    function renderSlotGrid() {
        hideSlotTooltip();
        if (!hourlySlots || hourlySlots.length === 0) {
            slotGridContainer.innerHTML = `<div class="col-span-full text-center py-4 text-xs text-slate-400">Tidak ada slot tersedia.</div>`;
            return;
        }

        slotGridContainer.innerHTML = hourlySlots.map(slot => {
            const hour = parseInt(slot.start.split(':')[0], 10);
            const isSelected = selectedHours.includes(hour);
            let cardClass = '';
            let subLabel = '';
            let disabledAttr = '';
            let inlineStyle = '';
            let statusUpper = '';
            const hasCustomer = Boolean(slot.customer_name && (slot.status === 'in_play' || slot.status === 'booked' || slot.status === 'pending'));

            if (isSelected) {
                cardClass = 'slot-selected bg-emerald-700 border-2 border-emerald-800 text-white shadow-sm cursor-pointer';
                inlineStyle = 'background-color: #047857; border: 2px solid #065F46; color: #FFFFFF;';
                subLabel = 'Dipilih';
            } else if (slot.status === 'available') {
                cardClass = 'slot-available bg-emerald-50 border-2 border-emerald-400 text-emerald-900 hover:bg-emerald-100 cursor-pointer';
                inlineStyle = 'background-color: #ECFDF5; border: 2px solid #34D399; color: #064E3B;';
                subLabel = 'Tersedia';
            } else if (slot.status === 'in_play') {
                cardClass = 'slot-inplay slot-has-tooltip bg-blue-600 border-2 border-blue-700 text-white cursor-not-allowed';
                inlineStyle = 'background-color: #2563EB; border: 2px solid #1D4ED8; color: #FFFFFF;';
                subLabel = 'Sedang Main';
                statusUpper = 'SEDANG DIMAINKAN';
            } else if (slot.status === 'booked') {
                cardClass = 'slot-booked slot-has-tooltip bg-red-600 border-2 border-red-700 text-white cursor-not-allowed';
                inlineStyle = 'background-color: #DC2626; border: 2px solid #B91C1C; color: #FFFFFF;';
                subLabel = 'Terisi';
                statusUpper = 'TERISI';
            } else if (slot.status === 'pending') {
                cardClass = 'slot-pending slot-has-tooltip bg-amber-400 border-2 border-amber-500 text-slate-950 cursor-not-allowed';
                inlineStyle = 'background-color: #FBBF24; border: 2px solid #F59E0B; color: #020617;';
                subLabel = 'Menunggu';
                statusUpper = 'MENUNGGU BAYAR';
            } else {
                cardClass = 'slot-past bg-slate-100 border border-slate-300 text-slate-400 cursor-not-allowed';
                inlineStyle = 'background-color: #F1F5F9; border: 1px solid #CBD5E1; color: #94A3B8;';
                subLabel = slot.status === 'maintenance' ? 'Perawatan' : 'Jam Lewat';
                disabledAttr = 'disabled';
            }

            const priceNum = typeof slot.price !== 'undefined' ? Number(slot.price) : 0;
            const priceShort = priceNum > 0
                ? (priceNum % 1000 === 0 ? `Rp ${priceNum / 1000}rb` : formatRp(priceNum))
                : '';

            const customerLine = hasCustomer
                ? `<span class="truncate max-w-full text-[11px] font-medium" style="max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 10.5px; opacity: 0.92;">• ${escapeHtml(slot.customer_name)}</span>`
                : ((slot.status === 'available' && priceShort)
                    ? `<span style="font-size: 10.5px; font-weight: 600; opacity: 0.85;">${priceShort}</span>`
                    : '');

            const tooltipAttrs = hasCustomer
                ? `aria-disabled="true" data-customer-name="${escapeHtml(slot.customer_name)}" data-status-upper="${statusUpper}" data-booking-start="${escapeHtml(slot.booking_start || slot.start)}" data-booking-end="${escapeHtml(slot.booking_end || slot.end)}"`
                : '';

            return `
                <button type="button"
                        class="slot-grid-btn slot-jam-btn transition-all duration-150 ${cardClass}"
                        style="${inlineStyle}"
                        data-hour="${hour}"
                        data-status="${slot.status}"
                        ${tooltipAttrs}
                        ${disabledAttr}>
                    <span class="text-sm font-bold tabular-nums">${slot.start}</span>
                    <span class="text-[11px] font-medium mt-0.5">${subLabel}</span>
                    ${customerLine}
                </button>
            `;
        }).join('');

        slotGridContainer.querySelectorAll('.slot-grid-btn[data-status="available"]').forEach(btn => {
            btn.addEventListener('click', function () {
                hideSlotTooltip();
                const h = parseInt(this.dataset.hour, 10);
                handleSlotClick(h);
            });
        });

        slotGridContainer.querySelectorAll('.slot-has-tooltip').forEach(btn => {
            btn.addEventListener('mouseenter', function () { showSlotTooltip(this); });
            btn.addEventListener('mouseleave', hideSlotTooltip);
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                showSlotTooltip(this);
            });
        });
    }

    function handleSlotClick(hour) {
        if (selectedHours.length === 0) {
            selectedHours = [hour];
        } else if (selectedHours.includes(hour)) {
            if (hour === selectedHours[0] || hour === selectedHours[selectedHours.length - 1]) {
                selectedHours = selectedHours.filter(x => x !== hour);
            } else {
                selectedHours = [hour];
            }
        } else if (hour === selectedHours[0] - 1 || hour === selectedHours[selectedHours.length - 1] + 1) {
            selectedHours = [...selectedHours, hour].sort((a, b) => a - b);
        } else {
            // Reset pilihan ke slot baru jika tidak berurutan
            selectedHours = [hour];
        }

        renderSlotGrid();
        updateSummary();
    }

    function updateSummary() {
        const activeCard = document.querySelector('.field-card-btn.active') || fieldCardButtons[0] || null;
        const basePrice = activeCard ? Number(activeCard.dataset.price || 0) : 0;
        const fieldName = activeCard ? activeCard.dataset.name : '-';
        const fieldType = activeCard ? activeCard.dataset.type : '-';
        const dateVal = hiddenDateVal.value || dateInput.value;

        summaryFieldName.textContent = fieldName;
        summaryFieldType.textContent = fieldType.toUpperCase();
        summaryDate.textContent = dateVal ? new Date(dateVal + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) : '-';
        summaryRate.textContent = `${formatRp(basePrice)} / jam`;

        slotAlertBox.classList.add('d-none');
        slotAlertBox.innerHTML = '';

        if (selectedHours.length === 0) {
            summaryHours.innerHTML = '<span class="text-muted fw-normal fst-italic">Pilih slot jam di samping</span>';
            summaryDurationText.textContent = '0 Jam';
            summaryCalculationText.textContent = `0 Jam × ${formatRp(basePrice)}`;
            summaryTotalPrice.textContent = 'Rp 0';
            hiddenStartTime.value = '';
            hiddenEndTime.value = '';
            btnSubmitBooking.disabled = true;
            btnSubmitBooking.innerHTML = 'Pilih Slot Jam Dahulu';
            return;
        }

        const startH = selectedHours[0];
        const endH = selectedHours[selectedHours.length - 1] + 1;
        const sStr = padHour(startH);
        const eStr = padHour(endH);
        const durHours = selectedHours.length;

        let total = 0;
        const rates = [];
        selectedHours.forEach(h => {
            const slotObj = hourlySlots.find(s => parseInt(s.start.split(':')[0], 10) === h);
            const rate = (slotObj && typeof slotObj.price !== 'undefined') ? Number(slotObj.price) : basePrice;
            total += rate;
            rates.push(rate);
        });

        const uniqueRates = [...new Set(rates)];
        summaryHours.textContent = `${sStr} - ${eStr} WIB`;
        summaryDurationText.textContent = `${durHours} Jam`;
        summaryCalculationText.textContent = uniqueRates.length === 1
            ? `${durHours} Jam × ${formatRp(uniqueRates[0])}`
            : `${durHours} Jam (Tarif Variatif)`;
        summaryTotalPrice.textContent = formatRp(total);

        hiddenStartTime.value = sStr;
        hiddenEndTime.value = eStr;

        btnSubmitBooking.disabled = false;
        btnSubmitBooking.innerHTML = 'Lanjut ke Konfirmasi Booking';
    }

    if (bookingForm) {
        bookingForm.addEventListener('submit', function () {
            if (btnSubmitBooking && !btnSubmitBooking.disabled) {
                btnSubmitBooking.disabled = true;
                btnSubmitBooking.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses Booking...';
            }
        });
    }

    // Initial load
    loadSchedule();
});
</script>
@endpush
@endsection
