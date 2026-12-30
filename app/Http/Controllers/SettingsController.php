<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountSettingsRequest;
use App\Http\Requests\UpdatePasswordSettingsRequest;
use App\Http\Requests\UpdatePropertySettingsRequest;
use App\Models\PropertySetting;
use App\Models\User;
use App\Services\BmkgWeatherAlertMonitor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(Request $request, BmkgWeatherAlertMonitor $monitor): View
    {
        $user = $this->authenticatedUser($request);
        $propertySettings = PropertySetting::query()->firstOrCreate(
            ['identifier' => 'property'],
            ['property_name' => config('app.name'), 'property_province' => 'Sumatera Barat'],
        );
        $bmkgStatus = $monitor->refresh();

        return view('settings.index', compact('user', 'propertySettings', 'bmkgStatus'));
    }

    public function updateAccount(UpdateAccountSettingsRequest $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $attributes = $request->validated();
        $emailChanged = $user->email !== $attributes['email'];

        $user->fill($attributes);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        return back()->with('success', 'Pengaturan akun berhasil diperbarui.');
    }

    public function updateProperty(
        UpdatePropertySettingsRequest $request,
        BmkgWeatherAlertMonitor $monitor,
    ): RedirectResponse {
        $propertySettings = PropertySetting::query()->firstOrCreate(
            ['identifier' => 'property'],
            ['property_name' => config('app.name'), 'property_province' => 'Sumatera Barat'],
        );
        $propertySettings->fill($request->validated())->save();
        $monitor->refresh();

        return back()->with('success', 'Informasi penginapan berhasil diperbarui.');
    }

    public function confirmDisasterMode(Request $request, BmkgWeatherAlertMonitor $monitor): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $bmkgStatus = $monitor->refresh();

        if ($bmkgStatus['status'] !== 'available' || $bmkgStatus['alerts'] === []) {
            return back()->withErrors([
                'disaster_mode' => 'Mode bencana hanya dapat diaktifkan setelah peringatan BMKG aktif berhasil diperiksa.',
            ]);
        }

        $propertySettings = PropertySetting::query()->firstOrCreate(
            ['identifier' => 'property'],
            ['property_name' => config('app.name'), 'property_province' => 'Sumatera Barat'],
        );
        $propertySettings->forceFill([
            'disaster_mode_active' => true,
            'disaster_mode_confirmed_at' => now(),
            'disaster_mode_confirmed_by' => $user->getKey(),
            'property_access_reopened' => false,
        ])->save();

        return back()->with('success', 'Mode bencana dikonfirmasi dan diaktifkan oleh operator.');
    }

    public function deactivateDisasterMode(Request $request): RedirectResponse
    {
        $this->authenticatedUser($request);

        $propertySettings = PropertySetting::query()->firstOrCreate(
            ['identifier' => 'property'],
            ['property_name' => config('app.name'), 'property_province' => 'Sumatera Barat'],
        );
        $propertySettings->forceFill([
            'disaster_mode_active' => false,
            'disaster_mode_confirmed_at' => null,
            'disaster_mode_confirmed_by' => null,
            'property_access_reopened' => true,
        ])->save();

        return back()->with('success', 'Mode bencana dinonaktifkan oleh operator. Kebijakan normal kembali berlaku.');
    }

    public function updatePassword(UpdatePasswordSettingsRequest $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);
        $user->fill($request->safe()->only(['password']))->save();
        $request->session()->regenerate();

        return back()->with('success', 'Password berhasil diperbarui.');
    }

    private function authenticatedUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
