<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class PropertyGeocoder
{
    private const GEOCODING_URL = 'https://geocoding-api.open-meteo.com/v1/search';

    /**
     * @return array{latitude: float, longitude: float, timezone: ?string, name: string}|null
     */
    public function geocode(string $city, string $province): ?array
    {
        $city = trim($city);
        $province = trim($province);

        if ($city === '') {
            return null;
        }

        foreach ($this->candidateQueries($city) as $query) {
            $results = $this->search($query);

            if ($results === []) {
                continue;
            }

            $best = $this->pickBestResult($results, $province);

            if ($best !== null && isset($best['latitude'], $best['longitude'])) {
                return [
                    'latitude' => (float) $best['latitude'],
                    'longitude' => (float) $best['longitude'],
                    'timezone' => isset($best['timezone']) && is_string($best['timezone']) ? $best['timezone'] : null,
                    'name' => (string) ($best['name'] ?? $city),
                ];
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function candidateQueries(string $city): array
    {
        $stripped = preg_replace('/^(kota|kabupaten|kab\.?)\s+(administrasi\s+)?/i', '', $city) ?? $city;

        return array_values(array_unique(array_filter([
            $city,
            trim($stripped),
        ], fn (string $value): bool => $value !== '')));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function search(string $query): array
    {
        $cacheKey = 'geocoding.open-meteo.'.md5(Str::lower($query));
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(8)
                ->get(self::GEOCODING_URL, [
                    'name' => $query,
                    'count' => 10,
                    'language' => 'id',
                    'format' => 'json',
                    'countryCode' => 'ID',
                ])
                ->throw();

            $results = $response->json('results');

            if (! is_array($results)) {
                return [];
            }

            if ($results !== []) {
                Cache::put($cacheKey, $results, now()->addDay());
            }

            return $results;
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            Log::warning('Unable to geocode property location with Open-Meteo.', [
                'query' => $query,
                'exception' => $exception,
            ]);

            return [];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $results
     * @return array<string, mixed>|null
     */
    private function pickBestResult(array $results, string $province): ?array
    {
        $normalizedProvince = $this->normalizeRegion($province);

        foreach ($results as $result) {
            if (! is_array($result)) {
                continue;
            }

            $admin1 = $this->normalizeRegion((string) ($result['admin1'] ?? ''));

            if ($normalizedProvince !== ''
                && $admin1 !== ''
                && (str_contains($admin1, $normalizedProvince) || str_contains($normalizedProvince, $admin1))) {
                return $result;
            }
        }

        return is_array($results[0] ?? null) ? $results[0] : null;
    }

    private function normalizeRegion(string $value): string
    {
        $value = Str::lower($value);
        $value = preg_replace('/[^a-z\s]/', ' ', $value) ?? $value;
        $stopWords = ['provinsi', 'daerah', 'istimewa', 'khusus', 'ibu', 'kota', 'kabupaten', 'dki', 'di', 'daerah', 'administrasi'];

        $tokens = array_filter(
            preg_split('/\s+/', $value) ?: [],
            fn (string $token): bool => $token !== '' && ! in_array($token, $stopWords, true),
        );

        return implode(' ', $tokens);
    }
}
