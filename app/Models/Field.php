<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Field extends Model
{
    use HasFactory;

    protected $table = 'fields';

    protected $fillable = [
        'name',
        'type',
        'capacity',
        'price_per_hour',
        'status',
        'description',
    ];

    /**
     * Get all reservations for this field
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Get all active reservations
     */
    public function activeReservations(): HasMany
    {
        return $this->hasMany(Reservation::class)
            ->whereIn('status', ['paid', 'lunas', 'confirmed', 'dp']);
    }

    /**
     * Get a representative vector image URL for this field from local assets.
     */
    public function getImageUrlAttribute(): string
    {
        $type = strtolower($this->type ?? '');
        $name = strtolower($this->name ?? '');

        if (str_contains($type, 'badminton') || str_contains($name, 'badminton')) {
            return 'images/badminton.svg';
        }

        return 'images/futsal.svg';
    }

    /**
     * Get a distinct photo path from public/images/ for field cards.
     */
    public function getPhotoUrlAttribute(): string
    {
        $type = strtolower($this->type ?? '');
        $name = strtolower($this->name ?? '');
        $description = strtolower($this->description ?? '');

        if (str_contains($type, 'badminton') || str_contains($name, 'badminton')) {
            return 'images/badminton-arena.jpg';
        }

        if (str_contains($name, '2') || str_contains($description, 'sintetis')) {
            return 'images/futsal-sintetis.jpg';
        }

        return 'images/futsal-arena.jpg';
    }

    /**
     * Get elegant gradient background style according to field type:
     * Hijau emerald untuk Futsal, biru cyan untuk Badminton.
     */
    public function getGradientStyleAttribute(): string
    {
        $type = strtolower($this->type ?? '');
        $name = strtolower($this->name ?? '');

        if (str_contains($type, 'badminton') || str_contains($name, 'badminton')) {
            return 'linear-gradient(135deg, #0c4a6e 0%, #0284c7 50%, #06b6d4 100%)';
        }

        return 'linear-gradient(135deg, #064e3b 0%, #059669 50%, #10b981 100%)';
    }

    /**
     * Check if field is available at specific time
     */
    public function isAvailable(\DateTime $startTime, \DateTime $endTime, ?int $excludeReservationId = null): bool
    {
        $query = $this->reservations()
            ->whereIn('status', ['paid', 'lunas', 'confirmed', 'dp'])
            ->whereDate('reservation_date', $startTime->format('Y-m-d'))
            ->where(function ($q) use ($startTime, $endTime) {
                $q->whereBetween('start_time', [$startTime->format('H:i:s'), $endTime->format('H:i:s')])
                    ->orWhereBetween('end_time', [$startTime->format('H:i:s'), $endTime->format('H:i:s')])
                    ->orWhere(function ($q2) use ($startTime, $endTime) {
                        $q2->where('start_time', '<=', $startTime->format('H:i:s'))
                            ->where('end_time', '>=', $endTime->format('H:i:s'));
                    });
            });

        if ($excludeReservationId) {
            $query->where('id', '!=', $excludeReservationId);
        }

        return $query->count() === 0;
    }

    /**
     * Get hourly rate for a specific date and hour (supports Peak Hour & Weekend surcharge).
     */
    public function getHourlyRate(string $dateStr, int $hour): float
    {
        $base = (float) $this->price_per_hour;
        $peakHourStart = (int) Setting::getValue('peak_hour_start', 18);
        $isFutsal = str_contains(strtolower($this->type ?? ''), 'futsal');
        $peakSurcharge = $isFutsal
            ? (float) Setting::getValue('futsal_peak_surcharge', 0)
            : (float) Setting::getValue('badminton_peak_surcharge', 0);

        $weekendSurcharge = (float) Setting::getValue('weekend_surcharge', 0);
        $dayOfWeek = \Carbon\Carbon::parse($dateStr, 'Asia/Jakarta')->dayOfWeek;
        $isWeekend = ($dayOfWeek === 0 || $dayOfWeek === 6);

        $rate = $base;
        if ($hour >= $peakHourStart && $peakSurcharge > 0) {
            $rate += $peakSurcharge;
        }
        if ($isWeekend && $weekendSurcharge > 0) {
            $rate += $weekendSurcharge;
        }

        return $rate;
    }

    /**
     * Calculate dynamic total price across exact minutes between start and end time.
     */
    public function calculateDynamicPrice(string $dateStr, string $startTimeStr, string $endTimeStr): float
    {
        $start = \Carbon\Carbon::parse($dateStr . ' ' . substr($startTimeStr, 0, 8), 'Asia/Jakarta');
        $end = \Carbon\Carbon::parse($dateStr . ' ' . substr($endTimeStr, 0, 8), 'Asia/Jakarta');

        if ($end->lessThanOrEqualTo($start)) {
            return (float) $this->price_per_hour;
        }

        $total = 0.0;
        $cursor = $start->copy();

        while ($cursor->lt($end)) {
            $hour = (int) $cursor->format('H');
            $nextHourBoundary = $cursor->copy()->startOfHour()->addHour();
            $segmentEnd = $end->lt($nextHourBoundary) ? $end->copy() : $nextHourBoundary;
            $minutesInBand = $cursor->diffInMinutes($segmentEnd);

            $total += ($minutesInBand / 60) * $this->getHourlyRate($dateStr, $hour);
            $cursor = $segmentEnd;
        }

        return (float) round($total);
    }
}
