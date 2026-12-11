<?php

namespace Database\Factories;

use App\Models\Job;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\JobScore> */
class JobScoreFactory extends Factory
{
    public function definition(): array
    {
        return [
            'job_id' => Job::factory(),
            'local_score' => 7,
            'ai_score' => null,
            'matched' => ['Laravel'],
            'missing' => [],
            'reasons' => [],
            'persona_id' => null,
            'scored_at' => now(),
        ];
    }
}
