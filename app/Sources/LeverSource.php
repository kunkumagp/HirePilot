<?php

namespace App\Sources;

use App\Models\Source;
use App\Sources\Concerns\NormalizesJob;
use Illuminate\Support\Facades\Log;

class LeverSource implements JobSource
{
    use NormalizesJob;

    public function key(): string
    {
        return 'lever';
    }

    public function label(): string
    {
        return 'Lever postings';
    }

    public function termsUrl(): ?string
    {
        // https://api.lever.co - public per-company postings JSON. Respect each company's terms.
        return 'https://api.lever.co';
    }

    public function fetch(Source $source): array
    {
        $companies = array_merge($source->configList('companies'), $source->configList('slugs'));
        $jobs = [];

        foreach (array_unique($companies) as $company) {
            try {
                $response = $this->http()->acceptJson()
                    ->get("https://api.lever.co/v0/postings/{$company}?mode=json");
                $response->throw();

                foreach ((array) $response->json() as $job) {
                    if (! is_array($job) || empty($job['text'])) {
                        continue;
                    }
                    $categories = is_array($job['categories'] ?? null) ? $job['categories'] : [];
                    $salary = null;
                    if (is_array($job['salaryRange'] ?? null)) {
                        $r = $job['salaryRange'];
                        $salary = trim(($r['min'] ?? '').' - '.($r['max'] ?? '').' '.($r['currency'] ?? ''), ' -');
                    }

                    $jobs[] = [
                        'external_id' => $job['id'] ?? null,
                        'title' => (string) $job['text'],
                        'company' => $job['company'] ?? $company,
                        'location_text' => $categories['location'] ?? ($job['workPlaceType'] ?? null),
                        'remote_type' => str_contains(mb_strtolower($categories['location'] ?? ''), 'remote')
                            || str_contains(mb_strtolower($job['workPlaceType'] ?? ''), 'remote') ? 'remote' : null,
                        'salary_text' => $salary !== '' ? $salary : null,
                        'description' => $this->plainText($job['descriptionPlain'] ?? $job['description'] ?? null),
                        'url' => $job['hostedUrl'] ?? $job['applyUrl'] ?? null,
                        'posted_at' => $this->postedAt($job['createdAt'] ?? null),
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('Lever fetch failed', ['company' => $company, 'error' => $e->getMessage()]);
            }
        }

        return $jobs;
    }
}
