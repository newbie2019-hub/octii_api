<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FocusHeatmapService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FocusHeatmapController extends Controller
{
    public function __construct(
        private FocusHeatmapService $heatmapService
    ) {}

    /**
     * Get heatmap data for visualization
     *
     * @param Request $request
     * @return JsonResponse
     *
     * Query params:
     * - days: int (default: 30) - Number of days to include
     * - start_date: string (optional) - Start date (Y-m-d)
     * - end_date: string (optional) - End date (Y-m-d)
     */
    public function getHeatmap(Request $request): JsonResponse
    {
        $request->validate([
            'days' => 'sometimes|integer|min:1|max:365',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
        ]);

        $user = $request->user();
        $days = $request->input('days', 30);

        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))
            : null;

        $endDate = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))
            : null;

        $data = $this->heatmapService->getHeatmapData(
            $user,
            $startDate,
            $endDate,
            $days
        );

        return response()->json($data);
    }

    /**
     * Get detailed hourly breakdown for a specific date
     *
     * @param Request $request
     * @return JsonResponse
     *
     * Query params:
     * - date: string (required) - Date to get breakdown for (Y-m-d)
     */
    public function getHourlyBreakdown(Request $request): JsonResponse
    {
        $request->validate([
            'date' => 'required|date',
        ]);

        $user = $request->user();
        $date = Carbon::parse($request->input('date'));

        $data = $this->heatmapService->getHourlyBreakdown($user, $date);

        return response()->json($data);
    }

    /**
     * Get most productive hours analysis
     *
     * @param Request $request
     * @return JsonResponse
     *
     * Query params:
     * - days: int (default: 30) - Period to analyze
     */
    public function getMostProductiveHours(Request $request): JsonResponse
    {
        $request->validate([
            'days' => 'sometimes|integer|min:1|max:365',
        ]);

        $user = $request->user();
        $days = $request->input('days', 30);

        $data = $this->heatmapService->getMostProductiveHours($user, $days);

        return response()->json($data);
    }

    /**
     * Backfill hourly metrics from existing review logs
     * Useful for migrating existing data
     *
     * @param Request $request
     * @return JsonResponse
     *
     * Query params:
     * - start_date: string (optional) - Start date for backfill (Y-m-d)
     */
    public function backfillMetrics(Request $request): JsonResponse
    {
        $request->validate([
            'start_date' => 'sometimes|date',
        ]);

        $user = $request->user();
        $startDate = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))
            : null;

        try {
            $processed = $this->heatmapService->backfillFromReviewLogs($user, $startDate);

            return response()->json([
                'success' => true,
                'message' => "Successfully backfilled {$processed} review logs",
                'reviews_processed' => $processed,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to backfill metrics',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get focus insights and recommendations
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getFocusInsights(Request $request): JsonResponse
    {
        $user = $request->user();
        $days = $request->input('days', 30);

        $productiveHours = $this->heatmapService->getMostProductiveHours($user, $days);
        $heatmapData = $this->heatmapService->getHeatmapData($user, null, null, $days);

        $insights = $this->generateInsights($productiveHours, $heatmapData);

        return response()->json([
            'insights' => $insights,
            'top_hours' => $productiveHours['top_3_hours'],
            'period_days' => $days,
        ]);
    }

    /**
     * Generate insights from heatmap data
     */
    private function generateInsights(array $productiveHours, array $heatmapData): array
    {
        $insights = [];
        $stats = $heatmapData['statistics'];

        // Best time to study
        if (isset($stats['most_active_hour'])) {
            $hour = $stats['most_active_hour'];
            $period = $this->getTimePeriod($hour);
            $insights[] = [
                'type' => 'most_active',
                'title' => 'Most Active Hour',
                'message' => "You study most during {$period} ({$hour}:00)",
                'hour' => $hour,
            ];
        }

        // Best accuracy time
        if (isset($stats['best_accuracy_hour'])) {
            $hour = $stats['best_accuracy_hour'];
            $period = $this->getTimePeriod($hour);
            $insights[] = [
                'type' => 'best_accuracy',
                'title' => 'Peak Performance',
                'message' => "Your accuracy peaks during {$period} ({$hour}:00)",
                'hour' => $hour,
            ];
        }

        // Overall performance
        if ($stats['overall_accuracy'] >= 80) {
            $insights[] = [
                'type' => 'performance',
                'title' => 'Excellent Performance',
                'message' => "You're maintaining {$stats['overall_accuracy']}% accuracy - great job!",
                'accuracy' => $stats['overall_accuracy'],
            ];
        } elseif ($stats['overall_accuracy'] < 70) {
            $insights[] = [
                'type' => 'performance',
                'title' => 'Room for Improvement',
                'message' => "Consider reviewing cards more carefully to improve your {$stats['overall_accuracy']}% accuracy",
                'accuracy' => $stats['overall_accuracy'],
            ];
        }

        // Study consistency
        if (!empty($productiveHours['hours'])) {
            $activeHoursCount = count(array_filter($productiveHours['hours'], fn($h) => $h['total_cards'] > 0));

            if ($activeHoursCount > 10) {
                $insights[] = [
                    'type' => 'consistency',
                    'title' => 'Flexible Schedule',
                    'message' => "You study across {$activeHoursCount} different hours - very flexible!",
                ];
            } elseif ($activeHoursCount <= 3) {
                $insights[] = [
                    'type' => 'consistency',
                    'title' => 'Focused Schedule',
                    'message' => "You have a consistent study routine in {$activeHoursCount} time slots",
                ];
            }
        }

        return $insights;
    }

    /**
     * Convert hour to readable time period
     */
    private function getTimePeriod(int $hour): string
    {
        return match (true) {
            $hour < 6 => 'early morning',
            $hour < 12 => 'morning',
            $hour < 17 => 'afternoon',
            $hour < 21 => 'evening',
            default => 'night',
        };
    }
}


