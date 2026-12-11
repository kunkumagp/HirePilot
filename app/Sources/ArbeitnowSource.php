<?php

namespace App\Sources;

use App\Models\Source;
use App\Sources\Concerns\NormalizesJob;

class ArbeitnowSource implements JobSource
{
    use NormalizesJob;

    public function key(): string
    {
        return 'arbeitnow';
    }

    public function label(): string
    {
        return 'Arbeitnow';
    }

    public function termsUrl(): ?string
    {
        // https://www.arbeitnow.com/api - public JSON API. Respect the API terms.
        return 'https://www.arbeitnow.com/api';
    }

    public function fetch(Source $source): array
    {
        $response = $this->http()->acceptJson()->get('https://www.arbeitnow.com/api/job-board-api');
        $response->throw();

        $jobs = [];
        foreach ((array) $response->json('data', []) as $job) {
            if (! is_array($job) || empty($job['title'])) {
                continue;
            }
            $location = $job['location'] ?? null;
            $remote = (bool) ($job['remote'] ?? false);
            if ($remote && $location && ! str_contains(mb_strtolower($location), 'remote')) {
                $location = $location.' (Remote)';
            } elseif ($remote && ! $location) {
                $location = 'Remote';
            }

            $jobs[] = [
                'external_id' => $job['slug'] ?? null,
                'title' => (string) $job['title'],
                'company' => $job['company_name'] ?? null,
                'location_text' => $location,
                'remote_type' => $remote ? 'remote' : 'onsite',
                'salary_text' => null,
                'description' => $this->plainText($job['description'] ?? null),
                'url' => $job['url'] ?? null,
                'posted_at' => $this->postedAt($job['created_at'] ?? null),
            ];
        }

        return $jobs;
    }
}
