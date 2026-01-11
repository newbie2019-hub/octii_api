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
        Schema::create('review_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('card_id')->constrained()->onDelete('cascade');
            $table->foreignId('card_state_id')->constrained()->onDelete('cascade');
            $table->tinyInteger('rating'); // 1-4
            $table->integer('review_duration_ms');
            $table->tinyInteger('state_before');
            $table->tinyInteger('state_after');
            $table->float('stability_before', 8, 4);
            $table->float('stability_after', 8, 4);
            $table->float('difficulty_before', 8, 4);
            $table->float('difficulty_after', 8, 4);
            $table->timestamp('reviewed_at');
            $table->timestamps();

            $table->index(['user_id', 'reviewed_at']);
            $table->index(['card_id', 'reviewed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('review_logs');
    }
};
