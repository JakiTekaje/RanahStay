<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guest extends Model
{
    protected $fillable = [
        'name',
        'phone',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        $phone = preg_replace('/\D+/', '', $this->phone) ?? '';

        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62'.$phone;
        }

        if (preg_match('/^628\d{7,11}$/', $phone) !== 1) {
            return null;
        }

        $message ??= 'Halo, kami dari RanahStay. Silakan balas pesan ini jika Anda membutuhkan bantuan.';

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }
}
