<?php

namespace Tests\Unit;

use App\Services\EligibilityDetector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EligibilityDetectorTest extends TestCase
{
    public static function cases(): array
    {
        return [
            'worldwide remote' => ['worldwide', 'Remote - Worldwide'],
            'work from anywhere' => ['worldwide', 'Work from anywhere in the world'],
            'anywhere' => ['worldwide', 'Based anywhere, async team'],
            'apac' => ['worldwide', 'Hiring across APAC'],
            'asia pacific' => ['worldwide', 'Asia-Pacific region, remote'],
            'sri lanka ok' => ['worldwide', 'Candidates in Sri Lanka welcome'],
            'us only' => ['excluded', 'US only, remote'],
            'must be located in' => ['excluded', 'You must be located in the United States'],
            'eu only' => ['excluded', 'EU only applicants'],
            'uk only' => ['excluded', 'UK only · London hybrid'],
            'right to work' => ['excluded', 'Must have right to work in the UK'],
            'authorized to work in US' => ['excluded', 'Must be authorized to work in the US without sponsorship'],
            'must reside' => ['excluded', 'Must reside within the EU'],
            'no visa sponsorship' => ['excluded', 'Remote role. No visa sponsorship available.'],
            'anywhere in US' => ['excluded', 'Work from anywhere in the US'],
            'no eligibility info' => ['unknown', 'Great team, flexible hours, great benefits.'],
            'empty' => ['unknown', ''],
            'nulls' => ['unknown', null],
            'null-only args' => ['unknown', null, null],
        ];
    }

    #[DataProvider('cases')]
    public function test_detects_eligibility(string $expected, ?string $text, ?string $extra = null): void
    {
        $this->assertSame($expected, EligibilityDetector::detect($text, $extra));
    }

    public function test_excluded_wins_over_worldwide_words(): void
    {
        $this->assertSame('excluded', EligibilityDetector::detect('Remote anywhere — US only'));
    }
}
