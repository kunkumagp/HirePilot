<?php

namespace App\Livewire;

use App\AI\AiPrompts;
use App\AI\AiTaskService;
use App\Models\Filter;
use App\Models\Job;
use App\Models\Profile;
use App\Services\LocalScorer;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Jobs')]
class JobsPage extends Component
{
    use WithPagination;

    public string $includeKeywords = '';
    public string $excludeKeywords = '';
    public bool $remoteOnly = false;
    public string $eligibilityFilter = '';
    public string $minScore = '';
    public string $statusFilter = 'active'; // active|new|saved|applied|hidden
    public string $sort = 'score'; // score|posted|title

    public string $presetName = '';
    public ?string $flash = null;

    public function updated($property): void
    {
        if (in_array($property, ['includeKeywords', 'excludeKeywords', 'remoteOnly', 'eligibilityFilter', 'minScore', 'statusFilter', 'sort'], true)) {
            $this->resetPage();
        }
    }

    private function keywordList(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,\n]/', $value) ?: [])));
    }

    private function baseQuery(): Builder
    {
        $latestScore = \App\Models\JobScore::query()
            ->selectRaw('job_id, MAX(id) as max_id')
            ->groupBy('job_id');

        $query = Job::query()
            ->from('jobs')
            ->leftJoinSub($latestScore, 'ls', 'ls.job_id', '=', 'jobs.id')
            ->leftJoin('job_scores', 'job_scores.id', '=', 'ls.max_id')
            ->select('jobs.*', 'job_scores.local_score as _local', 'job_scores.ai_score as _ai');

        // Status
        if ($this->statusFilter === 'active') {
            $query->where('jobs.status', '!=', 'hidden');
        } elseif ($this->statusFilter !== '') {
            $query->where('jobs.status', $this->statusFilter);
        }

        foreach ($this->keywordList($this->includeKeywords) as $term) {
            $query->where(function ($q) use ($term) {
                $q->where('jobs.title', 'like', "%{$term}%")
                    ->orWhere('jobs.company', 'like', "%{$term}%")
                    ->orWhere('jobs.description', 'like', "%{$term}%");
            });
        }
        foreach ($this->keywordList($this->excludeKeywords) as $term) {
            $query->where(function ($q) use ($term) {
                $q->where('jobs.title', 'not like', "%{$term}%")
                    ->where('jobs.company', 'not like', "%{$term}%")
                    ->where('jobs.description', 'not like', "%{$term}%");
            });
        }

        if ($this->remoteOnly) {
            $query->where(function ($q) {
                $q->where('jobs.remote_type', 'like', '%remote%')
                    ->orWhere('jobs.location_text', 'like', '%remote%');
            });
        }

        if ($this->eligibilityFilter !== '') {
            $query->where('jobs.eligibility', $this->eligibilityFilter);
        }

        if (is_numeric($this->minScore) && $this->minScore !== '') {
            $query->whereRaw('COALESCE(job_scores.ai_score, job_scores.local_score, -1) >= ?', [(float) $this->minScore]);
        }

        return $query;
    }

    public function setStatus(int $jobId, string $status): void
    {
        Job::where('id', $jobId)->update(['status' => $status]);
        $this->flash = 'Job marked '.$status.'.';
    }

    public function savePreset(): void
    {
        $this->validate(['presetName' => 'required|string|max:255']);
        Filter::create([
            'name' => trim($this->presetName),
            'include_keywords' => $this->keywordList($this->includeKeywords),
            'exclude_keywords' => $this->keywordList($this->excludeKeywords),
            'remote_only' => $this->remoteOnly,
            'eligibility_required' => $this->eligibilityFilter !== '' ? $this->eligibilityFilter : null,
            'min_local_score' => is_numeric($this->minScore) ? (int) $this->minScore : null,
        ]);
        $this->presetName = '';
        $this->flash = 'Filter preset saved.';
    }

    public function applyPreset(int $id): void
    {
        $preset = Filter::findOrFail($id);
        $this->includeKeywords = implode(', ', (array) ($preset->include_keywords ?? []));
        $this->excludeKeywords = implode(', ', (array) ($preset->exclude_keywords ?? []));
        $this->remoteOnly = (bool) $preset->remote_only;
        $this->eligibilityFilter = (string) ($preset->eligibility_required ?? '');
        $this->minScore = $preset->min_local_score !== null ? (string) $preset->min_local_score : '';
        $this->resetPage();
    }

    public function deletePreset(int $id): void
    {
        Filter::where('id', $id)->delete();
    }

    public function rescoreAll(LocalScorer $scorer): void
    {
        $count = 0;
        Job::query()->where('status', '!=', 'hidden')->orderBy('id')->chunkById(200, function ($jobs) use ($scorer, &$count) {
            foreach ($jobs as $job) {
                $scorer->scoreAndSave($job);
                $count++;
            }
        });
        $this->flash = "Local scores updated for {$count} jobs.";
    }

    public function aiScoreTop10(AiTaskService $service): void
    {
        $profile = Profile::singleton();
        if (empty($profile->data['skills'] ?? [])) {
            $this->flash = 'Add a master profile first (Profile page) so jobs can be AI-scored.';

            return;
        }
        $personas = $profile->personas()->get()->all();

        $candidates = Job::query()
            ->where('jobs.eligibility', '!=', 'excluded')
            ->where('jobs.status', '!=', 'hidden')
            ->whereDoesntHave('scores', fn ($q) => $q->whereNotNull('ai_score'))
            ->leftJoinSub(
                \App\Models\JobScore::query()->selectRaw('job_id, MAX(id) as max_id')->groupBy('job_id'),
                'ls', 'ls.job_id', '=', 'jobs.id'
            )
            ->leftJoin('job_scores', 'job_scores.id', '=', 'ls.max_id')
            ->select('jobs.*')
            ->orderByDesc('job_scores.local_score')
            ->limit(10)
            ->get();

        $pending = 0;
        $done = 0;
        foreach ($candidates as $job) {
            $result = $service->dispatch(AiPrompts::scoreJob($job, $profile, $personas));
            $result->status === 'done' ? $done++ : $pending++;
        }

        $this->flash = $candidates->isEmpty()
            ? 'No unscored (non-excluded) jobs with a local score were found.'
            : "AI scoring queued for {$candidates->count()} jobs: {$done} done, {$pending} pending in AI Tasks.";
    }

    public function render()
    {
        $query = $this->baseQuery();
        $query->orderByRaw(match ($this->sort) {
            'posted' => 'jobs.posted_at IS NULL, jobs.posted_at DESC',
            'title' => 'jobs.title ASC',
            default => 'COALESCE(job_scores.ai_score, job_scores.local_score, -1) DESC, jobs.posted_at DESC',
        });

        return view('livewire.jobs-page', [
            'jobs' => $query->paginate(15),
            'presets' => Filter::query()->orderBy('name')->get(),
            'totalJobs' => Job::query()->where('status', '!=', 'hidden')->count(),
        ]);
    }
}
