<?php

namespace App\Services;

class ProfileDataValidator
{
    /**
     * Validates profiles.data against the guide Section 4 schema: every skill,
     * experience entry, bullet, education and certification must have a unique id.
     *
     * @return string[] errors (empty = valid)
     */
    public function validate(array $data): array
    {
        $errors = [];
        $seen = [];

        $checkId = function ($item, string $label) use (&$errors, &$seen): void {
            $id = $item['id'] ?? null;
            if (! is_string($id) || trim($id) === '') {
                $errors[] = "{$label} is missing an id.";
                return;
            }
            if (isset($seen[$id])) {
                $errors[] = "Duplicate id '{$id}' in master profile.";
            }
            $seen[$id] = true;
        };

        if (! isset($data['identity']) || ! is_array($data['identity'])) {
            $errors[] = 'Master profile is missing the "identity" object.';
        }
        if (! array_key_exists('summary', $data)) {
            $errors[] = 'Master profile is missing "summary".';
        }

        foreach ((array) ($data['skills'] ?? []) as $i => $skill) {
            $checkId($skill, "skills[{$i}]");
            if (trim((string) ($skill['name'] ?? '')) === '') {
                $errors[] = "skills[{$i}] is missing a name.";
            }
        }

        foreach ((array) ($data['experience'] ?? []) as $i => $exp) {
            $checkId($exp, "experience[{$i}]");
            foreach ((array) ($exp['bullets'] ?? []) as $j => $bullet) {
                $checkId($bullet, "experience[{$i}].bullets[{$j}]");
                if (trim((string) ($bullet['text'] ?? '')) === '') {
                    $errors[] = "experience[{$i}].bullets[{$j}] is missing text.";
                }
            }
        }

        foreach ((array) ($data['education'] ?? []) as $i => $edu) {
            $checkId($edu, "education[{$i}]");
        }

        foreach ((array) ($data['certifications'] ?? []) as $i => $cert) {
            $checkId($cert, "certifications[{$i}]");
        }

        return array_values(array_unique($errors));
    }
}
