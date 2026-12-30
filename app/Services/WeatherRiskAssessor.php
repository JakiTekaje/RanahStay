<?php

namespace App\Services;

class WeatherRiskAssessor
{
    /**
     * @return array{condition: string, icon: string}
     */
    public function describeCode(int $code): array
    {
        return match (true) {
            $code === 0 => ['condition' => 'Cerah', 'icon' => '☀️'],
            in_array($code, [1, 2], true) => ['condition' => 'Cerah berawan', 'icon' => '⛅'],
            $code === 3 => ['condition' => 'Mendung', 'icon' => '☁️'],
            in_array($code, [45, 48], true) => ['condition' => 'Berkabut', 'icon' => '🌫️'],
            in_array($code, [51, 53, 55, 56, 57], true) => ['condition' => 'Gerimis', 'icon' => '🌦️'],
            in_array($code, [61, 63, 65, 66, 67, 80, 81, 82], true) => ['condition' => 'Hujan', 'icon' => '🌧️'],
            in_array($code, [71, 73, 75, 77, 85, 86], true) => ['condition' => 'Salju', 'icon' => '🌨️'],
            in_array($code, [95, 96, 99], true) => ['condition' => 'Hujan petir', 'icon' => '⛈️'],
            default => ['condition' => 'Kondisi tidak diketahui', 'icon' => '❔'],
        };
    }

    /**
     * @param  array<string, mixed>|null  $weather
     * @return array{score: int, level: string, description: string}
     */
    public function assess(?array $weather, int $alertCount = 0, bool $bmkgAvailable = true): array
    {
        $weatherAvailable = is_array($weather)
            && isset($weather['weather_code'])
            && $weather['weather_code'] !== null;

        if (! $weatherAvailable) {
            $weatherScore = 30;
            $condition = null;
        } else {
            $code = (int) $weather['weather_code'];
            $condition = isset($weather['condition']) && is_string($weather['condition'])
                ? $weather['condition']
                : $this->describeCode($code)['condition'];

            $weatherScore = match (true) {
                $code === 0 => 0,
                in_array($code, [1, 2], true) => 10,
                $code === 3 => 20,
                in_array($code, [45, 48], true) => 25,
                in_array($code, [51, 53, 55, 56, 57], true) => 40,
                in_array($code, [61, 80], true) => 55,
                in_array($code, [63, 81], true) => 65,
                in_array($code, [65, 82], true) => 75,
                in_array($code, [66, 67], true) => 70,
                in_array($code, [71, 73, 75, 77, 85, 86], true) => 60,
                $code === 95 => 80,
                in_array($code, [96, 99], true) => 90,
                default => 20,
            };

            $precipitation = (float) ($weather['precipitation'] ?? 0);
            $weatherScore += match (true) {
                $precipitation >= 10 => 15,
                $precipitation >= 2 => 10,
                $precipitation >= 0.2 => 5,
                default => 0,
            };

            $windSpeed = (float) ($weather['wind_speed_10m'] ?? 0);
            $weatherScore += match (true) {
                $windSpeed >= 50 => 15,
                $windSpeed >= 30 => 10,
                default => 0,
            };

            if ((int) ($weather['relative_humidity_2m'] ?? 0) >= 90) {
                $weatherScore += 5;
            }

            $weatherScore = min(100, $weatherScore);
        }

        $score = min(100, $weatherScore + ($alertCount > 0 ? 20 : 0));
        $level = match (true) {
            $score >= 70 => 'Tinggi',
            $score >= 40 => 'Sedang',
            default => 'Rendah',
        };

        if (! $bmkgAvailable && ! $weatherAvailable) {
            $description = 'Data cuaca terkini dan status peringatan BMKG belum dapat diperbarui.';
        } elseif (! $bmkgAvailable) {
            $description = sprintf('Kondisi cuaca terkini: %s. Status peringatan BMKG belum dapat diperbarui.', $condition);
        } elseif ($alertCount > 0) {
            $description = sprintf('%d peringatan BMKG aktif di wilayah ini. Kondisi cuaca terkini: %s.', $alertCount, $condition);
        } elseif (! $weatherAvailable) {
            $description = 'Tidak ada peringatan BMKG aktif. Data cuaca terkini belum tersedia.';
        } else {
            $description = sprintf('Tidak ada peringatan BMKG aktif. Kondisi cuaca terkini: %s.', $condition);
        }

        return [
            'score' => $score,
            'level' => $level,
            'description' => $description,
        ];
    }
}
