<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateDeckPresetRequest;
use App\Http\Requests\UpdateFsrsSettingsRequest;
use App\Models\Deck;
use App\Models\DeckPreset;
use App\Models\UserFsrsSettings;
use App\Services\FSRS6Scheduler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FSRSSettingsController extends Controller
{
    /**
     * Get user FSRS settings
     */
    public function getUserSettings(Request $request): JsonResponse
    {
        $user = $request->user();
        $settings = $user->fsrsSettings;

        if (!$settings) {
            return response()->json([
                'settings' => FSRS6Scheduler::getDefaultParameters(),
                'is_default' => true,
            ]);
        }

        return response()->json([
            'settings' => [
                'fsrs_parameters' => $settings->fsrs_parameters,
                'request_retention' => $settings->request_retention,
                'maximum_interval' => $settings->maximum_interval,
                'easy_bonus' => $settings->easy_bonus,
                'hard_factor' => $settings->hard_factor,
                'new_cards_per_day' => $settings->new_cards_per_day,
                'reviews_per_day' => $settings->reviews_per_day,
                'learning_steps' => $settings->learning_steps,
                'graduating_interval' => $settings->graduating_interval,
                'easy_interval' => $settings->easy_interval,
            ],
            'is_default' => false,
        ]);
    }

    /**
     * Update user FSRS settings
     */
    public function updateUserSettings(UpdateFsrsSettingsRequest $request): JsonResponse
    {
        $user = $request->user();

        $settings = UserFsrsSettings::updateOrCreate(
            ['user_id' => $user->id],
            $request->validated()
        );

        return response()->json([
            'message' => 'Settings updated successfully',
            'settings' => $settings,
        ]);
    }

    /**
     * Reset user settings to defaults
     */
    public function resetUserSettings(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->fsrsSettings()->delete();

        return response()->json([
            'message' => 'Settings reset to defaults',
            'settings' => FSRS6Scheduler::getDefaultParameters(),
        ]);
    }

    /**
     * Get deck preset
     */
    public function getDeckPreset(Request $request, Deck $deck): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $preset = $deck->preset;

        if (!$preset) {
            return response()->json([
                'preset' => null,
                'inherits_from' => 'user_settings',
            ]);
        }

        return response()->json([
            'preset' => $preset,
        ]);
    }

    /**
     * Create or update deck preset
     */
    public function upsertDeckPreset(CreateDeckPresetRequest $request, Deck $deck): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $preset = DeckPreset::updateOrCreate(
            ['deck_id' => $deck->id],
            array_merge($request->validated(), ['user_id' => $user->id])
        );

        return response()->json([
            'message' => 'Deck preset saved successfully',
            'preset' => $preset,
        ]);
    }

    /**
     * Delete deck preset
     */
    public function deleteDeckPreset(Request $request, Deck $deck): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $deck->preset()->delete();

        return response()->json([
            'message' => 'Deck preset deleted successfully',
        ]);
    }
}
