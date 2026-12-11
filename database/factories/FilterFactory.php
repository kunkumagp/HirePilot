<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Filter> */
class FilterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Remote Laravel',
            'include_keywords' => ['Laravel'],
            'exclude_keywords' => [],
            'remote_only' => true,
            'eligibility_required' => 'worldwide',
            'min_local_score' => 5,
        ];
    }
}
