<?php

namespace Tests\Unit;

use App\Models\Job;
use App\Models\Persona;
use App\Models\Profile;
use App\Services\LocalScorer;
use Database\Factories\ProfileFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalScorerTest extends TestCase
{
    use RefreshDatabase;

    private function profileWithPersona(): Persona
    {
        $profile = Profile::create([
            'name' => 'Test Candidate',
            'location' => 'Sri Lanka',
            'data' => ProfileFactory::sampleData(),
        ]);

        return Persona::create([
            'profile_id' => $profile->id,
            'name' => 'Laravel Dev',
            'emphasis' => ['Laravel', 'Backend', 'PHP'],
        ]);
    }

    private function job(array $overrides): Job
    {
        return Job::create(array_merge([
            'title' => 'Senior Laravel Developer',
            'company' => 'Acme',
            'location_text' => 'Remote - Worldwide',
            'remote_type' => 'remote',
            'eligibility' => 'worldwide',
            'description' => 'Laravel PHP Livewire MySQL role.',
            'url' => 'https://example.com/job',
            'hash' => sha1(uniqid('', true)),
            'status' => 'new',
        ], $overrides));
    }

    public function test_strong_match_scores_high(): void
    {
        $persona = $this->profileWithPersona();
        $job = $this->job([]);

        $result = (new LocalScorer)->score($job, $persona);

        $this->assertGreaterThanOrEqual(8.0, $result['total']);
        $this->assertLessThanOrEqual(10.0, $result['total']);
        $this->assertContains('Laravel', $result['matched']);
        $this->assertContains('PHP', $result['matched']);
        $this->assertSame(2.0, $result['components']['eligibility']);
        $this->assertSame(1.0, $result['components']['seniority']);
    }

    public function test_unrelated_junior_job_scores_low(): void
    {
        $persona = $this->profileWithPersona();
        $job = $this->job([
            'title' => 'Junior Java Developer',
            'company' => 'Other',
            'location_text' => 'Berlin',
            'eligibility' => 'unknown',
            'description' => 'Java Spring Boot fintech role.',
            'hash' => sha1(uniqid('', true)),
        ]);

        $result = (new LocalScorer)->score($job, $persona);

        $this->assertLessThanOrEqual(2.0, $result['total']);
        $this->assertSame(0.0, $result['components']['seniority']);
        $this->assertContains('Laravel', $result['missing']);
    }

    public function test_excluded_job_is_capped_and_saves_score(): void
    {
        $persona = $this->profileWithPersona();
        $job = $this->job([
            'location_text' => 'United States',
            'eligibility' => 'excluded',
            'description' => 'Laravel PHP. US only.',
            'hash' => sha1(uniqid('', true)),
        ]);

        $saved = (new LocalScorer)->scoreAndSave($job, $persona);

        $this->assertLessThanOrEqual(3.0, (float) $saved->local_score);
        $this->assertSame(1, $job->scores()->count());
    }

    public function test_five_sample_jobs_each_get_a_bounded_score(): void
    {
        $persona = $this->profileWithPersona();
        $samples = [
            ['title' => 'Senior Laravel Developer', 'description' => 'Laravel PHP Livewire MySQL', 'eligibility' => 'worldwide'],
            ['title' => 'Backend Developer', 'description' => 'PHP MySQL API work', 'eligibility' => 'unknown'],
            ['title' => 'Junior Web Developer', 'description' => 'HTML CSS basics', 'eligibility' => 'unknown'],
            ['title' => 'Data Scientist', 'description' => 'Python machine learning', 'eligibility' => 'worldwide'],
            ['title' => 'Laravel Consultant', 'description' => 'Laravel Livewire', 'eligibility' => 'excluded'],
        ];

        foreach ($samples as $sample) {
            $job = $this->job($sample);
            $result = (new LocalScorer)->score($job, $persona);
            $this->assertGreaterThanOrEqual(0.0, $result['total'], $sample['title']);
            $this->assertLessThanOrEqual(10.0, $result['total'], $sample['title']);
        }
    }

    public function test_empty_profile_gives_zero_skills_component(): void
    {
        Profile::create(['name' => 'Empty', 'data' => ['skills' => [], 'experience' => [], 'preferences' => ['roles' => []]]]);
        $job = $this->job([]);

        $result = (new LocalScorer)->score($job);

        $this->assertSame(0.0, $result['components']['skills']);
    }
}
