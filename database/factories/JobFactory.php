<?php

namespace Database\Factories;

use App\Models\Job;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Job> */
class JobFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Senior Laravel Developer';
        $company = 'Acme';
        $location = 'Remote - Worldwide';

        return [
            'source_id' => null,
            'external_id' => (string) fake()->unique()->numberBetween(1000, 999999),
            'title' => $title,
            'company' => $company,
            'location_text' => $location,
            'remote_type' => 'remote',
            'eligibility' => 'worldwide',
            'salary_text' => null,
            'description' => 'We are hiring a senior Laravel PHP developer. Work from anywhere worldwide.',
            'url' => 'https://example.com/jobs/1',
            'posted_at' => now()->subDay(),
            'fetched_at' => now(),
            'hash' => Job::computeHash($title, $company, $location).fake()->unique()->slug(),
            'status' => 'new',
        ];
    }
}
