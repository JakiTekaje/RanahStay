<?php

namespace App\Services;

use App\Models\PropertySetting;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class LiveRiskDataService
{
    private const WEATHER_URL = 'https://api.open-meteo.com/v1/forecast';

    public function __construct(
        private BmkgWeatherAlertMonitor $alertMonitor,
        private WeatherRiskAssessor $riskAssessor,
    ) {}

    /**
     * @return array{
     *     location: string,
     *     property_name: string,
     *     property_city: string,
     *     property_province: string,
     *     property_latitude: float,
     *     property_longitude: float,
     *     risk: array{level: string, description: string, score: int, alert_count: int, source_available: bool, last_updated: ?string},
     *     weather: array{
     *         available: bool,
     *         condition: ?string,
     *         icon: ?string,
     *         temperature: ?float,
     *         humidity: ?int,
     *         wind_speed: ?float,
     *         precipitation: ?float,
     *         weather_code: ?int,
     *         updated_at: ?string,
     *         timezone: ?string,
     *         source: string,
     *         location: string,
     *         tomorrow: ?array{date: string, condition: string, icon: string, temperature_min: float, temperature_max: float, precipitation_probability: ?int}
     *     },
     *     warning: array{title: string, message: string, level: string},
     *     alerts: array<int, array{title: string, description: string, published_at: string}>,
     *     recommendations: array<int, array{id: int, title: string, description: string, category: string, priority: string}>,
     *     notifications: array<int, array{id: int, title: string, message: string, time: string, type: string, unread: bool}>,
     *     bmkg_status: string,
     *     bmkg_error: ?string,
     *     checked_at: ?string,
     *     disaster_mode_active: bool,
     *     property_province: string
     * }
     */
    public function snapshot(): array
    {
        $settings = PropertySetting::current();
        $location = $settings->resolvedLocation();
        $bmkgStatus = $this->alertMonitor->refresh();
        $alerts = $bmkgStatus['alerts'];
        $sourceAvailable = $bmkgStatus['status'] === 'available';
        $alertCount = $sourceAvailable ? count($alerts) : 0;
        $weather = $this->weatherFor($location['latitude'], $location['longitude'], $location['label']);
        $assessment = $this->riskAssessor->assess(
            $this->currentForAssessor($weather),
            $alertCount,
            $sourceAvailable,
        );

        if (! $sourceAvailable) {
            $warning = [
                'title' => 'Status peringatan BMKG tidak tersedia',
                'message' => $bmkgStatus['error'] ?? 'Informasi peringatan belum dapat diperbarui.',
                'level' => 'warning',
            ];
        } elseif ($alertCount > 0) {
            $warning = [
                'title' => $alerts[0]['title'],
                'message' => $alerts[0]['description'] ?: 'Periksa peringatan aktif BMKG dan pantau pembaruan berikutnya.',
                'level' => 'warning',
            ];
        } else {
            $warning = [
                'title' => 'Tidak ada peringatan BMKG aktif',
                'message' => 'Tetap periksa prakiraan cuaca dan informasi resmi sebelum bepergian.',
                'level' => 'info',
            ];
        }

        $weather = array_merge($weather, [
            'source' => 'Open-Meteo',
            'location' => $location['label'],
        ]);

        return [
            'location' => $location['label'],
            'property_name' => $location['property_name'],
            'property_city' => $location['city'],
            'property_province' => $location['province'],
            'property_latitude' => $location['latitude'],
            'property_longitude' => $location['longitude'],
            'risk' => [
                'level' => $assessment['level'],
                'description' => $assessment['description'],
                'score' => $assessment['score'],
                'alert_count' => $alertCount,
                'source_available' => $sourceAvailable,
                'last_updated' => $weather['updated_at'] ?? $bmkgStatus['checked_at'],
            ],
            'weather' => $weather,
            'warning' => $warning,
            'alerts' => $alerts,
            'recommendations' => $this->buildRecommendations($location, $weather, $bmkgStatus),
            'notifications' => $this->buildNotifications($location, $weather, $assessment, $bmkgStatus),
            'bmkg_status' => $bmkgStatus['status'],
            'bmkg_error' => $bmkgStatus['error'],
            'checked_at' => $bmkgStatus['checked_at'],
            'disaster_mode_active' => $bmkgStatus['disaster_mode_active'],
            'property_province' => $location['province'],
        ];
    }

    /**
     * @return array{
     *     location: string,
     *     province: string,
     *     city: string,
     *     property_name: string,
     *     center: array{lat: float, lng: float},
     *     points: array<int, array<string, mixed>>,
     *     bmkg_status: string,
     *     bmkg_alerts: array<int, array{title: string, description: string, published_at: string}>,
     *     checked_at: ?string,
     *     generated_at: string
     * }
     */
    public function mapSnapshot(): array
    {
        $settings = PropertySetting::current();
        $location = $settings->resolvedLocation();
        $bmkgStatus = $this->alertMonitor->refresh();
        $sourceAvailable = $bmkgStatus['status'] === 'available';
        $alertCount = $sourceAvailable ? count($bmkgStatus['alerts']) : 0;

        $propertyWeather = $this->weatherFor($location['latitude'], $location['longitude'], $location['label']);
        $propertyAssessment = $this->riskAssessor->assess(
            $this->currentForAssessor($propertyWeather),
            $alertCount,
            $sourceAvailable,
        );

        $points = [[
            'id' => 'property',
            'name' => $location['property_name'].' ('.$location['city'].')',
            'capital' => $location['city'],
            'category' => 'Penginapan',
            'province' => $location['province'],
            'lat' => $location['latitude'],
            'lng' => $location['longitude'],
            'is_property' => true,
            'distance_km' => 0.0,
            'riskLevel' => $propertyAssessment['level'],
            'riskScore' => $propertyAssessment['score'],
            'description' => $propertyAssessment['description'],
            'weather' => $this->formatWeatherForMap($propertyWeather),
        ]];

        $nearbyCities = collect(config('indonesia_cities', []))
            ->map(function (array $city) use ($location): array {
                $city['distance_km'] = $this->distanceKm(
                    $location['latitude'],
                    $location['longitude'],
                    (float) $city['lat'],
                    (float) $city['lng'],
                );

                return $city;
            })
            ->filter(fn (array $city): bool => $city['distance_km'] > 15)
            ->sortBy('distance_km')
            ->take(6)
            ->values();

        foreach ($nearbyCities as $index => $city) {
            $weather = $this->weatherFor((float) $city['lat'], (float) $city['lng'], $city['category'].' '.$city['name']);
            $assessment = $this->riskAssessor->assess($this->currentForAssessor($weather), 0, true);

            $points[] = [
                'id' => 'city-'.($index + 1),
                'name' => $city['category'].' '.$city['name'],
                'capital' => $city['name'],
                'category' => $city['category'],
                'province' => $city['province'],
                'lat' => (float) $city['lat'],
                'lng' => (float) $city['lng'],
                'is_property' => false,
                'distance_km' => round((float) $city['distance_km'], 1),
                'riskLevel' => $assessment['level'],
                'riskScore' => $assessment['score'],
                'description' => $assessment['description'],
                'weather' => $this->formatWeatherForMap($weather),
            ];
        }

        return [
            'location' => $location['label'],
            'province' => $location['province'],
            'city' => $location['city'],
            'property_name' => $location['property_name'],
            'center' => [
                'lat' => $location['latitude'],
                'lng' => $location['longitude'],
            ],
            'points' => $points,
            'bmkg_status' => $bmkgStatus['status'],
            'bmkg_alerts' => $bmkgStatus['alerts'],
            'checked_at' => $bmkgStatus['checked_at'],
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array{
     *     available: bool,
     *     condition: ?string,
     *     icon: ?string,
     *     temperature: ?float,
     *     humidity: ?int,
     *     wind_speed: ?float,
     *     precipitation: ?float,
     *     weather_code: ?int,
     *     updated_at: ?string,
     *     timezone: ?string,
     *     tomorrow: ?array{date: string, condition: string, icon: string, temperature_min: float, temperature_max: float, precipitation_probability: ?int}
     * }
     */
    private function weatherFor(float $latitude, float $longitude, string $locationLabel): array
    {
        $cacheKey = 'weather.open-meteo.'.Str::slug($locationLabel).'-'.substr(md5($latitude.'|'.$longitude), 0, 6);

        try {
            return Cache::remember(
                $cacheKey,
                now()->addMinutes(15),
                fn (): array => $this->fetchWeatherForecast($latitude, $longitude),
            );
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            Log::warning('Unable to retrieve Open-Meteo weather data.', [
                'location' => $locationLabel,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'exception' => $exception,
            ]);

            return [
                'available' => false,
                'condition' => null,
                'icon' => null,
                'temperature' => null,
                'humidity' => null,
                'wind_speed' => null,
                'precipitation' => null,
                'weather_code' => null,
                'updated_at' => null,
                'timezone' => null,
                'tomorrow' => null,
            ];
        }
    }

    /**
     * @return array{
     *     available: bool,
     *     condition: string,
     *     icon: string,
     *     temperature: float,
     *     humidity: int,
     *     wind_speed: float,
     *     precipitation: float,
     *     weather_code: int,
     *     updated_at: string,
     *     timezone: string,
     *     tomorrow: ?array{date: string, condition: string, icon: string, temperature_min: float, temperature_max: float, precipitation_probability: ?int}
     * }
     */
    private function fetchWeatherForecast(float $latitude, float $longitude): array
    {
        $response = Http::acceptJson()
            ->connectTimeout(3)
            ->timeout(8)
            ->get(self::WEATHER_URL, [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,relative_humidity_2m,precipitation,weather_code,wind_speed_10m',
                'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
                'timezone' => 'auto',
                'forecast_days' => 2,
            ])
            ->throw();

        $data = $response->json();
        $current = $data['current'] ?? null;

        if (! is_array($current)
            || ! isset(
                $current['temperature_2m'],
                $current['relative_humidity_2m'],
                $current['weather_code'],
                $current['wind_speed_10m'],
            )) {
            throw new RuntimeException('Open-Meteo returned an incomplete current weather response.');
        }

        $timezone = $this->resolveTimezone($data['timezone'] ?? null);
        $daily = $data['daily'] ?? [];
        $tomorrow = $this->tomorrowForecast(is_array($daily) ? $daily : [], $timezone);
        $weather = $this->riskAssessor->describeCode((int) $current['weather_code']);

        return [
            'available' => true,
            'condition' => $weather['condition'],
            'icon' => $weather['icon'],
            'temperature' => (float) $current['temperature_2m'],
            'humidity' => (int) $current['relative_humidity_2m'],
            'wind_speed' => (float) $current['wind_speed_10m'],
            'precipitation' => is_numeric($current['precipitation'] ?? null) ? (float) $current['precipitation'] : 0.0,
            'weather_code' => (int) $current['weather_code'],
            'updated_at' => now()->toIso8601String(),
            'timezone' => $timezone,
            'tomorrow' => $tomorrow,
        ];
    }

    private function resolveTimezone(mixed $timezone): string
    {
        return is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true)
            ? $timezone
            : 'Asia/Jakarta';
    }

    /**
     * @param  array<string, mixed>  $daily
     * @return array{date: string, condition: string, icon: string, temperature_min: float, temperature_max: float, precipitation_probability: ?int}|null
     */
    private function tomorrowForecast(array $daily, string $timezone): ?array
    {
        $dates = $daily['time'] ?? [];
        $tomorrowDate = now($timezone)->addDay()->toDateString();
        $index = is_array($dates) ? array_search($tomorrowDate, $dates, true) : false;

        if ($index === false
            || ! isset(
                $daily['weather_code'][$index],
                $daily['temperature_2m_min'][$index],
                $daily['temperature_2m_max'][$index],
            )) {
            return null;
        }

        $weather = $this->riskAssessor->describeCode((int) $daily['weather_code'][$index]);
        $precipitationProbability = $daily['precipitation_probability_max'][$index] ?? null;

        return [
            'date' => $tomorrowDate,
            'condition' => $weather['condition'],
            'icon' => $weather['icon'],
            'temperature_min' => (float) $daily['temperature_2m_min'][$index],
            'temperature_max' => (float) $daily['temperature_2m_max'][$index],
            'precipitation_probability' => is_numeric($precipitationProbability)
                ? (int) $precipitationProbability
                : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $weather
     * @return array<string, mixed>|null
     */
    private function currentForAssessor(array $weather): ?array
    {
        if (! ($weather['available'] ?? false)) {
            return null;
        }

        return [
            'weather_code' => $weather['weather_code'] ?? null,
            'condition' => $weather['condition'] ?? null,
            'precipitation' => $weather['precipitation'] ?? 0,
            'wind_speed_10m' => $weather['wind_speed'] ?? 0,
            'relative_humidity_2m' => $weather['humidity'] ?? 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $weather
     * @return array<string, mixed>
     */
    private function formatWeatherForMap(array $weather): array
    {
        return [
            'available' => (bool) ($weather['available'] ?? false),
            'condition' => $weather['condition'] ?? null,
            'icon' => $weather['icon'] ?? null,
            'temperature' => $weather['temperature'] ?? null,
            'humidity' => $weather['humidity'] ?? null,
            'precipitation' => $weather['precipitation'] ?? null,
            'wind_speed' => $weather['wind_speed'] ?? null,
            'weather_code' => $weather['weather_code'] ?? null,
            'updated_at' => $weather['updated_at'] ?? null,
            'timezone' => $weather['timezone'] ?? null,
            'source' => 'Open-Meteo',
        ];
    }

    /**
     * @param  array{property_name: string, city: string, province: string, latitude: float, longitude: float, label: string}  $location
     * @param  array<string, mixed>  $weather
     * @param  array<string, mixed>  $bmkgStatus
     * @return array<int, array{id: int, title: string, description: string, category: string, priority: string}>
     */
    private function buildRecommendations(array $location, array $weather, array $bmkgStatus): array
    {
        $items = [];
        $bmkgAvailable = $bmkgStatus['status'] === 'available';
        $alertCount = $bmkgAvailable ? count($bmkgStatus['alerts']) : 0;
        $disasterModeActive = (bool) $bmkgStatus['disaster_mode_active'];
        $weatherAvailable = (bool) ($weather['available'] ?? false);
        $condition = $weatherAvailable ? (string) ($weather['condition'] ?? '') : null;
        $code = $weather['weather_code'] ?? null;
        $precipitation = (float) ($weather['precipitation'] ?? 0);

        $heavy = $weatherAvailable && (
            in_array($code, [63, 65, 66, 67, 81, 82, 95, 96, 99], true)
            || $precipitation >= 10
        );
        $rainy = $weatherAvailable && ! $heavy && (
            in_array($code, [51, 53, 55, 56, 57, 61, 80], true)
            || str_contains(Str::lower((string) $condition), 'hujan')
            || str_contains(Str::lower((string) $condition), 'gerimis')
        );

        if (! $bmkgAvailable) {
            $items[] = [
                'title' => 'Verifikasi Ulang Peringatan BMKG',
                'description' => 'Status peringatan BMKG belum dapat diperbarui. Periksa kembali koneksi dan sumber resmi BMKG sebelum mengambil keputusan operasional.',
                'category' => 'Keselamatan',
                'priority' => 'Tinggi',
            ];
        }

        if ($alertCount > 0 && ! $disasterModeActive) {
            $items[] = [
                'title' => 'Konfirmasi Mode Bencana',
                'description' => sprintf('%d peringatan BMKG aktif di %s. Periksa apakah akses penginapan terdampak, lalu konfirmasi mode bencana bila diperlukan.', $alertCount, $bmkgStatus['province']),
                'category' => 'Operasional',
                'priority' => 'Tinggi',
            ];
        } elseif ($alertCount > 0 && $disasterModeActive) {
            $items[] = [
                'title' => 'Pantau Peringatan BMKG',
                'description' => 'Mode bencana sedang aktif. Terus pantau pembaruan peringatan BMKG dan koordinasi dengan tamu yang terdampak.',
                'category' => 'Operasional',
                'priority' => 'Tinggi',
            ];
        }

        if ($heavy) {
            $items[] = [
                'title' => 'Siapkan Opsi Reschedule Tamu',
                'description' => sprintf('Cuaca di %s sedang %s. Pertimbangkan opsi reschedule atau kirim pengingat untuk tamu yang akan check-in.', $location['label'], Str::lower((string) $condition)),
                'category' => 'Booking',
                'priority' => 'Tinggi',
            ];
        } elseif ($rainy) {
            $items[] = [
                'title' => 'Waspadai Kondisi Hujan',
                'description' => sprintf('Cuaca di %s sedang %s. Ingatkan tamu mengenai kondisi perjalanan dan pantau prakiraan berikutnya.', $location['label'], Str::lower((string) $condition)),
                'category' => 'Cuaca',
                'priority' => 'Sedang',
            ];
        } elseif ($weatherAvailable) {
            $items[] = [
                'title' => 'Pantau Perubahan Cuaca',
                'description' => sprintf('Cuaca di %s saat ini %s dengan suhu %s°C. Pantau prakiraan berkala sebelum mengambil keputusan operasional.', $location['label'], Str::lower((string) $condition), number_format((float) $weather['temperature'], 0, ',', '.')),
                'category' => 'Cuaca',
                'priority' => 'Rendah',
            ];
        } else {
            $items[] = [
                'title' => 'Periksa Koneksi Data Cuaca',
                'description' => 'Data cuaca real dari Open-Meteo belum dapat diambil. Periksa koneksi internet server atau coba beberapa saat lagi.',
                'category' => 'Cuaca',
                'priority' => 'Sedang',
            ];
        }

        $items[] = [
            'title' => 'Periksa Jalur Perjalanan Tamu',
            'description' => sprintf('Pastikan tamu yang menuju %s mendapatkan informasi cuaca dan kondisi perjalanan terbaru.', $location['label']),
            'category' => 'Perjalanan',
            'priority' => 'Rendah',
        ];

        $items[] = [
            'title' => 'Siapkan Informasi Darurat',
            'description' => 'Pastikan kontak layanan darurat dan prosedur kebijakan penginapan mudah diakses bila kondisi cuaca memburuk.',
            'category' => 'Keselamatan',
            'priority' => 'Rendah',
        ];

        return collect($items)
            ->take(4)
            ->values()
            ->map(fn (array $item, int $index): array => ['id' => $index + 1] + $item)
            ->all();
    }

    /**
     * @param  array{property_name: string, city: string, province: string, latitude: float, longitude: float, label: string}  $location
     * @param  array<string, mixed>  $weather
     * @param  array{score: int, level: string, description: string}  $assessment
     * @param  array<string, mixed>  $bmkgStatus
     * @return array<int, array{id: int, title: string, message: string, time: string, type: string, unread: bool}>
     */
    private function buildNotifications(array $location, array $weather, array $assessment, array $bmkgStatus): array
    {
        $timezone = is_string($weather['timezone'] ?? null) ? $weather['timezone'] : 'Asia/Jakarta';
        $notifications = [];
        $bmkgAvailable = $bmkgStatus['status'] === 'available';
        $alerts = $bmkgStatus['alerts'];
        $weatherAvailable = (bool) ($weather['available'] ?? false);
        $code = $weather['weather_code'] ?? null;
        $precipitation = (float) ($weather['precipitation'] ?? 0);
        $badWeather = $weatherAvailable && (
            in_array($code, [51, 53, 55, 56, 57, 61, 63, 65, 66, 67, 80, 81, 82, 95, 96, 99], true)
            || $precipitation >= 0.2
        );
        $checkedAt = $bmkgStatus['checked_at'] ?? now()->toIso8601String();

        if ($alerts !== []) {
            foreach (array_slice($alerts, 0, 2) as $alert) {
                $notifications[] = [
                    'title' => 'Peringatan BMKG: '.$alert['title'],
                    'message' => $alert['description'] ?: 'Peringatan aktif untuk '.$location['province'].'.',
                    'time' => $this->formatTime($alert['published_at'] ?? $checkedAt, $timezone),
                    'type' => 'warning',
                    'unread' => true,
                ];
            }
        } elseif (! $bmkgAvailable) {
            $notifications[] = [
                'title' => 'Status BMKG Tidak Tersedia',
                'message' => $bmkgStatus['error'] ?? 'Informasi peringatan BMKG belum dapat diperbarui.',
                'time' => $this->formatTime($checkedAt, $timezone),
                'type' => 'warning',
                'unread' => true,
            ];
        } else {
            $notifications[] = [
                'title' => 'Tidak Ada Peringatan BMKG Aktif',
                'message' => 'Tidak ada peringatan dini cuaca BMKG aktif untuk '.$location['province'].'.',
                'time' => $this->formatTime($checkedAt, $timezone),
                'type' => 'success',
                'unread' => false,
            ];
        }

        if ($weatherAvailable) {
            $notifications[] = [
                'title' => 'Cuaca Terkini '.$location['label'],
                'message' => sprintf(
                    '%s, suhu %s°C, kelembapan %d%%, angin %s km/jam.',
                    $weather['condition'],
                    number_format((float) $weather['temperature'], 1, ',', '.'),
                    (int) $weather['humidity'],
                    number_format((float) $weather['wind_speed'], 1, ',', '.'),
                ),
                'time' => $this->formatTime($weather['updated_at'] ?? now()->toIso8601String(), $timezone),
                'type' => $badWeather ? 'warning' : 'info',
                'unread' => true,
            ];
        } else {
            $notifications[] = [
                'title' => 'Data Cuaca Tidak Tersedia',
                'message' => 'Data cuaca real Open-Meteo belum dapat diambil untuk '.$location['label'].'.',
                'time' => $this->formatTime(now()->toIso8601String(), $timezone),
                'type' => 'warning',
                'unread' => true,
            ];
        }

        if ($bmkgStatus['disaster_mode_active']) {
            $notifications[] = [
                'title' => 'Mode Bencana Aktif',
                'message' => 'Mode bencana telah dikonfirmasi operator. Refund bencana dan reschedule diperpanjang tetap terbuka.',
                'time' => $this->formatTime($bmkgStatus['disaster_mode_confirmed_at'] ?? $checkedAt, $timezone),
                'type' => 'danger',
                'unread' => true,
            ];
        }

        if ($assessment['level'] === 'Tinggi' && $alerts === []) {
            $notifications[] = [
                'title' => 'Risiko Cuaca Tinggi',
                'message' => $assessment['description'],
                'time' => $this->formatTime($weather['updated_at'] ?? now()->toIso8601String(), $timezone),
                'type' => 'danger',
                'unread' => true,
            ];
        }

        return collect($notifications)
            ->values()
            ->map(fn (array $item, int $index): array => ['id' => $index + 1] + $item)
            ->all();
    }

    private function formatTime(string $value, string $timezone): string
    {
        try {
            return CarbonImmutable::parse($value)
                ->timezone($timezone)
                ->locale('id')
                ->translatedFormat('d M Y H:i');
        } catch (Throwable) {
            return now($timezone)->locale('id')->translatedFormat('d M Y H:i');
        }
    }

    private function distanceKm(float $latitudeFrom, float $longitudeFrom, float $latitudeTo, float $longitudeTo): float
    {
        $earthRadiusKm = 6371.0;
        $latDelta = deg2rad($latitudeTo - $latitudeFrom);
        $lngDelta = deg2rad($longitudeTo - $longitudeFrom);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($latitudeFrom)) * cos(deg2rad($latitudeTo)) * sin($lngDelta / 2) ** 2;

        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
