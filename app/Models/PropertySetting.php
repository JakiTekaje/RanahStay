<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertySetting extends Model
{
    protected $fillable = [
        'identifier',
        'property_name',
        'property_province',
        'address',
        'contact_email',
        'contact_phone',
        'policy',
        'user_cancellation_refund_percent',
        'disaster_refund_percent',
        'max_reschedule_shift_days',
        'public_action_link_hours',
        'disaster_mode_active',
        'disaster_mode_confirmed_at',
        'disaster_mode_confirmed_by',
        'property_access_reopened',
        'active_bmkg_alerts',
        'bmkg_status',
        'bmkg_error',
    ];

    protected function casts(): array
    {
        return [
            'user_cancellation_refund_percent' => 'integer',
            'disaster_refund_percent' => 'integer',
            'max_reschedule_shift_days' => 'integer',
            'public_action_link_hours' => 'integer',
            'disaster_mode_active' => 'boolean',
            'disaster_mode_confirmed_at' => 'datetime',
            'property_access_reopened' => 'boolean',
            'active_bmkg_alerts' => 'array',
            'bmkg_checked_at' => 'datetime',
        ];
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disaster_mode_confirmed_by');
    }
}
