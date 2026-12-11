@extends('layouts.app')

@section('title', 'Rincian & Konfirmasi Booking #' . $reservation->code)

@section('content')
<div class="container py-3">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">

            <!-- Navigasi Atas Sederhana -->
            <div class="back-btn-wrap mb-4">
                @if(auth()->check() && auth()->user()->isAdmin())
                    <x-back-button :href="route('admin.reservations.index')" label="Kembali ke Daftar Reservasi" />
                @else
                    <x-back-button :href="url('/beranda')" label="Kembali ke Jadwal & Booking" />
                @endif
            </div>

            @php
                $transaction = $reservation->transaction;
                $isPaid = in_array(strtolower((string) $reservation->status), ['paid', 'lunas', 'confirmed', 'completed']);
                $isWaConfirmed = !empty($reservation->wa_confirmed_at);
                $customerName = $reservation->customer_name ?: ($reservation->user->name ?? 'Pelanggan');
                $customerPhone = $reservation->customer_phone ?: ($reservation->user->phone ?? '-');

                // Format Tanggal Bahasa Indonesia (contoh: "Selasa, 1 Desember 2026")
                $indoDays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                $indoMonths = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                $carbonDate = \Carbon\Carbon::parse($reservation->reservation_date);
                $indoDateFormatted = $indoDays[$carbonDate->dayOfWeek] . ', ' . $carbonDate->day . ' ' . $indoMonths[$carbonDate->month] . ' ' . $carbonDate->year;

                $jamFormatted = \Carbon\Carbon::parse($reservation->start_time)->format('H:i') . ' - ' . \Carbon\Carbon::parse($reservation->end_time)->format('H:i') . ' WIB';
                $totalFormatted = 'Rp ' . number_format($reservation->total_price, 0, ',', '.');

                // Susunan Teks Otomatis WhatsApp Resmi Admin
                if (!$isPaid && $reservation->status !== 'cancelled') {
                    $waText = "Halo Admin SM Sport Center, saya ingin konfirmasi pesanan & pembayaran booking lapangan:\n"
                            . "- Kode Booking: " . $reservation->code . "\n"
                            . "- Nama Pemesan: " . $customerName . "\n"
                            . "- Lapangan: " . $reservation->field->name . "\n"
                            . "- Tanggal: " . $indoDateFormatted . "\n"
                            . "- Jam Main: " . $jamFormatted . "\n"
                            . "- Total Tagihan: " . $totalFormatted . "\n"
                            . "Mohon informasi rekening / QRIS untuk pembayarannya. Terima kasih.";
                } else {
                    $waText = "Halo Admin SM Sport Center, saya ingin menanyakan pesanan lapangan saya:\n"
                            . "- Kode Booking: " . $reservation->code . "\n"
                            . "- Nama Pemesan: " . $customerName . "\n"
                            . "- Lapangan: " . $reservation->field->name . "\n"
                            . "- Tanggal: " . $indoDateFormatted . "\n"
                            . "- Jam Main: " . $jamFormatted . "\n"
                            . "- Status: " . ($isPaid ? 'LUNAS / TERKONFIRMASI' : ucfirst($reservation->status)) . "\n"
                            . "Terima kasih.";
                }

                $waNumber = $venueSettings['admin_whatsapp'] ?? '6281384665386';
                $waDisplay = $venueSettings['admin_whatsapp_display'] ?? '0813-8466-5386';
                $waUrl = "https://wa.me/{$waNumber}?text=" . urlencode($waText);
                $deadlineIso = $reservation->payment_deadline ? $reservation->payment_deadline->toIso8601String() : null;
            @endphp

            <!-- Stepper Ringkas (3 Langkah) -->
            <div class="card border-0 mb-4 shadow-sm" style="background: #F0FDF4; border: 1px solid #DCFCE7 !important;">
                <div class="card-body py-2.5 px-2 px-sm-4">
                    <div class="d-flex align-items-center justify-content-between text-center text-xs sm:text-sm" style="font-size: 0.78rem;">
                        <div class="flex-fill text-muted text-nowrap px-1">
                            <i class="bi bi-check-circle-fill text-success me-0.5"></i> 1. Jadwal
                        </div>
                        <div class="flex-fill text-muted border-start border-end text-nowrap px-1">
                            <i class="bi bi-check-circle-fill text-success me-0.5"></i> 2. Data Diri
                        </div>
                        <div class="flex-fill text-nowrap px-1">
                            @if($isPaid)
                                <strong class="text-success"><i class="bi bi-check-circle-fill me-0.5"></i> 3. Lunas</strong>
                            @else
                                <strong class="text-success"><i class="bi bi-record-circle me-0.5"></i> 3. Konfirmasi WA</strong>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- KARTU UTAMA: RINGKASAN PESANAN & TAGIHAN -->
            <div class="card mb-3 shadow-sm border bg-white">
                <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <div>
                            <small class="text-muted text-uppercase d-block" style="font-size: 0.72rem; letter-spacing: 0.5px;">KODE BOOKING</small>
                            <span class="fs-5 fw-bold font-monospace text-dark" id="bookingCodeVal">{{ $reservation->code }}</span>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0.5 px-2 mt-2" onclick="copyBookingCode()" title="Salin Kode Booking">
                            <i class="bi bi-clipboard" id="copyIcon"></i> <span id="copyLabel" style="font-size: 0.75rem;">Salin</span>
                        </button>
                    </div>

                    <div>
                        @if($isPaid)
                            <span id="orderStatusBadge" class="badge bg-success text-white py-1.5 px-3 fs-6">
                                <i class="bi bi-patch-check-fill me-1"></i> Lunas / Terkonfirmasi
                            </span>
                        @elseif($reservation->status === 'cancelled')
                            <span id="orderStatusBadge" class="badge bg-danger-subtle text-danger border border-danger py-1.5 px-2.5">
                                <i class="bi bi-x-circle me-1"></i> Dibatalkan
                            </span>
                        @elseif($isWaConfirmed)
                            <span id="orderStatusBadge" class="badge bg-info-subtle text-info-emphasis border border-info-subtle py-1.5 px-2.5">
                                <i class="bi bi-hourglass-split me-1"></i> Menunggu Konfirmasi Pembayaran Admin
                            </span>
                        @else
                            <span id="orderStatusBadge" class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-1.5 px-2.5">
                                <i class="bi bi-clock-history me-1"></i> Menunggu Konfirmasi WhatsApp
                            </span>
                        @endif
                    </div>
                </div>

                <div class="card-body p-4">
                    <div class="row g-3 pb-3 mb-3 border-bottom">
                        <div class="col-sm-6">
                            <small class="text-muted d-block mb-0.5">Nama Lapangan</small>
                            <strong class="text-dark fs-6">{{ $reservation->field->name }}</strong>
                            <span class="badge bg-light text-dark border ms-1">{{ ucfirst($reservation->field->type) }}</span>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block mb-0.5">Nama Pemesan</small>
                            <strong class="text-dark">{{ $customerName }}</strong>
                            <div class="small text-muted">{{ $customerPhone }}</div>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block mb-0.5">Tanggal Bermain</small>
                            <strong class="text-dark">{{ $indoDateFormatted }}</strong>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block mb-0.5">Waktu &amp; Durasi</small>
                            <strong class="text-dark">{{ $jamFormatted }}</strong>
                            <span class="text-muted small">({{ $reservation->duration_hours }} Jam)</span>
                        </div>
                    </div>

                    @if($reservation->notes)
                        <div class="p-2.5 bg-light rounded border mb-3 small">
                            <strong class="text-dark"><i class="bi bi-chat-left-text text-muted me-1"></i> Catatan:</strong>
                            <span class="text-muted ms-1">{{ $reservation->notes }}</span>
                        </div>
                    @endif

                    <!-- Kotak Total Tagihan -->
                    <div class="p-3 rounded border mb-0 d-flex justify-content-between align-items-center" style="background-color: #F0FDF4; border-color: #BBF7D0 !important;">
                        <div>
                            <span class="text-muted small d-block">Tarif: Rp {{ number_format($reservation->field->price_per_hour, 0, ',', '.') }} × {{ $reservation->formatted_duration }} Jam</span>
                            <strong class="text-dark fs-6">{{ $isPaid ? 'Total Dibayarkan (Lunas):' : 'Total Tagihan:' }}</strong>
                        </div>
                        <span class="fs-4 fw-bold text-success">{{ $totalFormatted }}</span>
                    </div>
                </div>
            </div>

            @if(!$isPaid && $reservation->status === 'pending')
                <!-- KOTAK BATAS WAKTU (HANYA SAAT BELUM KONFIRMASI WA) -->
                @if($deadlineIso && !$isWaConfirmed)
                    @php
                        $nowWibIso = now('Asia/Jakarta')->toIso8601String();
                        $remainingSeconds = max(0, now('Asia/Jakarta')->diffInSeconds($reservation->payment_deadline, false));
                        $initialCountdown = sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60);
                    @endphp
                    <div id="deadlineAlertBox" class="alert alert-warning border border-warning-subtle shadow-sm d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2 small">
                            <i class="bi bi-hourglass-split text-warning-emphasis fs-5"></i>
                            <span id="deadlineText">
                                <strong>Tahan Slot Sementara (10 Menit):</strong>
                                Konfirmasi via WhatsApp sebelum
                                <strong>{{ $reservation->payment_deadline->format('H:i') }} WIB</strong> agar jadwal tidak terlepas.
                            </span>
                        </div>
                        <span class="badge {{ $remainingSeconds > 0 ? 'bg-warning text-dark' : 'bg-danger text-white' }} font-monospace fs-6 px-2.5 py-1" id="paymentCountdown" data-deadline="{{ $deadlineIso }}" data-server-now="{{ $nowWibIso }}">{{ $initialCountdown }}</span>
                    </div>
                @endif

                <!-- PEMBERITAHUAN SINGKAT KONFIRMASI WA -->
                @if(!$isWaConfirmed)
                    <div id="waPendingBox" class="alert border shadow-sm small mb-3 d-flex align-items-start gap-2.5" style="background-color: #FFFBEB; border-color: #FDE68A !important; color: #92400E;">
                        <i class="bi bi-exclamation-circle-fill fs-5 text-warning flex-shrink-0 mt-0.5"></i>
                        <div>
                            Klik tombol <strong>Konfirmasi Pesanan via WhatsApp</strong> di bawah untuk meneruskan pesanan Anda ke Admin dan mendapatkan info pembayaran.
                        </div>
                    </div>
                @endif

                <div id="waConfirmedBox" class="alert border shadow-sm small mb-3 {{ $isWaConfirmed ? 'd-flex' : 'd-none' }} align-items-start gap-2.5" style="background-color: #ECFDF5; border-color: #A7F3D0 !important; color: #065F46;">
                    <i class="bi bi-check-circle-fill fs-5 text-success flex-shrink-0 mt-0.5"></i>
                    <div>
                        <strong>Konfirmasi WhatsApp Terkirim</strong> — Silakan selesaikan pembayaran di chat WhatsApp Admin agar pesanan segera diverifikasi Lunas.
                    </div>
                </div>
            @endif

            <!-- TOMBOL UTAMA KONFIRMASI WHATSAPP ADMIN -->
            <div class="d-flex flex-column gap-2 mb-4">
                <a href="{{ $waUrl }}"
                   id="btnConfirmWa"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="btn btn-success w-100 py-3 fw-bold shadow d-flex align-items-center justify-content-center gap-2"
                   style="background-color: #0d8a53; border-color: #0d8a53; font-size: 1.05rem; border-radius: 10px;">
                    <i class="bi bi-whatsapp fs-4"></i>
                    <span id="btnConfirmWaText">
                        @if($isPaid || $reservation->status === 'cancelled')
                            Hubungi Admin via WhatsApp ({{ $waDisplay }})
                        @elseif($isWaConfirmed)
                            Chat Ulang Admin via WhatsApp ({{ $waDisplay }})
                        @else
                            Konfirmasi Pesanan via WhatsApp
                        @endif
                    </span>
                </a>

                @if($isPaid)
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <a href="{{ route('reservations.ticket', $reservation->id) }}?code={{ $reservation->code }}" target="_blank" class="btn btn-outline-success fw-semibold flex-grow-1 py-2.5">
                            <i class="bi bi-printer me-1"></i> Cetak Struk Bukti Booking
                        </a>
                        <a href="{{ route('reservations.check') }}" class="btn btn-outline-secondary flex-grow-1 py-2.5">
                            <i class="bi bi-search me-1"></i> Cek Status Pesanan
                        </a>
                    </div>
                @else
                    <div class="p-3 rounded border bg-light small text-muted d-flex align-items-start gap-2 mt-1">
                        <i class="bi bi-info-circle text-secondary fs-6 flex-shrink-0 mt-0.5"></i>
                        <span>Struk bukti booking hanya dapat dicetak setelah pembayaran dikonfirmasi Lunas (melalui WhatsApp Admin atau pembayaran langsung di Kasir).</span>
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>

@push('scripts')
<script>
function copyBookingCode() {
    const codeEl = document.getElementById('bookingCodeVal');
    if (!codeEl) return;
    const code = codeEl.innerText.trim();
    copyText(code, document.getElementById('copyLabel'));
}

function copyText(text, btnEl) {
    const onSuccess = () => {
        if (btnEl) {
            const originalText = btnEl.innerText;
            btnEl.innerText = 'Tersalin!';
            setTimeout(() => { btnEl.innerText = originalText; }, 2000);
        }
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(onSuccess).catch(() => fallbackCopy(text, onSuccess));
    } else {
        fallbackCopy(text, onSuccess);
    }
}

function fallbackCopy(text, callback) {
    const textArea = document.createElement("textarea");
    textArea.value = text;
    textArea.style.position = "fixed";
    textArea.style.opacity = "0";
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    try {
        document.execCommand('copy');
        if (callback) callback();
    } catch (err) {
        console.error('Fallback copy failed', err);
    }
    document.body.removeChild(textArea);
}

document.addEventListener('DOMContentLoaded', function () {
    const btnConfirmWa = document.getElementById('btnConfirmWa');
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : "{{ csrf_token() }}";
    const isActivePending = {{ (!$isPaid && $reservation->status === 'pending') ? 'true' : 'false' }};
    let hasConfirmedWa = {{ $isWaConfirmed ? 'true' : 'false' }};
    let countdownInterval = null;

    if (btnConfirmWa && isActivePending) {
        btnConfirmWa.addEventListener('click', function () {
            fetch("{{ route('reservations.confirm-wa', $reservation->code) }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                keepalive: true
            }).catch(err => console.error('confirm-wa error:', err));

            if (!hasConfirmedWa) {
                hasConfirmedWa = true;

                if (countdownInterval) {
                    clearInterval(countdownInterval);
                    countdownInterval = null;
                }

                const deadlineBox = document.getElementById('deadlineAlertBox');
                if (deadlineBox) {
                    deadlineBox.classList.remove('d-flex');
                    deadlineBox.classList.add('d-none');
                }

                const badge = document.getElementById('orderStatusBadge');
                if (badge) {
                    badge.className = 'badge bg-info-subtle text-info-emphasis border border-info-subtle py-1.5 px-2.5';
                    badge.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Menunggu Konfirmasi Pembayaran Admin';
                }

                const pendingBox = document.getElementById('waPendingBox');
                if (pendingBox) {
                    pendingBox.classList.remove('d-flex');
                    pendingBox.classList.add('d-none');
                }

                const confirmedBox = document.getElementById('waConfirmedBox');
                if (confirmedBox) {
                    confirmedBox.classList.remove('d-none');
                    confirmedBox.classList.add('d-flex');
                }

                const btnText = document.getElementById('btnConfirmWaText');
                if (btnText) {
                    btnText.textContent = 'Chat Ulang Admin via WhatsApp ({{ $waDisplay }})';
                }
            }
        });
    }

    const countdownEl = document.getElementById('paymentCountdown');
    if (!countdownEl) return;
    const deadlineMs = new Date(countdownEl.dataset.deadline).getTime();
    const serverNowMs = countdownEl.dataset.serverNow ? new Date(countdownEl.dataset.serverNow).getTime() : Date.now();
    const serverOffsetMs = Number.isFinite(serverNowMs) ? (serverNowMs - Date.now()) : 0;

    function updateCountdown() {
        const diff = deadlineMs - (Date.now() + serverOffsetMs);
        if (diff <= 0) {
            countdownEl.textContent = '00:00';
            countdownEl.classList.remove('bg-warning', 'text-dark');
            countdownEl.classList.add('bg-danger', 'text-white');
            const deadlineText = document.getElementById('deadlineText');
            if (deadlineText) {
                deadlineText.innerHTML = '<strong>Batas Waktu 10 Menit Habis:</strong> Silakan cek status pesanan atau lakukan pemesanan ulang bila slot sudah terlepas.';
            }
            if (countdownInterval) {
                clearInterval(countdownInterval);
                countdownInterval = null;
            }
            return;
        }
        const totalSec = Math.floor(diff / 1000);
        const mins = Math.floor(totalSec / 60);
        const secs = totalSec % 60;
        countdownEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
    }

    updateCountdown();
    countdownInterval = setInterval(updateCountdown, 1000);
});
</script>
@endpush
@endsection
