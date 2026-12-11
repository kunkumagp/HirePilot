<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Profile> */
class ProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'headline' => 'Laravel Developer',
            'summary' => 'Backend developer.',
            'location' => 'Sri Lanka',
            'links' => [],
            'data' => self::sampleData(),
            'raw_cv_text' => null,
        ];
    }

    public static function sampleData(): array
    {
        return [
            'identity' => [
                'name' => 'Test Candidate',
                'email' => 'test@example.com',
                'phone' => '',
                'location' => 'Sri Lanka',
                'links' => [],
            ],
            'summary' => 'Laravel developer with production experience.',
            'skills' => [
                ['id' => 's1', 'name' => 'Laravel', 'years' => 8, 'level' => 'expert'],
                ['id' => 's2', 'name' => 'PHP', 'years' => 10, 'level' => 'expert'],
                ['id' => 's3', 'name' => 'Livewire', 'years' => 3, 'level' => 'advanced'],
                ['id' => 's4', 'name' => 'MySQL', 'years' => 6, 'level' => 'advanced'],
            ],
            'experience' => [
                [
                    'id' => 'e1',
                    'company' => 'Acme',
                    'title' => 'Senior Laravel Developer',
                    'start' => '2020',
                    'end' => 'present',
                    'bullets' => [
                        ['id' => 'e1b1', 'text' => 'Built a Laravel platform serving 50000 monthly users.'],
                        ['id' => 'e1b2', 'text' => 'Cut page load time by 40 percent using caching.'],
                    ],
                ],
            ],
            'education' => [
                ['id' => 'ed1', 'name' => 'BSc Computer Science', 'year' => '2014'],
            ],
            'certifications' => [],
            'preferences' => [
                'roles' => ['Laravel Developer', 'Backend Developer'],
                'remote' => true,
                'min_salary' => null,
                'countries_ok' => [],
            ],
        ];
    }
}
