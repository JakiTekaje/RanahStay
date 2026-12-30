<?php

namespace Tests\Feature;

use App\Models\PropertySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SettingsControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_settings_page_shows_account_property_and_password_forms(): void
    {
        $this->fakeBmkgFeed();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('settings.index'));

        $response->assertOk()
            ->assertViewIs('settings.index')
            ->assertSee('Profil akun')
            ->assertSee('Informasi penginapan')
            ->assertSee('Ubah password');
        $this->assertDatabaseCount('property_settings', 1);
    }

    public function test_user_can_update_their_account_name_and_email(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('settings.account.update'), [
            'name' => 'Admin RanahStay',
            'email' => 'admin-updated@example.com',
        ]);

        $response->assertSessionHas('success', 'Pengaturan akun berhasil diperbarui.');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Admin RanahStay',
            'email' => 'admin-updated@example.com',
            'email_verified_at' => null,
        ]);
    }

    public function test_account_update_rejects_an_email_used_by_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($user)->put(route('settings.account.update'), [
            'name' => 'Admin RanahStay',
            'email' => $otherUser->email,
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => $user->email,
        ]);
    }

    public function test_user_can_save_property_information(): void
    {
        $this->fakeBmkgFeed();

        $response = $this->actingAs(User::factory()->create())
            ->put(route('settings.property.update'), [
                'property_name' => 'RanahStay Bandung',
                'property_city' => 'Padang',
                'property_province' => 'Sumatera Barat',
                'address' => 'Jalan Melati 10, Bandung',
                'contact_email' => 'kontak@ranahstay.example',
                'contact_phone' => '081234567890',
                'policy' => 'Check-in mulai pukul 14.00.',
                'user_cancellation_refund_percent' => 50,
                'disaster_refund_percent' => 80,
                'max_reschedule_shift_days' => 30,
                'public_action_link_hours' => 72,
                'property_access_reopened' => 1,
            ]);

        $response->assertSessionHas('success', 'Informasi penginapan berhasil diperbarui.');
        $this->assertDatabaseHas('property_settings', [
            'identifier' => 'property',
            'property_name' => 'RanahStay Bandung',
            'property_city' => 'Padang',
            'property_province' => 'Sumatera Barat',
            'address' => 'Jalan Melati 10, Bandung',
            'contact_email' => 'kontak@ranahstay.example',
            'contact_phone' => '081234567890',
            'policy' => 'Check-in mulai pukul 14.00.',
        ]);

        $this->get(route('settings.index'))
            ->assertOk()
            ->assertSee('RanahStay Bandung')
            ->assertSee('Jalan Melati 10, Bandung');
        $this->assertSame(1, PropertySetting::query()->count());
    }

    public function test_changing_city_geocodes_new_coordinates_automatically(): void
    {
        $this->fakeBmkgFeed();
        Http::fake([
            'geocoding-api.open-meteo.com/v1/search*' => Http::response([
                'results' => [
                    [
                        'name' => 'Jakarta',
                        'latitude' => -6.2088,
                        'longitude' => 106.8456,
                        'timezone' => 'Asia/Jakarta',
                        'admin1' => 'Daerah Khusus Ibukota Jakarta',
                        'country_code' => 'ID',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->put(route('settings.property.update'), [
                'property_name' => 'RanahStay Jakarta',
                'property_city' => 'Jakarta',
                'property_province' => 'DKI Jakarta',
                'address' => 'Jalan Sudirman 1, Jakarta',
                'user_cancellation_refund_percent' => 50,
                'disaster_refund_percent' => 80,
                'max_reschedule_shift_days' => 30,
                'public_action_link_hours' => 72,
                'property_access_reopened' => 1,
            ]);

        $response->assertSessionHas('success', 'Informasi penginapan berhasil diperbarui.');
        $this->assertDatabaseHas('property_settings', [
            'identifier' => 'property',
            'property_city' => 'Jakarta',
            'property_province' => 'DKI Jakarta',
        ]);

        $setting = PropertySetting::query()->where('identifier', 'property')->firstOrFail();
        $this->assertSame(-6.2088, $setting->property_latitude);
        $this->assertSame(106.8456, $setting->property_longitude);
    }

    public function test_property_update_uses_manual_coordinates_when_provided(): void
    {
        $this->fakeBmkgFeed();

        $response = $this->actingAs(User::factory()->create())
            ->put(route('settings.property.update'), [
                'property_name' => 'RanahStay Bandung',
                'property_city' => 'Bandung',
                'property_province' => 'Jawa Barat',
                'property_latitude' => -6.9175,
                'property_longitude' => 107.6191,
                'user_cancellation_refund_percent' => 50,
                'disaster_refund_percent' => 80,
                'max_reschedule_shift_days' => 30,
                'public_action_link_hours' => 72,
                'property_access_reopened' => 1,
            ]);

        $response->assertSessionHas('success', 'Informasi penginapan berhasil diperbarui.');

        $setting = PropertySetting::query()->where('identifier', 'property')->firstOrFail();
        $this->assertSame('Bandung', $setting->property_city);
        $this->assertSame(-6.9175, $setting->property_latitude);
        $this->assertSame(107.6191, $setting->property_longitude);
    }

    public function test_user_can_change_password_after_entering_the_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'current-password-for-test',
        ]);

        $response = $this->actingAs($user)->put(route('settings.password.update'), [
            'current_password' => 'current-password-for-test',
            'password' => 'New-Password-2026-Strong!',
            'password_confirmation' => 'New-Password-2026-Strong!',
        ]);

        $response->assertSessionHas('success', 'Password berhasil diperbarui.');
        $this->assertTrue(Hash::check('New-Password-2026-Strong!', $user->fresh()->password));
    }

    public function test_password_update_rejects_an_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'current-password-for-test',
        ]);

        $response = $this->actingAs($user)->put(route('settings.password.update'), [
            'current_password' => 'incorrect-current-password',
            'password' => 'New-Password-2026-Strong!',
            'password_confirmation' => 'New-Password-2026-Strong!',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('current-password-for-test', $user->fresh()->password));
    }

    public function test_operator_can_confirm_and_deactivate_disaster_mode(): void
    {
        $user = User::factory()->create();
        $this->fakeBmkgFeedWithAlert();

        $this->actingAs($user)
            ->post(route('settings.disaster-mode.confirm'))
            ->assertSessionHas('success', 'Mode bencana dikonfirmasi dan diaktifkan oleh operator.');

        $setting = PropertySetting::query()->where('identifier', 'property')->firstOrFail();
        $this->assertTrue($setting->disaster_mode_active);
        $this->assertFalse($setting->property_access_reopened);
        $this->assertNotNull($setting->disaster_mode_confirmed_at);
        $this->assertSame($user->id, $setting->disaster_mode_confirmed_by);

        $this->actingAs($user)
            ->post(route('settings.disaster-mode.deactivate'))
            ->assertSessionHas('success', 'Mode bencana dinonaktifkan oleh operator. Kebijakan normal kembali berlaku.');

        $setting->refresh();
        $this->assertFalse($setting->disaster_mode_active);
        $this->assertTrue($setting->property_access_reopened);
        $this->assertNull($setting->disaster_mode_confirmed_at);
        $this->assertNull($setting->disaster_mode_confirmed_by);
    }

    public function test_operator_cannot_confirm_disaster_mode_without_active_bmkg_alert(): void
    {
        $user = User::factory()->create();
        $this->fakeBmkgFeed();

        $this->actingAs($user)
            ->post(route('settings.disaster-mode.confirm'))
            ->assertSessionHasErrors('disaster_mode');

        $this->assertDatabaseHas('property_settings', [
            'identifier' => 'property',
            'disaster_mode_active' => 0,
        ]);
    }

    private function fakeBmkgFeed(): void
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
    }

    private function fakeBmkgFeedWithAlert(): void
    {
        Cache::forget('bmkg.weather-alerts.sumatera-barat');
        Http::preventStrayRequests();
        Http::fake([
            'www.bmkg.go.id/alerts/nowcast/id/rss.xml' => Http::response(
                '<rss version="2.0"><channel><item><title>Hujan Lebat di Sumatera Barat</title>'
                .'<description>Waspada hujan lebat.</description>'
                .'<pubDate>Tue, 29 Dec 2026 10:00:00 +0000</pubDate></item></channel></rss>',
                200,
                ['Content-Type' => 'application/rss+xml'],
            ),
        ]);
    }
}
