<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveGuestRequest;
use App\Models\Guest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class GuestController extends Controller
{
    public function index(): View
    {
        $guests = Guest::query()
            ->withCount('bookings')
            ->orderBy('name')
            ->paginate(15);

        return view('guests.index', compact('guests'));
    }

    public function create(): View
    {
        $guest = new Guest;

        return view('guests.form', compact('guest'));
    }

    public function store(SaveGuestRequest $request): RedirectResponse
    {
        $guest = Guest::query()->create($request->validated());

        return redirect()
            ->route('guests.show', $guest)
            ->with('success', 'Tamu berhasil ditambahkan.');
    }

    public function show(Guest $guest): View
    {
        $guest->loadCount('bookings');

        return view('guests.show', compact('guest'));
    }

    public function edit(Guest $guest): View
    {
        return view('guests.form', compact('guest'));
    }

    public function update(SaveGuestRequest $request, Guest $guest): RedirectResponse
    {
        $guest->update($request->validated());

        return redirect()
            ->route('guests.show', $guest)
            ->with('success', 'Data tamu berhasil diperbarui.');
    }

    public function destroy(Guest $guest): RedirectResponse
    {
        if ($guest->bookings()->exists()) {
            return back()->withErrors([
                'guest' => 'Tamu yang memiliki booking tidak dapat dihapus.',
            ]);
        }

        $guest->delete();

        return redirect()
            ->route('guests.index')
            ->with('success', 'Tamu berhasil dihapus.');
    }
}
