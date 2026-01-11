<?php

namespace App\Services;

use App\Models\Deck;
use App\Models\StudySession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StreakTracker
{
    /**
     * Record study session for today
     */
    public function recordStudySession(
        User $user,
        Deck $deck,
        int $cardsStudied,
        int $newCards,
        int $reviewTimeSeconds
    ): StudySession {
        $timezone = $user->timezone ?? 'UTC';
        $today = now($timezone)->toDateString();

        $session = StudySession::firstOrNew([
            'user_id' => $user->id,
            'deck_id' => $deck->id,
            'session_date' => $today,
        ]);

        $session->cards_studied = ($session->cards_studied ?? 0) + $cardsStudied;
        $session->new_cards = ($session->new_cards ?? 0) + $newCards;
        $session->review_time_seconds = ($session->review_time_seconds ?? 0) + $reviewTimeSeconds;
        $session->save();

        return $session;
    }

    /**
     * Get current streak (timezone-aware)
     */
    public function getCurrentStreak(User $user): int
    {
        $timezone = $user->timezone ?? 'UTC';
        $today = now($timezone)->toDateString();

        // Get all sessions ordered by date descending
        $sessions = StudySession::where('user_id', $user->id)
            ->select('session_date', DB::raw('SUM(cards_studied) as total_cards'))
            ->groupBy('session_date')
            ->having('total_cards', '>', 0)
            ->orderByDesc('session_date')
            ->get()
            ->pluck('session_date')
            ->toArray();

        if (empty($sessions)) {
            return 0;
        }

        $streak = 0;
        $expectedDate = Carbon::parse($today, $timezone);

        foreach ($sessions as $sessionDate) {
            if ($sessionDate === $expectedDate->toDateString()) {
                $streak++;
                $expectedDate->subDay();
            } else {
                break;
            }
        }

        return $streak;
    }

    /**
     * Get longest streak
     */
    public function getLongestStreak(User $user): int
    {
        $sessions = StudySession::where('user_id', $user->id)
            ->select('session_date', DB::raw('SUM(cards_studied) as total_cards'))
            ->groupBy('session_date')
            ->having('total_cards', '>', 0)
            ->orderBy('session_date')
            ->get()
            ->pluck('session_date')
            ->toArray();

        if (empty($sessions)) {
            return 0;
        }

        $longestStreak = 1;
        $currentStreak = 1;
        $prevDate = Carbon::parse($sessions[0]);

        for ($i = 1; $i < count($sessions); $i++) {
            $currentDate = Carbon::parse($sessions[$i]);

            if ($currentDate->diffInDays($prevDate) === 1) {
                $currentStreak++;
                $longestStreak = max($longestStreak, $currentStreak);
            } else {
                $currentStreak = 1;
            }

            $prevDate = $currentDate;
        }

        return $longestStreak;
    }

    /**
     * Get study statistics for the last N days
     */
    public function getStudyStats(User $user, int $days = 30): array
    {
        $timezone = $user->timezone ?? 'UTC';
        $endDate = now($timezone)->toDateString();
        $startDate = now($timezone)->subDays($days - 1)->toDateString();

        $sessions = StudySession::where('user_id', $user->id)
            ->whereBetween('session_date', [$startDate, $endDate])
            ->orderBy('session_date')
            ->get();

        $dailyBreakdown = [];
        $totalCards = 0;
        $totalNewCards = 0;
        $totalTime = 0;
        $daysStudied = 0;

        // Initialize all days with zero values
        $current = Carbon::parse($startDate, $timezone);
        $end = Carbon::parse($endDate, $timezone);

        while ($current->lte($end)) {
            $dateStr = $current->toDateString();
            $dailyBreakdown[$dateStr] = [
                'cards_studied' => 0,
                'new_cards' => 0,
                'review_time_seconds' => 0,
                'decks_studied' => 0,
            ];
            $current->addDay();
        }

        // Fill in actual data
        foreach ($sessions as $session) {
            $dateStr = $session->session_date;

            if (!isset($dailyBreakdown[$dateStr])) {
                $dailyBreakdown[$dateStr] = [
                    'cards_studied' => 0,
                    'new_cards' => 0,
                    'review_time_seconds' => 0,
                    'decks_studied' => 0,
                ];
            }

            $dailyBreakdown[$dateStr]['cards_studied'] += $session->cards_studied;
            $dailyBreakdown[$dateStr]['new_cards'] += $session->new_cards;
            $dailyBreakdown[$dateStr]['review_time_seconds'] += $session->review_time_seconds;
            $dailyBreakdown[$dateStr]['decks_studied']++;

            $totalCards += $session->cards_studied;
            $totalNewCards += $session->new_cards;
            $totalTime += $session->review_time_seconds;

            if ($session->cards_studied > 0) {
                $daysStudied++;
            }
        }

        $avgCardsPerDay = $daysStudied > 0 ? $totalCards / $daysStudied : 0;
        $avgTimePerDay = $daysStudied > 0 ? $totalTime / $daysStudied : 0;

        return [
            'period_days' => $days,
            'days_studied' => $daysStudied,
            'total_cards' => $totalCards,
            'total_new_cards' => $totalNewCards,
            'total_time_seconds' => $totalTime,
            'avg_cards_per_day' => round($avgCardsPerDay, 1),
            'avg_time_per_day_seconds' => round($avgTimePerDay, 0),
            'current_streak' => $this->getCurrentStreak($user),
            'longest_streak' => $this->getLongestStreak($user),
            'daily_breakdown' => $dailyBreakdown,
        ];
    }

    /**
     * Check if user studied today
     */
    public function hasStudiedToday(User $user): bool
    {
        $timezone = $user->timezone ?? 'UTC';
        $today = now($timezone)->toDateString();

        return StudySession::where('user_id', $user->id)
            ->where('session_date', $today)
            ->where('cards_studied', '>', 0)
            ->exists();
    }

    /**
     * Get streak status with motivation message
     */
    public function getStreakStatus(User $user): array
    {
        $currentStreak = $this->getCurrentStreak($user);
        $longestStreak = $this->getLongestStreak($user);
        $studiedToday = $this->hasStudiedToday($user);

        $message = match (true) {
            $currentStreak === 0 => "Start your streak today!",
            $currentStreak === 1 => "Great start! Keep it going!",
            $currentStreak < 7 => "You're on a roll! {$currentStreak} days strong!",
            $currentStreak < 30 => "Impressive! {$currentStreak} day streak!",
            $currentStreak < 100 => "Amazing dedication! {$currentStreak} days!",
            default => "Legendary! {$currentStreak} day streak! 🔥",
        };

        return [
            'current_streak' => $currentStreak,
            'longest_streak' => $longestStreak,
            'studied_today' => $studiedToday,
            'message' => $message,
            'at_risk' => !$studiedToday && $currentStreak > 0,
        ];
    }
}

