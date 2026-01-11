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
        Schema::table('users', function (Blueprint $table) {
            $table->string('status')->nullable()->after('avatar'); // student, working, etc.
            $table->string('focus_area')->nullable()->after('status'); // what they're focusing on
            $table->string('referral_source')->nullable()->after('focus_area'); // how did they hear about us
            $table->timestamp('onboarding_completed_at')->nullable()->after('referral_source');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['status', 'focus_area', 'referral_source', 'onboarding_completed_at']);
        });
    }
};
