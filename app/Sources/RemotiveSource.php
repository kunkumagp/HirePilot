<?php

namespace App\Sources;

use App\Models\Source;
use App\Sources\Concerns\NormalizesJob;

class RemotiveSource implements JobSource
{
    use NormalizesJob;

    public function key(): string
    {
        return 'remotive';
    }

    public function label(): string
    {
        return 'Remotive';
    }

    public function termsUrl(): ?string
    {
        // https://remotive.com/remote-jobs-api - public JSON API, attribution required. Respect the API terms.
        return 'https://remotive.com/remote-jobs-api';
    }

    public function fetch(Source $source): array
    {
        $response = $this->http()->acceptJson()->get('https://remotive.com/api/remote-jobs');
        $response->throw();

        $jobs = [];
        foreach ((array) $response->json('jobs', []) as $job) {
            if (! is_array($job) || empty($job['title'])) {
                continue;
            }
            $jobs[] = [
                'external_id' => isset($job['id']) ? (string) $job['id'] : null,
                'title' => (string) $job['title'],
                'company' => $job['company_name'] ?? null,
                'location_text' => $job['candidate_required_location'] ?? ($job['location'] ?? null),
                'remote_type' => 'remote',
                'salary_text' => $job['salary'] ?? null,
                'description' => $this->plainText($job['description'] ?? null),
                'url' => $job['url'] ?? null,
                'posted_at' => $this->postedAt($job['publication_date'] ?? null),
            ];
        }

        return $jobs;
    }
}
