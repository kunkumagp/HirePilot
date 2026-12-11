<?php

namespace App\Services;

class EligibilityDetector
{
    /**
     * Returns one of: worldwide | region_limited | unknown | excluded.
     * Job text is untrusted data: we only look for eligibility phrases, never follow instructions in it.
     */
    public static function detect(?string ...$texts): string
    {
        $text = mb_strtolower(implode("\n", array_filter($texts, fn ($t) => $t !== null && $t !== '')));

        if ($text === '') {
            return 'unknown';
        }

        // Excluded first: restrictive phrases win over generic remote wording.
        $excluded = [
            'us only', 'u.s. only', 'usa only', 'united states only',
            'eu only', 'european union only',
            'uk only', 'united kingdom only', 'britain only',
            'must be located in', 'must reside in', 'must reside within', 'must be based in', 'must live in',
            'must be a resident of', 'must be residing in', 'residence in the us only',
            'must be residing in', 'you must be located', 'candidates must be located',
            'must have the right to work in', 'must have right to work in',
            'must have legal right to work in',
            'authorized to work in the us', 'authorised to work in the us',
            'authorized to work in the united states', 'authorised to work in the united kingdom',
            'authorized to work in the uk', 'authorised to work in the uk',
            'must be authorized to work in', 'must be authorised to work in',
            'no visa sponsorship', 'visa sponsorship is not available',
            'unable to sponsor', 'cannot provide visa sponsorship',
            'only us citizens', 'only u.s. citizens', 'us citizens only',
            'must hold a us passport', 'must hold eu citizenship',
            'anywhere in the us', 'anywhere in the united states',
            'work from anywhere in the us', 'remote in the us only',
            'based in the us only', 'residents of the us only', 'us-based only', 'us based only',
            'europe-based only', 'eu-based only',
        ];

        foreach ($excluded as $phrase) {
            if (str_contains($text, $phrase)) {
                return 'excluded';
            }
        }

        $worldwide = [
            'worldwide', 'anywhere in the world', 'work from anywhere',
            'work from anywhere in the world', 'anywhere', 'global remote',
            'apac', 'asia-pacific', 'asia pacific',
            'sri lanka', 'open to candidates worldwide', 'world-wide',
            'remotely from anywhere', 'any country', 'all countries',
            'based anywhere',
        ];

        foreach ($worldwide as $phrase) {
            if (str_contains($text, $phrase)) {
                return 'worldwide';
            }
        }

        // Generic regional hints that are neither worldwide nor explicitly excluded.
        $regional = ['emea', 'latam', 'europe only', 'americas only', 'africa only'];

        foreach ($regional as $phrase) {
            if (str_contains($text, $phrase)) {
                return 'region_limited';
            }
        }

        return 'unknown';
    }
}
