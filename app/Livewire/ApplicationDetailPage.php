<?php

namespace App\Livewire;

use App\Models\Application;
use App\Models\Profile;
use App\Services\DocumentExporter;
use App\Services\TruthfulnessGuard;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Application')]
class ApplicationDetailPage extends Component
{
    public Application $application;
    public string $coverLetterText = '';
    /** @var array<string, string> key "{expIndex}-{bulletIndex}" => edited text */
    public array $bulletEdits = [];
    /** @var string[] */
    public array $errors = [];
    public ?string $flash = null;

    public function mount(Application $application): void
    {
        $this->application = $application;
        $this->coverLetterText = (string) ($application->cover_letter ?? '');
        foreach ((array) ($application->cv_json['experience'] ?? []) as $i => $exp) {
            foreach ((array) ($exp['bullets'] ?? []) as $j => $bullet) {
                $this->bulletEdits["{$i}-{$j}"] = (string) ($bullet['text'] ?? '');
            }
        }
    }

    public function saveEdits(TruthfulnessGuard $guard): void
    {
        $cv = (array) ($this->application->cv_json ?? []);
        foreach ((array) ($cv['experience'] ?? []) as $i => $exp) {
            foreach ((array) ($exp['bullets'] ?? []) as $j => $bullet) {
                $key = "{$i}-{$j}";
                if (array_key_exists($key, $this->bulletEdits)) {
                    $cv['experience'][$i]['bullets'][$j]['text'] = $this->bulletEdits[$key];
                }
            }
        }

        $profile = Profile::singleton();
        $this->errors = $guard->validateEdited((array) ($profile->data ?? []), $cv);
        if ($this->errors !== []) {
            $this->flash = 'Edits rejected by the truthfulness guard. Fix the errors below and save again.';

            return;
        }

        $this->application->update([
            'cv_json' => $cv,
            'cover_letter' => trim($this->coverLetterText) ?: null,
        ]);
        $this->flash = 'Saved (truthfulness guard passed).';
    }

    public function exportCv(string $format, DocumentExporter $exporter): void
    {
        $path = $format === 'pdf'
            ? $exporter->exportCvPdf($this->application)
            : $exporter->exportCvDocx($this->application);
        $this->application->update(['cv_path' => $path]);
        $this->flash = 'CV exported ('.strtoupper($format).'). Use the download link below.';
    }

    public function exportCover(string $format, DocumentExporter $exporter): void
    {
        $path = $format === 'pdf'
            ? $exporter->exportCoverPdf($this->application)
            : $exporter->exportCoverDocx($this->application);
        $this->application->update(['cover_letter_path' => $path]);
        $this->flash = 'Cover letter exported ('.strtoupper($format).'). Use the download link below.';
    }

    public function markApplied(): void
    {
        $this->application->update([
            'status' => 'applied',
            'applied_at' => $this->application->applied_at ?? now()->toDateString(),
            'follow_up_at' => $this->application->follow_up_at ?? now()->addDays(7)->toDateString(),
        ]);
        $this->application->job?->update(['status' => 'applied']);
        $this->flash = 'Marked applied.';
    }

    public function setStatus(string $status): void
    {
        $this->application->update(['status' => $status]);
        $this->flash = 'Status set to '.$status.'.';
    }

    public function render()
    {
        $profile = Profile::singleton();
        $data = (array) ($profile->data ?? []);
        $sourceById = [];
        foreach ((array) ($data['experience'] ?? []) as $exp) {
            foreach ((array) ($exp['bullets'] ?? []) as $bullet) {
                if (isset($bullet['id'])) {
                    $sourceById[(string) $bullet['id']] = (string) ($bullet['text'] ?? '');
                }
            }
        }
        $skillById = [];
        foreach ((array) ($data['skills'] ?? []) as $skill) {
            if (isset($skill['id'])) {
                $skillById[(string) $skill['id']] = (string) ($skill['name'] ?? $skill['id']);
            }
        }

        return view('livewire.application-detail-page', [
            'sourceById' => $sourceById,
            'skillById' => $skillById,
            'omitted' => (array) ($this->application->cv_json['omitted_job_requirements'] ?? []),
            'statuses' => Application::STATUSES,
        ]);
    }
}
