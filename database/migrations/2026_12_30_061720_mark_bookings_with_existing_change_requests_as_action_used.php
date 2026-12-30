<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('bookings')
            ->whereNull('public_action_used_at')
            ->whereExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('booking_change_requests')
                    ->whereColumn('booking_change_requests.booking_id', 'bookings.id');
            })
            ->update(['public_action_used_at' => now()]);
    }

    /**
     * Preserve markers because backfilled and subsequently consumed links are indistinguishable.
     */
    public function down(): void {}
};
