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
            $table->timestamp('disaster_mode_confirmed_at')->nullable()->after('disaster_mode_active');
            $table->foreignId('disaster_mode_confirmed_by')
                ->nullable()
                ->after('disaster_mode_confirmed_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('property_settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('disaster_mode_confirmed_by');
            $table->dropColumn('disaster_mode_confirmed_at');
        });
    }
};
