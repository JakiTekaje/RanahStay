<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingChangeRequest extends Model
{
    protected $fillable = [
        'booking_id',
        'action_type',
        'cancellation_reason',
        'new_check_in',
        'new_check_out',
        'proposed_total',
        'status',
        'refund_percent',
        'refund_amount',
        'refund_status',
        'refund_processed_at',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'new_check_in' => 'date',
            'new_check_out' => 'date',
            'refund_percent' => 'integer',
            'refund_amount' => 'decimal:2',
            'proposed_total' => 'decimal:2',
            'refund_processed_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
