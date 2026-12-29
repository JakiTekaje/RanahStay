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
        Schema::create('booking_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('action_type');
            $table->string('cancellation_reason')->nullable();
            $table->date('new_check_in')->nullable();
            $table->date('new_check_out')->nullable();
            $table->decimal('proposed_total', 10, 2)->nullable();
            $table->string('status')->default('pending');
            $table->unsignedTinyInteger('refund_percent')->nullable();
            $table->decimal('refund_amount', 10, 2)->nullable();
            $table->string('refund_status')->nullable();
            $table->timestamp('refund_processed_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->index(['booking_id', 'status']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_change_requests');
    }
};
