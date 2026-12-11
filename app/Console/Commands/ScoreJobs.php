<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Services\LocalScorer;
use Illuminate\Console\Command;

class ScoreJobs extends Command
{
    protected $signature = 'jobs:score';

    protected $description = 'Run the local scorer for all jobs';

    public function handle(LocalScorer $scorer): int
    {
        $count = 0;
        Job::query()->orderBy('id')->each(function (Job $job) use ($scorer, &$count) {
            $scorer->scoreAndSave($job);
            $count++;
        });
        $this->info("Scored {$count} jobs.");

        return self::SUCCESS;
    }
}
