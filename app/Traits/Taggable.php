<?php

namespace App\Traits;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait Taggable
{
    /**
     * Get all of the tags for the model.
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->withTimestamps();
    }

    /**
     * Sync tags by names (creates tags if they don't exist for the user)
     *
     * @param array $tagNames
     * @param int $userId
     * @return void
     */
    public function syncTagsByNames(array $tagNames, int $userId): void
    {
        $tagIds = [];

        foreach ($tagNames as $tagName) {
            $tag = Tag::firstOrCreate(
                ['user_id' => $userId, 'name' => $tagName],
                ['color' => $this->generateRandomColor()]
            );
            $tagIds[] = $tag->id;
        }

        $this->tags()->sync($tagIds);
    }

    /**
     * Attach tags by IDs
     *
     * @param array $tagIds
     * @return void
     */
    public function attachTags(array $tagIds): void
    {
        $this->tags()->syncWithoutDetaching($tagIds);
    }

    /**
     * Detach tags by IDs
     *
     * @param array $tagIds
     * @return void
     */
    public function detachTags(array $tagIds): void
    {
        $this->tags()->detach($tagIds);
    }

    /**
     * Sync tags by IDs
     *
     * @param array $tagIds
     * @return void
     */
    public function syncTags(array $tagIds): void
    {
        $this->tags()->sync($tagIds);
    }

    /**
     * Check if model has a specific tag
     *
     * @param string|Tag $tag
     * @return bool
     */
    public function hasTag(string|Tag $tag): bool
    {
        if (is_string($tag)) {
            return $this->tags()->where('name', $tag)->exists();
        }

        return $this->tags()->where('tags.id', $tag->id)->exists();
    }

    /**
     * Generate a random hex color for tags
     *
     * @return string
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

