<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\PropertySetting;
use App\Models\Room;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicBookingActionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_private_signed_link_renders_public_booking_action_page(): void
    {
        $booking = $this->createBooking();
        $this->fakeBmkgFeed('<rss version="2.0"><channel><title>BMKG</title></channel></rss>');

        $response = $this->get($this->signedUrl($booking));

        $response->assertOk()
            ->assertSee($booking->code)
            ->assertSee('Ajukan tindakan');
    }

    public function test_unsigned_or_expired_link_is_rejected(): void
    {
        $booking = $this->createBooking();
        $this->fakeBmkgFeed('<rss version="2.0"><channel><title>BMKG</title></channel></rss>');

        $this->get(route('public.booking-actions.show', $booking))
            ->assertForbidden();

        $expiredUrl = URL::temporarySignedRoute(
            'public.booking-actions.show',
            now()->subMinute(),
            ['booking' => $booking->id],
        );

        $this->get($expiredUrl)->assertForbidden();
    }

    public function test_personal_cancellation_creates_pending_request_with_configured_fifty_percent_refund(): void
    {
        $booking = $this->createBooking();
        $this->fakeBmkgFeed('<rss version="2.0"><channel><title>BMKG</title></channel></rss>');
        $this->configureWhatsAppAdminNumber();
        $signedUrl = $this->signedUrl($booking);

        $response = $this->post($signedUrl, [
            'action_type' => 'cancel',
            'cancellation_reason' => 'personal',
        ]);

        $response->assertOk()
            ->assertViewIs('booking-actions.whatsapp-redirect')
            ->assertSee('wa.me/6282286484323', false)
            ->assertSee('menunggu persetujuan admin')
            ->assertSee('tekan <strong>Kirim</strong>', false);
        $whatsappUrl = $response->viewData('whatsappUrl');
        parse_str((string) parse_url($whatsappUrl, PHP_URL_QUERY), $query);
        $this->assertStringContainsString('Pilihan: Pembatalan', $query['text']);
        $this->assertStringContainsString('Alasan: Keinginan pribadi', $query['text']);
        $this->assertStringContainsString('Estimasi refund: 50%', $query['text']);
        $this->assertDatabaseHas('booking_change_requests', [
            'booking_id' => $booking->id,
            'action_type' => 'cancel',
            'cancellation_reason' => 'personal',
            'status' => 'pending',
            'refund_percent' => 50,
            'refund_amount' => 500000,
            'refund_status' => 'pending_manual',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'confirmed',
        ]);
    }

    public function test_disaster_cancellation_is_rejected_without_active_bmkg_alert(): void
    {
        $booking = $this->createBooking();
        $this->fakeBmkgFeed('<rss version="2.0"><channel><title>BMKG</title></channel></rss>');

        $response = $this->post($this->signedUrl($booking), [
            'action_type' => 'cancel',
            'cancellation_reason' => 'disaster',
        ]);

        $response->assertSessionHasErrors('cancellation_reason');
        $this->assertDatabaseCount('booking_change_requests', 0);
    }

    public function test_active_sumatera_barat_bmkg_alert_allows_eighty_percent_disaster_refund_request(): void
    {
        $booking = $this->createBooking();
        $this->configureWhatsAppAdminNumber();
        $this->fakeBmkgFeed(
            '<rss version="2.0"><channel><item><title>Hujan Lebat di Sumatera Barat</title>'
            .'<description>Waspada hujan lebat.</description><pubDate>Tue, 29 Dec 2026 10:00:00 +0000</pubDate>'
            .'</item></channel></rss>',
        );

        $response = $this->post($this->signedUrl($booking), [
            'action_type' => 'cancel',
            'cancellation_reason' => 'disaster',
        ]);

        $response->assertOk()
            ->assertViewIs('booking-actions.whatsapp-redirect')
            ->assertSee('wa.me/6282286484323', false);
        $this->assertDatabaseHas('booking_change_requests', [
            'booking_id' => $booking->id,
            'cancellation_reason' => 'disaster',
            'status' => 'pending',
            'refund_percent' => 80,
            'refund_amount' => 800000,
        ]);
        $this->assertDatabaseHas('property_settings', [
            'identifier' => 'property',
            'disaster_mode_active' => 1,
            'property_access_reopened' => 0,
        ]);
    }

    public function test_reschedule_over_thirty_days_is_rejected_without_active_disaster(): void
    {
        $booking = $this->createBooking();
        $this->fakeBmkgFeed('<rss version="2.0"><channel><title>BMKG</title></channel></rss>');

        $response = $this->post($this->signedUrl($booking), [
            'action_type' => 'reschedule',
            'new_check_in' => '2027-07-11',
            'new_check_out' => '2027-07-13',
        ]);

        $response->assertSessionHasErrors('new_check_in');
        $this->assertDatabaseCount('booking_change_requests', 0);
    }

    public function test_reschedule_request_within_policy_waits_for_admin_approval(): void
    {
        $booking = $this->createBooking();
        $this->fakeBmkgFeed('<rss version="2.0"><channel><title>BMKG</title></channel></rss>');
        $this->configureWhatsAppAdminNumber();

        $response = $this->post($this->signedUrl($booking), [
            'action_type' => 'reschedule',
            'new_check_in' => '2027-06-30',
            'new_check_out' => '2027-07-02',
        ]);

        $response->assertOk()
            ->assertViewIs('booking-actions.whatsapp-redirect')
            ->assertSee('wa.me/6282286484323', false);
        $this->assertDatabaseHas('booking_change_requests', [
            'booking_id' => $booking->id,
            'action_type' => 'reschedule',
            'new_check_in' => '2027-06-30 00:00:00',
            'new_check_out' => '2027-07-02 00:00:00',
            'proposed_total' => 1000000,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'check_in' => '2027-06-10',
        ]);
    }

    public function test_request_is_saved_and_missing_whatsapp_configuration_is_shown_clearly(): void
    {
        $booking = $this->createBooking();
        $this->fakeBmkgFeed('<rss version="2.0"><channel><title>BMKG</title></channel></rss>');
        config(['services.whatsapp.admin_number' => null]);

        $response = $this->post($this->signedUrl($booking), [
            'action_type' => 'cancel',
            'cancellation_reason' => 'personal',
        ]);

        $response->assertOk()
            ->assertViewHas('whatsappUrl', null)
            ->assertSee('Nomor WhatsApp admin belum dikonfigurasi');
        $this->assertDatabaseHas('booking_change_requests', [
            'booking_id' => $booking->id,
            'action_type' => 'cancel',
            'status' => 'pending',
        ]);
    }

    private function createBooking(): Booking
    {
        PropertySetting::query()->create([
            'identifier' => 'property',
            'property_name' => 'RanahStay',
            'property_province' => 'Sumatera Barat',
        ]);
        $guest = Guest::query()->create([
            'name' => 'Tamu Link',
            'phone' => '081234567808',
        ]);
        $room = Room::query()->create([
            'name' => 'Kamar Link',
            'capacity' => 2,
            'price' => 500000,
            'is_active' => true,
        ]);

        return Booking::query()->create([
            'code' => 'RS-PRIVATE-ACTION',
            'token' => 'private-action-booking-token',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-06-10',
            'check_out' => '2027-06-12',
            'total' => 1000000,
            'status' => 'confirmed',
        ]);
    }

    private function signedUrl(Booking $booking): string
    {
        return URL::temporarySignedRoute(
            'public.booking-actions.show',
            now()->addHours(72),
            ['booking' => $booking->id],
        );
    }

    private function fakeBmkgFeed(string $xml): void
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

    private function configureWhatsAppAdminNumber(): void
    {
        config(['services.whatsapp.admin_number' => '+6282286484323']);
    }
}
