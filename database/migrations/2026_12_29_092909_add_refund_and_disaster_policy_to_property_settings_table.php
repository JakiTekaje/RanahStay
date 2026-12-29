<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('property_settings', function (Blueprint $table) {
            $table->string('property_province')->default('Sumatera Barat');
            $table->unsignedTinyInteger('user_cancellation_refund_percent')->default(50);
            $table->unsignedTinyInteger('disaster_refund_percent')->default(80);
            $table->unsignedSmallInteger('max_reschedule_shift_days')->default(30);
            $table->unsignedSmallInteger('public_action_link_hours')->default(72);
            $table->boolean('disaster_mode_active')->default(false);
            $table->boolean('property_access_reopened')->default(true);
            $table->json('active_bmkg_alerts')->nullable();
            $table->string('bmkg_status')->default('unknown');
            $table->timestamp('bmkg_checked_at')->nullable();
            $table->text('bmkg_error')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('property_settings', function (Blueprint $table) {
            $table->dropColumn([
                'property_province',
                'user_cancellation_refund_percent',
                'disaster_refund_percent',
                'max_reschedule_shift_days',
                'public_action_link_hours',
                'disaster_mode_active',
                'property_access_reopened',
                'active_bmkg_alerts',
                'bmkg_status',
                'bmkg_checked_at',
                'bmkg_error',
            ]);
        });
    }
};
