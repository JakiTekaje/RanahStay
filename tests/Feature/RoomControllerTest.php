<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RoomControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_room_pages_render_and_valid_data_creates_a_room(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('rooms.index'))->assertOk()->assertSee('Tambah kamar');
        $this->get(route('rooms.create'))->assertOk()->assertSee('Harga per malam');

        $response = $this->post(route('rooms.store'), [
            'name' => 'Kamar Anggrek',
            'capacity' => 3,
            'price' => 425000,
            'is_active' => 1,
        ]);

        $room = Room::query()->firstOrFail();
        $response->assertRedirect(route('rooms.show', $room));
        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'name' => 'Kamar Anggrek',
            'capacity' => 3,
            'price' => 425000,
            'is_active' => 1,
        ]);

        $this->get(route('rooms.show', $room))->assertOk()->assertSee($room->name);
        $this->get(route('rooms.edit', $room))->assertOk()->assertSee('Ubah kamar');
    }

    public function test_room_with_a_booking_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $guest = Guest::query()->create([
            'name' => 'Tamu Kamar',
            'phone' => '081234567899',
        ]);
        $room = Room::query()->create([
            'name' => 'Kamar Terisi',
            'capacity' => 2,
            'price' => 300000,
            'is_active' => true,
        ]);
        Booking::query()->create([
            'code' => 'RS-ROOM-BOOKING',
            'token' => 'room-booking-token',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-03-10',
            'check_out' => '2027-03-11',
            'total' => 300000,
            'status' => 'confirmed',
        ]);

        $response = $this->actingAs($user)->delete(route('rooms.destroy', $room));

        $response->assertSessionHasErrors('room');
        $this->assertModelExists($room);
    }
}
