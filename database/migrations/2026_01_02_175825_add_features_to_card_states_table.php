<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add user-specific state fields to card_states table
        Schema::table('card_states', function (Blueprint $table) {
            $table->boolean('is_suspended')->default(false)->after('retrievability');
            $table->boolean('is_leech')->default(false)->after('is_suspended');
            $table->integer('leech_threshold')->nullable()->after('is_leech');
            $table->timestamp('suspended_at')->nullable()->after('leech_threshold');

            $table->index('is_suspended');
            $table->index('is_leech');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('card_states', function (Blueprint $table) {
            $table->dropIndex(['is_suspended']);
            $table->dropIndex(['is_leech']);
            $table->dropColumn([
                'is_suspended',
                'is_leech',
                'leech_threshold',
                'suspended_at',
            ]);
        });
    }
};
