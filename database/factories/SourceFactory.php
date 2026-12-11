<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Source> */
class SourceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => 'manual',
            'name' => 'Manual',
            'config' => [],
            'enabled' => true,
        ];
    }
}
