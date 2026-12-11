<?php

namespace App\Sources;

use App\Models\Source;
use App\Sources\Concerns\NormalizesJob;

class RemoteOkSource implements JobSource
{
    use NormalizesJob;

    public function key(): string
    {
        return 'remoteok';
    }

    public function label(): string
    {
        return 'RemoteOK';
    }

    public function termsUrl(): ?string
    {
        // https://remoteok.com/api - public JSON; terms require attribution/link back. Respect the API terms.
        return 'https://remoteok.com/api';
    }

    public function fetch(Source $source): array
    {
        $response = $this->http()->acceptJson()->get('https://remoteok.com/api');
        $response->throw();

        $jobs = [];
        foreach ((array) $response->json() as $job) {
            // RemoteOK's API uses "position" for the job title (older payloads used "title").
            $jobTitle = $job['title'] ?? $job['position'] ?? null;
            if (! is_array($job) || empty($jobTitle) || empty($job['id'] ?? $job['slug'] ?? null)) {
                continue; // skips the leading meta element
            }
            $salary = null;
            if (! empty($job['salary_min']) || ! empty($job['salary_max'])) {
                $salary = trim(($job['salary_min'] ?? '').' - '.($job['salary_max'] ?? ''), ' -');
            }

            $jobs[] = [
                'external_id' => isset($job['id']) ? (string) $job['id'] : (string) $job['slug'],
                'title' => (string) $jobTitle,
                'company' => $job['company'] ?? null,
                'location_text' => $job['location'] ?? 'Remote',
                'remote_type' => 'remote',
                'salary_text' => $salary !== '' ? $salary : null,
                'description' => $this->plainText($job['description'] ?? null),
                'url' => $job['url'] ?? ('https://remoteok.com/remote-jobs/'.($job['slug'] ?? '')),
                'posted_at' => $this->postedAt($job['date'] ?? null),
            ];
        }

        return $jobs;
    }
}
