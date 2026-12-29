<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_report_summarizes_database_bookings_without_counting_cancelled_value(): void
    {
        $user = User::factory()->create();
        $guest = Guest::query()->create([
            'name' => 'Tamu Laporan',
            'phone' => '081234567801',
        ]);
        $room = Room::query()->create([
            'name' => 'Kamar Laporan',
            'capacity' => 2,
            'price' => 350000,
            'is_active' => true,
        ]);
        Booking::query()->create([
            'code' => 'RS-REPORT-001',
            'token' => 'report-active-token',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-05-10',
            'check_out' => '2027-05-11',
            'total' => 350000,
            'status' => 'confirmed',
        ]);
        Booking::query()->create([
            'code' => 'RS-REPORT-002',
            'token' => 'report-cancelled-token',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-05-12',
            'check_out' => '2027-05-13',
            'total' => 900000,
            'status' => 'cancelled',
        ]);

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk()
            ->assertViewIs('reports.index')
            ->assertSee('10 booking terbaru')
            ->assertSee('RS-REPORT-001')
            ->assertSee('RS-REPORT-002')
            ->assertViewHas('bookingSummary', function (object $summary): bool {
                return (int) $summary->total_bookings === 2
                    && (int) $summary->confirmed_bookings === 1
                    && (int) $summary->checked_in_bookings === 0
                    && (int) $summary->cancelled_bookings === 1
                    && (float) $summary->active_booking_value === 350000.0;
            });
    }

    public function test_empty_report_shows_zero_values_and_no_bookings_message(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('reports.index'));

        $response->assertOk()
            ->assertSee('Belum ada data booking.')
            ->assertViewHas('bookingSummary', function (object $summary): bool {
                return (int) $summary->total_bookings === 0
                    && (float) $summary->active_booking_value === 0.0;
            });
    }
}
