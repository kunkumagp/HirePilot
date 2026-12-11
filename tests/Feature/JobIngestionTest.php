<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Profile;
use App\Models\Source;
use App\Services\JobIngestionService;
use Database\Factories\ProfileFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class JobIngestionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Profile::create(['name' => 'Test', 'data' => ProfileFactory::sampleData()]);
    }

    public function test_remotive_ingestion_creates_scored_jobs_and_dedupes(): void
    {
        Http::fake([
            'remotive.com/api/remote-jobs*' => Http::response([
                'jobs' => [
                    [
                        'id' => 101,
                        'title' => 'Senior Laravel Developer',
                        'company_name' => 'Acme',
                        'candidate_required_location' => 'Worldwide',
                        'url' => 'https://example.com/remotive/101',
                        'publication_date' => '2026-12-01T00:00:00',
                        'description' => '<p>Build Laravel apps worldwide.</p>',
                        'salary' => '$80k',
                    ],
                    [
                        'id' => 102,
                        'title' => 'Laravel Developer (US only)',
                        'company_name' => 'StatesCo',
                        'candidate_required_location' => 'United States',
                        'url' => 'https://example.com/remotive/102',
                        'publication_date' => '2026-12-02T00:00:00',
                        'description' => '<p>US only role. Must be located in the US.</p>',
                    ],
                ],
            ]),
        ]);

        $source = Source::create(['type' => 'remotive', 'name' => 'Remotive', 'config' => [], 'enabled' => true]);
        $service = app(JobIngestionService::class);

        $result = $service->fetchSource($source);
        $this->assertTrue($result['ok'], $result['error'] ?? '');
        $this->assertSame(2, $result['created']);
        $this->assertSame(2, Job::count());

        $worldwide = Job::where('company', 'Acme')->first();
        $this->assertSame('worldwide', $worldwide->eligibility);
        $this->assertNotNull($worldwide->latestScore()?->local_score);

        $excluded = Job::where('company', 'StatesCo')->first();
        $this->assertSame('excluded', $excluded->eligibility);

        // Second fetch: hash dedupe => updates, no duplicates.
        $second = $service->fetchSource($source);
        $this->assertTrue($second['ok']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(2, Job::count());
        $this->assertSame(Job::computeHash('Senior Laravel Developer', 'Acme', 'Worldwide'), $worldwide->hash);
    }

    public function test_arbeitnow_ingestion(): void
    {
        Http::fake([
            'arbeitnow.com/api/job-board-api*' => Http::response([
                'data' => [[
                    'slug' => 'php-dev-acme',
                    'title' => 'PHP Developer',
                    'company_name' => 'Acme GmbH',
                    'location' => 'Berlin',
                    'remote' => true,
                    'description' => '<p>PHP role, work from anywhere.</p>',
                    'url' => 'https://www.arbeitnow.com/jobs/php-dev-acme',
                    'created_at' => '2026-12-01',
                    'tags' => ['php'],
                ]],
            ]),
        ]);

        $source = Source::create(['type' => 'arbeitnow', 'name' => 'Arbeitnow', 'config' => [], 'enabled' => true]);
        $result = app(JobIngestionService::class)->fetchSource($source);

        $this->assertTrue($result['ok'], $result['error'] ?? '');
        $this->assertSame(1, Job::count());
        $job = Job::first();
        $this->assertSame('php-dev-acme', $job->external_id);
        $this->assertSame('remote', $job->remote_type);
        $this->assertSame('worldwide', $job->eligibility);
    }

    public function test_remoteok_ingestion_uses_position_as_title(): void
    {
        Http::fake([
            'remoteok.com/api*' => Http::response([
                ['last_updated' => 123, 'legal' => 'x'],
                [
                    'id' => 55, 'slug' => 'php-dev', 'position' => 'PHP Developer',
                    'company' => 'Acme', 'location' => 'Worldwide',
                    'description' => '<p>PHP work.</p>', 'url' => 'https://remoteok.com/l/55',
                    'date' => '2026-12-01T00:00:00', 'salary_min' => 50000, 'salary_max' => 70000,
                ],
            ]),
        ]);

        $source = Source::create(['type' => 'remoteok', 'name' => 'RemoteOK', 'config' => [], 'enabled' => true]);
        $result = app(JobIngestionService::class)->fetchSource($source);

        $this->assertTrue($result['ok'], $result['error'] ?? '');
        $this->assertSame(1, Job::count());
        $this->assertSame('PHP Developer', Job::first()->title);
    }

    public function test_one_failing_source_does_not_crash_run(): void
    {
        Http::fake(fn () => Http::response('boom', 500));

        $source = Source::create(['type' => 'remotive', 'name' => 'Remotive', 'config' => [], 'enabled' => true]);
        $result = app(JobIngestionService::class)->fetchSource($source);

        $this->assertFalse($result['ok']);
        $this->assertSame(0, Job::count());
    }
}
