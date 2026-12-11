<?php

namespace App\Services;

use App\Models\Job;
use App\Models\Source;
use App\Sources\ArbeitnowSource;
use App\Sources\GreenhouseSource;
use App\Sources\JobSource;
use App\Sources\LeverSource;
use App\Sources\RemoteOkSource;
use App\Sources\RemotiveSource;
use Illuminate\Support\Facades\Log;

class JobIngestionService
{
    /** @return array<string, class-string<JobSource>> */
    public static function registry(): array
    {
        return [
            'remotive' => RemotiveSource::class,
            'arbeitnow' => ArbeitnowSource::class,
            'remoteok' => RemoteOkSource::class,
            'greenhouse' => GreenhouseSource::class,
            'lever' => LeverSource::class,
        ];
    }

    public function sourceImpl(Source $source): ?JobSource
    {
        $class = self::registry()[$source->type] ?? null;

        return $class ? app($class) : null;
    }

    /**
     * Fetches one source. Never throws: one failing source must not crash the whole run.
     *
     * @return array{ok: bool, created: int, updated: int, error: ?string}
     */
    public function fetchSource(Source $source): array
    {
        try {
            $impl = $this->sourceImpl($source);
            if ($impl === null) {
                return ['ok' => false, 'created' => 0, 'updated' => 0, 'error' => "No fetcher for source type '{$source->type}' (manual/pasted jobs use the paste form)."];
            }

            $items = $impl->fetch($source);
            $created = 0;
            $updated = 0;

            foreach ($items as $item) {
                if (empty($item['title'])) {
                    continue;
                }
                $hash = Job::computeHash($item['title'] ?? null, $item['company'] ?? null, $item['location_text'] ?? null);
                $isNew = ! Job::query()->where('hash', $hash)->exists();

                $job = Job::updateOrCreate(['hash' => $hash], [
                    'source_id' => $source->id,
                    'external_id' => $item['external_id'] ?? null,
                    'title' => $item['title'],
                    'company' => $item['company'] ?? null,
                    'location_text' => $item['location_text'] ?? null,
                    'remote_type' => $item['remote_type'] ?? null,
                    'salary_text' => $item['salary_text'] ?? null,
                    'description' => $item['description'] ?? null,
                    'url' => $item['url'] ?? null,
                    'posted_at' => $item['posted_at'] ?? null,
                    'fetched_at' => now(),
                    'eligibility' => EligibilityDetector::detect($item['title'] ?? null, $item['location_text'] ?? null, $item['description'] ?? null),
                ]);

                if ($isNew) {
                    $created++;
                    app(LocalScorer::class)->scoreAndSave($job);
                } else {
                    $updated++;
                }
            }

            $source->update(['last_fetched_at' => now()]);

            return ['ok' => true, 'created' => $created, 'updated' => $updated, 'error' => null];
        } catch (\Throwable $e) {
            Log::error('Job source fetch failed', ['source_id' => $source->id, 'type' => $source->type, 'error' => $e->getMessage()]);

            return ['ok' => false, 'created' => 0, 'updated' => 0, 'error' => $e->getMessage()];
        }
    }

    /** @return array<int, array{source: Source, result: array{ok: bool, created: int, updated: int, error: ?string}}> */
    public function fetchAllEnabled(): array
    {
        $results = [];
        foreach (Source::query()->where('enabled', true)->orderBy('id')->get() as $source) {
            $results[] = ['source' => $source, 'result' => $this->fetchSource($source)];
        }

        return $results;
    }

    /** Creates/scores a manually pasted job. @param array<string, mixed> $data */
    public function ingestManual(array $data): Job
    {
        $hash = Job::computeHash($data['title'] ?? null, $data['company'] ?? null, $data['location_text'] ?? null);
        $isNew = ! Job::query()->where('hash', $hash)->exists();

        $job = Job::updateOrCreate(['hash' => $hash], [
            'source_id' => $data['source_id'] ?? null,
            'external_id' => $data['external_id'] ?? null,
            'title' => $data['title'],
            'company' => $data['company'] ?? null,
            'location_text' => $data['location_text'] ?? null,
            'remote_type' => $data['remote_type'] ?? null,
            'salary_text' => $data['salary_text'] ?? null,
            'description' => $data['description'] ?? null,
            'url' => $data['url'] ?? null,
            'posted_at' => $data['posted_at'] ?? null,
            'fetched_at' => now(),
            'status' => $data['status'] ?? 'new',
            'eligibility' => EligibilityDetector::detect($data['title'] ?? null, $data['location_text'] ?? null, $data['description'] ?? null),
        ]);

        if ($isNew || ! $job->scores()->exists()) {
            app(LocalScorer::class)->scoreAndSave($job);
        }

        return $job;
    }
}
