<?php

namespace App\Console\Commands;

use App\Models\Deck;
use App\Models\User;
use App\Models\DeckStatistics;
use App\Services\MasteryCalculator;
use Illuminate\Console\Command;

class UpdateDeckStatistics extends Command
{
    protected $signature = 'fsrs:update-statistics {--user_id=}';
    protected $description = 'Update deck statistics for all users';

    public function handle(MasteryCalculator $calculator): int
    {
        $query = User::query();

        if ($userId = $this->option('user_id')) {
            $query->where('id', $userId);
        }

        $users = $query->get();
        $bar = $this->output->createProgressBar($users->count());

        foreach ($users as $user) {
            foreach ($user->decks as $deck) {
                $mastery = $calculator->getMasteryBreakdown($deck, $user);

                DeckStatistics::updateOrCreate(
                    ['user_id' => $user->id, 'deck_id' => $deck->id],
                    array_merge($mastery, ['last_calculated_at' => now()])
                );
            }
            $bar->advance();
        }

        $bar->finish();
        $this->info("\nStatistics updated successfully!");

        return Command::SUCCESS;
    }
}
