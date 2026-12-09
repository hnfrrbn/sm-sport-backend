@extends('layouts.app')

@section('title', 'Input Booking Manual (Walk-in)')

@section('content')
<div class="container py-3">
    <div class="row justify-content-center">
        <div class="col-xl-10 col-lg-11">
            <!-- Header Atas Minimalis -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4 pb-2 border-bottom">
                <div>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill fw-semibold">
                        <i class="bi bi-person-walking me-1"></i> Pelanggan Datang Langsung (Walk-in)
                    </span>
                    <h1 class="h3 fw-bold text-dark mb-1 mt-2">Input Booking Manual Kasir</h1>
                    <p class="text-muted small mb-0">Catat pemesanan langsung dari kasir untuk pelanggan yang tidak memesan lewat aplikasi.</p>
                </div>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary px-3 py-2">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                </a>
            </div>

            @if($errors->any())
                <div class="alert alert-danger p-3 mb-4 small border-0 shadow-sm" style="background-color: #FEF2F2; border-left: 4px solid #EF4444 !important; color: #991B1B;" role="alert">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                        <strong>Gagal Menyimpan Booking Manual:</strong>
                    </div>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row g-4">
                <!-- Kolom Formulir Pemesanan -->
                <div class="col-lg-7">
                    <div class="card bg-white border shadow-sm p-4 rounded-3">
                        <h5 class="card-title text-dark fw-bold mb-3 pb-2 border-bottom">
                            <i class="bi bi-pencil-square text-success me-2"></i> Formulir Pemesanan
                        </h5>

                        <form action="{{ route('admin.manual_booking.store') }}" method="POST" id="manualBookingForm">
                            @csrf

                            <!-- Data Pelanggan Walk-in -->
                            <div class="mb-4 p-3 rounded-3 bg-light border">
                                <h6 class="text-primary fw-bold small text-uppercase mb-3">
                                    <i class="bi bi-person-fill me-1"></i> Data Pelanggan
                                </h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="customer_name" class="form-label text-dark small fw-semibold">Nama Pelanggan *</label>
                                        <input type="text" name="customer_name" id="customer_name" class="form-control @error('customer_name') is-invalid @enderror" placeholder="Contoh: Budi Santoso" value="{{ old('customer_name') }}" required>
                                        @error('customer_name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="customer_phone" class="form-label text-dark small fw-semibold">No. WhatsApp / HP *</label>
                                        <input type="text" name="customer_phone" id="customer_phone" class="form-control @error('customer_phone') is-invalid @enderror" placeholder="Contoh: 08123456789" value="{{ old('customer_phone') }}" required>
                                        @error('customer_phone')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <!-- Pilihan Lapangan & Waktu -->
                            <div class="mb-4 p-3 rounded-3 bg-light border">
                                <h6 class="text-success fw-bold small text-uppercase mb-3">
                                    <i class="bi bi-calendar-event me-1"></i> Lapangan & Jadwal Main
                                </h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="field_id" class="form-label text-dark small fw-semibold">Pilih Lapangan *</label>
                                        <select name="field_id" id="field_id" class="form-select @error('field_id') is-invalid @enderror" required>
                                            <option value="">-- Pilih Lapangan --</option>
                                            @foreach($fields as $field)
                                                <option value="{{ $field->id }}" data-price="{{ $field->price_per_hour }}" @if(old('field_id', request('field_id')) == $field->id) selected @endif>
                                                    {{ $field->name }} ({{ ucfirst($field->type) }}) - Rp {{ number_format($field->price_per_hour, 0, ',', '.') }}/jam
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('field_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    @php
                                        $todayWibManual = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();
                                    @endphp
                                    <div class="col-md-6">
                                        <label for="reservation_date" class="form-label text-dark small fw-semibold">Tanggal Main *</label>
                                        <input type="date" name="reservation_date" id="reservation_date" class="form-control @error('reservation_date') is-invalid @enderror" value="{{ old('reservation_date', request('reservation_date', request('date', $todayWibManual))) }}" min="{{ $todayWibManual }}" required>
                                        @error('reservation_date')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-12">
                                        <div class="p-2.5 rounded-3 bg-white border">
                                            <div class="small fw-bold text-dark mb-1.5">
                                                <i class="bi bi-calendar-x text-danger me-1"></i> Jadwal Sudah Terisi pada Tanggal &amp; Lapangan Ini:
                                            </div>
                                            <div id="manualBookedTimeline" class="d-flex flex-wrap gap-1.5 align-items-center">
                                                <span class="text-muted small">Memeriksa jadwal...</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="start_time" class="form-label text-dark small fw-semibold">Jam Mulai (Bebas Menit) *</label>
                                        <input type="time" name="start_time" id="start_time" step="60" min="08:00" max="22:30" class="form-control @error('start_time') is-invalid @enderror" value="{{ old('start_time', request('start_time', '09:00')) }}" required>
                                        @error('start_time')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-6">
                                        <label for="end_time" class="form-label text-dark small fw-semibold">Jam Selesai *</label>
                                        <input type="time" name="end_time" id="end_time" step="60" min="08:30" max="23:00" class="form-control @error('end_time') is-invalid @enderror" value="{{ old('end_time', request('end_time', '10:00')) }}" required>
                                        @error('end_time')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-12">
                                        <span class="small fw-semibold text-dark d-block mb-1">Durasi Cepat:</span>
                                        <div class="d-flex flex-wrap gap-1.5">
                                            <button type="button" class="btn btn-sm btn-outline-success manual-dur-pill" data-mins="60">1 Jam</button>
                                            <button type="button" class="btn btn-sm btn-outline-success manual-dur-pill" data-mins="90">1.5 Jam</button>
                                            <button type="button" class="btn btn-sm btn-outline-success manual-dur-pill" data-mins="120">2 Jam</button>
                                            <button type="button" class="btn btn-sm btn-outline-success manual-dur-pill" data-mins="150">2.5 Jam</button>
                                            <button type="button" class="btn btn-sm btn-outline-success manual-dur-pill" data-mins="180">3 Jam</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Pembayaran Kasir -->
                            <div class="mb-4 p-3 rounded-3 bg-light border">
                                <h6 class="text-secondary fw-bold small text-uppercase mb-3">
                                    <i class="bi bi-wallet2 me-1"></i> Pembayaran Kasir
                                </h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="payment_method" class="form-label text-dark small fw-semibold">Metode Bayar *</label>
                                        <select name="payment_method" id="payment_method" class="form-select" required>
                                            <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Tunai / Cash di Kasir</option>
                                            <option value="qris" @selected(old('payment_method') === 'qris')>QRIS Kasir</option>
                                            <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer Bank Langsung</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="payment_status" class="form-label text-dark small fw-semibold">Status Pembayaran *</label>
                                        <select name="payment_status" id="payment_status" class="form-select" required>
                                            <option value="paid" @selected(old('payment_status', 'paid') === 'paid')>Lunas (Langsung Konfirmasi)</option>
                                            <option value="pending" @selected(old('payment_status') === 'pending')>Belum Lunas (Bayar Nanti)</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="repeat_weeks" class="form-label text-dark small fw-semibold">Tipe Jadwal (Sekali / Member Rutin)</label>
                                        <select name="repeat_weeks" id="repeat_weeks" class="form-select">
                                            <option value="1" @selected((string) old('repeat_weeks', '1') === '1')>Sekali Main (Walk-in Biasa)</option>
                                            <option value="2" @selected((string) old('repeat_weeks') === '2')>Member Rutin: 2 Minggu Berturut-turut</option>
                                            <option value="4" @selected((string) old('repeat_weeks') === '4')>Member Rutin: 4 Minggu (1 Bulan)</option>
                                            <option value="8" @selected((string) old('repeat_weeks') === '8')>Member Rutin: 8 Minggu (2 Bulan)</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="notes" class="form-label text-dark small fw-semibold">Catatan Kasir (Opsional)</label>
                                        <input type="text" name="notes" id="notes" class="form-control" value="{{ old('notes') }}" placeholder="Contoh: Sewa rompi 1 set, DP 50%, dll.">
                                    </div>
                                </div>
                            </div>

                            <!-- Total Ringkasan Biaya -->
                            <div class="p-3 rounded-3 mb-4 d-flex justify-content-between align-items-center bg-success-subtle border border-success-subtle">
                                <div>
                                    <small class="text-muted text-uppercase fw-semibold d-block">Total Tarif Sewa</small>
                                    <span class="small text-dark">Durasi: <strong id="durasiText">1</strong> Jam</span>
                                </div>
                                <div class="text-end">
                                    <span class="fs-3 fw-bold text-success" id="totalHargaText">Rp 0</span>
                                </div>
                            </div>

                            <!-- Tombol Submit -->
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg fw-bold py-2.5 shadow-sm">
                                    <i class="bi bi-check-circle-fill me-2"></i> Simpan Booking & Buka Tiket
                                </button>
                                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                                    Batal
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Kolom Jadwal Interaktif & Kunci Jam -->
                <div class="col-lg-5">
                    <div class="card bg-white border shadow-sm p-4 h-100 rounded-3">
                        <h5 class="card-title text-dark fw-bold mb-2">
                            <i class="bi bi-clock-history text-success me-2"></i> Ketersediaan Jam Lapangan
                        </h5>
                        <p class="text-muted small mb-3">
                            Slot jam yang berwarna <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Merah (Terkunci)</span> sudah dipesan oleh pelanggan lain. Klik jam hijau untuk memilih langsung.
                        </p>

                        <div class="d-flex gap-2 mb-3">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small">
                                <i class="bi bi-check-circle"></i> Jam Kosong
                            </span>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 small">
                                <i class="bi bi-lock-fill"></i> Sudah Dipesan
                            </span>
                        </div>

                        <div id="scheduleSlots" class="d-grid gap-2" style="max-height: 480px; overflow-y: auto;">
                            <div class="text-muted small text-center py-4">Pilih lapangan dan tanggal untuk melihat slot jam.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const fieldSelect = document.getElementById('field_id');
    const dateInput = document.getElementById('reservation_date');
    const startInput = document.getElementById('start_time');
    const endInput = document.getElementById('end_time');
    const durasiText = document.getElementById('durasiText');
    const totalHargaText = document.getElementById('totalHargaText');
    const scheduleSlots = document.getElementById('scheduleSlots');
    const manualBookedTimeline = document.getElementById('manualBookedTimeline');
    const durPills = document.querySelectorAll('.manual-dur-pill');

    const formatRupiah = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);

    function updatePrice() {
        const selectedField = fieldSelect.options[fieldSelect.selectedIndex];
        const price = Number(selectedField?.dataset.price || 0);
        const start = startInput.value;
        const end = endInput.value;

        if (!start || !end || start >= end) {
            durasiText.textContent = '0';
            totalHargaText.textContent = 'Rp 0';
            return;
        }

        const startMin = parseInt(start.split(':')[0], 10) * 60 + parseInt(start.split(':')[1], 10);
        const endMin = parseInt(end.split(':')[0], 10) * 60 + parseInt(end.split(':')[1], 10);
        const duration = Math.max(0, (endMin - startMin) / 60);
        const durLabel = Number.isInteger(duration) ? String(duration) : duration.toFixed(2).replace(/\.?0+$/, '');

        durasiText.textContent = durLabel;
        totalHargaText.textContent = formatRupiah(Math.round(duration * price));
    }

    durPills.forEach(pill => {
        pill.addEventListener('click', () => {
            const mins = Number(pill.dataset.mins);
            if (!startInput.value) return;
            const [h, m] = startInput.value.split(':').map(Number);
            const endTotal = Math.min(23 * 60, h * 60 + m + mins);
            const eh = String(Math.floor(endTotal / 60)).padStart(2, '0');
            const em = String(endTotal % 60).padStart(2, '0');
            endInput.value = `${eh}:${em}`;
            updatePrice();
        });
    });

    async function loadSlots() {
        const fieldId = fieldSelect.value;
        const date = dateInput.value;

        if (!fieldId || !date) {
            scheduleSlots.innerHTML = '<div class="text-muted small text-center py-4">Pilih lapangan dan tanggal untuk melihat slot jam.</div>';
            if (manualBookedTimeline) manualBookedTimeline.innerHTML = '<span class="text-muted small">Pilih lapangan & tanggal terlebih dahulu.</span>';
            return;
        }

        scheduleSlots.innerHTML = '<div class="text-muted small text-center py-4"><span class="spinner-border spinner-border-sm me-2 text-success"></span>Memeriksa jadwal lapangan...</div>';

        try {
            const res = await fetch(`/reservations/schedule?field_id=${fieldId}&date=${date}`);
            const data = await res.json();

            if (manualBookedTimeline) {
                const intervals = data.booked_intervals || [];
                if (intervals.length === 0) {
                    manualBookedTimeline.innerHTML = '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i> Semua jam tersedia (08:00 - 23:00 WIB)</span>';
                } else {
                    manualBookedTimeline.innerHTML = intervals.map(iv =>
                        `<span class="badge ${iv.status === 'confirmed' ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-warning-subtle text-warning-emphasis border-warning-subtle'} border px-2 py-1"><i class="bi bi-lock-fill me-1"></i> ${iv.start} - ${iv.end} WIB • ${iv.status_label}</span>`
                    ).join('');
                }
            }

            scheduleSlots.innerHTML = '';

            if (!data.slots || data.slots.length === 0) {
                scheduleSlots.innerHTML = '<div class="text-muted small text-center py-4">Tidak ada slot jam tersedia.</div>';
                return;
            }

            data.slots.forEach(slot => {
                const isPast = slot.status === 'past';
                const isMaintenance = slot.status === 'maintenance';
                const isUnavailable = slot.status !== 'available';
                const btn = document.createElement('button');
                btn.type = 'button';
                const outlineClass = isPast || isMaintenance ? 'btn-outline-secondary disabled' : (isUnavailable ? 'btn-outline-danger disabled' : 'btn-outline-success');
                const badgeClass = isPast || isMaintenance
                    ? 'bg-secondary-subtle text-secondary border border-secondary-subtle'
                    : (isUnavailable ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle');
                const iconClass = isPast
                    ? 'bi-dash-circle text-secondary'
                    : (isUnavailable ? 'bi-lock-fill text-danger' : 'bi-clock text-success');
                const labelText = isPast ? 'Jam Lewat' : (isMaintenance ? 'Maintenance' : (isUnavailable ? 'Terkunci' : 'Tersedia'));

                btn.className = `btn btn-sm d-flex justify-content-between align-items-center py-2 px-3 rounded-3 text-start ${outlineClass}`;
                btn.style.opacity = isUnavailable ? '0.65' : '1';
                btn.disabled = isUnavailable;

                btn.innerHTML = `
                    <span><i class="bi ${iconClass} me-2"></i><strong>${slot.start} - ${slot.end} WIB</strong></span>
                    <span class="badge ${badgeClass}">${labelText}</span>
                `;

                if (!isUnavailable) {
                    btn.addEventListener('click', () => {
                        startInput.value = slot.start;
                        endInput.value = slot.end;
                        updatePrice();
                    });
                }

                scheduleSlots.appendChild(btn);
            });
        } catch (err) {
            scheduleSlots.innerHTML = '<div class="text-danger small text-center py-4">Gagal memuat slot jam.</div>';
        }
    }

    fieldSelect.addEventListener('change', () => { updatePrice(); loadSlots(); });
    dateInput.addEventListener('change', loadSlots);
    startInput.addEventListener('change', updatePrice);
    endInput.addEventListener('change', updatePrice);

    if (fieldSelect.value) {
        loadSlots();
        updatePrice();
    }
</script>
@endpush
@endsection
