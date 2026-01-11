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
        Schema::table('study_sessions', function (Blueprint $table) {
            $table->integer('correct_reviews')->default(0)->after('cards_studied');
            $table->integer('incorrect_reviews')->default(0)->after('correct_reviews');
            $table->decimal('accuracy_percentage', 5, 2)->default(0)->after('incorrect_reviews');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('study_sessions', function (Blueprint $table) {
            $table->dropColumn(['correct_reviews', 'incorrect_reviews', 'accuracy_percentage']);
        });
    }
};
