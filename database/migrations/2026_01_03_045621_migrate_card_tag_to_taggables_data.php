<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * This migration handles the data migration from the old card_tag table
     * to the new polymorphic taggables table.
     */
    public function up(): void
    {
        // Check if the old card_tag table exists
        if (Schema::hasTable('card_tag')) {
            // Migrate data from card_tag to taggables
            DB::statement("
                INSERT INTO taggables (tag_id, taggable_id, taggable_type, created_at, updated_at)
                SELECT
                    tag_id,
                    card_id as taggable_id,
                    'App\\\\Models\\\\Card' as taggable_type,
                    created_at,
                    updated_at
                FROM card_tag
                ON CONFLICT (tag_id, taggable_id, taggable_type) DO NOTHING
            ");

            // Drop the old card_tag table
            Schema::dropIfExists('card_tag');
        }
    }

    /**
     * Reverse the migrations.
     *
     * Note: This is a one-way migration. Reversing would require recreating
     * the card_tag table and migrating data back, but since we're moving
     * to a better architecture, we don't support rollback.
     */
    public function down(): void
    {
        // Recreate card_tag table
        Schema::create('card_tag', function ($table) {
            $table->foreignId('card_id')->constrained()->onDelete('cascade');
            $table->foreignId('tag_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            $table->primary(['card_id', 'tag_id']);
        });

        // Migrate data back from taggables to card_tag (only for Card model)
        DB::statement("
            INSERT INTO card_tag (card_id, tag_id, created_at, updated_at)
            SELECT
                taggable_id as card_id,
                tag_id,
                created_at,
                updated_at
            FROM taggables
            WHERE taggable_type = 'App\\\\Models\\\\Card'
            ON CONFLICT (card_id, tag_id) DO NOTHING
        ");
    }
};
