<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_id')->constrained('tables')->cascadeOnDelete();
            $table->string('join_code', 8);
            $table->string('status', 20)->default('active');
            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['table_id', 'status']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('table_session_id')->nullable()->after('table_id')->constrained('table_sessions')->nullOnDelete();
            $table->foreignId('payment_reviewed_by')->nullable()->after('payment_reviewed_at')->constrained('users')->nullOnDelete();
            $table->foreignId('cash_collected_by')->nullable()->after('payment_reviewed_by')->constrained('users')->nullOnDelete();
            $table->timestamp('cash_collected_at')->nullable()->after('cash_collected_by');
            $table->string('cash_collection_point', 20)->nullable()->after('cash_collected_at');
            $table->timestamp('stock_restored_at')->nullable()->after('cash_collection_point');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('table_session_id');
            $table->dropConstrainedForeignId('payment_reviewed_by');
            $table->dropConstrainedForeignId('cash_collected_by');
            $table->dropColumn(['cash_collected_at', 'cash_collection_point', 'stock_restored_at']);
        });

        Schema::dropIfExists('table_sessions');
    }
};
