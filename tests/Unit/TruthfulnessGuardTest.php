<?php

namespace Tests\Unit;

use App\Services\TruthfulnessGuard;
use Database\Factories\ProfileFactory;
use PHPUnit\Framework\TestCase;

class TruthfulnessGuardTest extends TestCase
{
    private array $profile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->profile = ProfileFactory::sampleData();
    }

    private function validCv(): array
    {
        return [
            'headline' => 'Senior Laravel Developer',
            'summary' => 'Laravel developer.',
            'skills' => ['s1', 's2'],
            'experience' => [[
                'id' => 'e1',
                'bullets' => [
                    ['source_id' => 'e1b1', 'text' => 'Built a Laravel platform serving 50000 monthly users.'],
                ],
            ]],
            'keywords_used' => ['Laravel'],
            'omitted_job_requirements' => [],
        ];
    }

    public function test_valid_tailoring_passes(): void
    {
        $this->assertSame([], (new TruthfulnessGuard)->validate($this->profile, $this->validCv()));
    }

    public function test_invented_number_is_rejected(): void
    {
        $cv = $this->validCv();
        $cv['experience'][0]['bullets'][0]['text'] = 'Built a Laravel platform serving 9000000 monthly users.';

        $errors = (new TruthfulnessGuard)->validate($this->profile, $cv);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('9000000', implode(' ', $errors));
    }

    public function test_invented_skill_id_is_rejected(): void
    {
        $cv = $this->validCv();
        $cv['skills'][] = 's999';

        $errors = (new TruthfulnessGuard)->validate($this->profile, $cv);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('s999', implode(' ', $errors));
    }

    public function test_invented_bullet_source_id_is_rejected(): void
    {
        $cv = $this->validCv();
        $cv['experience'][0]['bullets'][0]['source_id'] = 'e1b999';

        $errors = (new TruthfulnessGuard)->validate($this->profile, $cv);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('e1b999', implode(' ', $errors));
    }

    public function test_unknown_experience_id_is_rejected(): void
    {
        $cv = $this->validCv();
        $cv['experience'][0]['id'] = 'e999';

        $errors = (new TruthfulnessGuard)->validate($this->profile, $cv);

        $this->assertNotEmpty($errors);
    }

    public function test_bullet_from_wrong_experience_is_rejected(): void
    {
        $cv = $this->validCv();
        $cv['experience'][0]['id'] = 'e1';
        $cv['experience'][0]['bullets'][0]['source_id'] = 'e1b2'; // belongs to e1 in fixture: still valid experience, digits 40 ok
        $cv['experience'][0]['bullets'][0]['text'] = 'Cut page load time by 40 percent using caching.';

        // e1b2 belongs to e1, so this passes — wrong-experience case needs a second experience.
        $profile = $this->profile;
        $profile['experience'][] = [
            'id' => 'e2', 'company' => 'Other', 'title' => 'Dev', 'start' => '2018', 'end' => '2020',
            'bullets' => [['id' => 'e2b1', 'text' => 'Did things.']],
        ];
        $cv['experience'][0]['bullets'][0]['source_id'] = 'e2b1';

        $errors = (new TruthfulnessGuard)->validate($profile, $cv);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('does not belong', implode(' ', $errors));
    }

    public function test_missing_source_id_is_rejected(): void
    {
        $cv = $this->validCv();
        unset($cv['experience'][0]['bullets'][0]['source_id']);

        $this->assertNotEmpty((new TruthfulnessGuard)->validate($this->profile, $cv));
    }
}
