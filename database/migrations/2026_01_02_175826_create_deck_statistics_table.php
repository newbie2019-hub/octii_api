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
        Schema::create('deck_statistics', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('deck_id')->constrained()->onDelete('cascade');
            $table->integer('total_cards')->default(0);
            $table->integer('new_count')->default(0);
            $table->integer('learning_count')->default(0);
            $table->integer('review_count')->default(0);
            $table->integer('relearning_count')->default(0);
            $table->integer('mastered_count')->default(0);
            $table->integer('suspended_count')->default(0);
            $table->integer('leech_count')->default(0);
            $table->decimal('mastery_percentage', 5, 2)->default(0);
            $table->decimal('average_retention', 5, 4)->default(0);
            $table->integer('daily_review_count')->default(0);
            $table->integer('daily_new_count')->default(0);
            $table->timestamp('last_calculated_at')->nullable();
            $table->timestamps();

            $table->primary(['user_id', 'deck_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deck_statistics');
    }
};
