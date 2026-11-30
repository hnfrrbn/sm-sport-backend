<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function defaults(): array
    {
        return [
            'venue_name' => 'SM Sport Center',
            'venue_address' => 'Jati Padang, RT/RW 006/003, Pasar Minggu, Jakarta Selatan',
            'venue_short_address' => 'Jati Padang, Pasar Minggu, Jakarta Selatan',
            'venue_hours' => '08:00 - 23:00 WIB',
            'admin_whatsapp' => '6281384665386',
            'admin_whatsapp_display' => '0813-8466-5386',
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query=Jati+Padang+Pasar+Minggu+Jakarta+Selatan',
            'payment_expiry_minutes' => '60',
            'peak_hour_start' => '18',
            'futsal_peak_surcharge' => '0',
            'badminton_peak_surcharge' => '0',
            'weekend_surcharge' => '0',
        ];
    }

    public static function getAllSettings(): array
    {
        $defaults = self::defaults();

        try {
            if (! Schema::hasTable('settings')) {
                return $defaults;
            }

            $stored = Cache::remember('sm_sport_settings', 300, function () {
                return self::pluck('value', 'key')->toArray();
            });

            return array_merge($defaults, array_filter($stored, fn ($v) => $v !== null && $v !== ''));
        } catch (\Throwable $e) {
            return $defaults;
        }
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = self::getAllSettings();
        return $all[$key] ?? $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        Cache::forget('sm_sport_settings');
    }
}
