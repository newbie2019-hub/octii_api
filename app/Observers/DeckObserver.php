<?php

namespace App\Observers;

use App\Models\Deck;
use Illuminate\Support\Facades\Log;

class DeckObserver
{
    /**
     * Handle the Deck "creating" event.
     */
    public function creating(Deck $deck): void
    {
        Log::debug('Creating deck', ['name' => $deck->name, 'user_id' => $deck->user_id]);
    }

    /**
     * Handle the Deck "created" event.
     */
    public function created(Deck $deck): void
    {
        Log::info('Deck created', [
            'deck_id' => $deck->id,
            'name' => $deck->name,
            'user_id' => $deck->user_id,
        ]);
    }

    /**
     * Handle the Deck "updating" event.
     */
    public function updating(Deck $deck): void
    {
        Log::debug('Updating deck', ['deck_id' => $deck->id]);
    }

    /**
     * Handle the Deck "updated" event.
     */
    public function updated(Deck $deck): void
    {
        Log::info('Deck updated', [
            'deck_id' => $deck->id,
            'name' => $deck->name,
        ]);
    }

    /**
     * Handle the Deck "deleting" event.
     */
    public function deleting(Deck $deck): void
    {
        Log::info('Deleting deck', [
            'deck_id' => $deck->id,
            'name' => $deck->name,
            'cards_count' => $deck->cards()->count(),
        ]);
    }

    /**
     * Handle the Deck "deleted" event.
     */
    public function deleted(Deck $deck): void
    {
        Log::info('Deck deleted', ['deck_id' => $deck->id]);
    }

    /**
     * Handle the Deck "restored" event.
     */
    public function restored(Deck $deck): void
    {
        Log::info('Deck restored', ['deck_id' => $deck->id]);
    }

    /**
     * Handle the Deck "force deleted" event.
     */
    public function forceDeleted(Deck $deck): void
    {
        Log::info('Deck force deleted', ['deck_id' => $deck->id]);
    }
}

