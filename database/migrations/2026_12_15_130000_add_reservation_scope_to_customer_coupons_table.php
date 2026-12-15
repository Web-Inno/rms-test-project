<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_coupons', function (Blueprint $table) {
            $table->foreignId('reservation_id')
                ->nullable()
                ->after('promotion_id')
                ->constrained('reservations')
                ->nullOnDelete();

            $table->foreignId('table_session_id')
                ->nullable()
                ->after('reservation_id')
                ->constrained('table_sessions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_coupons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('table_session_id');
            $table->dropConstrainedForeignId('reservation_id');
        });
    }
};
