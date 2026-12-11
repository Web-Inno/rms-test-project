<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('booking_reference', 24)->unique();
            $table->string('access_token', 64)->unique();
            $table->string('qr_token', 64)->nullable()->unique();
            $table->foreignId('table_id')->constrained('tables')->cascadeOnDelete();
            $table->foreignId('table_session_id')->nullable()->constrained('table_sessions')->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 40);
            $table->unsignedSmallInteger('party_size');
            $table->date('reservation_date');
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->unsignedSmallInteger('duration_minutes')->default(90);
            $table->unsignedSmallInteger('buffer_minutes')->default(15);
            $table->string('status', 32)->default('pending_review');
            $table->decimal('deposit_amount', 10, 2)->default(0);
            $table->string('deposit_status', 32)->default('pending_review');
            $table->string('payment_method', 32)->default('mmqr');
            $table->string('payment_reference', 120)->nullable();
            $table->string('payment_proof_path', 255)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('hold_expires_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['table_id', 'status', 'start_time', 'end_time'], 'res_table_window_idx');
            $table->index(['reservation_date', 'status'], 'res_date_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
