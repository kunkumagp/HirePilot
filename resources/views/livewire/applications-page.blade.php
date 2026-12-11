<div>
    <h1>Applications</h1>
    @if($flash)<div class="flash">{{ $flash }}</div>@endif

    <div class="grid4">
        <div class="card"><div class="muted">Applied this week</div><div class="stat">{{ $stats['applied_this_week'] }}</div></div>
        <div class="card"><div class="muted">Interviews</div><div class="stat">{{ $stats['interviews'] }}</div></div>
        <div class="card"><div class="muted">Offers</div><div class="stat">{{ $stats['offers'] }}</div></div>
        <div class="card"><div class="muted">Saved packages</div><div class="stat">{{ $stats['saved'] }}</div></div>
    </div>

    <div class="card">
        <h2 style="margin-top:0">Follow-ups due</h2>
        @forelse($followUpsDue as $app)
            <p>
                <strong>{{ $app->job?->title }}</strong> at {{ $app->job?->company }}
                · due {{ $app->follow_up_at?->format('Y-m-d') }} · status {{ $app->status }}
                <button class="btn small secondary" wire:click="draftFollowup({{ $app->id }})">Draft follow-up (AI)</button>
                @if($app->job?->url)<a href="{{ $app->job->url }}" target="_blank" rel="noopener">Open job ↗</a>@endif
            </p>
            @if(isset($doneFollowups[$app->id]))<div class="card"><strong>Draft (copy manually):</strong><p>{{ $doneFollowups[$app->id] }}</p></div>@endif
        @empty
            <p class="muted">Nothing due today or overdue.</p>
        @endforelse
    </div>

    <div class="row">
        <div><label>Filter by status</label>
            <select wire:model.live="statusFilter"><option value="">All statuses</option>
            @foreach($statuses as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select></div>
    </div>

    <table>
        <thead><tr><th>Job</th><th>Persona</th><th>Status</th><th>Applied</th><th>Follow-up</th><th>Notes</th><th>Documents</th><th></th></tr></thead>
        <tbody>
        @forelse($applications as $app)
            <tr>
                <td><a href="{{ route('applications.show', $app) }}">{{ $app->job?->title }}</a><br><span class="muted">{{ $app->job?->company }}</span></td>
                <td>{{ $app->persona?->name ?? '—' }}</td>
                <td><select wire:change="setStatus({{ $app->id }}, $event.target.value)">
                    @foreach($statuses as $s)<option value="{{ $s }}" {{ $app->status === $s ? 'selected' : '' }}>{{ $s }}</option>@endforeach
                </select></td>
                <td>{{ $app->applied_at?->format('Y-m-d') ?? '—' }}</td>
                <td>{{ $app->follow_up_at?->format('Y-m-d') ?? '—' }}</td>
                <td><textarea wire:model="noteDrafts.{{ $app->id }}" rows="2"></textarea>
                    <button class="btn small secondary" wire:click="saveNotes({{ $app->id }})">Save notes</button></td>
                <td>
                    <a href="{{ route('applications.download', [$app, 'cv', 'docx']) }}">CV DOCX</a> ·
                    <a href="{{ route('applications.download', [$app, 'cv', 'pdf']) }}">CV PDF</a><br>
                    @if($app->cover_letter)
                        <a href="{{ route('applications.download', [$app, 'cover', 'docx']) }}">Cover DOCX</a> ·
                        <a href="{{ route('applications.download', [$app, 'cover', 'pdf']) }}">Cover PDF</a>
                    @else <span class="muted">No cover letter yet</span> @endif
                </td>
                <td><span class="inline">
                    <button class="btn small" wire:click="markApplied({{ $app->id }})">Mark applied</button>
                    @if($app->job?->url)<a class="btn small secondary" href="{{ $app->job->url }}" target="_blank" rel="noopener">Open job ↗</a>@endif
                </span></td>
            </tr>
        @empty
            <tr><td colspan="8">No applications yet. Open a job and click “Prepare application”.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
