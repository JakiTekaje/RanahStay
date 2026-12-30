<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Services\LiveRiskDataService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(LiveRiskDataService $riskDataService): View
    {
        $now = now();
        $startDate = $now->copy()->startOfDay()->subDays(6);

        $bookingCountsByDate = Booking::query()
            ->whereBetween('created_at', [$startDate, $now->copy()->endOfDay()])
            ->selectRaw('DATE(created_at) as booking_date, COUNT(*) as booking_count')
            ->groupByRaw('DATE(created_at)')
            ->pluck('booking_count', 'booking_date');

        $bookings = Booking::query()
            ->with(['guest:id,name', 'room:id,name'])
            ->latest('created_at')
            ->limit(5)
            ->get(['id', 'code', 'guest_id', 'room_id', 'check_in', 'total', 'status']);

        $dashboardData = [
            'statistics' => [
                [
                    'label' => 'Total Booking',
                    'value' => Booking::query()->count(),
                    'description' => 'Semua status',
                    'icon' => '📋',
                    'color' => 'green',
                ],
                [
                    'label' => 'Booking Dikonfirmasi',
                    'value' => Booking::query()->where('status', 'confirmed')->count(),
                    'description' => 'Status confirmed',
                    'icon' => '✅',
                    'color' => 'blue',
                ],
                [
                    'label' => 'Booking Menginap',
                    'value' => Booking::query()->where('status', 'checked_in')->count(),
                    'description' => 'Status checked in',
                    'icon' => '🛏',
                    'color' => 'orange',
                ],
                [
                    'label' => 'Kamar Aktif',
                    'value' => Room::query()->where('is_active', true)->count(),
                    'description' => 'Siap digunakan',
                    'icon' => '🚪',
                    'color' => 'purple',
                ],
            ],
            'chartData' => collect(range(0, 6))
                ->map(function (int $daysAgo) use ($startDate, $bookingCountsByDate): array {
                    $date = $startDate->copy()->addDays($daysAgo);
                    $dateString = $date->toDateString();

                    return [
                        'date' => $dateString,
                        'count' => (int) ($bookingCountsByDate[$dateString] ?? 0),
                    ];
                })
                ->all(),
            'bookings' => $bookings
                ->map(fn (Booking $booking): array => [
                    'code' => $booking->code,
                    'guestName' => $booking->guest->name,
                    'roomName' => $booking->room->name,
                    'checkIn' => $booking->check_in,
                    'total' => (float) $booking->total,
                    'status' => $booking->status,
                ])
                ->all(),
            'year' => $now->year,
            'riskData' => $riskDataService->snapshot(),
        ];

        return view('dashboard', compact('dashboardData'));
    }
}
