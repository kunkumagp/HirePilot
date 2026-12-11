<?php

namespace App\Livewire;

use App\AI\AiTaskService;
use App\Models\AiRun;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('AI Tasks')]
class AiTasksPage extends Component
{
    /** @var array<int, string> run id => pasted JSON */
    public array $responses = [];
    /** @var array<int, string[]> run id => errors */
    public array $errorsByRun = [];
    public ?string $flash = null;

    public function submitResponse(int $runId, AiTaskService $service): void
    {
        $run = AiRun::findOrFail($runId);
        $raw = trim($this->responses[$runId] ?? '');
        if ($raw === '') {
            $this->errorsByRun[$runId] = ['Paste the JSON response first.'];

            return;
        }

        $result = $service->completeManualRun($run, $raw);
        $this->errorsByRun[$runId] = $result['errors'];
        unset($this->responses[$runId]);

        if ($result['ok']) {
            $task = $run->task;
            $extra = '';
            if ($task === 'tailor_cv' && isset($result['meta']['application_id'])) {
                $extra = ' Application #'.$result['meta']['application_id'].' created — a cover-letter task should now be pending below.';
            } elseif ($task === 'extract_profile') {
                $extra = ' Review the extracted profile on the Profile page.';
            }
            $this->flash = "Task #{$runId} ({$task}) saved.{$extra}";
        } else {
            $this->flash = "Task #{$runId} rejected: ".implode(' ', $result['errors']);
        }
    }

    public function render()
    {
        return view('livewire.ai-tasks-page', [
            'pending' => AiRun::query()->where('status', 'pending')->orderBy('id')->get(),
            'recent' => AiRun::query()->where('status', '!=', 'pending')->orderByDesc('id')->limit(20)->get(),
        ]);
    }
}
