<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookingChangeRequestControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_approves_cancellation_and_can_mark_manual_refund_processed(): void
    {
        $user = User::factory()->create();
        $booking = $this->createBooking();
        $changeRequest = $booking->changeRequests()->create([
            'action_type' => 'cancel',
            'cancellation_reason' => 'personal',
            'status' => 'pending',
            'refund_percent' => 50,
            'refund_amount' => 500000,
            'refund_status' => 'pending_manual',
        ]);

        $response = $this->actingAs($user)
            ->post(route('booking-change-requests.approve', $changeRequest));

        $response->assertSessionHas('success', 'Permintaan berhasil disetujui.');
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('booking_change_requests', [
            'id' => $changeRequest->id,
            'status' => 'approved',
            'refund_status' => 'pending_manual',
        ]);

        $refundResponse = $this->post(route('booking-change-requests.refund-processed', $changeRequest));

        $refundResponse->assertSessionHas('success', 'Refund ditandai sudah diproses secara manual.');
        $this->assertDatabaseHas('booking_change_requests', [
            'id' => $changeRequest->id,
            'refund_status' => 'processed_manual',
        ]);
    }

    public function test_admin_approval_applies_requested_reschedule_and_quoted_total(): void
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
        $user = User::factory()->create();
        $booking = $this->createBooking();
        $changeRequest = $booking->changeRequests()->create([
            'action_type' => 'reschedule',
            'new_check_in' => '2027-06-20',
            'new_check_out' => '2027-06-22',
            'proposed_total' => 1000000,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->post(route('booking-change-requests.approve', $changeRequest));

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'check_in' => '2027-06-20 00:00:00',
            'check_out' => '2027-06-22 00:00:00',
            'total' => 1000000,
            'status' => 'confirmed',
        ]);
        $this->assertDatabaseHas('booking_change_requests', [
            'id' => $changeRequest->id,
            'status' => 'approved',
        ]);
    }

    public function test_admin_can_reject_a_pending_request_without_changing_booking(): void
    {
        $user = User::factory()->create();
        $booking = $this->createBooking();
        $changeRequest = $booking->changeRequests()->create([
            'action_type' => 'cancel',
            'cancellation_reason' => 'personal',
            'status' => 'pending',
            'refund_percent' => 50,
            'refund_amount' => 500000,
            'refund_status' => 'pending_manual',
        ]);

        $response = $this->actingAs($user)
            ->post(route('booking-change-requests.reject', $changeRequest));

        $response->assertSessionHas('success', 'Permintaan ditolak.');
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'confirmed',
        ]);
        $this->assertDatabaseHas('booking_change_requests', [
            'id' => $changeRequest->id,
            'status' => 'rejected',
        ]);
    }

    public function test_guest_cannot_review_booking_change_request(): void
    {
        $booking = $this->createBooking();
        $changeRequest = $booking->changeRequests()->create([
            'action_type' => 'cancel',
            'cancellation_reason' => 'personal',
            'status' => 'pending',
        ]);

        $this->get(route('booking-change-requests.index'))
            ->assertRedirect(route('login'));
        $this->post(route('booking-change-requests.approve', $changeRequest))
            ->assertRedirect(route('login'));
    }

    private function createBooking(): Booking
    {
        $guest = Guest::query()->create([
            'name' => 'Tamu Review',
            'phone' => '081234567809',
        ]);
        $room = Room::query()->create([
            'name' => 'Kamar Review',
            'capacity' => 2,
            'price' => 500000,
            'is_active' => true,
        ]);

        return Booking::query()->create([
            'code' => 'RS-REVIEW-BOOKING',
            'token' => 'review-booking-token',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-06-10',
            'check_out' => '2027-06-12',
            'total' => 1000000,
            'status' => 'confirmed',
        ]);
    }
}
