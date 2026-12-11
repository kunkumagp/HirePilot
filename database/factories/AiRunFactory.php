<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AiRun> */
class AiRunFactory extends Factory
{
    public function definition(): array
    {
        return [
            'task' => 'score_job',
            'provider' => 'manual',
            'model' => null,
            'prompt' => 'system + user',
            'system_prompt' => 'system',
            'user_prompt' => 'user',
            'response' => null,
            'status' => 'pending',
            'context' => [],
            'error' => null,
        ];
    }
}
