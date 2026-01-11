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
        Schema::create('deck_presets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deck_id')->unique()->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->json('fsrs_parameters')->nullable();
            $table->float('request_retention', 4, 3)->nullable();
            $table->json('learning_steps')->nullable();
            $table->integer('graduating_interval')->nullable();
            $table->integer('easy_interval')->nullable();
            $table->integer('new_cards_per_day')->nullable();
            $table->integer('reviews_per_day')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deck_presets');
    }
};
