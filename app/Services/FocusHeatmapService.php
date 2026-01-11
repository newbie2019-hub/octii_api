<?php

namespace App\Services;

use App\Models\HourlyStudyMetric;
use App\Models\ReviewLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FocusHeatmapService
{
    /**
     * Track a review in hourly metrics
     */
    public function trackReview(
        User $user,
        int $rating,
        int $durationMs,
        ?Carbon $reviewedAt = null
    ): void {
        $timezone = $user->timezone ?? 'UTC';
        $reviewedAt = $reviewedAt ?? now($timezone);

        $studyDate = $reviewedAt->toDateString();
        $studyHour = (int) $reviewedAt->format('H');

        $isCorrect = $rating >= 3; // Good or Easy = correct

        $metric = HourlyStudyMetric::firstOrNew([
            'user_id' => $user->id,
            'study_date' => $studyDate,
            'study_hour' => $studyHour,
        ]);

        $metric->cards_studied = ($metric->cards_studied ?? 0) + 1;
        $metric->total_review_time_ms = ($metric->total_review_time_ms ?? 0) + $durationMs;

        if ($isCorrect) {
            $metric->correct_reviews = ($metric->correct_reviews ?? 0) + 1;
        } else {
            $metric->incorrect_reviews = ($metric->incorrect_reviews ?? 0) + 1;
        }

        // Recalculate derived metrics
        $metric->recalculate();
        $metric->save();
    }

    /**
     * Get heatmap data for a date range
     * Returns data organized by day of week and hour
     */
    public function getHeatmapData(
        User $user,
        ?Carbon $startDate = null,
        ?Carbon $endDate = null,
        ?int $days = 30
    ): array {
        $timezone = $user->timezone ?? 'UTC';

        if (!$startDate) {
            $startDate = now($timezone)->subDays($days ?? 30)->startOfDay();
        }
        if (!$endDate) {
            $endDate = now($timezone)->endOfDay();
        }

        $metrics = HourlyStudyMetric::where('user_id', $user->id)
            ->whereBetween('study_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderBy('study_date')
            ->orderBy('study_hour')
            ->get();

        // Organize by day of week and hour
        $heatmapData = $this->organizeByDayOfWeekAndHour($metrics, $timezone);

        // Calculate statistics
        $stats = $this->calculateStatistics($metrics);

        return [
            'heatmap' => $heatmapData,
            'statistics' => $stats,
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'timezone' => $timezone,
            ],
        ];
    }

    /**
     * Get detailed hourly breakdown for a specific date
     */
    public function getHourlyBreakdown(User $user, Carbon $date): array
    {
        $timezone = $user->timezone ?? 'UTC';
        $dateString = $date->toDateString();

        $metrics = HourlyStudyMetric::where('user_id', $user->id)
            ->where('study_date', $dateString)
            ->orderBy('study_hour')
            ->get();

        $hourlyData = [];

        // Initialize all 24 hours
        for ($hour = 0; $hour < 24; $hour++) {
            $hourlyData[$hour] = [
                'hour' => $hour,
                'cards_studied' => 0,
                'correct_reviews' => 0,
                'incorrect_reviews' => 0,
                'accuracy_percentage' => 0,
                'avg_time_per_card_ms' => 0,
                'total_review_time_ms' => 0,
            ];
        }

        // Fill in actual data
        foreach ($metrics as $metric) {
            $hourlyData[$metric->study_hour] = [
                'hour' => $metric->study_hour,
                'cards_studied' => $metric->cards_studied,
                'correct_reviews' => $metric->correct_reviews,
                'incorrect_reviews' => $metric->incorrect_reviews,
                'accuracy_percentage' => (float) $metric->accuracy_percentage,
                'avg_time_per_card_ms' => (float) $metric->avg_time_per_card_ms,
                'total_review_time_ms' => $metric->total_review_time_ms,
            ];
        }

        return [
            'date' => $dateString,
            'day_of_week' => $date->format('l'),
            'hourly_breakdown' => array_values($hourlyData),
            'daily_totals' => $this->calculateDailyTotals($metrics),
        ];
    }

    /**
     * Get most productive hours for the user
     */
    public function getMostProductiveHours(User $user, int $days = 30): array
    {
        $timezone = $user->timezone ?? 'UTC';
        $startDate = now($timezone)->subDays($days)->toDateString();

        $productivityByHour = HourlyStudyMetric::where('user_id', $user->id)
            ->where('study_date', '>=', $startDate)
            ->select(
                'study_hour',
                DB::raw('SUM(cards_studied) as total_cards'),
                DB::raw('AVG(accuracy_percentage) as avg_accuracy'),
                DB::raw('AVG(avg_time_per_card_ms) as avg_time'),
                DB::raw('COUNT(*) as session_count')
            )
            ->groupBy('study_hour')
            ->orderByDesc('total_cards')
            ->get()
            ->map(function ($item) {
                return [
                    'hour' => $item->study_hour,
                    'total_cards' => $item->total_cards,
                    'avg_accuracy' => round($item->avg_accuracy, 2),
                    'avg_time_per_card_ms' => round($item->avg_time, 2),
                    'session_count' => $item->session_count,
                    'productivity_score' => $this->calculateProductivityScore(
                        $item->total_cards,
                        $item->avg_accuracy,
                        $item->avg_time
                    ),
                ];
            })
            ->sortByDesc('productivity_score')
            ->values()
            ->toArray();

        return [
            'period_days' => $days,
            'hours' => $productivityByHour,
            'top_3_hours' => array_slice($productivityByHour, 0, 3),
        ];
    }

    /**
     * Organize metrics by day of week (0=Sunday to 6=Saturday) and hour (0-23)
     */
    private function organizeByDayOfWeekAndHour($metrics, string $timezone): array
    {
        // Initialize 7 days x 24 hours grid
        $grid = [];
        for ($day = 0; $day < 7; $day++) {
            for ($hour = 0; $hour < 24; $hour++) {
                $grid[$day][$hour] = [
                    'cards_studied' => 0,
                    'accuracy_percentage' => 0,
                    'avg_time_per_card_ms' => 0,
                    'sessions_count' => 0,
                ];
            }
        }

        // Aggregate metrics into grid
        foreach ($metrics as $metric) {
            $date = Carbon::parse($metric->study_date, $timezone);
            $dayOfWeek = $date->dayOfWeek; // 0 = Sunday, 6 = Saturday
            $hour = $metric->study_hour;

            $grid[$dayOfWeek][$hour]['cards_studied'] += $metric->cards_studied;
            $grid[$dayOfWeek][$hour]['accuracy_percentage'] += $metric->accuracy_percentage;
            $grid[$dayOfWeek][$hour]['avg_time_per_card_ms'] += $metric->avg_time_per_card_ms;
            $grid[$dayOfWeek][$hour]['sessions_count']++;
        }

        // Calculate averages
        foreach ($grid as $day => $hours) {
            foreach ($hours as $hour => $data) {
                if ($data['sessions_count'] > 0) {
                    $grid[$day][$hour]['accuracy_percentage'] = round(
                        $data['accuracy_percentage'] / $data['sessions_count'],
                        2
                    );
                    $grid[$day][$hour]['avg_time_per_card_ms'] = round(
                        $data['avg_time_per_card_ms'] / $data['sessions_count'],
                        2
                    );
                }
            }
        }

        return [
            'grid' => $grid,
            'day_labels' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
        ];
    }

    /**
     * Calculate overall statistics from metrics
     */
    private function calculateStatistics($metrics): array
    {
        if ($metrics->isEmpty()) {
            return [
                'total_cards_studied' => 0,
                'total_review_time_seconds' => 0,
                'overall_accuracy' => 0,
                'avg_time_per_card_ms' => 0,
                'total_sessions' => 0,
                'most_active_hour' => null,
                'best_accuracy_hour' => null,
            ];
        }

        $totalCards = $metrics->sum('cards_studied');
        $totalCorrect = $metrics->sum('correct_reviews');
        $totalIncorrect = $metrics->sum('incorrect_reviews');
        $totalReviews = $totalCorrect + $totalIncorrect;
        $totalTimeMs = $metrics->sum('total_review_time_ms');

        // Find most active hour
        $hourlyCards = [];
        $hourlyAccuracy = [];

        foreach ($metrics as $metric) {
            $hour = $metric->study_hour;
            $hourlyCards[$hour] = ($hourlyCards[$hour] ?? 0) + $metric->cards_studied;
            if ($metric->cards_studied > 0) {
                if (!isset($hourlyAccuracy[$hour])) {
                    $hourlyAccuracy[$hour] = ['correct' => 0, 'total' => 0];
                }
                $hourlyAccuracy[$hour]['correct'] += $metric->correct_reviews;
                $hourlyAccuracy[$hour]['total'] += ($metric->correct_reviews + $metric->incorrect_reviews);
            }
        }

        $mostActiveHour = !empty($hourlyCards) ? array_keys($hourlyCards, max($hourlyCards))[0] : null;

        $bestAccuracyHour = null;
        $bestAccuracy = 0;
        foreach ($hourlyAccuracy as $hour => $data) {
            if ($data['total'] > 0) {
                $accuracy = ($data['correct'] / $data['total']) * 100;
                if ($accuracy > $bestAccuracy) {
                    $bestAccuracy = $accuracy;
                    $bestAccuracyHour = $hour;
                }
            }
        }

        return [
            'total_cards_studied' => $totalCards,
            'total_review_time_seconds' => round($totalTimeMs / 1000, 2),
            'overall_accuracy' => $totalReviews > 0 ? round(($totalCorrect / $totalReviews) * 100, 2) : 0,
            'avg_time_per_card_ms' => $totalCards > 0 ? round($totalTimeMs / $totalCards, 2) : 0,
            'total_sessions' => $metrics->count(),
            'most_active_hour' => $mostActiveHour,
            'best_accuracy_hour' => $bestAccuracyHour,
        ];
    }

    /**
     * Calculate daily totals from hourly metrics
     */
    private function calculateDailyTotals($metrics): array
    {
        return [
            'total_cards' => $metrics->sum('cards_studied'),
            'total_correct' => $metrics->sum('correct_reviews'),
            'total_incorrect' => $metrics->sum('incorrect_reviews'),
            'total_time_ms' => $metrics->sum('total_review_time_ms'),
            'avg_accuracy' => $metrics->avg('accuracy_percentage'),
            'avg_time_per_card_ms' => $metrics->avg('avg_time_per_card_ms'),
        ];
    }

    /**
     * Calculate productivity score (higher is better)
     * Takes into account volume, accuracy, and speed
     */
    private function calculateProductivityScore(
        int $totalCards,
        float $avgAccuracy,
        float $avgTime
    ): float {
        // Normalize components (0-100 scale)
        $volumeScore = min($totalCards / 10, 100); // 10+ cards = max score
        $accuracyScore = $avgAccuracy; // Already 0-100

        // Speed score: lower time is better (assuming 3000ms is average, 1000ms is excellent)
        $speedScore = max(0, 100 - (($avgTime - 1000) / 20));
        $speedScore = min($speedScore, 100);

        // Weighted average: accuracy 50%, volume 30%, speed 20%
        return round(($accuracyScore * 0.5) + ($volumeScore * 0.3) + ($speedScore * 0.2), 2);
    }

    /**
     * Backfill hourly metrics from existing review logs
     * Useful for migrating existing data
     */
    public function backfillFromReviewLogs(User $user, ?Carbon $startDate = null): int
    {
        $timezone = $user->timezone ?? 'UTC';
        $query = ReviewLog::where('user_id', $user->id);

        if ($startDate) {
            $query->where('reviewed_at', '>=', $startDate);
        }

        $logs = $query->orderBy('reviewed_at')->get();
        $processed = 0;

        foreach ($logs as $log) {
            $reviewedAt = Carbon::parse($log->reviewed_at, $timezone);
            $this->trackReview(
                $user,
                $log->rating,
                $log->review_duration_ms,
                $reviewedAt
            );
            $processed++;
        }

        return $processed;
    }
}


