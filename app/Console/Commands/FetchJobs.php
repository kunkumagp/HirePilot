<?php

namespace App\Console\Commands;

use App\Models\Source;
use App\Services\JobIngestionService;
use Illuminate\Console\Command;

class FetchJobs extends Command
{
    protected $signature = 'jobs:fetch {--source= : Only fetch this source id}';

    protected $description = 'Fetch jobs from legal sources (Remotive, Arbeitnow, RemoteOK, Greenhouse, Lever)';

    public function handle(JobIngestionService $ingestion): int
    {
        if ($id = $this->option('source')) {
            $source = Source::find($id);
            if (! $source) {
                $this->error("Source {$id} not found.");

                return self::FAILURE;
            }
            $results = [['source' => $source, 'result' => $ingestion->fetchSource($source)]];
        } else {
            $results = $ingestion->fetchAllEnabled();
        }

        foreach ($results as $row) {
            $r = $row['result'];
            if ($r['ok']) {
                $this->info("[{$row['source']->type}] created {$r['created']}, updated {$r['updated']}");
            } else {
                $this->warn("[{$row['source']->type}] failed: {$r['error']}");
            }
        }

        return self::SUCCESS;
    }
}
