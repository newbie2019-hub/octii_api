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
        Schema::create('hourly_study_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->date('study_date');
            $table->tinyInteger('study_hour'); // 0-23
            $table->integer('cards_studied')->default(0);
            $table->integer('correct_reviews')->default(0); // rating >= 3
            $table->integer('incorrect_reviews')->default(0); // rating < 3
            $table->integer('total_review_time_ms')->default(0);
            $table->decimal('avg_time_per_card_ms', 10, 2)->default(0);
            $table->decimal('accuracy_percentage', 5, 2)->default(0); // 0-100
            $table->timestamps();

            // Composite unique constraint
            $table->unique(['user_id', 'study_date', 'study_hour']);

            // Indexes for efficient queries
            $table->index(['user_id', 'study_date']);
            $table->index(['study_date', 'study_hour']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hourly_study_metrics');
    }
};
