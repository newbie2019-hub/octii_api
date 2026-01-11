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
        Schema::create('study_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('deck_id')->nullable()->constrained()->onDelete('cascade');
            $table->date('session_date');
            $table->integer('cards_studied')->default(0);
            $table->integer('new_cards')->default(0);
            $table->integer('review_time_seconds')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'session_date', 'deck_id']);
            $table->index(['user_id', 'session_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('study_sessions');
    }
};
