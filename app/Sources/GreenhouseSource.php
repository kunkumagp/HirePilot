<?php

namespace App\Sources;

use App\Models\Source;
use App\Sources\Concerns\NormalizesJob;
use Illuminate\Support\Facades\Log;

class GreenhouseSource implements JobSource
{
    use NormalizesJob;

    public function key(): string
    {
        return 'greenhouse';
    }

    public function label(): string
    {
        return 'Greenhouse boards';
    }

    public function termsUrl(): ?string
    {
        // https://boards-api.greenhouse.io - public per-company boards JSON. Respect each company's terms.
        return 'https://boards-api.greenhouse.io';
    }

    public function fetch(Source $source): array
    {
        $tokens = $source->configList('tokens');
        $jobs = [];

        foreach ($tokens as $token) {
            try {
                $response = $this->http()->acceptJson()
                    ->get("https://boards-api.greenhouse.io/v1/boards/{$token}/jobs?content=true");
                $response->throw();

                foreach ((array) $response->json('jobs', []) as $job) {
                    if (! is_array($job) || empty($job['title'])) {
                        continue;
                    }
                    $jobs[] = [
                        'external_id' => isset($job['id']) ? (string) $job['id'] : null,
                        'title' => (string) $job['title'],
                        'company' => $job['company_name'] ?? $token,
                        'location_text' => $job['location']['name'] ?? null,
                        'remote_type' => str_contains(mb_strtolower($job['location']['name'] ?? ''), 'remote') ? 'remote' : null,
                        'salary_text' => null,
                        'description' => $this->plainText($job['content'] ?? null),
                        'url' => $job['absolute_url'] ?? null,
                        'posted_at' => $this->postedAt($job['updated_at'] ?? $job['first_published'] ?? null),
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('Greenhouse fetch failed', ['token' => $token, 'error' => $e->getMessage()]);
            }
        }

        return $jobs;
    }
}
