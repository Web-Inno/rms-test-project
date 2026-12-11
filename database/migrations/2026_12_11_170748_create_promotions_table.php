<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->text('description')->nullable();

            // threshold, manual, scheduled
            $table->string('trigger_type')->default('threshold');

            // Lifetime spending target
            $table->decimal('target_spending', 12, 2)->nullable();

            // percentage or fixed
            $table->string('discount_type')->default('percentage');
            $table->decimal('discount_value', 10, 2);

            $table->decimal('minimum_order_amount', 10, 2)->default(0);
            $table->decimal('maximum_discount', 10, 2)->nullable();

            $table->unsignedInteger('coupon_validity_days')->default(30);

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
