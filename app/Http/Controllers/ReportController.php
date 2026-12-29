<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Contracts\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $bookingSummary = Booking::query()
            ->toBase()
            ->selectRaw('COUNT(*) as total_bookings')
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as confirmed_bookings', ['confirmed'])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as checked_in_bookings', ['checked_in'])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as cancelled_bookings', ['cancelled'])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status IN (?, ?) THEN total ELSE 0 END), 0) as active_booking_value',
                ['confirmed', 'checked_in'],
            )
            ->first();

        $recentBookings = Booking::query()
            ->with(['guest:id,name', 'room:id,name'])
            ->latest('created_at')
            ->limit(10)
            ->get(['id', 'code', 'guest_id', 'room_id', 'check_in', 'check_out', 'total', 'status']);

        return view('reports.index', compact('bookingSummary', 'recentBookings'));
    }
}
