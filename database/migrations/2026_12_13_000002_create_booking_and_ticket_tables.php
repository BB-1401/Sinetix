<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('showtime_id')->constrained('showtimes');
            $table->string('channel', 20)->default('ONLINE'); // ONLINE | COUNTER | WALKIN
            $table->foreignId('created_by_staff_id')->nullable()->constrained('users');
            $table->string('walkin_name')->nullable();
            $table->string('walkin_email')->nullable();
            $table->string('status', 30)->default('PENDING'); // PENDING | CONFIRMED | PARTIALLY_REFUNDED | USED | EXPIRED | CANCELLED | REFUNDED
            $table->unsignedBigInteger('ticket_subtotal')->default(0);
            $table->unsignedBigInteger('service_fee_total')->default(0);
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->json('policy_snapshot')->nullable();
            $table->timestamp('hold_expires_at')->nullable();
            $table->timestamp('pay_deadline_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamps();

            $table->index(['showtime_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('booking_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('showtime_id')->constrained('showtimes');
            $table->foreignId('seat_id')->constrained('seats');
            $table->string('seat_status', 20)->default('HELD'); // HELD | BOOKED | RELEASED
            $table->timestamp('held_until')->nullable();
            $table->unsignedInteger('price');
            $table->timestamps();

            $table->index(['showtime_id', 'seat_status']);
        });

        // Partial unique index: anti double booking (PostgreSQL & SQLite 3.8+)
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement("CREATE UNIQUE INDEX uq_active_seat ON booking_seats (showtime_id, seat_id) WHERE seat_status IN ('HELD','BOOKED')");
        }

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('method', 20); // VA | CARD | QRIS | COUNTER | CASH
            $table->string('status', 25)->default('PENDING'); // PENDING | PAID | FAILED | EXPIRED | REFUNDED | PARTIALLY_REFUNDED
            $table->unsignedBigInteger('amount');
            $table->string('va_number', 32)->nullable();
            $table->string('card_last4', 4)->nullable();
            $table->string('reference_code', 64)->unique();
            $table->foreignId('confirmed_by')->nullable()->constrained('users');
            $table->foreignId('shift_id')->nullable()->constrained('staff_shifts');
            $table->unsignedBigInteger('cash_received')->nullable();
            $table->unsignedBigInteger('change_amount')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('booking_seat_id')->constrained('booking_seats')->cascadeOnDelete();
            $table->foreignId('showtime_id')->constrained('showtimes');
            $table->foreignId('seat_id')->constrained('seats');
            $table->string('ticket_code', 40)->unique();
            $table->string('qr_signature', 128);
            $table->string('status', 20)->default('UNUSED'); // UNUSED | USED | CANCELLED
            $table->timestamp('used_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('ticket_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->nullable()->constrained('tickets');
            $table->string('ticket_code_input', 80);
            $table->foreignId('showtime_id')->nullable()->constrained('showtimes');
            $table->foreignId('studio_id')->nullable()->constrained('studios');
            $table->foreignId('staff_id')->constrained('users');
            $table->foreignId('shift_id')->nullable()->constrained('staff_shifts');
            $table->string('result', 20); // VALID | REJECTED
            $table->string('reason')->nullable();
            $table->timestamp('validated_at');
        });

        Schema::create('ticket_reprints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets');
            $table->foreignId('printed_by')->constrained('users');
            $table->timestamp('printed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_reprints');
        Schema::dropIfExists('ticket_validations');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('booking_seats');
        Schema::dropIfExists('bookings');
    }
};
