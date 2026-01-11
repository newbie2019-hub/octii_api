<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deck;
use App\Services\MasteryCalculator;
use App\Services\StreakTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatisticsController extends Controller
{
    public function __construct(
        private MasteryCalculator $masteryCalculator,
        private StreakTracker $streakTracker
    ) {}

    /**
     * Get deck statistics and mastery
     */
    public function getDeckStatistics(Request $request, Deck $deck): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $statistics = $this->masteryCalculator->getMasteryBreakdown($deck, $user);

        return response()->json([
            'deck' => [
                'id' => $deck->id,
                'name' => $deck->name,
            ],
            'statistics' => $statistics,
        ]);
    }

    /**
     * Get user overall statistics
     */
    public function getUserStatistics(Request $request): JsonResponse
    {
        $user = $request->user();

        $mastery = $this->masteryCalculator->calculateUserMastery($user);
        $streakStatus = $this->streakTracker->getStreakStatus($user);

        return response()->json([
            'mastery' => $mastery,
            'streak' => $streakStatus,
        ]);
    }

    /**
     * Get user streak information
     */
    public function getStreak(Request $request): JsonResponse
    {
        $user = $request->user();

        $streakStatus = $this->streakTracker->getStreakStatus($user);

        return response()->json($streakStatus);
    }

    /**
     * Get study history
     */
    public function getStudyHistory(Request $request): JsonResponse
    {
        $user = $request->user();
        $days = $request->input('days', 30);

        $stats = $this->streakTracker->getStudyStats($user, $days);

        return response()->json($stats);
    }
}
