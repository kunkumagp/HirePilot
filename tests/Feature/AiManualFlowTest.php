<?php

namespace Tests\Feature;

use App\AI\AiPrompts;
use App\AI\AiTaskService;
use App\Models\AiRun;
use App\Models\Application;
use App\Models\Job;
use App\Models\Persona;
use App\Models\Profile;
use App\Services\LocalScorer;
use Database\Factories\ProfileFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiManualFlowTest extends TestCase
{
    use RefreshDatabase;

    private Profile $profile;
    private Persona $persona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->profile = Profile::create([
            'name' => 'Test Candidate',
            'location' => 'Sri Lanka',
            'data' => ProfileFactory::sampleData(),
        ]);
        $this->persona = Persona::create([
            'profile_id' => $this->profile->id,
            'name' => 'Laravel Dev',
            'emphasis' => ['Laravel', 'PHP'],
        ]);
    }

    private function job(array $overrides = []): Job
    {
        return Job::create(array_merge([
            'title' => 'Senior Laravel Developer',
            'company' => 'Acme',
            'location_text' => 'Remote - Worldwide',
            'remote_type' => 'remote',
            'eligibility' => 'worldwide',
            'description' => 'Laravel PHP Livewire role.',
            'url' => 'https://example.com/job',
            'hash' => sha1(uniqid('', true)),
            'status' => 'new',
        ], $overrides));
    }

    public function test_manual_score_flow_caps_excluded_at_three(): void
    {
        $job = $this->job();
        (new LocalScorer)->scoreAndSave($job, $this->persona);

        $service = app(AiTaskService::class);
        $result = $service->dispatch(AiPrompts::scoreJob($job, $this->profile, [$this->persona]));
        $this->assertSame('pending', $result->status);
        $this->assertNotNull($result->run);
        $this->assertStringContainsString('score how well a candidate fits', $result->run->system_prompt);
        $this->assertStringContainsString('JOB TEXT:', $result->run->user_prompt);

        $json = json_encode([
            'score' => 9,
            'verdict' => 'skip',
            'matched' => ['s1 Laravel'],
            'missing' => ['US work authorization'],
            'eligibility' => 'excluded',
            'eligibility_note' => 'US only',
            'best_persona' => 'Laravel Dev',
            'reasons' => ['Location restricted.'],
        ]);

        $completed = $service->completeManualRun($result->run, "```json\n{$json}\n```");
        $this->assertTrue($completed['ok'], implode(' ', $completed['errors']));

        $job->refresh();
        $this->assertSame('excluded', $job->eligibility);
        $this->assertSame(3, $job->latestScore()->ai_score);
        $this->assertSame('3/10', $job->displayScore());
        $this->assertSame('done', AiRun::find($result->run->id)->status);
    }

    public function test_tailor_guard_rejects_invented_facts_then_accepts_valid(): void
    {
        $job = $this->job();
        $service = app(AiTaskService::class);

        // Reject: invented number + invented skill id.
        $bad = $service->dispatch(AiPrompts::tailorCv($this->profile, $this->persona, $job));
        $this->assertSame('pending', $bad->status);
        $badJson = json_encode([
            'headline' => 'Senior Laravel Developer',
            'summary' => 'Great.',
            'skills' => ['s999'],
            'experience' => [['id' => 'e1', 'bullets' => [
                ['source_id' => 'e1b1', 'text' => 'Served 900000 users.'],
            ]]],
            'keywords_used' => [],
            'omitted_job_requirements' => [],
        ]);
        $rejected = $service->completeManualRun($bad->run, $badJson);
        $this->assertFalse($rejected['ok']);
        $this->assertSame(0, Application::count());

        // Accept: only sourced ids, digits present in the source bullet.
        $good = $service->dispatch(AiPrompts::tailorCv($this->profile, $this->persona, $job));
        $goodJson = json_encode([
            'headline' => 'Senior Laravel Developer',
            'summary' => 'Laravel developer.',
            'skills' => ['s1', 's2'],
            'experience' => [['id' => 'e1', 'bullets' => [
                ['source_id' => 'e1b1', 'text' => 'Built a Laravel platform serving 50000 monthly users.'],
            ]]],
            'keywords_used' => ['Laravel'],
            'omitted_job_requirements' => ['Kubernetes'],
        ]);
        $accepted = $service->completeManualRun($good->run, $goodJson);
        $this->assertTrue($accepted['ok'], implode(' ', $accepted['errors']));
        $application = Application::first();
        $this->assertNotNull($application);
        $this->assertSame('saved', $application->status);

        // Cover-letter task was chained as a new pending manual run.
        $coverRun = AiRun::where('task', 'cover_letter')->where('status', 'pending')->first();
        $this->assertNotNull($coverRun);

        $coverDone = $service->completeManualRun($coverRun, json_encode(['cover_letter' => 'Dear Acme team, I am applying...']));
        $this->assertTrue($coverDone['ok'], implode(' ', $coverDone['errors']));
        $this->assertSame('Dear Acme team, I am applying...', $application->fresh()->cover_letter);
    }

    public function test_extract_profile_manual_flow_saves_validated_profile(): void
    {
        $this->profile->update(['raw_cv_text' => 'Jane, Laravel developer...', 'data' => null]);
        $service = app(AiTaskService::class);

        $result = $service->dispatch(AiPrompts::extractProfile($this->profile->fresh()));
        $this->assertSame('pending', $result->status);

        $done = $service->completeManualRun($result->run, json_encode(ProfileFactory::sampleData()));
        $this->assertTrue($done['ok'], implode(' ', $done['errors']));
        $this->assertSame('Test Candidate', $this->profile->fresh()->data['identity']['name']);
    }

    public function test_followup_draft_manual_flow_returns_text(): void
    {
        $job = $this->job();
        $application = Application::create(['job_id' => $job->id, 'status' => 'applied', 'applied_at' => now()->subDays(8)->toDateString(), 'follow_up_at' => now()->toDateString()]);
        $service = app(AiTaskService::class);

        $result = $service->dispatch(AiPrompts::followupDraft($application));
        $this->assertSame('pending', $result->status);

        $done = $service->completeManualRun($result->run, json_encode(['follow_up' => 'Hello, following up on my application.']));
        $this->assertTrue($done['ok'], implode(' ', $done['errors']));
        $this->assertSame('Hello, following up on my application.', $done['meta']['follow_up']);
    }
}
