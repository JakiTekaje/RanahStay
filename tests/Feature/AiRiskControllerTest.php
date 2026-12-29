<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiRiskControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_ai_risk_page_explains_that_no_ai_analysis_is_connected(): void
    {
        Cache::forget('bmkg.weather-alerts.sumatera-barat');
        Http::preventStrayRequests();
        Http::fake([
            'www.bmkg.go.id/alerts/nowcast/id/rss.xml' => Http::response(
                '<rss version="2.0"><channel><title>BMKG</title></channel></rss>',
                200,
                ['Content-Type' => 'application/rss+xml'],
            ),
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('ai-risk.index'));

        $response->assertOk()
            ->assertViewIs('ai-risk.index')
            ->assertSee('Sinyal peringatan dini BMKG')
            ->assertSee('bukan model AI');
    }
}
