<?php

namespace App\Services;

use App\Models\Job;
use App\Models\JobScore;
use App\Models\Persona;
use App\Models\Profile;

class LocalScorer
{
    /**
     * Local score (guide 6.1), 0-10:
     *  skills overlap 0-5 (weighted by years/level), title match 0-2,
     *  seniority fit 0-1, eligibility 0-2. Excluded jobs are capped at 3 (same rule as the AI rubric).
     *
     * @return array{total: float, matched: string[], missing: string[], components: array<string, float>}
     */
    public function score(Job $job, ?Persona $persona = null): array
    {
        $profile = Profile::singleton();
        $data = $profile->data ?? [];
        $skills = is_array($data['skills'] ?? null) ? $data['skills'] : [];

        $persona ??= $this->defaultPersona($profile);
        $haystack = mb_strtolower(trim($job->title.' '.$job->company.' '.$job->location_text.' '.$job->description));

        // --- Skills overlap (0-5), weighted by years/level ---
        $matched = [];
        $missing = [];
        $totalWeight = 0.0;
        $matchedWeight = 0.0;

        foreach ($skills as $skill) {
            $name = trim((string) ($skill['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $weight = $this->skillWeight($skill);
            $totalWeight += $weight;
            if ($this->containsTerm($haystack, $name)) {
                $matched[] = $name;
                $matchedWeight += $weight;
            } else {
                $missing[] = $name;
            }
        }

        $skillsScore = $totalWeight > 0 ? min(5.0, ($matchedWeight / $totalWeight) * 5.0) : 0.0;

        // --- Title match (0-2) from persona keywords / profile role preferences ---
        $keywords = $persona ? $persona->keywords() : [];
        if ($keywords === []) {
            $keywords = (array) ($data['preferences']['roles'] ?? []);
        }
        $titleScore = 0.0;
        if ($keywords !== []) {
            $title = mb_strtolower($job->title);
            $hits = 0;
            foreach ($keywords as $keyword) {
                if (trim((string) $keyword) !== '' && str_contains($title, mb_strtolower(trim((string) $keyword)))) {
                    $hits++;
                }
            }
            $titleScore = min(2.0, ($hits / count($keywords)) * 2.0);
            if ($hits > 0 && $titleScore < 1.0) {
                $titleScore = 1.0;
            }
        } elseif ($matched !== []) {
            $titleScore = 1.0;
        }

        // --- Seniority fit (0-1) ---
        $seniorityScore = 0.5;
        if (preg_match('/\b(junior|intern|entry[- ]level|graduate|trainee)\b/', $haystack)) {
            $seniorityScore = 0.0;
        } elseif (preg_match('/\b(senior|lead|principal|staff)\b/', $haystack)) {
            $seniorityScore = 1.0;
        }

        // --- Eligibility (0-2) ---
        $eligibilityScore = match ($job->eligibility) {
            'worldwide' => 2.0,
            'excluded' => 0.0,
            default => 1.0,
        };

        $total = $skillsScore + $titleScore + $seniorityScore + $eligibilityScore;
        if ($job->eligibility === 'excluded') {
            $total = min($total, 3.0);
        }
        $total = round(max(0.0, min(10.0, $total)), 2);

        return [
            'total' => $total,
            'matched' => $matched,
            'missing' => $missing,
            'components' => [
                'skills' => round($skillsScore, 2),
                'title' => round($titleScore, 2),
                'seniority' => $seniorityScore,
                'eligibility' => $eligibilityScore,
            ],
        ];
    }

    /** Computes the local score and persists it on the job's current JobScore row. */
    public function scoreAndSave(Job $job, ?Persona $persona = null): JobScore
    {
        $result = $this->score($job, $persona);

        $scoreRow = JobScore::query()->where('job_id', $job->id)->orderByDesc('id')->first()
            ?? new JobScore(['job_id' => $job->id]);

        $scoreRow->fill([
            'local_score' => $result['total'],
            'matched' => $result['matched'],
            'missing' => $result['missing'],
            'persona_id' => $persona?->id ?? $scoreRow->persona_id,
            'scored_at' => now(),
        ]);
        $scoreRow->save();

        return $scoreRow;
    }

    private function skillWeight(array $skill): float
    {
        $years = is_numeric($skill['years'] ?? null) ? (float) $skill['years'] : 2.0;
        $levelFactor = match (mb_strtolower(trim((string) ($skill['level'] ?? '')))) {
            'expert' => 1.3,
            'advanced', 'senior' => 1.15,
            'beginner', 'junior' => 0.7,
            default => 1.0,
        };

        return 0.5 + min($years, 15.0) / 10.0 * $levelFactor;
    }

    private function containsTerm(string $haystack, string $term): bool
    {
        $term = mb_strtolower(trim($term));
        if ($term === '') {
            return false;
        }

        return (bool) preg_match('/(?<![a-z0-9])'.preg_quote($term, '/').'(?![a-z0-9])/', $haystack);
    }

    private function defaultPersona(Profile $profile): ?Persona
    {
        return $profile->personas()->orderBy('id')->first();
    }
}
