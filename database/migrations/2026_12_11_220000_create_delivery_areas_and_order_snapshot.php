<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_areas', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('delivery_area_id')
                ->nullable()
                ->after('table_session_id')
                ->constrained('delivery_areas')
                ->nullOnDelete();
            $table->string('delivery_area_name', 120)
                ->nullable()
                ->after('delivery_area_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_area_id');
            $table->dropColumn('delivery_area_name');
        });

        Schema::dropIfExists('delivery_areas');
    }
};
