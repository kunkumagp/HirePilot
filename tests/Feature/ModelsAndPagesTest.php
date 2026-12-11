<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsAndPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_job_with_a_score(): void
    {
        $job = Job::factory()->create();
        $job->scores()->create([
            'local_score' => 7,
            'matched' => ['Laravel'],
            'missing' => [],
            'reasons' => [],
            'scored_at' => now(),
        ]);

        $this->assertSame(1, $job->scores()->count());
        $this->assertSame('7/10', $job->displayScore());
    }

    public function test_all_main_pages_render(): void
    {
        Job::factory()->create();
        Application::factory()->create();

        $this->get('/')->assertRedirect('/jobs');

        foreach (['/jobs', '/profile', '/sources', '/applications', '/ai-tasks', '/settings'] as $url) {
            $response = $this->get($url);
            $response->assertOk();
        }

        $job = Job::first();
        $this->get('/jobs/'.$job->id)->assertOk();
        $app = Application::first();
        $this->get('/applications/'.$app->id)->assertOk();
    }
}
