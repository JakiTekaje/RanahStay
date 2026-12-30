<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class LiveRiskDataService
{
    private const WEATHER_URL = 'https://api.open-meteo.com/v1/forecast';

    public function __construct(private BmkgWeatherAlertMonitor $alertMonitor) {}

    /**
     * @return array{
     *     location: string,
     *     risk: array{level: string, description: string, alert_count: int, source_available: bool},
     *     weather: array{
     *         available: bool,
     *         condition: ?string,
     *         icon: ?string,
     *         temperature: ?float,
     *         humidity: ?int,
     *         wind_speed: ?float,
     *         updated_at: ?string,
     *         tomorrow: ?array{date: string, condition: string, icon: string, temperature_min: float, temperature_max: float, precipitation_probability: ?int}
     *     },
     *     warning: array{title: string, message: string, level: string},
     *     alerts: array<int, array{title: string, description: string, published_at: string}>,
     *     bmkg_status: string,
     *     bmkg_error: ?string,
     *     checked_at: ?string,
     *     disaster_mode_active: bool,
     *     property_province: string
     * }
     */
    public function snapshot(): array
    {
        $bmkgStatus = $this->alertMonitor->refresh();
        $alerts = $bmkgStatus['alerts'];
        $weather = $this->weatherForPadang();
        $alertCount = count($alerts);
        $sourceAvailable = $bmkgStatus['status'] === 'available';

        if (! $sourceAvailable) {
            $riskLevel = 'Data BMKG tidak tersedia';
            $riskDescription = 'Status peringatan belum dapat diperbarui. Periksa kembali koneksi BMKG.';
            $warning = [
                'title' => 'Status peringatan BMKG tidak tersedia',
                'message' => $bmkgStatus['error'] ?? 'Informasi peringatan belum dapat diperbarui.',
                'level' => 'warning',
            ];
        } elseif ($alertCount > 0) {
            $riskLevel = 'Peringatan aktif';
            $riskDescription = $alerts[0]['title'].' '.$alerts[0]['description'];
            $warning = [
                'title' => $alerts[0]['title'],
                'message' => $alerts[0]['description'] ?: 'Periksa peringatan aktif BMKG dan pantau pembaruan berikutnya.',
                'level' => 'warning',
            ];
        } else {
            $riskLevel = 'Tidak ada peringatan aktif';
            $riskDescription = 'Tidak ada peringatan dini cuaca BMKG aktif untuk provinsi yang dipantau saat pemeriksaan terakhir.';
            $warning = [
                'title' => 'Tidak ada peringatan BMKG aktif',
                'message' => 'Tetap periksa prakiraan cuaca dan informasi resmi sebelum bepergian.',
                'level' => 'info',
            ];
        }

        return [
            'location' => 'Padang, '.$bmkgStatus['province'],
            'risk' => [
                'level' => $riskLevel,
                'description' => $riskDescription,
                'alert_count' => $alertCount,
                'source_available' => $sourceAvailable,
            ],
            'weather' => $weather,
            'warning' => $warning,
            'alerts' => $alerts,
            'bmkg_status' => $bmkgStatus['status'],
            'bmkg_error' => $bmkgStatus['error'],
            'checked_at' => $bmkgStatus['checked_at'],
            'disaster_mode_active' => $bmkgStatus['disaster_mode_active'],
            'property_province' => $bmkgStatus['province'],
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
     *     updated_at: ?string,
     *     tomorrow: ?array{date: string, condition: string, icon: string, temperature_min: float, temperature_max: float, precipitation_probability: ?int}
     * }
     */
    private function weatherForPadang(): array
    {
        try {
            $forecast = Cache::remember(
                'weather.open-meteo.padang',
                now()->addMinutes(15),
                fn (): array => $this->fetchWeatherForecast(),
            );
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            Log::warning('Unable to retrieve Open-Meteo weather data for Padang.', [
                'exception' => $exception,
            ]);

            return [
                'available' => false,
                'condition' => null,
                'icon' => null,
                'temperature' => null,
                'humidity' => null,
                'wind_speed' => null,
                'updated_at' => null,
                'tomorrow' => null,
            ];
        }

        return $forecast;
    }

    /**
     * @return array{
     *     available: bool,
     *     condition: string,
     *     icon: string,
     *     temperature: float,
     *     humidity: int,
     *     wind_speed: float,
     *     updated_at: string,
     *     tomorrow: ?array{date: string, condition: string, icon: string, temperature_min: float, temperature_max: float, precipitation_probability: ?int}
     * }
     */
    private function fetchWeatherForecast(): array
    {
        $response = Http::acceptJson()
            ->connectTimeout(3)
            ->timeout(8)
            ->get(self::WEATHER_URL, [
                'latitude' => -0.9471,
                'longitude' => 100.4172,
                'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
                'timezone' => 'Asia/Jakarta',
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

        $daily = $data['daily'] ?? [];
        $tomorrow = $this->tomorrowForecast(is_array($daily) ? $daily : []);
        $weather = $this->weatherDescription((int) $current['weather_code']);

        return [
            'available' => true,
            'condition' => $weather['condition'],
            'icon' => $weather['icon'],
            'temperature' => (float) $current['temperature_2m'],
            'humidity' => (int) $current['relative_humidity_2m'],
            'wind_speed' => (float) $current['wind_speed_10m'],
            'updated_at' => now()->toIso8601String(),
            'tomorrow' => $tomorrow,
        ];
    }

    /**
     * @param  array<string, mixed>  $daily
     * @return array{date: string, condition: string, icon: string, temperature_min: float, temperature_max: float, precipitation_probability: ?int}|null
     */
    private function tomorrowForecast(array $daily): ?array
    {
        $dates = $daily['time'] ?? [];
        $tomorrowDate = now()->addDay()->toDateString();
        $index = is_array($dates) ? array_search($tomorrowDate, $dates, true) : false;

        if ($index === false
            || ! isset(
                $daily['weather_code'][$index],
                $daily['temperature_2m_min'][$index],
                $daily['temperature_2m_max'][$index],
            )) {
            return null;
        }

        $weather = $this->weatherDescription((int) $daily['weather_code'][$index]);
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
     * @return array{condition: string, icon: string}
     */
    private function weatherDescription(int $code): array
    {
        return match (true) {
            $code === 0 => ['condition' => 'Cerah', 'icon' => '☀️'],
            in_array($code, [1, 2], true) => ['condition' => 'Cerah berawan', 'icon' => '⛅'],
            $code === 3 => ['condition' => 'Mendung', 'icon' => '☁️'],
            in_array($code, [45, 48], true) => ['condition' => 'Berkabut', 'icon' => '🌫️'],
            in_array($code, [51, 53, 55, 56, 57], true) => ['condition' => 'Gerimis', 'icon' => '🌦️'],
            in_array($code, [61, 63, 65, 66, 67, 80, 81, 82], true) => ['condition' => 'Hujan', 'icon' => '🌧️'],
            in_array($code, [95, 96, 99], true) => ['condition' => 'Hujan petir', 'icon' => '⛈️'],
            default => ['condition' => 'Kondisi tidak diketahui', 'icon' => '❔'],
        };
    }
}
