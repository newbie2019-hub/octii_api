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
        Schema::create('card_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->float('stability', 8, 4);
            $table->float('difficulty', 8, 4);
            $table->integer('elapsed_days')->default(0);
            $table->integer('scheduled_days')->default(0);
            $table->integer('reps')->default(0);
            $table->integer('lapses')->default(0);
            $table->tinyInteger('state')->default(0); // 0=New, 1=Learning, 2=Review, 3=Relearning
            $table->timestamp('last_review')->nullable();
            $table->timestamp('due');
            $table->float('retrievability', 8, 6)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['card_id', 'user_id']);
            $table->index(['user_id', 'due']);
            $table->index('state');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('card_states');
    }
};
