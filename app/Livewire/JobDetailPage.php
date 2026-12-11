<?php

namespace App\Livewire;

use App\AI\AiPrompts;
use App\AI\AiTaskService;
use App\Models\Job;
use App\Models\Profile;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Job')]
class JobDetailPage extends Component
{
    public Job $job;
    public ?int $personaId = null;
    public ?string $flash = null;

    public function mount(Job $job): void
    {
        $this->job = $job;
        $profile = Profile::singleton();
        $best = $job->latestScore()?->persona_id;
        $this->personaId = $best ?? $profile->personas()->orderBy('id')->value('id');
    }

    public function setStatus(string $status): void
    {
        $this->job->update(['status' => $status]);
        $this->flash = 'Job marked '.$status.'.';
    }

    public function aiScoreThis(AiTaskService $service): void
    {
        $profile = Profile::singleton();
        if (empty($profile->data['skills'] ?? [])) {
            $this->flash = 'Add a master profile first (Profile page).';

            return;
        }
        $result = $service->dispatch(AiPrompts::scoreJob($this->job, $profile, $profile->personas()->get()->all()));
        $this->flash = match ($result->status) {
            'done' => 'AI score saved: '.($result->data['score'] ?? '').'/10.',
            'pending' => 'AI scoring prompt created (AI Tasks #'.$result->run?->id.'). Paste the JSON response there.',
            default => 'AI scoring failed: '.($result->error ?? 'unknown error'),
        };
        $this->job->refresh();
    }

    public function prepareApplication(AiTaskService $service): void
    {
        $profile = Profile::singleton();
        if (empty($profile->data['skills'] ?? []) && empty($profile->data['experience'] ?? [])) {
            $this->flash = 'No master profile yet. Upload/extract your CV on the Profile page first.';

            return;
        }

        $persona = $this->personaId ? \App\Models\Persona::find($this->personaId) : $profile->personas()->orderBy('id')->first();
        $result = $service->dispatch(AiPrompts::tailorCv($profile, $persona, $this->job));

        if ($result->status === 'done') {
            $appId = $result->meta['application_id'] ?? null;
            $this->flash = 'Application package prepared.';
            if ($appId) {
                $this->redirectRoute('applications.show', $appId);
            }
        } elseif ($result->status === 'pending') {
            $this->flash = 'Tailor prompt created (AI Tasks #'.$result->run?->id.'). Paste the tailored-CV JSON there; a cover-letter task will follow.';
        } else {
            $this->flash = 'Could not prepare application: '.($result->error ?? 'unknown error');
        }
    }

    public function render()
    {
        $profile = Profile::singleton();
        $score = $this->job->latestScore();

        return view('livewire.job-detail-page', [
            'score' => $score,
            'personas' => $profile->personas()->orderBy('id')->get(),
        ]);
    }
}
