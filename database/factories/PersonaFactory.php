<?php

namespace Database\Factories;

use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Persona> */
class PersonaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'name' => 'Laravel Dev',
            'emphasis' => ['Laravel', 'Backend', 'PHP'],
        ];
    }
}
