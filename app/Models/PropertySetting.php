<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PropertySetting extends Model
{
    public const DEFAULT_CITY = 'Padang';

    public const DEFAULT_PROVINCE = 'Sumatera Barat';

    public const DEFAULT_LATITUDE = -0.9471;

    public const DEFAULT_LONGITUDE = 100.4172;

    protected $fillable = [
        'identifier',
        'property_name',
        'property_city',
        'property_province',
        'property_latitude',
        'property_longitude',
        'address',
        'contact_email',
        'contact_phone',
        'policy',
        'user_cancellation_refund_percent',
        'disaster_refund_percent',
        'max_reschedule_shift_days',
        'public_action_link_hours',
        'disaster_mode_active',
        'disaster_mode_confirmed_at',
        'disaster_mode_confirmed_by',
        'property_access_reopened',
        'active_bmkg_alerts',
        'bmkg_status',
        'bmkg_error',
    ];

    protected function casts(): array
    {
        return [
            'property_latitude' => 'float',
            'property_longitude' => 'float',
            'user_cancellation_refund_percent' => 'integer',
            'disaster_refund_percent' => 'integer',
            'max_reschedule_shift_days' => 'integer',
            'public_action_link_hours' => 'integer',
            'disaster_mode_active' => 'boolean',
            'disaster_mode_confirmed_at' => 'datetime',
            'property_access_reopened' => 'boolean',
            'active_bmkg_alerts' => 'array',
            'bmkg_checked_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['identifier' => 'property'],
            [
                'property_name' => config('app.name'),
                'property_city' => self::DEFAULT_CITY,
                'property_province' => self::DEFAULT_PROVINCE,
                'property_latitude' => self::DEFAULT_LATITUDE,
                'property_longitude' => self::DEFAULT_LONGITUDE,
            ],
        );
    }

    /**
     * @return array{property_name: string, city: string, province: string, latitude: float, longitude: float, label: string}
     */
    public function resolvedLocation(): array
    {
        $province = trim((string) ($this->property_province ?: self::DEFAULT_PROVINCE));
        $city = trim((string) ($this->property_city ?: ($province === self::DEFAULT_PROVINCE ? self::DEFAULT_CITY : $province)));

        if ($this->property_latitude !== null && $this->property_longitude !== null) {
            $latitude = (float) $this->property_latitude;
            $longitude = (float) $this->property_longitude;
        } else {
            [$latitude, $longitude] = self::coordinatesFromCities($city, $province)
                ?? [self::DEFAULT_LATITUDE, self::DEFAULT_LONGITUDE];
        }

        return [
            'property_name' => (string) ($this->property_name ?: config('app.name')),
            'city' => $city,
            'province' => $province,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'label' => Str::lower($city) === Str::lower($province) ? $city : $city.', '.$province,
        ];
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    private static function coordinatesFromCities(string $city, string $province): ?array
    {
        $normalizeCity = fn (string $value): string => trim(
            preg_replace('/^(kota|kabupaten|kab\.?)\s+(administrasi\s+)?/i', '', Str::lower(trim($value))) ?? $value
        );
        $normalizedProvince = Str::lower(trim($province));
        $normalizedCity = $normalizeCity($city);
        $provinceMatches = function (string $candidateProvince) use ($normalizedProvince): bool {
            if ($normalizedProvince === '' || $candidateProvince === '') {
                return false;
            }

            $candidateProvince = Str::lower($candidateProvince);

            return str_contains($candidateProvince, $normalizedProvince)
                || str_contains($normalizedProvince, $candidateProvince);
        };

        $cities = config('indonesia_cities', []);

        foreach ($cities as $entry) {
            if ($normalizeCity((string) $entry['name']) === $normalizedCity
                && $provinceMatches((string) $entry['province'])) {
                return [(float) $entry['lat'], (float) $entry['lng']];
            }
        }

        foreach ($cities as $entry) {
            if ($provinceMatches((string) $entry['province'])) {
                return [(float) $entry['lat'], (float) $entry['lng']];
            }
        }

        foreach ($cities as $entry) {
            if ($normalizeCity((string) $entry['name']) === $normalizedCity) {
                return [(float) $entry['lat'], (float) $entry['lng']];
            }
        }

        return null;
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disaster_mode_confirmed_by');
    }
}
