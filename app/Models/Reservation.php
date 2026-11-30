<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
        'cancelled_at' => 'datetime',
    ];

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
     * Get payment deadline Carbon instance for pending reservations
     */
    public function getPaymentDeadlineAttribute(): ?Carbon
    {
        if (! $this->created_at) {
            return null;
        }
        $minutes = max(5, (int) Setting::getValue('payment_expiry_minutes', 60));
        return $this->created_at->copy()->timezone('Asia/Jakarta')->addMinutes($minutes);
    }

    /**
     * Auto-expire stale pending reservations that exceeded payment expiry minutes
     */
    public static function expireStalePending(): int
    {
        $minutes = max(5, (int) Setting::getValue('payment_expiry_minutes', 60));
        $cutoff = Carbon::now()->subMinutes($minutes);

        $stale = self::with('transaction')
            ->where('status', 'pending')
            ->where('created_at', '<', $cutoff)
            ->get();

        $count = 0;
        foreach ($stale as $res) {
            $res->status = 'cancelled';
            $res->cancelled_at = Carbon::now('Asia/Jakarta');
            $res->cancellation_reason = "Kedaluwarsa otomatis (melewati batas waktu pembayaran {$minutes} menit).";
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
