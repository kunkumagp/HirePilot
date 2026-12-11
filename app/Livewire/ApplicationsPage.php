<?php

namespace App\Livewire;

use App\AI\AiPrompts;
use App\AI\AiTaskService;
use App\Models\AiRun;
use App\Models\Application;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Applications')]
class ApplicationsPage extends Component
{
    public string $statusFilter = '';
    /** @var array<int, string> */
    public array $noteDrafts = [];
    public ?string $flash = null;

    public function mount(): void
    {
        foreach (Application::query()->get() as $app) {
            $this->noteDrafts[$app->id] = (string) ($app->notes ?? '');
        }
    }

    public function setStatus(int $id, string $status): void
    {
        $app = Application::findOrFail($id);
        $app->update(['status' => $status]);
        if ($status === 'applied') {
            $app->job?->update(['status' => 'applied']);
        }
        $this->flash = 'Application status set to '.$status.'.';
    }

    public function markApplied(int $id): void
    {
        $app = Application::findOrFail($id);
        $app->update([
            'status' => 'applied',
            'applied_at' => $app->applied_at ?? now()->toDateString(),
            'follow_up_at' => $app->follow_up_at ?? now()->addDays(7)->toDateString(),
        ]);
        $app->job?->update(['status' => 'applied']);
        $this->flash = 'Marked applied. Follow-up set for +7 days (if not already set).';
    }

    public function saveNotes(int $id): void
    {
        Application::where('id', $id)->update(['notes' => $this->noteDrafts[$id] ?? null]);
        $this->flash = 'Notes saved.';
    }

    public function draftFollowup(int $id, AiTaskService $service): void
    {
        $app = Application::findOrFail($id);
        $result = $service->dispatch(AiPrompts::followupDraft($app));
        $this->flash = match ($result->status) {
            'done' => 'Follow-up draft created below (copy it manually — nothing is sent automatically).',
            'pending' => 'Follow-up prompt created (AI Tasks #'.$result->run?->id.'). Paste the JSON there, then copy the draft here.',
            default => 'Could not create draft: '.($result->error ?? 'unknown error'),
        };
    }

    public function latestFollowup(AiRun $run): ?string
    {
        $data = \App\AI\OpenAiCompatibleProvider::decodeJsonPayload((string) ($run->context['follow_up'] ?? ''));
        if ($data !== null) {
            return $data['follow_up'] ?? null;
        }
        $decoded = \App\AI\OpenAiCompatibleProvider::decodeJsonPayload((string) ($run->response ?? ''));

        return $decoded['follow_up'] ?? $decoded['draft'] ?? null;
    }

    public function render()
    {
        $query = Application::query()->with(['job', 'persona'])->orderByDesc('id');
        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        $followUpsDue = Application::query()
            ->with(['job', 'persona'])
            ->whereNotNull('follow_up_at')
            ->whereDate('follow_up_at', '<=', now()->toDateString())
            ->whereIn('status', ['saved', 'applied'])
            ->orderBy('follow_up_at')
            ->get();

        $doneFollowups = [];
        foreach (AiRun::query()->where('task', 'followup_draft')->orderByDesc('id')->get() as $run) {
            $appId = $run->context['application_id'] ?? null;
            if ($appId && ! isset($doneFollowups[$appId])) {
                $text = $this->latestFollowup($run);
                if ($text) {
                    $doneFollowups[$appId] = $text;
                }
            }
        }

        return view('livewire.applications-page', [
            'applications' => $query->get(),
            'statuses' => Application::STATUSES,
            'stats' => [
                'applied_this_week' => Application::query()->where('status', 'applied')->whereDate('applied_at', '>=', now()->startOfWeek()->toDateString())->count(),
                'interviews' => Application::query()->where('status', 'interview')->count(),
                'offers' => Application::query()->where('status', 'offer')->count(),
                'saved' => Application::query()->where('status', 'saved')->count(),
            ],
            'followUpsDue' => $followUpsDue,
            'doneFollowups' => $doneFollowups,
        ]);
    }
}
