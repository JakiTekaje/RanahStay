<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

class Booking extends Model
{
    protected $fillable = [
        'code',
        'token',
        'guest_id',
        'room_id',
        'check_in',
        'check_out',
        'total',
        'status',
        'checked_in_at',
    ];

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(BookingChangeRequest::class);
    }

    public function publicInvoiceUrl(): string
    {
        return URL::to(URL::signedRoute(
            'public.invoices.show',
            ['booking' => $this->getKey()],
            absolute: false,
        ));
    }
}
