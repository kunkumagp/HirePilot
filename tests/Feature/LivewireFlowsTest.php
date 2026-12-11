<?php

namespace Tests\Feature;

use App\Livewire\JobDetailPage;
use App\Livewire\JobsPage;
use App\Livewire\SourcesPage;
use App\Models\AiRun;
use App\Models\Job;
use App\Models\Persona;
use App\Models\Profile;
use Database\Factories\ProfileFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_jobs_page_save_and_hide(): void
    {
        $job = Job::factory()->create();

        Livewire::test(JobsPage::class)
            ->call('setStatus', $job->id, 'saved')
            ->assertSet('flash', 'Job marked saved.');
        $this->assertSame('saved', $job->fresh()->status);

        Livewire::test(JobsPage::class)
            ->call('setStatus', $job->id, 'hidden');
        $this->assertSame('hidden', $job->fresh()->status);
    }

    public function test_sources_page_paste_job_creates_scored_job(): void
    {
        Profile::create(['name' => 'Test', 'data' => ProfileFactory::sampleData()]);

        Livewire::test(SourcesPage::class)
            ->set('pasteTitle', 'Laravel Developer (US only)')
            ->set('pasteCompany', 'StatesCo')
            ->set('pasteLocation', 'United States')
            ->set('pasteDescription', 'Laravel role. US only. Must be located in the US.')
            ->call('submitPaste');

        $job = Job::first();
        $this->assertNotNull($job);
        $this->assertSame('excluded', $job->eligibility);
        $this->assertNotNull($job->latestScore());
    }

    public function test_job_detail_prepare_application_creates_manual_tailor_task(): void
    {
        $profile = Profile::create(['name' => 'Test', 'data' => ProfileFactory::sampleData()]);
        Persona::create(['profile_id' => $profile->id, 'name' => 'Laravel Dev', 'emphasis' => ['Laravel']]);
        $job = Job::factory()->create();

        Livewire::test(JobDetailPage::class, ['job' => $job])
            ->call('prepareApplication');

        $run = AiRun::where('task', 'tailor_cv')->first();
        $this->assertNotNull($run);
        $this->assertSame('pending', $run->status);
        $this->assertStringContainsString('source_id', $run->system_prompt);
    }
}
