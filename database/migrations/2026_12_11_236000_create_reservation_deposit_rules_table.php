<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_deposit_rules', function (Blueprint $table) {
            $table->id();
            $table->string('label', 120)->nullable();
            $table->unsignedSmallInteger('min_party_size');
            $table->unsignedSmallInteger('max_party_size');
            $table->unsignedSmallInteger('duration_minutes');
            $table->decimal('deposit_amount', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'duration_minutes', 'min_party_size', 'max_party_size'], 'res_dep_rules_lookup_idx');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('deposit_rule_id')
                ->nullable()
                ->after('table_session_id')
                ->constrained('reservation_deposit_rules')
                ->nullOnDelete();
            $table->string('deposit_rule_label', 120)
                ->nullable()
                ->after('deposit_rule_id');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('deposit_rule_id');
            $table->dropColumn('deposit_rule_label');
        });

        Schema::dropIfExists('reservation_deposit_rules');
    }
};
