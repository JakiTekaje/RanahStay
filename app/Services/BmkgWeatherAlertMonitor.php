<?php

namespace App\Services;

use App\Models\PropertySetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;

class BmkgWeatherAlertMonitor
{
    private const FEED_URL = 'https://www.bmkg.go.id/alerts/nowcast/id/rss.xml';

    /**
     * @return array{
     *     status: string,
     *     alerts: array<int, array{title: string, description: string, published_at: string}>,
     *     checked_at: ?string,
     *     error: ?string,
     *     province: string,
     *     disaster_mode_active: bool,
     *     disaster_mode_confirmed_at: ?string,
     *     disaster_mode_confirmed_by_name: ?string,
     *     extended_reschedule_active: bool,
     *     property_access_reopened: bool,
     *     requires_operator_confirmation: bool
     * }
     */
    public function refresh(): array
    {
        $settings = $this->propertySettings();

        try {
            $feed = Cache::remember(
                'bmkg.weather-alerts.'.Str::slug($settings->property_province),
                now()->addMinutes(5),
                fn (): array => $this->fetchAlerts($settings->property_province),
            );
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            Log::warning('Unable to retrieve BMKG weather alerts.', [
                'province' => $settings->property_province,
                'exception' => $exception,
            ]);

            $settings->forceFill([
                'bmkg_status' => 'unavailable',
                'bmkg_checked_at' => now(),
                'bmkg_error' => 'BMKG tidak dapat dihubungi. Status peringatan terakhir tetap digunakan.',
            ])->save();

            return $this->statusFor($settings, 'unavailable', $settings->bmkg_error);
        }

        $hasAlerts = $feed['alerts'] !== [];
        $settings->forceFill([
            'active_bmkg_alerts' => $feed['alerts'],
            'bmkg_status' => 'available',
            'bmkg_checked_at' => $feed['checked_at'],
            'bmkg_error' => null,
        ]);

        // Alerts never auto-activate disaster mode; operator confirmation is required.
        // When alerts clear and operator has confirmed access reopened, disaster mode ends automatically.
        if (! $hasAlerts && $settings->disaster_mode_active && $settings->property_access_reopened) {
            $settings->disaster_mode_active = false;
            $settings->disaster_mode_confirmed_at = null;
            $settings->disaster_mode_confirmed_by = null;
        }

        $settings->save();

        return $this->statusFor($settings, 'available', null);
    }

    /**
     * @return array{alerts: array<int, array{title: string, description: string, published_at: string}>, checked_at: string}
     */
    private function fetchAlerts(string $province): array
    {
        $response = Http::accept('application/rss+xml, application/xml, text/xml')
            ->connectTimeout(3)
            ->timeout(8)
            ->get(self::FEED_URL)
            ->throw();

        $previousErrorHandling = libxml_use_internal_errors(true);

        try {
            $feed = simplexml_load_string($response->body(), SimpleXMLElement::class, LIBXML_NONET);

            if ($feed === false || $feed->getName() !== 'rss' || ! isset($feed->channel)) {
                throw new RuntimeException('BMKG returned an invalid weather alert feed.');
            }

            $alerts = [];

            foreach ($feed->channel->item ?? [] as $item) {
                $title = trim((string) $item->title);

                if ($title === '' || ! Str::contains($title, $province, true)) {
                    continue;
                }

                $alerts[] = [
                    'title' => $title,
                    'description' => trim((string) $item->description),
                    'published_at' => trim((string) $item->pubDate),
                ];
            }

            return [
                'alerts' => $alerts,
                'checked_at' => now()->toIso8601String(),
            ];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorHandling);
        }
    }

    private function propertySettings(): PropertySetting
    {
        return PropertySetting::query()->firstOrCreate(
            ['identifier' => 'property'],
            [
                'property_name' => config('app.name'),
                'property_province' => 'Sumatera Barat',
            ],
        );
    }

    /**
     * @return array{
     *     status: string,
     *     alerts: array<int, array{title: string, description: string, published_at: string}>,
     *     checked_at: ?string,
     *     error: ?string,
     *     province: string,
     *     disaster_mode_active: bool,
     *     disaster_mode_confirmed_at: ?string,
     *     disaster_mode_confirmed_by_name: ?string,
     *     extended_reschedule_active: bool,
     *     property_access_reopened: bool,
     *     requires_operator_confirmation: bool
     * }
     */
    private function statusFor(PropertySetting $settings, string $status, ?string $error): array
    {
        $alerts = $settings->active_bmkg_alerts ?? [];
        $disasterModeActive = (bool) $settings->disaster_mode_active;
        $extensionActive = $disasterModeActive
            && (! $settings->property_access_reopened || $alerts !== []);
        $confirmedByName = null;

        if ($disasterModeActive && $settings->disaster_mode_confirmed_by !== null) {
            $settings->loadMissing('confirmedBy:id,name');
            $confirmedByName = $settings->confirmedBy?->name;
        }

        return [
            'status' => $status,
            'alerts' => $alerts,
            'checked_at' => $settings->bmkg_checked_at?->toIso8601String(),
            'error' => $error,
            'province' => $settings->property_province,
            'disaster_mode_active' => $disasterModeActive,
            'disaster_mode_confirmed_at' => $settings->disaster_mode_confirmed_at?->toIso8601String(),
            'disaster_mode_confirmed_by_name' => $confirmedByName,
            'extended_reschedule_active' => $extensionActive,
            'property_access_reopened' => (bool) $settings->property_access_reopened,
            'requires_operator_confirmation' => $alerts !== [] && ! $disasterModeActive,
        ];
    }
}
