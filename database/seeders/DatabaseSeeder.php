<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\Source;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Single-user app: one (initially empty) master profile, filled in via the Profile page.
        Profile::singleton();

        $defaults = [
            ['type' => 'remotive', 'name' => 'Remotive', 'config' => [], 'enabled' => true],
            ['type' => 'arbeitnow', 'name' => 'Arbeitnow', 'config' => [], 'enabled' => true],
            ['type' => 'remoteok', 'name' => 'RemoteOK', 'config' => [], 'enabled' => true],
            ['type' => 'greenhouse', 'name' => 'Greenhouse boards (add tokens)', 'config' => ['tokens' => []], 'enabled' => false],
            ['type' => 'lever', 'name' => 'Lever postings (add companies)', 'config' => ['companies' => []], 'enabled' => false],
            ['type' => 'manual', 'name' => 'Manual / pasted jobs', 'config' => [], 'enabled' => false],
        ];

        foreach ($defaults as $source) {
            Source::query()->updateOrCreate(['type' => $source['type'], 'name' => $source['name']], $source);
        }
    }
}
