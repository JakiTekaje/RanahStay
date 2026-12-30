<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\PropertySetting;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class BookingControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_management_pages_keep_the_sidebar_around_section_content(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('rooms.create'))
            ->assertOk()
            ->assertSee('aria-label="Navigasi utama"', false)
            ->assertSee('Tambah kamar');
    }

    public function test_booking_pages_render_and_store_a_confirmed_booking_with_the_calculated_total(): void
    {
        $user = User::factory()->create();
        $guest = Guest::query()->create([
            'name' => 'Tamu Baru',
            'phone' => '081234567890',
        ]);
        $room = Room::query()->create([
            'name' => 'Kamar Mawar',
            'capacity' => 2,
            'price' => 350000,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        $this->get(route('bookings.index'))->assertOk()->assertSee('Tambah booking');
        $this->get(route('bookings.create'))
            ->assertOk()
            ->assertSee('Check-in')
            ->assertSee('Booking baru akan berstatus Dikonfirmasi');

        $response = $this->post(route('bookings.store'), [
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-01-10',
            'check_out' => '2027-01-12',
            'status' => 'cancelled',
        ]);

        $booking = Booking::query()->firstOrFail();
        $response->assertRedirect(route('bookings.show', $booking));
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'total' => 700000,
            'status' => 'confirmed',
        ]);

        $this->get(route('bookings.show', $booking))->assertOk()->assertSee($booking->code);
        $this->get(route('bookings.edit', $booking))->assertOk()->assertSee('Ubah booking');
    }

    public function test_overlapping_active_booking_is_rejected_without_creating_a_record(): void
    {
        $user = User::factory()->create();
        $guest = Guest::query()->create([
            'name' => 'Tamu Pertama',
            'phone' => '081111111111',
        ]);
        $room = Room::query()->create([
            'name' => 'Kamar Melati',
            'capacity' => 2,
            'price' => 300000,
            'is_active' => true,
        ]);
        Booking::query()->create([
            'code' => 'RS-EXISTING-BOOKING',
            'token' => 'existing-booking-token',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-02-10',
            'check_out' => '2027-02-12',
            'total' => 600000,
            'status' => 'confirmed',
        ]);

        $response = $this->actingAs($user)->post(route('bookings.store'), [
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-02-11',
            'check_out' => '2027-02-13',
            'status' => 'confirmed',
        ]);

        $response->assertSessionHasErrors('room_id');
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_booking_page_offers_whatsapp_order_template_with_public_invoice_link(): void
    {
        $user = User::factory()->create();
        $guest = Guest::query()->create([
            'name' => 'Tamu Baru',
            'phone' => '081234567890',
        ]);
        $room = Room::query()->create([
            'name' => 'Kamar Mawar',
            'capacity' => 2,
            'price' => 350000,
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('bookings.store'), [
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-01-10',
            'check_out' => '2027-01-12',
            'status' => 'confirmed',
        ])->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $response = $this->actingAs($user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Hubungi via WhatsApp')
            ->assertSee('Salin link invoice')
            ->assertSee('Kirim Invoice via WhatsApp');

        $invoiceUrl = $booking->publicInvoiceUrl();
        $html = $response->getContent();
        $this->assertSame(1, preg_match('/href="(https:\/\/wa\.me\/6281234567890\?text=[^"]+)"/', $html, $matches));

        $whatsappUrl = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        parse_str((string) parse_url($whatsappUrl, PHP_URL_QUERY), $query);
        $message = (string) ($query['text'] ?? '');

        $this->assertStringContainsString('Kode booking: '.$booking->code, $message);
        $this->assertStringContainsString('Kamar: Kamar Mawar', $message);
        $this->assertStringContainsString('Check-in: 10 Januari 2027', $message);
        $this->assertStringContainsString('Check-out: 12 Januari 2027', $message);
        $this->assertStringContainsString('Total: Rp700.000', $message);
        $this->assertStringContainsString($invoiceUrl, $message);

        $this->get($invoiceUrl)
            ->assertOk()
            ->assertSee('Invoice Pesanan')
            ->assertSee($booking->code)
            ->assertSee('Tamu Baru')
            ->assertSee('Kamar Mawar')
            ->assertSee('2 malam')
            ->assertSee('Rp700.000');

        $this->get(route('public.invoices.show', $booking))->assertForbidden();
    }

    public function test_disaster_whatsapp_template_is_shown_when_weather_is_unfavorable_and_disaster_mode_is_active(): void
    {
        $user = User::factory()->create();
        $guest = Guest::query()->create([
            'name' => 'Raka Pratama',
            'phone' => '081234567890',
        ]);
        $room = Room::query()->create([
            'name' => 'Kamar Standar',
            'capacity' => 2,
            'price' => 350000,
            'is_active' => true,
        ]);
        $booking = Booking::query()->create([
            'code' => 'RS-DISASTER-WA',
            'token' => 'disaster-wa-token',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-01-10',
            'check_out' => '2027-01-12',
            'total' => 700000,
            'status' => 'confirmed',
        ]);

        $settings = PropertySetting::query()->firstOrCreate(
            ['identifier' => 'property'],
            [
                'property_name' => 'RanahStay',
                'property_province' => 'Sumatera Barat',
            ],
        );
        $settings->forceFill([
            'disaster_mode_active' => true,
            'active_bmkg_alerts' => [[
                'title' => 'Hujan Lebat di Sumatera Barat',
                'description' => 'Waspada banjir dan longsor.',
                'published_at' => 'Wed, 30 Dec 2026 02:00:00 +0000',
            ]],
        ])->save();

        $this->actingAs($user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('Pemberitahuan cuaca &amp; bencana via WhatsApp', false)
            ->assertViewHas('disasterWhatsappUrl', function (?string $url) use ($booking): bool {
                if ($url === null) {
                    return false;
                }

                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                $message = (string) ($query['text'] ?? '');

                return str_starts_with($url, 'https://wa.me/6281234567890?text=')
                    && str_contains($message, 'cuaca di Sumatera Barat sedang tidak mendukung dan terjadi bencana alam')
                    && str_contains($message, '/booking-actions/'.$booking->getKey())
                    && str_contains($message, $booking->publicInvoiceUrl());
            });

        $settings->forceFill([
            'active_bmkg_alerts' => [],
        ])->save();

        $this->actingAs($user)
            ->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertDontSee('Pemberitahuan cuaca &amp; bencana via WhatsApp', false)
            ->assertViewHas('disasterWhatsappUrl', null);
    }
}
