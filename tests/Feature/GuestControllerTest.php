<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class GuestControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_pages_render_and_valid_data_creates_a_guest(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('guests.index'))->assertOk()->assertSee('Tambah tamu');
        $this->get(route('guests.create'))->assertOk()->assertSee('Nama lengkap');

        $response = $this->post(route('guests.store'), [
            'name' => 'Pengunjung Baru',
            'phone' => '081200000001',
        ]);

        $guest = Guest::query()->firstOrFail();
        $response->assertRedirect(route('guests.show', $guest));
        $this->assertDatabaseHas('guests', [
            'id' => $guest->id,
            'name' => 'Pengunjung Baru',
            'phone' => '081200000001',
        ]);

        $this->get(route('guests.show', $guest))->assertOk()->assertSee($guest->name);
        $this->get(route('guests.edit', $guest))->assertOk()->assertSee('Ubah data tamu');
    }

    public function test_guest_with_a_booking_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $guest = Guest::query()->create([
            'name' => 'Tamu Terkait',
            'phone' => '081233333333',
        ]);
        $room = Room::query()->create([
            'name' => 'Kamar Terkait',
            'capacity' => 2,
            'price' => 300000,
            'is_active' => true,
        ]);
        Booking::query()->create([
            'code' => 'RS-GUEST-BOOKING',
            'token' => 'guest-booking-token',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-04-10',
            'check_out' => '2027-04-11',
            'total' => 300000,
            'status' => 'confirmed',
        ]);

        $response = $this->actingAs($user)->delete(route('guests.destroy', $guest));

        $response->assertSessionHasErrors('guest');
        $this->assertModelExists($guest);
    }
}
