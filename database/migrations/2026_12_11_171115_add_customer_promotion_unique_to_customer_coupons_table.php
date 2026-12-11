<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_coupons', function (Blueprint $table) {
            $table->unique(
                ['customer_id', 'promotion_id'],
                'customer_promotion_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('customer_coupons', function (Blueprint $table) {
            $table->dropUnique('customer_promotion_unique');
        });
    }
};
