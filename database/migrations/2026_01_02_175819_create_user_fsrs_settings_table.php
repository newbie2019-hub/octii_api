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
        Schema::create('user_fsrs_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->onDelete('cascade');
            $table->json('fsrs_parameters'); // 22 FSRS-6 weights
            $table->float('request_retention', 4, 3)->default(0.90);
            $table->integer('maximum_interval')->default(36500);
            $table->float('easy_bonus', 4, 2)->default(1.30);
            $table->float('hard_factor', 4, 2)->default(1.20);
            $table->integer('new_cards_per_day')->default(20);
            $table->integer('reviews_per_day')->default(200);
            $table->json('learning_steps'); // [1, 10] minutes
            $table->integer('graduating_interval')->default(1);
            $table->integer('easy_interval')->default(4);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_fsrs_settings');
    }
};
