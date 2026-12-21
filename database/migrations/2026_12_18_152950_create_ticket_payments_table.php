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
        // One row per attempt to pay for a booking by card. A booking can have several
        // (a declined card, then another one); the gateway needs a new order ID each time.
        Schema::create('ticket_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_booking_id')->constrained()->cascadeOnDelete();
            $table->string('order_id', 40)->unique();
            $table->string('token', 40)->unique();
            $table->unsignedInteger('amount');
            $table->string('currency', 3);
            $table->string('status', 20)->default('started')->index();
            $table->string('gateway_status', 40)->nullable();
            $table->string('receipt', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_payments');
    }
};
