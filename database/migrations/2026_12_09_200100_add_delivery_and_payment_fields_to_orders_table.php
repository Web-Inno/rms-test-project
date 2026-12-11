<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_type')->default('dine_in')->after('table_id');
            $table->string('customer_name')->nullable()->after('order_type');
            $table->string('customer_phone')->nullable()->after('customer_name');
            $table->text('delivery_address')->nullable()->after('customer_phone');
            $table->string('payment_method')->default('mmqr')->after('subtotal');
            $table->string('payment_status')->default('pending')->after('payment_method');
            $table->string('payment_reference')->nullable()->after('payment_status');
            $table->string('payment_proof_path')->nullable()->after('payment_reference');
            $table->text('rejection_reason')->nullable()->after('payment_proof_path');
            $table->timestamp('payment_reviewed_at')->nullable()->after('rejection_reason');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'order_type',
                'customer_name',
                'customer_phone',
                'delivery_address',
                'payment_method',
                'payment_status',
                'payment_reference',
                'payment_proof_path',
                'rejection_reason',
                'payment_reviewed_at',
            ]);
        });
    }
};
