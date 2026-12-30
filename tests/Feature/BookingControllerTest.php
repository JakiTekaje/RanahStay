<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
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
}
