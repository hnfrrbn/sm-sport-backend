<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Field;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AdminController extends Controller
{
    /**
     * Show admin dashboard with today's revenue, bookings, and pending payment verifications
     */
    public function dashboard(): View
    {
        $user = auth()->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Hanya admin yang dapat mengakses halaman ini');
        }

        // Otomatis batalkan pesanan pending yang melewati batas waktu bayar
        Reservation::expireStalePending();

        $indoDaysFull = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $indoMonthsFull = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        // Pemantauan Ketersediaan Lapangan Secara Real-time & Tanggal Terpilih
        $currentNow = Carbon::now('Asia/Jakarta');
        $todayStr = $currentNow->format('Y-m-d');
        $tomorrowStr = $currentNow->copy()->addDay()->format('Y-m-d');

        $scheduleDateParam = request('schedule_date');
        if ($scheduleDateParam && preg_match('/^\d{4}-\d{2}-\d{2}$/', $scheduleDateParam)) {
            $scheduleDate = $scheduleDateParam;
        } else {
            $scheduleDate = $todayStr;
        }

        $parsedScheduleDate = Carbon::parse($scheduleDate);
        $scheduleDateIndo = $indoDaysFull[$parsedScheduleDate->dayOfWeek] . ', ' . $parsedScheduleDate->day . ' ' . $indoMonthsFull[$parsedScheduleDate->month] . ' ' . $parsedScheduleDate->year;
        $scheduleDateIndoShort = $parsedScheduleDate->day . ' ' . substr($indoMonthsFull[$parsedScheduleDate->month], 0, 3);
        $isScheduleToday = ($scheduleDate === $todayStr);
        $currentTime = $currentNow->format('H:i:s');

        $totalUsers = User::where('role', 'customer')->where('status', 'active')->count();
        $totalFields = Field::count();
        $totalReservations = Reservation::count();

        $paidTransactions = Transaction::whereIn('status', ['completed', 'paid']);
        $totalRevenue = (clone $paidTransactions)->sum('amount');

        // PENDAPATAN HARI INI / TANGGAL TERPILIH:
        // Hitung jumlah (SUM) kolom total_price dari seluruh reservasi yang berstatus confirmed / lunas pada tanggal yang sedang dipilih
        $todayRevenue = (float) Reservation::whereDate('reservation_date', $scheduleDate)
            ->whereIn('status', ['confirmed', 'paid', 'lunas'])
            ->sum('total_price');

        // PENDAPATAN BULANAN & TAHUNAN (Sesuai Bulan & Tahun dari Tanggal Terpilih):
        $selectedYear = (int) $parsedScheduleDate->year;
        $selectedMonth = (int) $parsedScheduleDate->month;
        $selectedMonthName = $indoMonthsFull[$selectedMonth];
        $selectedMonthLabel = 'Bulan ' . $selectedMonthName . ' ' . $selectedYear;
        $selectedYearLabel = 'Tahun ' . $selectedYear;

        $monthlyRevenue = (float) Reservation::whereYear('reservation_date', $selectedYear)
            ->whereMonth('reservation_date', $selectedMonth)
            ->whereIn('status', ['confirmed', 'paid', 'lunas'])
            ->sum('total_price');

        $yearlyRevenue = (float) Reservation::whereYear('reservation_date', $selectedYear)
            ->whereIn('status', ['confirmed', 'paid', 'lunas'])
            ->sum('total_price');

        // Jumlah sesi main aktif (pending & confirmed) pada tanggal yang sedang dipilih
        $todayPlayingCount = Reservation::whereDate('reservation_date', $scheduleDate)
            ->whereIn('status', ['pending', 'confirmed'])
            ->count();

        // Today's bookings created on selected date
        $todayBookingsCount = Reservation::whereDate('created_at', $scheduleDate)->count();

        // Pending reservations awaiting verification (already confirmed via WhatsApp)
        $pendingReservations = Reservation::where('status', 'pending')
            ->whereNotNull('wa_confirmed_at')
            ->with(['field', 'user', 'transaction'])
            ->latest()
            ->get();

        // Reservations for table (up to 200 latest, sorted newest first)
        $recentReservations = Reservation::with(['user', 'field', 'transaction'])
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->take(200)
            ->get();

        $now = Carbon::today();
        $todayDateIndo = $indoDaysFull[$now->dayOfWeek] . ', ' . $now->day . ' ' . $indoMonthsFull[$now->month] . ' ' . $now->year;

        // Available fields for quick walk-in manual booking modal
        $availableFields = Field::where('status', 'available')->get();

        // Get reservations for the last 7 days
        $reservationData = Reservation::where('created_at', '>=', Carbon::now()->subDays(7))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Get revenue for the last 7 days
        $revenueData = (clone $paidTransactions)
            ->where(function ($query) {
                $query->where('payment_date', '>=', Carbon::now()->subDays(7))
                    ->orWhere(function ($innerQuery) {
                        $innerQuery->whereNull('payment_date')
                            ->where('created_at', '>=', Carbon::now()->subDays(7));
                    });
            })
            ->selectRaw('DATE(COALESCE(payment_date, created_at)) as date, SUM(amount) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Field popularity
        $fieldPopularity = Reservation::selectRaw('field_id, fields.name, COUNT(*) as total')
            ->join('fields', 'reservations.field_id', '=', 'fields.id')
            ->groupBy('field_id', 'fields.name')
            ->orderBy('total', 'desc')
            ->get();

        // All fields for court schedule
        $fieldsForSchedule = Field::orderBy('id', 'asc')->get();

        // 1. Sedang dipakai saat ini (Real-time untuk hari ini dengan format jam string yang presisi)
        $ongoingReservations = Reservation::with(['user', 'field'])
            ->whereDate('reservation_date', $todayStr)
            ->whereIn('status', ['pending', 'confirmed'])
            ->get()
            ->filter(function ($r) use ($currentTime) {
                $rStart = is_object($r->start_time) ? $r->start_time->format('H:i:s') : (strlen($r->start_time) == 5 ? $r->start_time . ':00' : $r->start_time);
                $rEnd = is_object($r->end_time) ? $r->end_time->format('H:i:s') : (strlen($r->end_time) == 5 ? $r->end_time . ':00' : $r->end_time);
                return $rStart <= $currentTime && $rEnd > $currentTime;
            })
            ->keyBy('field_id');

        // 2. Semua reservasi yang aktif mengunci jadwal pada tanggal terpilih ($scheduleDate)
        $selectedDateReservations = Reservation::with(['user', 'field'])
            ->whereDate('reservation_date', $scheduleDate)
            ->locksSlot()
            ->get()
            ->map(function ($r) {
                $r->start_str = is_object($r->start_time) ? $r->start_time->format('H:i') : substr($r->start_time, 0, 5);
                $r->end_str = is_object($r->end_time) ? $r->end_time->format('H:i') : substr($r->end_time, 0, 5);
                return $r;
            });

        // 3. Time slots: 08:00 - 22:00 (mencakup jam main sampai 23:00)
        $timeSlots = [];
        for ($h = 8; $h <= 22; $h++) {
            $sH = str_pad($h, 2, '0', STR_PAD_LEFT) . ':00';
            $eH = str_pad($h + 1, 2, '0', STR_PAD_LEFT) . ':00';
            $timeSlots[] = [
                'start' => $sH,
                'end' => $eH,
                'hour' => $h,
            ];
        }

        // Helper resolusi nama pelanggan sebenarnya (bukan nama akun admin)
        $resolveCustomerName = function ($reservation) {
            $name = trim($reservation->customer_name ?? '');
            if (!empty($name) && strcasecmp($name, 'admin') !== 0) {
                return $name;
            }
            if ($reservation->user && ! $reservation->user->isAdmin() && strcasecmp($reservation->user->name, 'admin') !== 0) {
                return $reservation->user->name;
            }
            return 'Pelanggan Tamu';
        };

        // 4. Susun ringkasan ketersediaan per lapangan dengan prioritas warna yang tepat
        $courtMonitoring = [];
        foreach ($fieldsForSchedule as $field) {
            // Real-time status badge
            if ($field->status !== 'available') {
                $realtimeBadge = [
                    'state' => 'maintenance',
                    'class' => 'bg-secondary text-white',
                    'label' => 'Tutup / Maintenance',
                    'detail' => 'Lapangan dinonaktifkan',
                ];
            } elseif (isset($ongoingReservations[$field->id])) {
                $onRes = $ongoingReservations[$field->id];
                $onName = $resolveCustomerName($onRes);
                $onTime = Carbon::parse($onRes->start_time)->format('H:i') . ' - ' . Carbon::parse($onRes->end_time)->format('H:i');
                if ($onRes->status === 'confirmed') {
                    $realtimeBadge = [
                        'state' => 'playing',
                        'class' => 'bg-primary text-white border border-primary',
                        'label' => 'Sedang Dimainkan: ' . $onName . ' (' . $onTime . ' WIB)',
                        'detail' => 'Sedang berlangsung: ' . $onName . ' • ' . $onTime,
                        'customer' => $onName,
                        'time' => $onTime,
                    ];
                } else {
                    $realtimeBadge = [
                        'state' => 'in_use',
                        'class' => 'bg-warning text-dark border border-warning',
                        'label' => 'Menunggu Pembayaran: ' . $onName . ' (' . $onTime . ' WIB)',
                        'detail' => 'Menunggu bayar: ' . $onName . ' • ' . $onTime,
                        'customer' => $onName,
                        'time' => $onTime,
                    ];
                }
            } else {
                $realtimeBadge = [
                    'state' => 'available',
                    'class' => 'bg-success-subtle text-success border border-success-subtle',
                    'label' => 'Tersedia / Kosong Sekarang',
                    'detail' => 'Tidak ada sesi main aktif saat ini',
                ];
            }

            // Slot array for this field
            $fieldSlots = [];
            foreach ($timeSlots as $slot) {
                // Cek apakah slot jam ini masuk dalam reservasi berstatus Lunas / Terkonfirmasi
                $confirmedRes = $selectedDateReservations->first(function ($r) use ($field, $slot) {
                    return $r->field_id == $field->id
                        && in_array(strtolower($r->status), ['confirmed', 'paid', 'lunas', 'dp'])
                        && $r->start_str < $slot['end']
                        && $r->end_str > $slot['start'];
                });

                // Cek apakah slot jam masuk dalam reservasi berstatus Menunggu Pembayaran
                $pendingRes = null;
                if (! $confirmedRes) {
                    $pendingRes = $selectedDateReservations->first(function ($r) use ($field, $slot) {
                        return $r->field_id == $field->id
                            && strtolower($r->status) === 'pending'
                            && $r->start_str < $slot['end']
                            && $r->end_str > $slot['start'];
                    });
                }

                $slotStart = Carbon::parse($scheduleDate . ' ' . $slot['start'], 'Asia/Jakarta');
                $slotEnd = Carbon::parse($scheduleDate . ' ' . $slot['end'], 'Asia/Jakarta');
                $hasActiveRes = ($confirmedRes || $pendingRes);

                // PRIORITAS 1: Abu-abu (Lewat)
                // Jika tanggal sebelum hari ini, ATAU jika hari ini dan waktu slot sudah lewat:
                // - Jika slot kosong: sudah lewat begitu $currentNow->gte($slotStart) (misal pukul 18:19 WIB, maka 18:00 ke bawah sudah lewat)
                // - Jika slot terisi (Lunas / Pending): sudah lewat begitu melewati jam selesai bermain $currentNow->gte($slotEnd) (misal booking pukul 08:00 - 15:00, maka setelah pukul 15:00 WIB otomatis berubah menjadi Abu-abu / Lewat)
                $isPastSlot = false;
                if ($parsedScheduleDate->lt(Carbon::today('Asia/Jakarta'))) {
                    $isPastSlot = true;
                } elseif ($isScheduleToday) {
                    if ($hasActiveRes) {
                        $isPastSlot = $currentNow->gte($slotEnd);
                    } else {
                        $isPastSlot = $currentNow->gte($slotStart);
                    }
                }

                if ($isPastSlot) {
                    // PRIORITAS 1: Abu-abu (Lewat)
                    $activeRes = $confirmedRes ?: $pendingRes;
                    $fieldSlots[] = [
                        'start' => $slot['start'],
                        'end' => $slot['end'],
                        'status' => 'past',
                        'res_status' => $activeRes ? $activeRes->status : null,
                        'res_id' => $activeRes ? $activeRes->id : null,
                        'booking_code' => $activeRes ? $activeRes->code : null,
                        'customer_name' => $activeRes ? $resolveCustomerName($activeRes) : null,
                        'customer_phone' => $activeRes ? ($activeRes->customer_phone ?: ($activeRes->user?->phone ?? '-')) : null,
                        'total_price' => $activeRes ? $activeRes->total_price : null,
                        'notes' => $activeRes ? $activeRes->notes : null,
                    ];
                } elseif ($isScheduleToday && $currentNow->gte($slotStart) && $currentNow->lt($slotEnd) && $confirmedRes) {
                    // PRIORITAS 2: Biru (Sedang Dimainkan) - Hari ini, $now berada di antara $slotStart dan $slotEnd, dan status reservasi Lunas
                    $cName = $resolveCustomerName($confirmedRes);
                    $cPhone = $confirmedRes->customer_phone ?: ($confirmedRes->user?->phone ?? '-');
                    $fieldSlots[] = [
                        'start' => $slot['start'],
                        'end' => $slot['end'],
                        'status' => 'in_play',
                        'res_status' => 'confirmed',
                        'res_id' => $confirmedRes->id,
                        'booking_code' => $confirmedRes->code,
                        'booking_date' => Carbon::parse($confirmedRes->reservation_date)->format('Y-m-d'),
                        'booking_start' => $confirmedRes->start_str,
                        'duration_hours' => $confirmedRes->duration_hours ?: $confirmedRes->calculateDuration(),
                        'customer_name' => $cName,
                        'customer_phone' => $cPhone,
                        'total_price' => $confirmedRes->total_price,
                        'notes' => $confirmedRes->notes,
                    ];
                } elseif ($confirmedRes) {
                    // PRIORITAS 3: Merah (Terisi / Lunas) - Jam belum lewat dan status reservasi Lunas
                    $cName = $resolveCustomerName($confirmedRes);
                    $cPhone = $confirmedRes->customer_phone ?: ($confirmedRes->user?->phone ?? '-');
                    $fieldSlots[] = [
                        'start' => $slot['start'],
                        'end' => $slot['end'],
                        'status' => 'booked',
                        'res_status' => 'confirmed',
                        'res_id' => $confirmedRes->id,
                        'booking_code' => $confirmedRes->code,
                        'booking_date' => Carbon::parse($confirmedRes->reservation_date)->format('Y-m-d'),
                        'booking_start' => $confirmedRes->start_str,
                        'duration_hours' => $confirmedRes->duration_hours ?: $confirmedRes->calculateDuration(),
                        'customer_name' => $cName,
                        'customer_phone' => $cPhone,
                        'total_price' => $confirmedRes->total_price,
                        'notes' => $confirmedRes->notes,
                    ];
                } elseif ($pendingRes) {
                    // PRIORITAS 4: Oranye (Menunggu Bayar WA) - Jam belum lewat dan status reservasi masih Pending
                    $cName = $resolveCustomerName($pendingRes);
                    $cPhone = $pendingRes->customer_phone ?: ($pendingRes->user?->phone ?? '-');
                    $fieldSlots[] = [
                        'start' => $slot['start'],
                        'end' => $slot['end'],
                        'status' => 'booked',
                        'res_status' => 'pending',
                        'res_id' => $pendingRes->id,
                        'booking_code' => $pendingRes->code,
                        'booking_date' => Carbon::parse($pendingRes->reservation_date)->format('Y-m-d'),
                        'booking_start' => $pendingRes->start_str,
                        'duration_hours' => $pendingRes->duration_hours ?: $pendingRes->calculateDuration(),
                        'customer_name' => $cName,
                        'customer_phone' => $cPhone,
                        'total_price' => $pendingRes->total_price,
                        'notes' => $pendingRes->notes,
                    ];
                } else {
                    // PRIORITAS 5: Hijau (Tersedia) - Kosong dan jam mulai belum lewat
                    $fieldSlots[] = [
                        'start' => $slot['start'],
                        'end' => $slot['end'],
                        'status' => 'available',
                    ];
                }
            }

            // Kumpulkan blok jadwal terisi presisi menit untuk lapangan ini pada tanggal terpilih
            $bookedBlocks = $selectedDateReservations
                ->filter(fn ($r) => $r->field_id == $field->id)
                ->sortBy('start_str')
                ->map(function ($r) use ($resolveCustomerName) {
                    $isConf = in_array(strtolower($r->status), ['confirmed', 'paid', 'lunas', 'dp']);
                    return [
                        'start' => $r->start_str,
                        'end' => $r->end_str,
                        'customer_name' => $resolveCustomerName($r),
                        'customer_phone' => $r->customer_phone ?: ($r->user?->phone ?? '-'),
                        'res_status' => $isConf ? 'confirmed' : 'pending',
                        'res_id' => $r->id,
                        'booking_code' => $r->code,
                        'booking_date' => Carbon::parse($r->reservation_date)->format('Y-m-d'),
                        'booking_start' => $r->start_str,
                        'duration_hours' => $r->duration_hours ?: $r->calculateDuration(),
                        'total_price' => $r->total_price,
                        'notes' => $r->notes,
                    ];
                })
                ->values()
                ->all();

            $courtMonitoring[] = [
                'field' => $field,
                'realtime' => $realtimeBadge,
                'slots' => $fieldSlots,
                'booked_blocks' => $bookedBlocks,
            ];
        }

        // 5. Data Sinkron untuk Export Excel (Sheet 1: Rekap_Reservasi & Sheet 2: Ringkasan_Omzet)
        $monthReservations = Reservation::with(['field', 'user', 'transaction'])
            ->whereYear('reservation_date', $selectedYear)
            ->whereMonth('reservation_date', $selectedMonth)
            ->orderBy('reservation_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();

        $exportReservations = $monthReservations->map(function ($r) use ($resolveCustomerName) {
            $cName = $resolveCustomerName($r);
            $cPhone = trim($r->customer_phone ?? '');
            if (empty($cPhone) || $cPhone === '-') {
                $cPhone = ($r->user && ! $r->user->isAdmin()) ? ($r->user->phone ?? '-') : '-';
            }
            $sTime = is_object($r->start_time) ? $r->start_time->format('H:i') : substr($r->start_time, 0, 5);
            $eTime = is_object($r->end_time) ? $r->end_time->format('H:i') : substr($r->end_time, 0, 5);
            $dur = (float) ($r->duration_hours ?: 1);
            $rate = (float) ($r->field?->price_per_hour ?? 0);
            $total = (float) $r->total_price;
            $statusRaw = strtolower($r->status);
            $isPaid = in_array($statusRaw, ['confirmed', 'paid', 'lunas']);
            $statusLabel = $isPaid ? 'Lunas' : ($statusRaw === 'cancelled' ? 'Batal' : 'Menunggu Bayar');

            return [
                'code' => $r->code,
                'date' => Carbon::parse($r->reservation_date)->format('d/m/Y'),
                'customer_name' => $cName,
                'customer_phone' => $cPhone,
                'field_name' => $r->field?->name ?? '-',
                'category' => ucfirst($r->field?->type ?? '-'),
                'time_range' => $sTime . ' - ' . $eTime . ' WIB',
                'duration' => $dur,
                'rate' => $rate,
                'total_price' => $total,
                'status' => $statusLabel,
                'is_paid' => $isPaid,
            ];
        })->values();

        $exportSummaryByField = $fieldsForSchedule->map(function ($field) use ($monthReservations) {
            $paidForField = $monthReservations->filter(function ($r) use ($field) {
                return $r->field_id == $field->id && in_array(strtolower($r->status), ['confirmed', 'paid', 'lunas']);
            });

            return [
                'field_name' => $field->name,
                'category' => ucfirst($field->type),
                'paid_sessions' => $paidForField->count(),
                'total_hours' => (int) $paidForField->sum('duration_hours'),
                'total_revenue' => (float) $paidForField->sum('total_price'),
            ];
        })->values();

        $activityLogs = ActivityLog::with('user:id,name')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->take(20)
            ->get();

        return view('admin.dashboard', [
            'totalUsers' => $totalUsers,
            'totalFields' => $totalFields,
            'totalReservations' => $totalReservations,
            'totalRevenue' => $totalRevenue,
            'todayRevenue' => $todayRevenue,
            'monthlyRevenue' => $monthlyRevenue,
            'yearlyRevenue' => $yearlyRevenue,
            'selectedMonthLabel' => $selectedMonthLabel,
            'selectedYearLabel' => $selectedYearLabel,
            'selectedMonthName' => $selectedMonthName,
            'selectedYear' => $selectedYear,
            'todayBookingsCount' => $todayBookingsCount,
            'todayPlayingCount' => $todayPlayingCount,
            'todayDateIndo' => $todayDateIndo,
            'pendingReservations' => $pendingReservations,
            'pendingVerifications' => $pendingReservations,
            'recentReservations' => $recentReservations,
            'availableFields' => $availableFields,
            'fieldsForSchedule' => $fieldsForSchedule,
            'activityLogs' => $activityLogs,
            'reservationData' => $reservationData,
            'revenueData' => $revenueData,
            'fieldPopularity' => $fieldPopularity,
            'courtMonitoring' => $courtMonitoring,
            'scheduleDate' => $scheduleDate,
            'scheduleDateIndo' => $scheduleDateIndo,
            'scheduleDateIndoShort' => $scheduleDateIndoShort,
            'isScheduleToday' => $isScheduleToday,
            'todayStr' => $todayStr,
            'currentWibTime' => $currentNow->format('H:i'),
            'tomorrowStr' => $tomorrowStr,
            'timeSlots' => $timeSlots,
            'exportReservations' => $exportReservations,
            'exportSummaryByField' => $exportSummaryByField,
        ]);
    }

    /**
     * 1-Click Verification (Terima / Tolak) for payment proof
     */
    public function verifyPayment(Request $request, Transaction $transaction)
    {
        $user = auth()->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Unauthorized');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $reservation = $transaction->reservation;

        if ($reservation && $reservation->isPastSchedule()) {
            return back()->with('error', 'Jadwal reservasi ini sudah terlewat dan tidak dapat diubah atau dibatalkan.');
        }

        if ($validated['action'] === 'approve') {
            if ($reservation) {
                $conflict = Reservation::where('field_id', $reservation->field_id)
                    ->where('id', '!=', $reservation->id)
                    ->whereDate('reservation_date', $reservation->reservation_date)
                    ->whereIn('status', ['paid', 'lunas', 'confirmed', 'dp'])
                    ->where(function ($q) use ($reservation) {
                        $q->where('start_time', '<', $reservation->end_time)
                            ->where('end_time', '>', $reservation->start_time);
                    })
                    ->first();

                if ($conflict) {
                    return back()->with('error', 'Gagal menyetujui: Slot jam ' . substr($reservation->start_time, 0, 5) . ' - ' . substr($reservation->end_time, 0, 5) . ' sudah terisi oleh reservasi lunas lain (#' . $conflict->code . ').');
                }

                $reservation->status = 'confirmed';
                $reservation->cancelled_at = null;
                $reservation->cancellation_reason = null;
                $reservation->save();
            }

            $transaction->status = 'paid';
            $transaction->payment_date = now();
            $transaction->save();

            ActivityLog::log(
                $user,
                'approve',
                'Transaction',
                $transaction->id,
                'Approved payment proof for transaction ' . $transaction->transaction_code
            );

            return back()->with('success', 'Pembayaran berhasil DITERIMA! Status reservasi #' . ($reservation?->code ?? $transaction->transaction_code) . ' kini telah Terkonfirmasi.');
        } else {
            $transaction->status = 'cancelled';
            $transaction->save();

            if ($reservation) {
                $reservation->status = 'cancelled';
                $reservation->cancellation_reason = $validated['notes'] ?: 'Bukti pembayaran ditolak oleh admin.';
                $reservation->cancelled_at = now();
                $reservation->save();
            }

            ActivityLog::log(
                $user,
                'reject',
                'Transaction',
                $transaction->id,
                'Rejected payment proof for transaction ' . $transaction->transaction_code
            );

            return back()->with('success', 'Pembayaran berhasil DITOLAK. Reservasi telah dibatalkan.');
        }
    }

    /**
     * Show manual booking form for walk-in customers
     */
    public function manualBookingForm(): View
    {
        $user = auth()->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Unauthorized');
        }

        $fields = Field::where('status', 'available')->get();
        return view('admin.manual-booking', compact('fields'));
    }

    /**
     * Store manual booking for walk-in customer
     */
    public function storeManualBooking(Request $request)
    {
        $admin = auth()->user();
        if (! $admin || ! $admin->isAdmin()) {
            abort(403, 'Unauthorized');
        }

        $rawName = ucwords(strtolower(trim((string) $request->input('customer_name', ''))));
        $rawPhone = preg_replace('/[\s\-\(\)\.]+/', '', trim((string) $request->input('customer_phone', '')));
        if (str_starts_with($rawPhone, '+62')) {
            $rawPhone = '0' . substr($rawPhone, 3);
        } elseif (str_starts_with($rawPhone, '62')) {
            $rawPhone = '0' . substr($rawPhone, 2);
        }
        $request->merge([
            'customer_name' => $rawName,
            'customer_phone' => $rawPhone,
        ]);

        $todayWib = Carbon::now('Asia/Jakarta')->toDateString();

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'min:3', 'max:255'],
            'customer_phone' => [
                'required',
                'string',
                'regex:/^08[0-9]{8,12}$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $invalidDummies = [
                        '01234567890',
                        '08123456789',
                        '081234567890',
                        '08987654321',
                        '089876543210',
                    ];
                    if (in_array($value, $invalidDummies, true) || preg_match('/^08(\d)\1{6,}$/', $value)) {
                        $fail('Nomor WhatsApp tidak valid. Gunakan nomor WhatsApp Indonesia aktif yang benar.');
                    }
                },
            ],
            'field_id' => ['required', 'exists:fields,id'],
            'reservation_date' => ['required', 'date', 'after_or_equal:' . $todayWib],
            'start_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'end_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'payment_status' => ['required', 'in:paid,pending'],
            'payment_method' => ['required', 'string'],
            'repeat_weeks' => ['nullable', 'integer', 'min:1', 'max:8'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_name.required' => 'Nama pemesan wajib diisi.',
            'customer_name.min' => 'Nama pemesan minimal 3 karakter.',
            'customer_phone.required' => 'Nomor WhatsApp wajib diisi.',
            'customer_phone.regex' => 'Nomor WhatsApp harus berformat nomor Indonesia yang valid (diawali 08, 10–14 digit angka).',
            'reservation_date.after_or_equal' => 'Tanggal bermain minimal hari ini (WIB).',
            'start_time.regex' => 'Format jam mulai tidak valid (gunakan HH:MM).',
            'end_time.regex' => 'Format jam selesai tidak valid (gunakan HH:MM).',
        ]);

        $reservationDateStr = Carbon::parse($validated['reservation_date'], 'Asia/Jakarta')->toDateString();
        $startTime = Carbon::parse($reservationDateStr . ' ' . $validated['start_time'], 'Asia/Jakarta');
        $endTime = Carbon::parse($reservationDateStr . ' ' . $validated['end_time'], 'Asia/Jakarta');

        if ($endTime->lessThanOrEqualTo($startTime)) {
            return back()->withErrors(['time_range' => 'Jam selesai harus lebih besar dari jam mulai.'])->withInput();
        }

        $minOpen = Carbon::parse($reservationDateStr . ' 08:00', 'Asia/Jakarta');
        $maxClose = Carbon::parse($reservationDateStr . ' 23:00', 'Asia/Jakarta');
        if ($startTime->lt($minOpen) || $endTime->gt($maxClose)) {
            return back()->withErrors(['time_range' => 'Jam bermain harus berada dalam jam operasional 08:00 - 23:00 WIB.'])->withInput();
        }

        $nowWib = Carbon::now('Asia/Jakarta');
        if ($reservationDateStr < $nowWib->toDateString() || ($reservationDateStr === $nowWib->toDateString() && $startTime->lt($nowWib->copy()->startOfMinute()))) {
            return back()->withErrors(['start_time' => 'Jam mulai (' . $startTime->format('H:i') . ' WIB) sudah terlewat dari waktu sekarang (' . $nowWib->format('H:i') . ' WIB).'])->withInput();
        }

        $totalMinutes = $startTime->diffInMinutes($endTime);
        if ($totalMinutes < 30) {
            return back()->withErrors(['time_range' => 'Durasi bermain minimal 30 menit.'])->withInput();
        }

        $field = Field::findOrFail($validated['field_id']);
        if ($field->status !== 'available') {
            return back()->withErrors(['field_id' => 'Lapangan yang dipilih sedang tidak tersedia atau dalam perawatan.'])->withInput();
        }
        $repeatWeeks = max(1, min(8, (int) ($validated['repeat_weeks'] ?? 1)));
        $baseDate = Carbon::parse($reservationDateStr, 'Asia/Jakarta');
        $durationHours = round($totalMinutes / 60, 2);

        $result = DB::transaction(function () use ($field, $validated, $repeatWeeks, $baseDate, $startTime, $endTime, $durationHours, $admin) {
            // Serialize concurrent bookings on this field across all requested weeks
            $lockedField = Field::whereKey($field->id)->lockForUpdate()->firstOrFail();

            for ($w = 0; $w < $repeatWeeks; $w++) {
                $targetDateStr = $baseDate->copy()->addWeeks($w)->toDateString();
                $conflict = Reservation::findOverlappingForField(
                    $lockedField->id,
                    $targetDateStr,
                    $startTime->format('H:i:s'),
                    $endTime->format('H:i:s')
                );

                if ($conflict) {
                    return [
                        'conflict' => $conflict,
                        'date' => $targetDateStr,
                    ];
                }
            }

            // Find or create customer account
            $cleanPhone = preg_replace('/[^0-9]/', '', $validated['customer_phone']);
            $customerUser = User::where('phone', $cleanPhone)->orWhere('phone', $validated['customer_phone'])->first();

            if (! $customerUser) {
                $customerUser = User::create([
                    'name' => $validated['customer_name'],
                    'email' => 'walkin_' . time() . '_' . rand(100, 999) . '@smsport.local',
                    'password' => bcrypt('walkin' . rand(1000, 9999)),
                    'phone' => $validated['customer_phone'],
                    'role' => 'customer',
                    'status' => 'active',
                ]);
            }

            $firstReservation = null;

            for ($w = 0; $w < $repeatWeeks; $w++) {
                $targetDateStr = $baseDate->copy()->addWeeks($w)->toDateString();
                $totalPrice = $lockedField->calculateDynamicPrice($targetDateStr, $startTime->format('H:i:s'), $endTime->format('H:i:s'));
                $prefix = $repeatWeeks > 1 ? 'MBR-' : 'WLK-';
                $bookingCode = $prefix . Carbon::now('Asia/Jakarta')->format('ymd') . '-' . strtoupper(Str::random(4));

                $reservation = Reservation::create([
                    'user_id' => $customerUser->id,
                    'field_id' => $lockedField->id,
                    'reservation_date' => $targetDateStr,
                    'start_time' => $startTime->format('H:i:s'),
                    'end_time' => $endTime->format('H:i:s'),
                    'duration_hours' => $durationHours,
                    'total_price' => $totalPrice,
                    'status' => $validated['payment_status'] === 'paid' ? 'confirmed' : 'pending',
                    'payment_method' => $validated['payment_method'],
                    'wa_confirmed_at' => $validated['payment_status'] === 'pending' ? Carbon::now('Asia/Jakarta') : null,
                    'booking_code' => $bookingCode,
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => $validated['customer_phone'],
                    'notes' => $repeatWeeks > 1
                        ? trim(($validated['notes'] ?? '') . " [Member Rutin Minggu " . ($w + 1) . "/{$repeatWeeks}]")
                        : ($validated['notes'] ?? null),
                ]);

                if (! $firstReservation) {
                    $firstReservation = $reservation;
                }

                Transaction::create([
                    'user_id' => $customerUser->id,
                    'reservation_id' => $reservation->id,
                    'transaction_code' => 'TRX-' . strtoupper(Str::random(8)),
                    'amount' => $totalPrice,
                    'payment_method' => $validated['payment_method'],
                    'status' => $validated['payment_status'] === 'paid' ? 'paid' : 'pending',
                    'payment_date' => $validated['payment_status'] === 'paid' ? now() : null,
                    'description' => ($repeatWeeks > 1 ? "Booking member rutin ({$repeatWeeks} minggu) " : 'Booking manual kasir (walk-in) ') . "untuk {$lockedField->name} - {$validated['customer_name']}",
                ]);

                ActivityLog::log(
                    $admin,
                    'create',
                    'Reservation',
                    $reservation->id,
                    "Created manual reservation {$bookingCode} for {$validated['customer_name']}"
                );
            }

            return ['first_reservation' => $firstReservation];
        });

        if (isset($result['conflict'])) {
            $cStart = Carbon::parse($result['conflict']->start_time)->format('H:i');
            $cEnd = Carbon::parse($result['conflict']->end_time)->format('H:i');
            return back()->withErrors([
                'time_conflict' => "Jadwal bentrok pada tanggal {$result['date']} dengan pesanan yang sudah ada pada pukul {$cStart} - {$cEnd} WIB.",
            ])->withInput();
        }

        $firstReservation = $result['first_reservation'];

        if ($repeatWeeks > 1) {
            return redirect()->route('admin.dashboard')->with([
                'success' => "Booking Member Rutin ({$repeatWeeks} minggu berturut-turut) atas nama {$validated['customer_name']} berhasil dibuat!",
            ]);
        }

        if ($validated['payment_status'] === 'pending') {
            return redirect()->route('reservations.show', [
                'reservation' => $firstReservation->id,
                'code' => $firstReservation->booking_code,
            ])->with([
                'success' => "Booking manual (Belum Lunas) atas nama {$validated['customer_name']} berhasil dibuat! Pesanan kini menunggu konfirmasi pelunasan.",
            ]);
        }

        return redirect()->route('reservations.ticket', $firstReservation->id)->with([
            'success' => "Booking manual atas nama {$validated['customer_name']} berhasil dibuat! Tiket/struk siap dicetak.",
        ]);
    }

    /**
     * Reschedule / Edit an existing reservation
     */
    public function rescheduleReservation(Request $request, Reservation $reservation)
    {
        $user = auth()->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Hanya admin yang dapat mengubah jadwal reservasi');
        }

        if ($reservation->isPastSchedule()) {
            return back()->withInput()->with('error', 'Jadwal reservasi ini sudah terlewat dan tidak dapat diubah atau dibatalkan.');
        }

        $nowWib = Carbon::now('Asia/Jakarta');
        $todayWib = $nowWib->toDateString();

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'field_id' => ['required', 'exists:fields,id'],
            'reservation_date' => ['required', 'date', 'after_or_equal:' . $todayWib],
            'start_time' => ['required', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'duration_hours' => ['required', 'numeric', 'min:0.5', 'max:12'],
            'status' => ['required', 'in:pending,confirmed,cancelled'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_name.required' => 'Nama pemesan wajib diisi.',
            'customer_phone.required' => 'Nomor WhatsApp wajib diisi.',
            'field_id.required' => 'Pilihan lapangan wajib ditentukan.',
            'reservation_date.required' => 'Tanggal bermain wajib diisi.',
            'reservation_date.after_or_equal' => 'Tidak dapat memindahkan jadwal ke tanggal atau jam yang sudah terlewat.',
            'start_time.required' => 'Jam mulai main wajib dipilih.',
            'start_time.regex' => 'Format jam mulai main tidak valid (gunakan HH:MM).',
            'duration_hours.required' => 'Durasi bermain wajib ditentukan.',
            'status.required' => 'Status pembayaran wajib dipilih.',
        ]);

        // Parse waktu & hitung jam selesai (presisi menit, Asia/Jakarta)
        $reservationDateStr = Carbon::parse($validated['reservation_date'], 'Asia/Jakarta')->toDateString();
        $startCarbon = Carbon::parse($reservationDateStr . ' ' . $validated['start_time'], 'Asia/Jakarta');
        if ($reservationDateStr < $todayWib || ($reservationDateStr === $todayWib && $startCarbon->lte($nowWib))) {
            return back()->withInput()->with('error', 'Tidak dapat memindahkan jadwal ke tanggal atau jam yang sudah terlewat.');
        }

        $startTimeStr = $startCarbon->format('H:i:s');
        $durationHours = (float) $validated['duration_hours'];
        $endCarbon = $startCarbon->copy()->addMinutes((int) round($durationHours * 60));
        if ($endCarbon->toDateString() !== $startCarbon->toDateString()) {
            return back()->withInput()->with('error', 'Jam selesai bermain tidak boleh melewati pukul 23:59 WIB pada hari yang sama.');
        }
        $endTimeStr = $endCarbon->format('H:i:s');

        $result = DB::transaction(function () use ($reservation, $validated, $reservationDateStr, $startTimeStr, $endTimeStr, $durationHours, $user, $startCarbon, $endCarbon) {
            // Lock involved fields in ascending ID order to avoid deadlocks when moving between fields
            $fieldIds = collect([$reservation->field_id, (int) $validated['field_id']])->unique()->sort()->values();
            Field::whereIn('id', $fieldIds)->orderBy('id')->lockForUpdate()->get();

            $lockedField = Field::findOrFail($validated['field_id']);
            $lockedReservation = Reservation::with(['field', 'transaction'])->whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            // VALIDASI ANTI-BENTROK:
            if ($validated['status'] !== 'cancelled') {
                $clash = Reservation::findOverlappingForField(
                    $lockedField->id,
                    $reservationDateStr,
                    $startTimeStr,
                    $endTimeStr,
                    ignoreReservationId: $lockedReservation->id
                );

                if ($clash) {
                    return [
                        'clash' => $clash,
                        'field' => $lockedField,
                    ];
                }
            }

            // Hitung ulang total tagihan otomatis berdasarkan tarif per jam dinamis (peak/weekend) dan durasi terbaru
            $newTotalPrice = $lockedField->calculateDynamicPrice($reservationDateStr, $startTimeStr, $endTimeStr);

            $oldDate = Carbon::parse($lockedReservation->reservation_date)->format('Y-m-d');
            $oldField = $lockedReservation->field?->name ?? 'Lapangan';
            $oldStartTimeStr = is_object($lockedReservation->start_time) ? $lockedReservation->start_time->format('H:i') : substr($lockedReservation->start_time, 0, 5);
            $oldEndTimeStr = is_object($lockedReservation->end_time) ? $lockedReservation->end_time->format('H:i') : substr($lockedReservation->end_time, 0, 5);
            $oldTime = $oldStartTimeStr . '-' . $oldEndTimeStr;

            // Update data reservasi
            $lockedReservation->customer_name = $validated['customer_name'];
            $lockedReservation->customer_phone = $validated['customer_phone'];
            $lockedReservation->field_id = $lockedField->id;
            $lockedReservation->setRelation('field', $lockedField);
            $lockedReservation->reservation_date = $reservationDateStr;
            $lockedReservation->start_time = $startTimeStr;
            $lockedReservation->end_time = $endTimeStr;
            $lockedReservation->duration_hours = $durationHours;
            $lockedReservation->total_price = $newTotalPrice;
            $lockedReservation->status = $validated['status'];
            $lockedReservation->notes = $validated['notes'] ?? null;

            if ($validated['status'] === 'confirmed') {
                $lockedReservation->cancelled_at = null;
                $lockedReservation->cancellation_reason = null;
            } elseif ($validated['status'] === 'cancelled') {
                $lockedReservation->cancelled_at = Carbon::now('Asia/Jakarta');
                $lockedReservation->cancellation_reason = 'Dibatalkan oleh Admin via Edit/Reschedule';
            }

            $lockedReservation->save();

            // Sinkronisasi ke Transaction terkait jika ada
            if ($lockedReservation->transaction) {
                $trx = $lockedReservation->transaction;
                $trx->amount = $newTotalPrice;
                if ($validated['status'] === 'confirmed') {
                    $trx->status = 'completed';
                    $trx->payment_date = $trx->payment_date ?: Carbon::now('Asia/Jakarta');
                } elseif ($validated['status'] === 'cancelled') {
                    $trx->status = 'cancelled';
                } elseif ($validated['status'] === 'pending') {
                    $trx->status = 'pending';
                }
                $trx->save();
            }

            ActivityLog::log(
                $user,
                'update',
                'Reservation',
                $lockedReservation->id,
                "Rescheduled pesanan {$lockedReservation->code} dari {$oldField} ({$oldDate} {$oldTime}) ke {$lockedField->name} ({$reservationDateStr} {$startCarbon->format('H:i')}-{$endCarbon->format('H:i')})"
            );

            return [
                'reservation' => $lockedReservation,
                'field' => $lockedField,
                'new_total_price' => $newTotalPrice,
            ];
        });

        if (isset($result['clash'])) {
            $clash = $result['clash'];
            $field = $result['field'];
            $clashStart = Carbon::parse($clash->start_time)->format('H:i');
            $clashEnd = Carbon::parse($clash->end_time)->format('H:i');
            $clashName = $clash->customer_name ?: ($clash->user?->name ?? 'Pelanggan');
            $clashStatus = in_array(strtolower((string) $clash->status), ['confirmed', 'paid', 'lunas', 'dp'], true)
                ? 'Lunas'
                : 'Menunggu Pembayaran';
            return back()->withInput()->with('error', "Jadwal bentrok! Lapangan {$field->name} pada tanggal {$reservationDateStr} jam {$clashStart} - {$clashEnd} WIB sudah dipesan ({$clashStatus}) oleh {$clashName} ({$clash->code}). Silakan pilih lapangan, tanggal, atau jam main lain.");
        }

        $reservation = $result['reservation'];
        $field = $result['field'];
        $newTotalPrice = $result['new_total_price'];

        return back()->with('success', "Berhasil mengubah jadwal / data pesanan {$reservation->code}! Jadwal kini dipindahkan ke {$field->name} ({$reservationDateStr} {$startCarbon->format('H:i')} - {$endCarbon->format('H:i')} WIB) dengan total tagihan Rp " . number_format($newTotalPrice, 0, ',', '.') . ".");
    }

    /**
     * Build styled 2-sheet Spreadsheet workbook for selected month & year.
     */
    public function buildExportWorkbook(int $selectedYear, int $selectedMonth, string $selectedMonthName): Spreadsheet
    {
        $monthReservations = Reservation::with(['field', 'user', 'transaction'])
            ->whereYear('reservation_date', $selectedYear)
            ->whereMonth('reservation_date', $selectedMonth)
            ->orderBy('reservation_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();

        $fields = Field::orderBy('id', 'asc')->get();

        // Metrik resmi pendapatan (hanya transaksi Lunas: confirmed/paid/lunas)
        $paidStatuses = ['confirmed', 'paid', 'lunas'];
        $indoMonthsFull = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $nowJakarta = Carbon::now('Asia/Jakarta');
        $todayLabel = $nowJakarta->day . ' ' . $indoMonthsFull[$nowJakarta->month] . ' ' . $nowJakarta->year;

        $todayPaidQuery = Reservation::whereDate('reservation_date', $nowJakarta->toDateString())
            ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(status)'), $paidStatuses);
        $todayPaidSessions = (clone $todayPaidQuery)->count();
        $todayPaidHours = (float) (clone $todayPaidQuery)->sum('duration_hours');
        $todayPaidRevenue = (float) (clone $todayPaidQuery)->sum('total_price');

        $monthPaidCollection = $monthReservations->filter(function ($r) use ($paidStatuses) {
            return in_array(strtolower($r->status), $paidStatuses);
        });
        $monthPaidSessions = $monthPaidCollection->count();
        $monthPaidHours = (float) $monthPaidCollection->sum('duration_hours');
        $monthPaidRevenue = (float) $monthPaidCollection->sum('total_price');

        $yearPaidQuery = Reservation::whereYear('reservation_date', $selectedYear)
            ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(status)'), $paidStatuses);
        $yearPaidSessions = (clone $yearPaidQuery)->count();
        $yearPaidHours = (float) (clone $yearPaidQuery)->sum('duration_hours');
        $yearPaidRevenue = (float) (clone $yearPaidQuery)->sum('total_price');

        $resolveCustomerName = function ($reservation) {
            $name = trim($reservation->customer_name ?? '');
            if (! empty($name) && strcasecmp($name, 'admin') !== 0) {
                return ucwords(strtolower($name));
            }
            if ($reservation->user && ! $reservation->user->isAdmin() && strcasecmp($reservation->user->name, 'admin') !== 0) {
                return ucwords(strtolower(trim($reservation->user->name)));
            }
            return 'Pelanggan Tamu';
        };

        $spreadsheet = new Spreadsheet();
        $rupiahFormat = '"Rp "#,##0';

        // =========================================================================
        // SHEET 1: Rekap_Reservasi
        // =========================================================================
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Rekap_Reservasi');

        // Baris 1 & 2: Judul & Subjudul Laporan
        $sheet1->setCellValue('A1', 'LAPORAN REKAP RESERVASI & OMZET — SM SPORT CENTER');
        $sheet1->mergeCells('A1:K1');
        $sheet1->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1E3A2F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet1->getRowDimension(1)->setRowHeight(24);

        $sheet1->setCellValue('A2', "Periode: {$selectedMonthName} {$selectedYear} • SM Sport Center Jati Padang, Pasar Minggu");
        $sheet1->mergeCells('A2:K2');
        $sheet1->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet1->getRowDimension(2)->setRowHeight(18);

        // Baris 4: Header Tabel
        $headers1 = [
            'A4' => 'Kode Booking',
            'B4' => 'Tanggal Main',
            'C4' => 'Nama Pemesan',
            'D4' => 'No. WhatsApp',
            'E4' => 'Lapangan',
            'F4' => 'Kategori',
            'G4' => 'Jam Main',
            'H4' => 'Durasi (Jam)',
            'I4' => 'Tarif/Jam',
            'J4' => 'Total Tagihan',
            'K4' => 'Status Bayar',
        ];
        foreach ($headers1 as $cell => $text) {
            $sheet1->setCellValue($cell, $text);
        }
        $sheet1->getStyle('A4:K4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A2F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet1->getRowDimension(4)->setRowHeight(26);
        $sheet1->freezePane('A5');

        $row = 5;
        $totalPaidDuration = 0;
        $totalPaidRevenue = 0.0;

        foreach ($monthReservations as $r) {
            $cName = $resolveCustomerName($r);
            $cPhone = trim($r->customer_phone ?? '');
            if (empty($cPhone) || $cPhone === '-') {
                $cPhone = ($r->user && ! $r->user->isAdmin()) ? ($r->user->phone ?? '-') : '-';
            }
            $sTime = is_object($r->start_time) ? $r->start_time->format('H:i') : substr($r->start_time, 0, 5);
            $eTime = is_object($r->end_time) ? $r->end_time->format('H:i') : substr($r->end_time, 0, 5);
            $dur = (float) ($r->duration_hours ?: 1);
            $rate = (float) ($r->field?->price_per_hour ?? 0);
            $total = (float) $r->total_price;
            $statusRaw = strtolower($r->status);
            $isPaid = in_array($statusRaw, ['confirmed', 'paid', 'lunas']);
            $statusLabel = $isPaid ? 'Lunas' : ($statusRaw === 'cancelled' ? 'Batal' : 'Menunggu Bayar');

            if ($isPaid) {
                $totalPaidDuration += $dur;
                $totalPaidRevenue += $total;
            }

            $sheet1->setCellValue("A{$row}", $r->code);
            $sheet1->setCellValue("B{$row}", Carbon::parse($r->reservation_date)->format('d/m/Y'));
            $sheet1->setCellValue("C{$row}", $cName);
            $sheet1->setCellValueExplicit("D{$row}", $cPhone, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet1->setCellValue("E{$row}", $r->field?->name ?? '-');
            $sheet1->setCellValue("F{$row}", ucfirst($r->field?->type ?? '-'));
            $sheet1->setCellValue("G{$row}", "{$sTime} - {$eTime} WIB");
            $sheet1->setCellValue("H{$row}", $dur);
            $sheet1->setCellValue("I{$row}", $rate);
            $sheet1->setCellValue("J{$row}", $total);
            $sheet1->setCellValue("K{$row}", $statusLabel);

            $sheet1->getRowDimension($row)->setRowHeight(20);
            $row++;
        }

        $lastDataRow1 = max(5, $row - 1);
        if ($monthReservations->isNotEmpty()) {
            $sheet1->getStyle("A5:K{$lastDataRow1}")->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            foreach (['A', 'B', 'D', 'F', 'G', 'H', 'K'] as $centerCol) {
                $sheet1->getStyle("{$centerCol}5:{$centerCol}{$lastDataRow1}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            foreach (['C', 'E'] as $leftCol) {
                $sheet1->getStyle("{$leftCol}5:{$leftCol}{$lastDataRow1}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            }
            foreach (['I', 'J'] as $rightCol) {
                $sheet1->getStyle("{$rightCol}5:{$rightCol}{$lastDataRow1}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet1->getStyle("{$rightCol}5:{$rightCol}{$lastDataRow1}")
                    ->getNumberFormat()->setFormatCode($rupiahFormat);
            }
        }

        // Baris TOTAL KESELURUHAN Sheet 1 (Status Bayar dikosongkan)
        $totalRow1 = $row;
        $sheet1->setCellValue("A{$totalRow1}", 'TOTAL KESELURUHAN');
        $sheet1->mergeCells("A{$totalRow1}:G{$totalRow1}");
        $sheet1->setCellValue("H{$totalRow1}", $totalPaidDuration);
        $sheet1->setCellValue("I{$totalRow1}", '');
        $sheet1->setCellValue("J{$totalRow1}", $totalPaidRevenue);
        $sheet1->setCellValue("K{$totalRow1}", '');

        $sheet1->getStyle("A{$totalRow1}:K{$totalRow1}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E3A2F'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCECE4']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E3A2F']],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '1E3A2F']],
                'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                'vertical' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet1->getStyle("A{$totalRow1}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet1->getStyle("H{$totalRow1}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet1->getStyle("J{$totalRow1}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet1->getStyle("J{$totalRow1}")->getNumberFormat()->setFormatCode($rupiahFormat);
        $sheet1->getRowDimension($totalRow1)->setRowHeight(24);

        // Ringkasan 3 baris: Pendapatan Hari Ini, Bulan Ini, Tahun Ini (Lunas)
        $summaryStart1 = $totalRow1 + 2;
        $sheet1->setCellValue("A{$summaryStart1}", 'RINGKASAN PENDAPATAN LUNAS (HARI INI, BULAN INI, TAHUN INI)');
        $sheet1->mergeCells("A{$summaryStart1}:G{$summaryStart1}");
        $sheet1->setCellValue("H{$summaryStart1}", 'Jumlah Sesi');
        $sheet1->setCellValue("I{$summaryStart1}", 'Total Jam');
        $sheet1->setCellValue("J{$summaryStart1}", 'Total Pendapatan');
        $sheet1->setCellValue("K{$summaryStart1}", 'Periode');
        $sheet1->getStyle("A{$summaryStart1}:K{$summaryStart1}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B4332']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet1->getStyle("A{$summaryStart1}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet1->getRowDimension($summaryStart1)->setRowHeight(24);

        $summaryRowsData = [
            ['Pendapatan Hari Ini', $todayPaidSessions, $todayPaidHours, $todayPaidRevenue, $todayLabel],
            ['Pendapatan Bulan Ini', $monthPaidSessions, $monthPaidHours, $monthPaidRevenue, "{$selectedMonthName} {$selectedYear}"],
            ['Pendapatan Tahun Ini', $yearPaidSessions, $yearPaidHours, $yearPaidRevenue, "Tahun {$selectedYear}"],
        ];
        foreach ($summaryRowsData as $idx => $sData) {
            $rNum = $summaryStart1 + 1 + $idx;
            $sheet1->setCellValue("A{$rNum}", $sData[0]);
            $sheet1->mergeCells("A{$rNum}:G{$rNum}");
            $sheet1->setCellValue("H{$rNum}", $sData[1]);
            $sheet1->setCellValue("I{$rNum}", $sData[2]);
            $sheet1->setCellValue("J{$rNum}", $sData[3]);
            $sheet1->setCellValue("K{$rNum}", $sData[4]);

            $sheet1->getStyle("A{$rNum}:K{$rNum}")->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                ],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet1->getStyle("A{$rNum}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
            ]);
            $sheet1->getStyle("H{$rNum}:I{$rNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle("J{$rNum}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '1B4332']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            ]);
            $sheet1->getStyle("J{$rNum}")->getNumberFormat()->setFormatCode($rupiahFormat);
            $sheet1->getStyle("K{$rNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getRowDimension($rNum)->setRowHeight(21);
        }

        // Auto-size + Extra Padding (+4 karakter)
        foreach (range('A', 'K') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet1->calculateColumnWidths();
        foreach (range('A', 'K') as $col) {
            $dim = $sheet1->getColumnDimension($col);
            $w = $dim->getWidth();
            $dim->setAutoSize(false);
            $dim->setWidth(max(12, $w + 4));
        }

        // =========================================================================
        // SHEET 2: Ringkasan_Omzet
        // =========================================================================
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Ringkasan_Omzet');

        $sheet2->setCellValue('A1', 'LAPORAN REKAP RESERVASI & OMZET — SM SPORT CENTER');
        $sheet2->mergeCells('A1:E1');
        $sheet2->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '1E3A2F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet2->getRowDimension(1)->setRowHeight(24);

        $sheet2->setCellValue('A2', "Ringkasan Omzet Keseluruhan & per Lapangan • Periode: {$selectedMonthName} {$selectedYear}");
        $sheet2->mergeCells('A2:E2');
        $sheet2->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet2->getRowDimension(2)->setRowHeight(18);

        // Tabel 1 di Sheet 2: Ringkasan Pendapatan (Hari Ini, Bulan Ini, Tahun Ini)
        $summaryHeaders2 = [
            'A4' => 'Ringkasan Pendapatan (Lunas)',
            'B4' => 'Periode / Tanggal',
            'C4' => 'Jumlah Sesi Lunas',
            'D4' => 'Total Jam Terpakai',
            'E4' => 'Total Pendapatan Lunas',
        ];
        foreach ($summaryHeaders2 as $cell => $text) {
            $sheet2->setCellValue($cell, $text);
        }
        $sheet2->getStyle('A4:E4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B4332']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet2->getRowDimension(4)->setRowHeight(26);

        $periodRows2 = [
            ['Pendapatan Hari Ini', $todayLabel, $todayPaidSessions, $todayPaidHours, $todayPaidRevenue],
            ['Pendapatan Bulan Ini', "{$selectedMonthName} {$selectedYear}", $monthPaidSessions, $monthPaidHours, $monthPaidRevenue],
            ['Pendapatan Tahun Ini', "Tahun {$selectedYear}", $yearPaidSessions, $yearPaidHours, $yearPaidRevenue],
        ];
        foreach ($periodRows2 as $idx => $pData) {
            $rNum = 5 + $idx;
            $sheet2->setCellValue("A{$rNum}", $pData[0]);
            $sheet2->setCellValue("B{$rNum}", $pData[1]);
            $sheet2->setCellValue("C{$rNum}", $pData[2]);
            $sheet2->setCellValue("D{$rNum}", $pData[3]);
            $sheet2->setCellValue("E{$rNum}", $pData[4]);
            $sheet2->getRowDimension($rNum)->setRowHeight(21);
        }
        $sheet2->getStyle('A5:E7')->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet2->getStyle('A5:A7')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $sheet2->getStyle('B5:B7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet2->getStyle('C5:D7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet2->getStyle('E5:E7')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1B4332']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
        ]);
        $sheet2->getStyle('E5:E7')->getNumberFormat()->setFormatCode($rupiahFormat);

        // Tabel 2 di Sheet 2: Ringkasan Omzet per Lapangan (mulai baris 9)
        $headers2 = [
            'A9' => 'Lapangan',
            'B9' => 'Kategori',
            'C9' => 'Jumlah Sesi Lunas',
            'D9' => 'Total Jam Terpakai',
            'E9' => 'Total Pendapatan Lunas',
        ];
        foreach ($headers2 as $cell => $text) {
            $sheet2->setCellValue($cell, $text);
        }
        $sheet2->getStyle('A9:E9')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A2F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet2->getRowDimension(9)->setRowHeight(26);

        $row2 = 10;
        $sumSessions = 0;
        $sumHours = 0;
        $sumRevenue = 0.0;

        foreach ($fields as $field) {
            $paidForField = $monthReservations->filter(function ($r) use ($field) {
                return $r->field_id == $field->id && in_array(strtolower($r->status), ['confirmed', 'paid', 'lunas']);
            });

            $sessions = $paidForField->count();
            $hours = (float) $paidForField->sum('duration_hours');
            $revenue = (float) $paidForField->sum('total_price');

            $sumSessions += $sessions;
            $sumHours += $hours;
            $sumRevenue += $revenue;

            $sheet2->setCellValue("A{$row2}", $field->name);
            $sheet2->setCellValue("B{$row2}", ucfirst($field->type));
            $sheet2->setCellValue("C{$row2}", $sessions);
            $sheet2->setCellValue("D{$row2}", $hours);
            $sheet2->setCellValue("E{$row2}", $revenue);
            $sheet2->getRowDimension($row2)->setRowHeight(20);
            $row2++;
        }

        $lastDataRow2 = max(10, $row2 - 1);
        $sheet2->getStyle("A10:E{$lastDataRow2}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet2->getStyle("A10:A{$lastDataRow2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        foreach (['B', 'C', 'D'] as $centerCol) {
            $sheet2->getStyle("{$centerCol}10:{$centerCol}{$lastDataRow2}")
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $sheet2->getStyle("E10:E{$lastDataRow2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet2->getStyle("E10:E{$lastDataRow2}")->getNumberFormat()->setFormatCode($rupiahFormat);

        // Baris TOTAL KESELURUHAN Sheet 2
        $totalRow2 = $row2;
        $sheet2->setCellValue("A{$totalRow2}", 'TOTAL KESELURUHAN');
        $sheet2->mergeCells("A{$totalRow2}:B{$totalRow2}");
        $sheet2->setCellValue("C{$totalRow2}", $sumSessions);
        $sheet2->setCellValue("D{$totalRow2}", $sumHours);
        $sheet2->setCellValue("E{$totalRow2}", $sumRevenue);

        $sheet2->getStyle("A{$totalRow2}:E{$totalRow2}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1E3A2F'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCECE4']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1E3A2F']],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '1E3A2F']],
                'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                'vertical' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet2->getStyle("A{$totalRow2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet2->getStyle("C{$totalRow2}:D{$totalRow2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet2->getStyle("E{$totalRow2}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet2->getStyle("E{$totalRow2}")->getNumberFormat()->setFormatCode($rupiahFormat);
        $sheet2->getRowDimension($totalRow2)->setRowHeight(24);

        foreach (range('A', 'E') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet2->calculateColumnWidths();
        foreach (range('A', 'E') as $col) {
            $dim = $sheet2->getColumnDimension($col);
            $w = $dim->getWidth();
            $dim->setAutoSize(false);
            $dim->setWidth(max(16, $w + 4));
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Download styled 2-sheet Excel report (.xlsx) for selected period
     */
    public function exportExcel(Request $request)
    {
        $user = auth()->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Hanya admin yang dapat mengunduh laporan.');
        }

        $indoMonthsFull = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $monthParam = $request->query('month');
        $scheduleDateParam = $request->query('schedule_date');
        if ($monthParam && preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            $parsedDate = Carbon::createFromFormat('Y-m', $monthParam, 'Asia/Jakarta')->startOfMonth();
        } elseif ($scheduleDateParam && preg_match('/^\d{4}-\d{2}-\d{2}$/', $scheduleDateParam)) {
            $parsedDate = Carbon::parse($scheduleDateParam, 'Asia/Jakarta');
        } else {
            $parsedDate = Carbon::now('Asia/Jakarta');
        }

        $selectedYear = (int) $parsedDate->year;
        $selectedMonth = (int) $parsedDate->month;
        $selectedMonthName = $indoMonthsFull[$selectedMonth];

        $spreadsheet = $this->buildExportWorkbook($selectedYear, $selectedMonth, $selectedMonthName);
        $fileName = "Laporan_SM_Sport_{$selectedMonthName}_{$selectedYear}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Download PDF financial report of paid bookings for a selected date range (defaults to current month).
     */
    public function exportPdf(Request $request)
    {
        $user = auth()->user();
        if (! $user || ! $user->isAdmin()) {
            abort(403, 'Hanya admin yang dapat mengunduh laporan.');
        }

        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);

        $nowWib = Carbon::now('Asia/Jakarta');
        $startInput = $validated['start_date'] ?? null;
        $endInput = $validated['end_date'] ?? null;

        if ($startInput && $endInput) {
            $startDate = Carbon::parse($startInput, 'Asia/Jakarta')->startOfDay();
            $endDate = Carbon::parse($endInput, 'Asia/Jakarta')->endOfDay();
        } elseif ($startInput) {
            $startDate = Carbon::parse($startInput, 'Asia/Jakarta')->startOfDay();
            $endDate = $startDate->copy()->endOfMonth()->endOfDay();
        } elseif ($endInput) {
            $endDate = Carbon::parse($endInput, 'Asia/Jakarta')->endOfDay();
            $startDate = $endDate->copy()->startOfMonth()->startOfDay();
        } else {
            $startDate = $nowWib->copy()->startOfMonth()->startOfDay();
            $endDate = $nowWib->copy()->endOfMonth()->endOfDay();
        }

        if ($endDate->lt($startDate)) {
            return back()->with('error', 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.');
        }

        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();

        $paidStatuses = ['confirmed', 'paid', 'lunas'];

        $paidReservations = Reservation::with(['field', 'user', 'transaction'])
            ->whereDate('reservation_date', '>=', $startDateStr)
            ->whereDate('reservation_date', '<=', $endDateStr)
            ->whereIn(DB::raw('LOWER(status)'), $paidStatuses)
            ->orderBy('reservation_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();

        $indoMonthsFull = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $formatIndoDate = function (Carbon $dt) use ($indoMonthsFull): string {
            return $dt->day . ' ' . $indoMonthsFull[$dt->month] . ' ' . $dt->year;
        };

        $rows = $paidReservations->map(function (Reservation $r) use ($formatIndoDate) {
            $name = trim((string) ($r->customer_name ?? ''));
            if ($name !== '' && strcasecmp($name, 'admin') !== 0) {
                $customerName = ucwords(strtolower($name));
            } elseif ($r->user && ! $r->user->isAdmin() && strcasecmp($r->user->name, 'admin') !== 0) {
                $customerName = ucwords(strtolower(trim($r->user->name)));
            } else {
                $customerName = 'Pelanggan Tamu';
            }

            $playDate = Carbon::parse($r->reservation_date, 'Asia/Jakarta');
            $startTime = is_object($r->start_time) ? $r->start_time->format('H:i') : substr((string) $r->start_time, 0, 5);
            $endTime = is_object($r->end_time) ? $r->end_time->format('H:i') : substr((string) $r->end_time, 0, 5);
            $nominal = (float) ($r->total_price ?: ($r->transaction?->amount ?? 0));

            return [
                'booking_code' => $r->code,
                'customer_name' => $customerName,
                'field_name' => $r->field?->name ?? '-',
                'play_date' => $formatIndoDate($playDate),
                'play_time' => "{$startTime} - {$endTime} WIB",
                'duration_hours' => (float) ($r->duration_hours ?: 1),
                'payment_method' => strtoupper((string) ($r->transaction?->payment_method ?: ($r->payment_method ?: 'Tunai/Transfer'))),
                'nominal' => $nominal,
            ];
        });

        $totalRevenue = (float) $rows->sum('nominal');
        $totalHours = (float) $rows->sum('duration_hours');
        $totalBookings = $rows->count();

        $periodLabel = ($startDateStr === $endDateStr)
            ? $formatIndoDate($startDate)
            : $formatIndoDate($startDate) . ' s/d ' . $formatIndoDate($endDate);

        $venueSettings = Setting::getAllSettings();
        $printedAt = $formatIndoDate($nowWib) . ', ' . $nowWib->format('H:i') . ' WIB';
        $printedBy = $user->name;

        $pdf = Pdf::loadView('admin.reports.financial_pdf', compact(
            'rows',
            'totalRevenue',
            'totalHours',
            'totalBookings',
            'periodLabel',
            'venueSettings',
            'printedAt',
            'printedBy'
        ))->setPaper('a4', 'portrait');

        $fileName = "Laporan_Keuangan_SM_Sport_{$startDateStr}_sd_{$endDateStr}.pdf";

        if ((string) $request->query('inline', '0') === '1') {
            return $pdf->stream($fileName);
        }

        return $pdf->download($fileName);
    }
}
