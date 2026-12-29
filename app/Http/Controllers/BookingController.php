<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Models\Guest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    { 
        $rooms = Room::all();
        $guests = Guest::all();
        return view('', compact(''));
        
       
        }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
         $validate = request()->validate([
            "code" => ['required', 'unique:booking'],
            "token" => ['required', 'unique:booking'],
            "guest_id" => ['required', 'unique:bookings', 'exists:guests,id'],
            "room_id" => ['required', 'unique:rooms', 'exists:rooms,id'],
            "check_in" => ['required'],
            "check_out" => ['required'],
            "total" => ['required'],
            "status" => ['required'],
            "checked_in_at" => ['required'],

        ]);
            Booking::create($validate);
            return redirect()->route('')
            ->with('success','');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Booking $booking)
    {
        //
        return view('', [
            'booking' => $booking,
             'guests' => Guest::all(),
             'rooms' => Room::all(),
        ]);

    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Booking $booking)
    {
        //
         $validate = request()->validate([
            "code" => ['required', 'unique:booking'.$booking->id],
            "token" => ['required', 'unique:booking'.$booking->id],
            "guest_id" => ['required', 'exists:guests,id'],
            "room_id" => ['required', 'exists:rooms,id'],
            "check_in" => ['required'],
            "check_out" => ['required'],
            "total" => ['required'],
            "status" => ['required'],
            "checked_in_at" => ['required'],

        ]);
            Booking::create($validate);
            return redirect()->route('')
            ->with('success','');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Booking $booking)
    {
        //
        $booking->delete();

        return redirect()
            ->route('')
            ->with('success', 'Berhasil Menghapus Data');
    }
}
