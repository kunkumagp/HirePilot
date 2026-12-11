<?php

namespace Tests\Unit;

use App\Services\ProfileDataValidator;
use Database\Factories\ProfileFactory;
use PHPUnit\Framework\TestCase;

class ProfileDataValidatorTest extends TestCase
{
    public function test_sample_profile_is_valid(): void
    {
        $this->assertSame([], (new ProfileDataValidator)->validate(ProfileFactory::sampleData()));
    }

    public function test_duplicate_ids_are_rejected(): void
    {
        $data = ProfileFactory::sampleData();
        $data['skills'][1]['id'] = 's1';

        $errors = (new ProfileDataValidator)->validate($data);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Duplicate id', implode(' ', $errors));
    }

    public function test_missing_ids_are_rejected(): void
    {
        $data = ProfileFactory::sampleData();
        unset($data['experience'][0]['bullets'][0]['id']);

        $this->assertNotEmpty((new ProfileDataValidator)->validate($data));
    }
}
