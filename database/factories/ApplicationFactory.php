<?php

namespace Database\Factories;

use App\Models\Job;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Application> */
class ApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'job_id' => Job::factory(),
            'persona_id' => null,
            'cv_json' => [],
            'cv_path' => null,
            'cover_letter' => 'Dear hiring team, ...',
            'status' => 'saved',
            'applied_at' => null,
            'follow_up_at' => null,
            'notes' => null,
        ];
    }
}
