<?php

namespace App\Livewire;

use App\Models\Source;
use App\Services\JobIngestionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Sources')]
class SourcesPage extends Component
{
    public bool $showPaste = false;
    public string $pasteTitle = '';
    public string $pasteCompany = '';
    public string $pasteLocation = '';
    public string $pasteUrl = '';
    public string $pasteSalary = '';
    public string $pasteRemoteType = 'remote';
    public string $pasteDescription = '';

    public string $greenhouseToken = '';
    public string $leverCompany = '';

    /** @var array<string, string> */
    public array $messages = [];

    public function toggleSource(int $id): void
    {
        $source = Source::findOrFail($id);
        $source->update(['enabled' => ! $source->enabled]);
        $this->messages['toggle'] = ($source->enabled ? 'Enabled ' : 'Disabled ').($source->name ?: $source->type).'.';
    }

    public function fetchOne(int $id, JobIngestionService $ingestion): void
    {
        $source = Source::findOrFail($id);
        $result = $ingestion->fetchSource($source);
        $this->messages['fetch_'.$id] = $result['ok']
            ? "Done: {$result['created']} new, {$result['updated']} updated."
            : 'Failed: '.$result['error'];
    }

    public function fetchAll(JobIngestionService $ingestion): void
    {
        $results = $ingestion->fetchAllEnabled();
        foreach ($results as $row) {
            $r = $row['result'];
            $this->messages['fetch_'.$row['source']->id] = $r['ok']
                ? "Done: {$r['created']} new, {$r['updated']} updated."
                : 'Failed: '.$r['error'];
        }
        if ($results === []) {
            $this->messages['fetch_all'] = 'No enabled sources.';
        }
    }

    public function addGreenhouseToken(): void
    {
        $this->validate(['greenhouseToken' => 'required|string|max:255']);
        $token = trim($this->greenhouseToken);
        $source = Source::firstOrCreate(
            ['type' => 'greenhouse'],
            ['name' => 'Greenhouse boards', 'config' => ['tokens' => []], 'enabled' => true]
        );
        $tokens = array_values(array_unique([...$source->configList('tokens'), $token]));
        $source->update(['config' => ['tokens' => $tokens], 'enabled' => true]);
        $this->greenhouseToken = '';
        $this->messages['greenhouse'] = "Greenhouse board '{$token}' added.";
    }

    public function removeGreenhouseToken(string $token): void
    {
        $source = Source::where('type', 'greenhouse')->first();
        if (! $source) {
            return;
        }
        $tokens = array_values(array_diff($source->configList('tokens'), [$token]));
        $source->update(['config' => ['tokens' => $tokens]]);
    }

    public function addLeverCompany(): void
    {
        $this->validate(['leverCompany' => 'required|string|max:255']);
        $company = trim($this->leverCompany);
        $source = Source::firstOrCreate(
            ['type' => 'lever'],
            ['name' => 'Lever postings', 'config' => ['companies' => []], 'enabled' => true]
        );
        $companies = array_values(array_unique([...$source->configList('companies'), $company]));
        $source->update(['config' => ['companies' => $companies], 'enabled' => true]);
        $this->leverCompany = '';
        $this->messages['lever'] = "Lever company '{$company}' added.";
    }

    public function removeLeverCompany(string $company): void
    {
        $source = Source::where('type', 'lever')->first();
        if (! $source) {
            return;
        }
        $companies = array_values(array_diff($source->configList('companies'), [$company]));
        $source->update(['config' => ['companies' => $companies]]);
    }

    public function submitPaste(JobIngestionService $ingestion): void
    {
        $this->validate([
            'pasteTitle' => 'required|string|max:500',
            'pasteCompany' => 'nullable|string|max:500',
            'pasteUrl' => 'nullable|url|max:2000',
            'pasteDescription' => 'required|string',
        ]);

        $manual = Source::firstOrCreate(['type' => 'manual'], ['name' => 'Manual / pasted jobs', 'config' => [], 'enabled' => false]);
        $job = $ingestion->ingestManual([
            'source_id' => $manual->id,
            'title' => trim($this->pasteTitle),
            'company' => trim($this->pasteCompany) ?: null,
            'location_text' => trim($this->pasteLocation) ?: null,
            'remote_type' => $this->pasteRemoteType ?: null,
            'salary_text' => trim($this->pasteSalary) ?: null,
            'description' => trim($this->pasteDescription),
            'url' => trim($this->pasteUrl) ?: null,
        ]);

        $this->messages['paste'] = "Job saved ({$job->displayScore()}, eligibility: {$job->eligibility}).";
        $this->pasteTitle = $this->pasteCompany = $this->pasteLocation = $this->pasteUrl = $this->pasteSalary = $this->pasteDescription = '';
        $this->showPaste = false;
    }

    public function render()
    {
        return view('livewire.sources-page', [
            'sources' => Source::query()->orderBy('id')->get(),
            'registry' => JobIngestionService::registry(),
        ]);
    }
}
