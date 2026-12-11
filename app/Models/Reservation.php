<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\Request;

class Reservation extends Model
{
    use HasFactory;

    protected $table = 'reservations';

    protected $fillable = [
        'user_id',
        'field_id',
        'reservation_date',
        'start_time',
        'end_time',
        'duration_hours',
        'total_price',
        'status',
        'payment_method',
        'payment_proof',
        'wa_confirmed_at',
        'booking_code',
        'customer_name',
        'customer_phone',
        'notes',
        'cancellation_reason',
        'cancelled_at',
    ];

    /**
     * Get human-readable booking code
     */
    public function getCodeAttribute(): string
    {
        if (! empty($this->booking_code)) {
            return $this->booking_code;
        }

        return 'RSV-' . str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }

    protected $casts = [
        'reservation_date' => 'date',
        'start_time' => 'datetime:H:i:s',
        'end_time' => 'datetime:H:i:s',
        'duration_hours' => 'float',
        'total_price' => 'float',
        'wa_confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    /**
     * Determine whether an actor (admin, owner, or guest with matching booking code/session) can access or mutate this reservation.
     */
    public function allowsActor(Request $request, ?User $user = null): bool
    {
        if ($user && ($user->isAdmin() || $user->id === $this->user_id)) {
            return true;
        }

        $bookingCode = trim((string) $this->booking_code);
        if ($bookingCode === '') {
            return false;
        }

        $codeParam = trim((string) $request->input('code', $request->query('code', '')));
        if ($codeParam !== '' && hash_equals(strtoupper($bookingCode), strtoupper($codeParam))) {
            return true;
        }

        $sessionCode = trim((string) session('last_booking_code', ''));
        if ($sessionCode !== '' && hash_equals(strtoupper($bookingCode), strtoupper($sessionCode))) {
            return true;
        }

        return false;
    }

    /**
     * Get the user that made the reservation
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the field being reserved
     */
    public function field(): BelongsTo
    {
        return $this->belongsTo(Field::class);
    }

    /**
     * Get the transaction associated with this reservation
     */
    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    /**
     * Calculate duration in hours (supports decimal e.g. 1.5 hours for 90 mins)
     */
    public function calculateDuration(): float
    {
        $startDate = $this->normalizeTimeValue($this->start_time);
        $endDate = $this->normalizeTimeValue($this->end_time);

        if (! $startDate || ! $endDate) {
            return 0.0;
        }

        if ($endDate->lessThan($startDate)) {
            $endDate = $endDate->copy()->addDay();
        }

        $minutes = $startDate->diffInMinutes($endDate, false);

        return (float) max(0, round($minutes / 60, 2));
    }

    /**
     * Clean formatted duration e.g. "1.5" or "2"
     */
    public function getFormattedDurationAttribute(): string
    {
        $val = (float) ($this->duration_hours ?? $this->calculateDuration());
        return rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.');
    }

    protected function normalizeTimeValue($value): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }

        if (is_string($value)) {
            try {
                // Try a flexible parse first
                return Carbon::parse($value);
            } catch (\Exception $e) {
                // Fallback to strict formats
                foreach (['H:i:s', 'H:i'] as $format) {
                    try {
                        $parsed = Carbon::createFromFormat($format, $value);
                        if ($parsed instanceof Carbon) {
                            return $parsed;
                        }
                    } catch (\Exception $e) {
                        // continue
                    }
                }
            }
        }

        return null;
    }

    /**
     * Calculate total price based on duration, date, and dynamic field pricing
     */
    public function calculateTotalPrice(): float
    {
        if ($this->field && $this->reservation_date && $this->start_time && $this->end_time) {
            $dateStr = \Carbon\Carbon::parse($this->reservation_date)->toDateString();
            $sStr = is_object($this->start_time) ? $this->start_time->format('H:i:s') : $this->start_time;
            $eStr = is_object($this->end_time) ? $this->end_time->format('H:i:s') : $this->end_time;
            return $this->field->calculateDynamicPrice($dateStr, $sStr, $eStr);
        }

        $duration = $this->duration_hours ?? $this->calculateDuration();
        return $duration * ($this->field?->price_per_hour ?? 0);
    }

    /**
     * Determine whether the reservation's scheduled start or end time has already passed in Asia/Jakarta.
     */
    public function isPastSchedule(): bool
    {
        if (! $this->reservation_date || ! $this->start_time) {
            return false;
        }

        $nowWib = Carbon::now('Asia/Jakarta');
        $dateStr = Carbon::parse($this->reservation_date, 'Asia/Jakarta')->toDateString();
        $startStr = is_object($this->start_time) ? $this->start_time->format('H:i:s') : (string) $this->start_time;
        $endStr = $this->end_time
            ? (is_object($this->end_time) ? $this->end_time->format('H:i:s') : (string) $this->end_time)
            : $startStr;

        $startCarbon = Carbon::parse($dateStr . ' ' . substr($startStr, 0, 8), 'Asia/Jakarta');
        $endCarbon = Carbon::parse($dateStr . ' ' . substr($endStr, 0, 8), 'Asia/Jakarta');
        if ($endCarbon->lt($startCarbon)) {
            $endCarbon->addDay();
        }

        return $startCarbon->lte($nowWib) || $endCarbon->lte($nowWib);
    }

    /**
     * Determine whether the reservation schedule can still be rescheduled or cancelled.
     */
    public function canBeRescheduled(): bool
    {
        return ! $this->isPastSchedule();
    }

    /**
     * Get payment deadline Carbon instance for pending reservations
     */
    public function getPaymentDeadlineAttribute(): ?Carbon
    {
        if (! $this->created_at) {
            return null;
        }
        $minutes = empty($this->wa_confirmed_at)
            ? 10
            : max(5, (int) Setting::getValue('payment_expiry_minutes', 60));
        return $this->created_at->copy()->timezone('Asia/Jakarta')->addMinutes($minutes);
    }

    /**
     * Normalize customer WhatsApp number into international 62... format for wa.me links.
     */
    public function getNormalizedWhatsappAttribute(): ?string
    {
        $phone = trim((string) ($this->customer_phone ?? ''));
        if ($phone === '' || $phone === '-') {
            $phone = ($this->user && ! $this->user->isAdmin()) ? trim((string) ($this->user->phone ?? '')) : '';
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (! $digits || strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '620')) {
            return '62' . substr($digits, 3);
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Build a prefilled wa.me link for admin follow-up containing booking details.
     */
    public function getAdminWhatsappUrlAttribute(): ?string
    {
        $waNumber = $this->normalized_whatsapp;
        if (! $waNumber) {
            return null;
        }

        $cName = trim((string) ($this->customer_name ?? ''));
        if ($cName === '' || strcasecmp($cName, 'admin') === 0) {
            $cName = ($this->user && ! $this->user->isAdmin() && strcasecmp((string) $this->user->name, 'admin') !== 0)
                ? $this->user->name
                : 'Pelanggan';
        }

        $indoDaysShort = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $indoMonthsShort = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $rDate = Carbon::parse($this->reservation_date);
        $dateStr = $indoDaysShort[$rDate->dayOfWeek] . ', ' . $rDate->day . ' ' . $indoMonthsShort[$rDate->month] . ' ' . $rDate->year;
        $timeStr = Carbon::parse($this->start_time)->format('H:i') . ' - ' . Carbon::parse($this->end_time)->format('H:i') . ' WIB';
        $fieldName = $this->field?->name ?? 'Lapangan';
        $totalStr = 'Rp ' . number_format((float) $this->total_price, 0, ',', '.');

        $message = "Halo {$cName}, kami dari Admin SM Sport Center menginformasikan rincian pesanan Anda:\n"
            . "- Kode Booking: {$this->code}\n"
            . "- Lapangan: {$fieldName}\n"
            . "- Jadwal Main: {$dateStr}, {$timeStr}\n"
            . "- Total Tagihan: {$totalStr}\n"
            . 'Terima kasih.';

        return "https://wa.me/{$waNumber}?text=" . rawurlencode($message);
    }

    /**
     * Find an overlapping reservation for a field on a given date with row lock.
     */
    public static function findOverlappingForField(
        int $fieldId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $ignoreReservationId = null,
        bool $onlySlotLocking = false
    ): ?self {
        $query = self::where('field_id', $fieldId)
            ->whereDate('reservation_date', $date)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        if ($ignoreReservationId !== null) {
            $query->where('id', '!=', $ignoreReservationId);
        }

        if ($onlySlotLocking) {
            $query->locksSlot();
        } else {
            $query->where('status', '!=', 'cancelled');
        }

        return $query->orderBy('start_time', 'asc')->lockForUpdate()->first();
    }

    /**
     * Scope reservations that actively lock a schedule slot:
     * - confirmed / paid / lunas / dp always lock
     * - pending locks only if wa_confirmed_at is set OR within 10-minute draft hold
     */
    public function scopeLocksSlot($query)
    {
        $draftCutoff = Carbon::now()->subMinutes(10);

        return $query->where(function ($q) use ($draftCutoff) {
            $q->whereIn('status', ['paid', 'lunas', 'confirmed', 'dp'])
                ->orWhere(function ($p) use ($draftCutoff) {
                    $p->where('status', 'pending')
                        ->where(function ($sub) use ($draftCutoff) {
                            $sub->whereNotNull('wa_confirmed_at')
                                ->orWhere('created_at', '>=', $draftCutoff);
                        });
                });
        });
    }

    /**
     * Auto-expire stale pending reservations that exceeded payment expiry minutes
     * or abandoned drafts without WhatsApp confirmation after 10 minutes.
     */
    public static function expireStalePending(): int
    {
        $minutes = max(5, (int) Setting::getValue('payment_expiry_minutes', 60));
        $cutoff = Carbon::now()->subMinutes($minutes);
        $draftCutoff = Carbon::now()->subMinutes(10);

        $stale = self::with('transaction')
            ->where('status', 'pending')
            ->where(function ($q) use ($cutoff, $draftCutoff) {
                $q->where('created_at', '<', $cutoff)
                    ->orWhere(function ($draft) use ($draftCutoff) {
                        $draft->whereNull('wa_confirmed_at')
                            ->where('created_at', '<', $draftCutoff);
                    });
            })
            ->get();

        $count = 0;
        foreach ($stale as $res) {
            $isDraft = empty($res->wa_confirmed_at);
            $res->status = 'cancelled';
            $res->cancelled_at = Carbon::now('Asia/Jakarta');
            $res->cancellation_reason = $isDraft
                ? 'Draft pemesanan kedaluwarsa otomatis (belum konfirmasi via WhatsApp dalam 10 menit).'
                : "Kedaluwarsa otomatis (melewati batas waktu pembayaran {$minutes} menit).";
            $res->save();

            if ($res->transaction && ! in_array(strtolower($res->transaction->status), ['paid', 'completed'])) {
                $res->transaction->status = 'cancelled';
                $res->transaction->save();
            }
            $count++;
        }

        return $count;
    }

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            if ($model->isDirty('start_time') || $model->isDirty('end_time')) {
                $model->duration_hours = $model->calculateDuration();
                $model->total_price = $model->calculateTotalPrice();
            }
        });
    }
}
