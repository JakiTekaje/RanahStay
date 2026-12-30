<?php

namespace Tests\Feature;

use App\Models\PropertySetting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LiveWeatherIntegrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_risk_center_and_risk_map_use_real_weather_for_the_property_location(): void
    {
        $this->fakeExternalFeeds();
        PropertySetting::query()->delete();

        $response = $this->get(route('ai-risk-center'));

        $response->assertOk()
            ->assertViewIs('welcome')
            ->assertViewHas('riskData', function (array $riskData): bool {
                return $riskData['location'] === 'Padang, Sumatera Barat'
                    && $riskData['risk']['level'] === 'Rendah'
                    && $riskData['risk']['score'] === 10
                    && $riskData['weather']['available'] === true
                    && $riskData['weather']['condition'] === 'Cerah berawan'
                    && $riskData['weather']['source'] === 'Open-Meteo'
                    && count($riskData['recommendations']) >= 3
                    && count($riskData['notifications']) >= 2;
            });

        $mapResponse = $this->get(route('risk-map'));

        $mapResponse->assertOk()
            ->assertViewIs('welcome')
            ->assertViewHas('riskMapData', function (array $mapData): bool {
                $points = $mapData['points'];

                return $mapData['location'] === 'Padang, Sumatera Barat'
                    && $mapData['province'] === 'Sumatera Barat'
                    && count($points) === 7
                    && $points[0]['is_property'] === true
                    && $points[0]['lat'] === -0.9471
                    && $points[0]['weather']['available'] === true
                    && $points[0]['weather']['temperature'] === 27.5
                    && $points[0]['riskLevel'] === 'Rendah'
                    && $points[1]['is_property'] === false
                    && $points[1]['distance_km'] > 0
                    && $points[1]['weather']['available'] === true;
            });
    }

    public function test_risk_map_follows_updated_property_settings(): void
    {
        $this->fakeExternalFeeds();
        PropertySetting::query()->delete();

        PropertySetting::current()->forceFill([
            'property_name' => 'RanahStay Jakarta',
            'property_city' => 'Jakarta',
            'property_province' => 'DKI Jakarta',
            'property_latitude' => -6.2088,
            'property_longitude' => 106.8456,
        ])->save();
        Cache::forget('bmkg.weather-alerts.dki-jakarta');

        $response = $this->get(route('risk-map'));

        $response->assertOk()
            ->assertViewHas('riskMapData', function (array $mapData): bool {
                $points = $mapData['points'];

                return $mapData['location'] === 'Jakarta, DKI Jakarta'
                    && $mapData['province'] === 'DKI Jakarta'
                    && $points[0]['name'] === 'RanahStay Jakarta (Jakarta)'
                    && $points[0]['lat'] === -6.2088
                    && collect($points)->every(fn (array $point): bool => $point['id'] !== 'property'
                        ? $point['capital'] !== 'Jakarta'
                        : true);
            });
    }

    private function fakeExternalFeeds(): void
    {
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake([
            'www.bmkg.go.id/alerts/nowcast/id/rss.xml' => Http::response(
                '<rss version="2.0"><channel><title>BMKG</title></channel></rss>',
                200,
                ['Content-Type' => 'application/rss+xml'],
            ),
            'api.open-meteo.com/*' => Http::response([
                'timezone' => 'Asia/Jakarta',
                'current' => [
                    'temperature_2m' => 27.5,
                    'relative_humidity_2m' => 86,
                    'precipitation' => 0,
                    'weather_code' => 1,
                    'wind_speed_10m' => 8.4,
                ],
                'daily' => [
                    'time' => [now('Asia/Jakarta')->toDateString(), now('Asia/Jakarta')->addDay()->toDateString()],
                    'weather_code' => [1, 61],
                    'temperature_2m_max' => [30.0, 29.0],
                    'temperature_2m_min' => [23.0, 22.5],
                    'precipitation_probability_max' => [20, 70],
                ],
            ], 200),
        ]);
    }
}
