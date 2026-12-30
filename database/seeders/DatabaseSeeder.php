<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Policy;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! User::query()->where('email', 'test@example.com')->exists()) {
            User::updateOrCreate(
                ['email' => 'test@example.com'],
                [
                    'name' => 'Test User',
                    'email' => 'test@example.com',
                    'password' => bcrypt('password'),
                ]
            );
        }

        $standardRoom = Room::updateOrCreate(
            ['name' => 'Kamar Standar'],
            ['capacity' => 2, 'price' => 350000, 'is_active' => true],
        );
        $deluxeRoom = Room::updateOrCreate(
            ['name' => 'Kamar Deluxe'],
            ['capacity' => 3, 'price' => 550000, 'is_active' => true],
        );
        $familyRoom = Room::updateOrCreate(
            ['name' => 'Kamar Keluarga'],
            ['capacity' => 4, 'price' => 750000, 'is_active' => true],
        );

        $raka = Guest::updateOrCreate(
            ['phone' => '6283800270467'],
            ['name' => 'Raka Pratama'],
        );
        $siti = Guest::updateOrCreate(
            ['phone' => '6282286484323'],
            ['name' => 'Siti Rahma'],
        );
        $bima = Guest::updateOrCreate(
            ['phone' => '6282287144944'],
            ['name' => 'Bima Santoso'],
        );

        $today = now();
        $tomorrow = $today->copy()->addDay();

        Booking::updateOrCreate(
            ['code' => 'RS-DEMO-001'],
            [
                'token' => 'demo-booking-token-001',
                'guest_id' => $raka->id,
                'room_id' => $standardRoom->id,
                'check_in' => $tomorrow->toDateString(),
                'check_out' => $tomorrow->copy()->addDays(2)->toDateString(),
                'total' => 700000,
                'status' => 'confirmed',
                'checked_in_at' => null,
            ],
        );

        Booking::updateOrCreate(
            ['code' => 'RS-DEMO-002'],
            [
                'token' => 'demo-booking-token-002',
                'guest_id' => $siti->id,
                'room_id' => $deluxeRoom->id,
                'check_in' => $today->copy()->subDay()->toDateString(),
                'check_out' => $today->copy()->addDay()->toDateString(),
                'total' => 1100000,
                'status' => 'checked_in',
                'checked_in_at' => $today,
            ],
        );

        Booking::updateOrCreate(
            ['code' => 'RS-DEMO-003'],
            [
                'token' => 'demo-booking-token-003',
                'guest_id' => $bima->id,
                'room_id' => $familyRoom->id,
                'check_in' => $today->copy()->addDays(3)->toDateString(),
                'check_out' => $today->copy()->addDays(5)->toDateString(),
                'total' => 1500000,
                'status' => 'confirmed',
                'checked_in_at' => null,
            ],
        );

        $policy = Policy::query()->firstOrNew();
        $policy->fill([
            'refund_percent' => 100,
            'max_reschedule_days' => 30,
        ]);
        $policy->save();
    }
}
