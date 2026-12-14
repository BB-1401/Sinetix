<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings');
            $table->foreignId('ticket_id')->nullable()->constrained('tickets');
            $table->string('refund_method', 20); // SIMULATED | CASH
            $table->string('status', 20)->default('REQUESTED'); // REQUESTED | PROCESSED | REJECTED
            $table->string('reason')->nullable();
            $table->unsignedInteger('ticket_price')->default(0);
            $table->unsignedTinyInteger('refund_percentage')->default(0);
            $table->unsignedInteger('refund_amount')->default(0);
            $table->unsignedInteger('cancellation_fee')->default(0);
            $table->unsignedInteger('service_fee_retained')->default(0);
            $table->unsignedInteger('service_fee_refunded')->default(0);
            $table->foreignId('shift_id')->nullable()->constrained('staff_shifts');
            $table->foreignId('processed_by')->nullable()->constrained('users');
            $table->boolean('identity_verified')->default(false);
            $table->string('batch_id', 40)->nullable()->index();
            $table->string('reject_reason')->nullable();
            $table->timestamp('claim_expires_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('showtime_cancellations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('showtime_id')->constrained('showtimes');
            $table->string('batch_id', 40)->unique();
            $table->string('reason');
            $table->text('note')->nullable();
            $table->foreignId('cancelled_by')->constrained('users');
            $table->unsignedInteger('affected_bookings')->default(0);
            $table->unsignedInteger('affected_seats')->default(0);
            $table->unsignedBigInteger('total_refund')->default(0);
            $table->string('status', 20)->default('RUNNING'); // RUNNING | DONE | PARTIAL_FAILED
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users');
            $table->string('actor_role', 20)->nullable();
            $table->string('action', 80)->index();
            $table->string('entity_type', 60)->nullable();
            $table->string('entity_id', 60)->nullable();
            $table->string('summary');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('staff_incident_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('users');
            $table->foreignId('studio_id')->nullable()->constrained('studios');
            $table->string('booking_code', 32)->nullable();
            $table->string('ticket_code', 40)->nullable();
            $table->text('note');
            $table->string('status', 20)->default('OPEN'); // OPEN | RESOLVED
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_incident_reports');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('showtime_cancellations');
        Schema::dropIfExists('refunds');
    }
};
