<?php

namespace App\Services;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TagService
{
    /**
     * Get all tags for a user with counts.
     */
    public function getUserTags(int $userId): Collection
    {
        return Tag::where('user_id', $userId)
            ->withCount(['cards', 'decks'])
            ->orderBy('name')
            ->get();
    }

    /**
     * Get a single tag by ID for a specific user.
     */
    public function getTag(int $tagId, int $userId): ?Tag
    {
        return Tag::where('id', $tagId)
            ->where('user_id', $userId)
            ->withCount(['cards', 'decks'])
            ->first();
    }

    /**
     * Create a new tag.
     */
    public function createTag(int $userId, array $data): Tag
    {
        return DB::transaction(function () use ($userId, $data) {
            $tag = Tag::create([
                'user_id' => $userId,
                'name' => $data['name'],
                'color' => $data['color'] ?? $this->generateRandomColor(),
            ]);

            Log::info('Tag created successfully', [
                'tag_id' => $tag->id,
                'user_id' => $userId,
            ]);

            return $tag;
        });
    }

    /**
     * Update an existing tag.
     */
    public function updateTag(int $tagId, int $userId, array $data): ?Tag
    {
        $tag = $this->getTag($tagId, $userId);

        if (!$tag) {
            return null;
        }

        return DB::transaction(function () use ($tag, $data) {
            $tag->update($data);

            Log::info('Tag updated successfully', [
                'tag_id' => $tag->id,
            ]);

            return $tag->fresh()->loadCount(['cards', 'decks']);
        });
    }

    /**
     * Delete a tag.
     */
    public function deleteTag(int $tagId, int $userId): bool
    {
        $tag = Tag::where('id', $tagId)
            ->where('user_id', $userId)
            ->first();

        if (!$tag) {
            return false;
        }

        return DB::transaction(function () use ($tag) {
            // Detach from all cards and decks first
            $tag->cards()->detach();
            $tag->decks()->detach();

            $tag->delete();

            Log::info('Tag deleted successfully', [
                'tag_id' => $tag->id,
            ]);

            return true;
        });
    }

    /**
     * Generate a random hex color for tags.
     */
    private function generateRandomColor(): string
    {
        $colors = [
            '#3B82F6', // Blue
            '#EF4444', // Red
            '#10B981', // Green
            '#F59E0B', // Amber
            '#8B5CF6', // Purple
            '#EC4899', // Pink
            '#06B6D4', // Cyan
            '#F97316', // Orange
        ];

        return $colors[array_rand($colors)];
    }
}

