<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountSettingsRequest;
use App\Http\Requests\UpdatePasswordSettingsRequest;
use App\Http\Requests\UpdatePropertySettingsRequest;
use App\Models\PropertySetting;
use App\Models\User;
use App\Services\BmkgWeatherAlertMonitor;
use App\Services\PropertyGeocoder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(Request $request, BmkgWeatherAlertMonitor $monitor): View
    {
        $user = $this->authenticatedUser($request);
        $propertySettings = PropertySetting::current();
        $bmkgStatus = $monitor->refresh();
        $resolvedLocation = $propertySettings->resolvedLocation();

        return view('settings.index', compact('user', 'propertySettings', 'bmkgStatus', 'resolvedLocation'));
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
        PropertyGeocoder $geocoder,
    ): RedirectResponse {
        $propertySettings = PropertySetting::current();
        $attributes = $request->validated();
        $city = trim((string) $attributes['property_city']);
        $province = trim((string) $attributes['property_province']);
        $manualLatitude = $attributes['property_latitude'] ?? null;
        $manualLongitude = $attributes['property_longitude'] ?? null;
        $hasManualCoordinates = $manualLatitude !== null && $manualLongitude !== null;
        $locationChanged = $city !== (string) $propertySettings->property_city
            || $province !== (string) $propertySettings->property_province;
        $hasStoredCoordinates = $propertySettings->property_latitude !== null
            && $propertySettings->property_longitude !== null;

        if ($hasManualCoordinates) {
            $attributes['property_latitude'] = (float) $manualLatitude;
            $attributes['property_longitude'] = (float) $manualLongitude;
        } elseif ($locationChanged || ! $hasStoredCoordinates) {
            $coordinates = $geocoder->geocode($city, $province);

            if ($coordinates === null) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'property_city' => 'Lokasi penginapan tidak dapat ditemukan otomatis. Periksa kembali kota/provinsi atau isi koordinat secara manual.',
                    ]);
            }

            $attributes['property_latitude'] = $coordinates['latitude'];
            $attributes['property_longitude'] = $coordinates['longitude'];
        } else {
            unset($attributes['property_latitude'], $attributes['property_longitude']);
        }

        $attributes['property_city'] = $city;
        $attributes['property_province'] = $province;
        $propertySettings->fill($attributes)->save();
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

        $propertySettings = PropertySetting::current();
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

        $propertySettings = PropertySetting::current();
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
