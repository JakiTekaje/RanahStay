<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveRoomRequest;
use App\Models\Room;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class RoomController extends Controller
{
    public function index(): View
    {
        $rooms = Room::query()
            ->withCount('bookings')
            ->orderBy('name')
            ->paginate(15);

        return view('rooms.index', compact('rooms'));
    }

    public function create(): View
    {
        $room = new Room;

        return view('rooms.form', compact('room'));
    }

    public function store(SaveRoomRequest $request): RedirectResponse
    {
        $room = Room::query()->create($request->validated());

        return redirect()
            ->route('rooms.show', $room)
            ->with('success', 'Kamar berhasil ditambahkan.');
    }

    public function show(Room $room): View
    {
        $room->loadCount('bookings');

        return view('rooms.show', compact('room'));
    }

    public function edit(Room $room): View
    {
        return view('rooms.form', compact('room'));
    }

    public function update(SaveRoomRequest $request, Room $room): RedirectResponse
    {
        $room->update($request->validated());

        return redirect()
            ->route('rooms.show', $room)
            ->with('success', 'Kamar berhasil diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($room->bookings()->exists()) {
            return back()->withErrors([
                'room' => 'Kamar yang memiliki booking tidak dapat dihapus.',
            ]);
        }

        $room->delete();

        return redirect()
            ->route('rooms.index')
            ->with('success', 'Kamar berhasil dihapus.');
    }
}
