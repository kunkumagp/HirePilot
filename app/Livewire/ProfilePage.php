<?php

namespace App\Livewire;

use App\AI\AiPrompts;
use App\AI\AiTaskService;
use App\Models\Persona;
use App\Models\Profile;
use App\Services\CvTextExtractor;
use App\Services\ProfileDataValidator;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Profile')]
class ProfilePage extends Component
{
    use WithFileUploads;

    public $cvFile;

    // Form state (master profile)
    public string $identityName = '';
    public string $identityEmail = '';
    public string $identityPhone = '';
    public string $identityLocation = '';
    public string $linksText = '';
    public string $summary = '';
    public array $skills = [];
    public array $experience = [];
    public array $education = [];
    public array $certifications = [];
    public string $prefRolesText = '';
    public bool $prefRemote = true;
    public string $prefMinSalary = '';
    public string $prefCountriesText = '';

    // Personas
    public string $newPersonaName = '';
    public string $newPersonaEmphasis = '';

    public string $importJsonText = '';
    public ?string $flash = null;
    public int $rawChars = 0;

    public function mount(): void
    {
        $this->loadFromProfile();
    }

    private function profile(): Profile
    {
        return Profile::singleton();
    }

    private function loadFromProfile(): void
    {
        $profile = $this->profile();
        $data = (array) ($profile->data ?? []);
        $identity = (array) ($data['identity'] ?? []);
        $prefs = (array) ($data['preferences'] ?? []);

        $this->identityName = (string) ($identity['name'] ?? $profile->name ?? '');
        $this->identityEmail = (string) ($identity['email'] ?? '');
        $this->identityPhone = (string) ($identity['phone'] ?? '');
        $this->identityLocation = (string) ($identity['location'] ?? $profile->location ?? '');
        $this->linksText = implode("\n", array_map(fn ($l) => is_string($l) ? $l : (string) ($l['url'] ?? ''), (array) ($identity['links'] ?? [])));
        $this->summary = (string) ($data['summary'] ?? $profile->summary ?? '');
        $this->skills = array_values(array_map(fn ($s) => [
            'id' => (string) ($s['id'] ?? ''),
            'name' => (string) ($s['name'] ?? ''),
            'years' => (string) ($s['years'] ?? ''),
            'level' => (string) ($s['level'] ?? ''),
        ], (array) ($data['skills'] ?? [])));

        $this->experience = array_values(array_map(fn ($e) => [
            'id' => (string) ($e['id'] ?? ''),
            'company' => (string) ($e['company'] ?? ''),
            'title' => (string) ($e['title'] ?? ''),
            'start' => (string) ($e['start'] ?? ''),
            'end' => (string) ($e['end'] ?? ''),
            'bullets' => array_values(array_map(fn ($b) => [
                'id' => (string) ($b['id'] ?? ''),
                'text' => (string) ($b['text'] ?? ''),
            ], (array) ($e['bullets'] ?? []))),
        ], (array) ($data['experience'] ?? [])));

        $this->education = array_values(array_map(fn ($e) => [
            'id' => (string) ($e['id'] ?? ''),
            'name' => (string) ($e['name'] ?? ''),
            'year' => (string) ($e['year'] ?? ''),
        ], (array) ($data['education'] ?? [])));

        $this->certifications = array_values(array_map(fn ($c) => [
            'id' => (string) ($c['id'] ?? ''),
            'name' => (string) ($c['name'] ?? ''),
        ], (array) ($data['certifications'] ?? [])));

        $this->prefRolesText = implode(', ', (array) ($prefs['roles'] ?? []));
        $this->prefRemote = (bool) ($prefs['remote'] ?? true);
        $this->prefMinSalary = isset($prefs['min_salary']) && $prefs['min_salary'] !== null ? (string) $prefs['min_salary'] : '';
        $this->prefCountriesText = implode(', ', (array) ($prefs['countries_ok'] ?? []));
        $this->rawChars = mb_strlen((string) ($profile->raw_cv_text ?? ''));
    }

    public function uploadCv(CvTextExtractor $extractor): void
    {
        $this->validate(['cvFile' => 'required|file|mimes:pdf,docx|max:10240']);

        try {
            $text = $extractor->extract($this->cvFile);
        } catch (\Throwable $e) {
            $this->flash = 'Could not extract text: '.$e->getMessage();

            return;
        }

        if (trim($text) === '') {
            $this->flash = 'No text could be extracted from that file. Try a text-based PDF/DOCX export.';

            return;
        }

        $this->profile()->update(['raw_cv_text' => $text]);
        $this->rawChars = mb_strlen($text);
        $this->flash = 'CV text saved ('.$this->rawChars.' characters). Now click "Extract master profile with AI".';
        $this->cvFile = null;
    }

    public function extractWithAi(AiTaskService $service): void
    {
        $profile = $this->profile();
        if (trim((string) ($profile->raw_cv_text ?? '')) === '') {
            $this->flash = 'Upload a CV first so there is text to extract.';

            return;
        }

        $result = $service->dispatch(AiPrompts::extractProfile($profile));
        if ($result->status === 'done') {
            $this->loadFromProfile();
            $this->flash = 'Master profile extracted. Review and correct it below, then Save profile.';
        } elseif ($result->status === 'pending') {
            $this->flash = 'Extraction prompt created (AI Tasks #'.$result->run?->id.'). Copy it into your AI chat, then paste the JSON response back there.';
        } else {
            $this->flash = 'Extraction failed: '.($result->error ?? 'unknown error');
        }
    }

    public function importJson(ProfileDataValidator $validator): void
    {
        $decoded = \App\AI\OpenAiCompatibleProvider::decodeJsonPayload($this->importJsonText);
        if ($decoded === null) {
            $this->flash = 'That is not valid JSON.';

            return;
        }
        $errors = $validator->validate($decoded);
        if ($errors !== []) {
            $this->flash = 'Invalid profile JSON: '.implode(' ', $errors);

            return;
        }
        $identity = (array) ($decoded['identity'] ?? []);
        $this->profile()->update([
            'name' => $identity['name'] ?? null,
            'location' => $identity['location'] ?? null,
            'summary' => $decoded['summary'] ?? null,
            'links' => $identity['links'] ?? [],
            'data' => $decoded,
        ]);
        $this->loadFromProfile();
        $this->flash = 'Profile JSON imported.';
    }

    public function addSkill(): void
    {
        $this->skills[] = ['id' => '', 'name' => '', 'years' => '', 'level' => ''];
    }

    public function removeSkill(int $index): void
    {
        unset($this->skills[$index]);
        $this->skills = array_values($this->skills);
    }

    public function addExperience(): void
    {
        $this->experience[] = ['id' => '', 'company' => '', 'title' => '', 'start' => '', 'end' => '', 'bullets' => [['id' => '', 'text' => '']]];
    }

    public function removeExperience(int $index): void
    {
        unset($this->experience[$index]);
        $this->experience = array_values($this->experience);
    }

    public function addBullet(int $expIndex): void
    {
        $this->experience[$expIndex]['bullets'][] = ['id' => '', 'text' => ''];
    }

    public function removeBullet(int $expIndex, int $bulletIndex): void
    {
        unset($this->experience[$expIndex]['bullets'][$bulletIndex]);
        $this->experience[$expIndex]['bullets'] = array_values($this->experience[$expIndex]['bullets']);
    }

    public function addEducation(): void
    {
        $this->education[] = ['id' => '', 'name' => '', 'year' => ''];
    }

    public function removeEducation(int $index): void
    {
        unset($this->education[$index]);
        $this->education = array_values($this->education);
    }

    public function addCertification(): void
    {
        $this->certifications[] = ['id' => '', 'name' => ''];
    }

    public function removeCertification(int $index): void
    {
        unset($this->certifications[$index]);
        $this->certifications = array_values($this->certifications);
    }

    public function saveProfile(ProfileDataValidator $validator): void
    {
        $data = $this->assembleData();
        // Drop completely blank rows before validation.
        $data = $this->pruneBlankRows($data);

        $errors = $validator->validate($data);
        if ($errors !== []) {
            $this->flash = 'Cannot save: '.implode(' ', $errors);

            return;
        }

        $this->profile()->update([
            'name' => $data['identity']['name'] ?: null,
            'location' => $data['identity']['location'] ?: null,
            'summary' => $data['summary'] ?: null,
            'links' => $data['identity']['links'],
            'data' => $data,
        ]);
        $this->loadFromProfile();
        $this->flash = 'Master profile saved.';
    }

    private function assembleData(): array
    {
        $ensureId = function (?string $id, string $prefix): string {
            $id = trim((string) $id);

            return $id !== '' ? $id : $prefix.Str::lower(Str::random(8));
        };

        $skills = [];
        foreach ($this->skills as $skill) {
            if (trim((string) ($skill['name'] ?? '')) === '' && trim((string) ($skill['id'] ?? '')) === '') {
                continue;
            }
            $skills[] = [
                'id' => $ensureId($skill['id'] ?? '', 's'),
                'name' => trim((string) ($skill['name'] ?? '')),
                'years' => is_numeric($skill['years'] ?? null) ? (int) $skill['years'] : null,
                'level' => trim((string) ($skill['level'] ?? '')),
            ];
        }

        $experience = [];
        foreach ($this->experience as $exp) {
            $expId = $ensureId($exp['id'] ?? '', 'e');
            $bullets = [];
            foreach ((array) ($exp['bullets'] ?? []) as $bullet) {
                if (trim((string) ($bullet['text'] ?? '')) === '') {
                    continue;
                }
                $bullets[] = [
                    'id' => $ensureId($bullet['id'] ?? '', $expId.'b'),
                    'text' => trim((string) $bullet['text']),
                ];
            }
            if (trim((string) ($exp['company'] ?? '')) === '' && trim((string) ($exp['title'] ?? '')) === '' && $bullets === []) {
                continue;
            }
            $experience[] = [
                'id' => $expId,
                'company' => trim((string) ($exp['company'] ?? '')),
                'title' => trim((string) ($exp['title'] ?? '')),
                'start' => trim((string) ($exp['start'] ?? '')),
                'end' => trim((string) ($exp['end'] ?? '')),
                'bullets' => $bullets,
            ];
        }

        return [
            'identity' => [
                'name' => trim($this->identityName),
                'email' => trim($this->identityEmail),
                'phone' => trim($this->identityPhone),
                'location' => trim($this->identityLocation),
                'links' => array_values(array_filter(array_map('trim', explode("\n", $this->linksText)))),
            ],
            'summary' => trim($this->summary),
            'skills' => $skills,
            'experience' => $experience,
            'education' => array_values(array_filter(array_map(fn ($e) => [
                'id' => $ensureId($e['id'] ?? '', 'ed'),
                'name' => trim((string) ($e['name'] ?? '')),
                'year' => trim((string) ($e['year'] ?? '')),
            ], $this->education), fn ($e) => $e['name'] !== '')),
            'certifications' => array_values(array_filter(array_map(fn ($c) => [
                'id' => $ensureId($c['id'] ?? '', 'c'),
                'name' => trim((string) ($c['name'] ?? '')),
            ], $this->certifications), fn ($c) => $c['name'] !== '')),
            'preferences' => [
                'roles' => array_values(array_filter(array_map('trim', explode(',', $this->prefRolesText)))),
                'remote' => $this->prefRemote,
                'min_salary' => is_numeric($this->prefMinSalary) ? (float) $this->prefMinSalary : null,
                'countries_ok' => array_values(array_filter(array_map('trim', explode(',', $this->prefCountriesText)))),
            ],
        ];
    }

    private function pruneBlankRows(array $data): array
    {
        return $data;
    }

    public function addPersona(): void
    {
        $this->validate(['newPersonaName' => 'required|string|max:255']);
        Persona::create([
            'profile_id' => $this->profile()->id,
            'name' => trim($this->newPersonaName),
            'emphasis' => array_values(array_filter(array_map('trim', explode(',', $this->newPersonaEmphasis)))),
        ]);
        $this->newPersonaName = '';
        $this->newPersonaEmphasis = '';
        $this->flash = 'Persona added.';
    }

    public function deletePersona(int $id): void
    {
        Persona::where('id', $id)->where('profile_id', $this->profile()->id)->delete();
        $this->flash = 'Persona deleted.';
    }

    public function render()
    {
        $profile = $this->profile();

        return view('livewire.profile-page', [
            'personas' => $profile->personas()->orderBy('id')->get(),
            'profileJson' => json_encode($profile->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}',
        ]);
    }
}
