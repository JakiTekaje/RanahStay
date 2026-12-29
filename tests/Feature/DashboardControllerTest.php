<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dashboard_displays_booking_data_from_the_database(): void
    {
        $today = now()->setDate(2026, 12, 29)->setTime(12, 0);
        $this->travelTo($today);

        $activeRoom = Room::query()->create([
            'name' => 'Kamar Aktif',
            'capacity' => 2,
            'price' => 350000,
            'is_active' => true,
        ]);
        Room::query()->create([
            'name' => 'Kamar Nonaktif',
            'capacity' => 2,
            'price' => 250000,
            'is_active' => false,
        ]);

        $confirmedGuest = Guest::query()->create([
            'name' => 'Tamu Konfirmasi',
            'phone' => '081111111111',
        ]);
        $checkedInGuest = Guest::query()->create([
            'name' => 'Tamu Menginap',
            'phone' => '082222222222',
        ]);

        $confirmedBooking = Booking::query()->create([
            'code' => 'RS-TEST-001',
            'token' => 'dashboard-test-token-001',
            'guest_id' => $confirmedGuest->id,
            'room_id' => $activeRoom->id,
            'check_in' => '2026-12-30',
            'check_out' => '2027-01-01',
            'total' => 700000,
            'status' => 'confirmed',
        ]);
        $confirmedBooking->forceFill([
            'created_at' => $today->copy()->subDays(6),
        ])->save();

        Booking::query()->create([
            'code' => 'RS-TEST-002',
            'token' => 'dashboard-test-token-002',
            'guest_id' => $checkedInGuest->id,
            'room_id' => $activeRoom->id,
            'check_in' => '2026-12-29',
            'check_out' => '2026-12-30',
            'total' => 1100000,
            'status' => 'checked_in',
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->get('/dashboard');

        $response->assertOk();
        $response->assertViewIs('dashboard');
        $response->assertSee('dashboard-data', false);
        $response->assertSee('RS-TEST-002', false);
        $response->assertViewHas('dashboardData', function (array $dashboardData): bool {
            return $dashboardData['statistics'][0]['value'] === 2
                && $dashboardData['statistics'][1]['value'] === 1
                && $dashboardData['statistics'][2]['value'] === 1
                && $dashboardData['statistics'][3]['value'] === 1
                && $dashboardData['chartData'][0] === [
                    'date' => '2026-12-23',
                    'count' => 1,
                ]
                && $dashboardData['chartData'][6] === [
                    'date' => '2026-12-29',
                    'count' => 1,
                ]
                && $dashboardData['bookings'][0]['code'] === 'RS-TEST-002'
                && $dashboardData['bookings'][0]['guestName'] === 'Tamu Menginap'
                && $dashboardData['bookings'][0]['roomName'] === 'Kamar Aktif';
        });
    }
}
