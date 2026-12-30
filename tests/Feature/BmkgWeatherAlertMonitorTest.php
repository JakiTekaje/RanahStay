<?php

namespace Tests\Feature;

use App\Models\PropertySetting;
use App\Services\BmkgWeatherAlertMonitor;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BmkgWeatherAlertMonitorTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_active_alert_for_configured_province_requires_operator_confirmation_before_disaster_mode(): void
    {
        $this->fakeFeed(
            '<rss version="2.0"><channel>'
            .'<item><title>Hujan Lebat di Sumatera Barat</title>'
            .'<description>Peringatan kecamatan terdampak.</description>'
            .'<pubDate>Tue, 29 Dec 2026 10:00:00 +0000</pubDate></item>'
            .'<item><title>Hujan Lebat di Bengkulu</title><description>Di provinsi lain.</description>'
            .'<pubDate>Tue, 29 Dec 2026 10:00:00 +0000</pubDate></item>'
            .'</channel></rss>',
        );

        $status = app(BmkgWeatherAlertMonitor::class)->refresh();

        $this->assertSame('available', $status['status']);
        $this->assertCount(1, $status['alerts']);
        $this->assertFalse($status['disaster_mode_active']);
        $this->assertFalse($status['extended_reschedule_active']);
        $this->assertTrue($status['requires_operator_confirmation']);
        $this->assertDatabaseHas('property_settings', [
            'identifier' => 'property',
            'disaster_mode_active' => 0,
        ]);
    }

    public function test_disaster_extension_ends_after_alert_clears_and_admin_confirms_access_reopened(): void
    {
        PropertySetting::query()->create([
            'identifier' => 'property',
            'property_name' => 'RanahStay',
            'property_province' => 'Sumatera Barat',
            'disaster_mode_active' => true,
            'property_access_reopened' => true,
            'active_bmkg_alerts' => [],
        ]);
        $this->fakeFeed('<rss version="2.0"><channel><title>BMKG</title></channel></rss>');

        $status = app(BmkgWeatherAlertMonitor::class)->refresh();

        $this->assertFalse($status['extended_reschedule_active']);
        $this->assertDatabaseHas('property_settings', [
            'identifier' => 'property',
            'disaster_mode_active' => 0,
            'property_access_reopened' => 1,
        ]);
    }

    public function test_bmkg_connection_failure_preserves_last_known_alert_state(): void
    {
        PropertySetting::query()->create([
            'identifier' => 'property',
            'property_name' => 'RanahStay',
            'property_province' => 'Sumatera Barat',
            'disaster_mode_active' => true,
            'property_access_reopened' => false,
            'active_bmkg_alerts' => [[
                'title' => 'Peringatan sebelumnya',
                'description' => 'Status sebelumnya',
                'published_at' => 'Tue, 29 Dec 2026 10:00:00 +0000',
            ]],
        ]);
        Cache::forget('bmkg.weather-alerts.sumatera-barat');
        Http::preventStrayRequests();
        Http::fake([
            'www.bmkg.go.id/alerts/nowcast/id/rss.xml' => Http::failedConnection(),
        ]);

        $status = app(BmkgWeatherAlertMonitor::class)->refresh();

        $this->assertSame('unavailable', $status['status']);
        $this->assertTrue($status['extended_reschedule_active']);
        $this->assertSame('Peringatan sebelumnya', $status['alerts'][0]['title']);
        $this->assertDatabaseHas('property_settings', [
            'identifier' => 'property',
            'bmkg_status' => 'unavailable',
        ]);
    }

    private function fakeFeed(string $xml): void
    {
        Cache::forget('bmkg.weather-alerts.sumatera-barat');
        Http::preventStrayRequests();
        Http::fake([
            'www.bmkg.go.id/alerts/nowcast/id/rss.xml' => Http::response(
                $xml,
                200,
                ['Content-Type' => 'application/rss+xml'],
            ),
        ]);
    }
}
