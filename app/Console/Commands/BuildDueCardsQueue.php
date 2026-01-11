<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\QueueOptimizer;
use Illuminate\Console\Command;

class BuildDueCardsQueue extends Command
{
    protected $signature = 'fsrs:build-queue';
    protected $description = 'Pre-calculate and cache due cards for all users';

    public function handle(QueueOptimizer $optimizer): int
    {
        $users = User::all();
        $bar = $this->output->createProgressBar($users->count());

        foreach ($users as $user) {
            $optimizer->buildDailyQueue($user);
            $bar->advance();
        }

        $bar->finish();
        $this->info("\nQueue built for {$users->count()} users");

        return Command::SUCCESS;
    }
}
