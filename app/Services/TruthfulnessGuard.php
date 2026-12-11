<?php

namespace App\Services;

class TruthfulnessGuard
{
    /**
     * Guide 7.3: reject tailored CVs that reference ids not in the master profile,
     * or reworded bullets containing digits absent from the source bullet.
     *
     * @param  array  $profileData  profiles.data (master profile JSON)
     * @param  array  $cvJson  tailored CV JSON returned for the "tailor_cv" task
     * @return string[] errors (empty = accepted)
     */
    public function validate(array $profileData, array $cvJson): array
    {
        $errors = [];

        $skillIds = [];
        foreach ((array) ($profileData['skills'] ?? []) as $skill) {
            if (isset($skill['id'])) {
                $skillIds[(string) $skill['id']] = true;
            }
        }

        $experienceById = [];
        $bulletSourceById = []; // bullet id => ['experience_id' => ..., 'text' => ...]
        foreach ((array) ($profileData['experience'] ?? []) as $exp) {
            if (! isset($exp['id'])) {
                continue;
            }
            $experienceById[(string) $exp['id']] = $exp;
            foreach ((array) ($exp['bullets'] ?? []) as $bullet) {
                if (isset($bullet['id'])) {
                    $bulletSourceById[(string) $bullet['id']] = [
                        'experience_id' => (string) $exp['id'],
                        'text' => (string) ($bullet['text'] ?? ''),
                    ];
                }
            }
        }

        foreach ((array) ($cvJson['skills'] ?? []) as $skillId) {
            if (! isset($skillIds[(string) $skillId])) {
                $errors[] = "Unknown skill id '{$skillId}' not in master profile.";
            }
        }

        foreach ((array) ($cvJson['experience'] ?? []) as $exp) {
            $expId = (string) ($exp['id'] ?? '');
            if ($expId === '' || ! isset($experienceById[$expId])) {
                $errors[] = "Unknown experience id '{$expId}' not in master profile.";
                continue;
            }
            foreach ((array) ($exp['bullets'] ?? []) as $bullet) {
                $sourceId = (string) ($bullet['source_id'] ?? '');
                $text = (string) ($bullet['text'] ?? '');
                if ($sourceId === '') {
                    $errors[] = "Tailored bullet in experience '{$expId}' is missing source_id.";
                    continue;
                }
                if (! isset($bulletSourceById[$sourceId])) {
                    $errors[] = "Unknown bullet source_id '{$sourceId}' not in master profile.";
                    continue;
                }
                if ($bulletSourceById[$sourceId]['experience_id'] !== $expId) {
                    $errors[] = "Bullet source_id '{$sourceId}' does not belong to experience '{$expId}'.";
                }
                foreach ($this->digitsIn($text) as $digits) {
                    if (! in_array($digits, $this->digitsIn($bulletSourceById[$sourceId]['text']), true)) {
                        $errors[] = "Tailored bullet invents number '{$digits}' not in source bullet '{$sourceId}'.";
                    }
                }
            }
        }

        return array_values(array_unique($errors));
    }

    /**
     * Re-run the guard after manual edits on the application page.
     *
     * @param  array  $profileData
     * @param  array  $cvJson  edited tailored CV JSON (same shape as validate())
     * @return string[]
     */
    public function validateEdited(array $profileData, array $cvJson): array
    {
        return $this->validate($profileData, $cvJson);
    }

    /** @return string[] digit sequences in order of appearance */
    private function digitsIn(string $text): array
    {
        preg_match_all('/\d+(?:[.,]\d+)?/', $text, $matches);

        return $matches[0] ?? [];
    }
}
