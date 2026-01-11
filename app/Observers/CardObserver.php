<?php

namespace App\Observers;

use App\Models\Card;
use App\Services\CardMediaService;
use Illuminate\Support\Facades\Log;

class CardObserver
{
    public function __construct(
        private readonly CardMediaService $cardMediaService
    ) {}

    /**
     * Handle the Card "creating" event.
     */
    public function creating(Card $card): void
    {
        Log::debug('Creating card', ['deck_id' => $card->deck_id, 'user_id' => $card->user_id]);
    }

    /**
     * Handle the Card "created" event.
     */
    public function created(Card $card): void
    {
        Log::info('Card created', [
            'card_id' => $card->id,
            'deck_id' => $card->deck_id,
            'user_id' => $card->user_id,
        ]);
    }

    /**
     * Handle the Card "updating" event.
     */
    public function updating(Card $card): void
    {
        Log::debug('Updating card', ['card_id' => $card->id]);
    }

    /**
     * Handle the Card "updated" event.
     */
    public function updated(Card $card): void
    {
        Log::info('Card updated', ['card_id' => $card->id]);
    }

    /**
     * Handle the Card "deleting" event.
     */
    public function deleting(Card $card): void
    {
        Log::info('Deleting card', [
            'card_id' => $card->id,
            'media_count' => $card->media()->count(),
        ]);

        // Delete all associated media files and records
        $this->cardMediaService->deleteCardMedia($card);
    }

    /**
     * Handle the Card "deleted" event.
     */
    public function deleted(Card $card): void
    {
        Log::info('Card deleted', ['card_id' => $card->id]);
    }

    /**
     * Handle the Card "restored" event.
     */
    public function restored(Card $card): void
    {
        Log::info('Card restored', ['card_id' => $card->id]);
    }

    /**
     * Handle the Card "force deleted" event.
     */
    public function forceDeleted(Card $card): void
    {
        Log::info('Card force deleted', ['card_id' => $card->id]);
    }
}

