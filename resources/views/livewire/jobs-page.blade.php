<div>
    <h1>Jobs</h1>
    <p class="muted">{{ $totalJobs }} active jobs from legal sources. Scores show as N/10 (AI score if present, else local score). Excluded = location/work-authorisation restricted — check the badge before applying.</p>
    @if($flash)<div class="flash">{{ $flash }}</div>@endif

    <div class="card">
        <div class="grid4">
            <div><label>Include keywords (comma separated)</label><input type="text" wire:model.live.debounce.400ms="includeKeywords" placeholder="Laravel, PHP"></div>
            <div><label>Exclude keywords</label><input type="text" wire:model.live.debounce.400ms="excludeKeywords" placeholder="junior, .NET"></div>
            <div><label>Eligibility</label>
                <select wire:model.live="eligibilityFilter">
                    <option value="">Any</option><option value="worldwide">Worldwide</option>
                    <option value="unknown">Unknown</option><option value="region_limited">Region limited</option>
                    <option value="excluded">Excluded</option>
                </select></div>
            <div><label>Status</label>
                <select wire:model.live="statusFilter">
                    <option value="active">Active (not hidden)</option><option value="new">New</option>
                    <option value="saved">Saved</option><option value="applied">Applied</option><option value="hidden">Hidden</option>
                </select></div>
        </div>
        <div class="grid4">
            <div><label>Min score (0-10)</label><input type="number" min="0" max="10" wire:model.live.debounce.400ms="minScore"></div>
            <div><label>Remote only</label><select wire:model.live="remoteOnly"><option value="0">No</option><option value="1">Yes</option></select></div>
            <div><label>Sort by</label>
                <select wire:model.live="sort"><option value="score">Score (high first)</option><option value="posted">Posted date</option><option value="title">Title</option></select></div>
            <div><label>Quick filter: worldwide + unknown</label><button class="btn secondary" wire:click="$set('eligibilityFilter', '')">Clear eligibility</button></div>
        </div>
        <div class="row">
            <div><label>Save current filters as preset</label><input type="text" wire:model="presetName" placeholder="Preset name"></div>
            <button class="btn secondary" wire:click="savePreset">Save preset</button>
            @foreach($presets as $preset)
                <span class="pill">{{ $preset->name }}
                    <button class="btn small secondary" wire:click="applyPreset({{ $preset->id }})">Apply</button>
                    <button class="btn small danger" wire:click="deletePreset({{ $preset->id }})">×</button></span>
            @endforeach
        </div>
        <div class="row">
            <button class="btn" wire:click="aiScoreTop10">AI score top 10</button>
            <button class="btn secondary" wire:click="rescoreAll">Re-run local scores</button>
            <a class="btn secondary" href="{{ route('sources') }}">Fetch new jobs…</a>
        </div>
    </div>

    <table>
        <thead><tr><th>Score</th><th>Title</th><th>Company</th><th>Location</th><th>Remote</th><th>Eligibility</th><th>Posted</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse($jobs as $job)
            <tr>
                <td class="score">{{ $job->displayScore() }}</td>
                <td><a href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a></td>
                <td>{{ $job->company }}</td>
                <td>{{ $job->location_text ?? '—' }}</td>
                <td>{{ $job->remote_type ?? '—' }}</td>
                <td><span class="pill {{ $job->eligibility }}">{{ $job->eligibility }}</span></td>
                <td>{{ $job->posted_at?->format('Y-m-d') ?? '—' }}</td>
                <td>{{ $job->status }}</td>
                <td><span class="inline">
                    <button class="btn small secondary" wire:click="setStatus({{ $job->id }}, 'saved')">Save</button>
                    @if($job->status === 'hidden')
                        <button class="btn small secondary" wire:click="setStatus({{ $job->id }}, 'new')">Restore</button>
                    @else
                        <button class="btn small secondary" wire:click="setStatus({{ $job->id }}, 'hidden')">Hide</button>
                    @endif
                </span></td>
            </tr>
        @empty
            <tr><td colspan="9">No jobs match. Fetch jobs from Sources, or paste a job URL/text there.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:10px">{{ $jobs->links() }}</div>
</div>
