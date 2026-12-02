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
        // A show or other event that sells numbered seats online.
        Schema::create('ticket_events', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('kind')->nullable();
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->dateTime('starts_at');
            $table->string('date_label')->nullable();
            $table->string('venue');
            $table->string('venue_note')->nullable();
            $table->string('poster')->nullable();
            $table->json('hotlines')->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('booking_open')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('max_seats_per_booking')->default(10);
            $table->string('reference_prefix', 4)->default('TK');
            $table->json('blocked_seats')->nullable();
            $table->json('hidden_seats')->nullable();
            $table->timestamps();
        });

        // Ticket classes / price tiers of an event (VIP, Back, Balcony…).
        Schema::create('ticket_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_si')->nullable();
            $table->unsignedInteger('price');
            $table->string('tone', 20)->default('gold');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Blocks of seats that make up the seat map; each section sells one ticket class.
        Schema::create('ticket_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_class_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_si')->nullable();
            $table->string('prefix', 8);
            $table->unsignedSmallInteger('rows');
            $table->json('blocks');
            $table->string('numbering', 20)->default('serpentine');
            $table->string('row_labels', 10)->default('numbers');
            $table->unsignedSmallInteger('first_row')->default(1);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['ticket_event_id', 'prefix']);
        });

        Schema::create('ticket_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_event_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 16)->unique();
            $table->string('customer_name');
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->json('seat_details');
            $table->unsignedSmallInteger('seat_count');
            $table->unsignedInteger('total_amount');
            $table->string('status', 20)->default('pending')->index();
            $table->string('source', 20)->default('online');
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // One row per seat currently held by a pending or confirmed booking.
        // The unique index stops the same seat of an event ever being booked twice;
        // cancelling or releasing seats deletes their rows, which puts them back on sale.
        Schema::create('ticket_booking_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_booking_id')->constrained()->cascadeOnDelete();
            $table->string('seat_code', 30);
            $table->unsignedBigInteger('ticket_class_id')->nullable()->index();
            $table->unsignedInteger('price');
            $table->timestamps();

            $table->unique(['ticket_event_id', 'seat_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_booking_seats');
        Schema::dropIfExists('ticket_bookings');
        Schema::dropIfExists('ticket_sections');
        Schema::dropIfExists('ticket_classes');
        Schema::dropIfExists('ticket_events');
    }
};
