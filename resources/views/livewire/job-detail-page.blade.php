<div>
    <p><a href="{{ route('jobs') }}">← Back to jobs</a></p>
    <h1>{{ $job->title }}</h1>
    <p class="muted">{{ $job->company }} · {{ $job->location_text ?? 'Location n/a' }} · {{ $job->remote_type ?? '' }}
        · <span class="pill {{ $job->eligibility }}">{{ $job->eligibility }}</span>
        · Posted {{ $job->posted_at?->format('Y-m-d') ?? 'n/a' }} · Status: {{ $job->status }}</p>
    @if($flash)<div class="flash">{{ $flash }}</div>@endif

    <div class="card">
        <h2 style="margin-top:0">Score: <span class="score">{{ $job->displayScore() }}</span>
            @if($score?->ai_score !== null)<span class="muted">(AI score; local was {{ rtrim(rtrim(number_format((float) $score->local_score, 1), '0'), '.') }}/10)</span>@endif</h2>
        @if($score)
            @if($score->matched)<h3>Matched</h3><ul>@foreach((array) $score->matched as $m)<li>{{ $m }}</li>@endforeach</ul>@endif
            @if($score->missing)<h3>Missing</h3><ul>@foreach((array) $score->missing as $m)<li>{{ $m }}</li>@endforeach</ul>@endif
            @if($score->reasons)<h3>Reasons</h3><ul>@foreach((array) $score->reasons as $r)<li>{{ $r }}</li>@endforeach</ul>@endif
        @else
            <p class="muted">Not scored yet.</p>
        @endif
        <div class="row">
            <button class="btn secondary" wire:click="aiScoreThis">AI score this job</button>
            <button class="btn secondary" wire:click="setStatus('saved')">Save</button>
            <button class="btn secondary" wire:click="setStatus('hidden')">Hide</button>
            <button class="btn secondary" wire:click="setStatus('applied')">Mark applied</button>
        </div>
    </div>

    <div class="card">
        <h2 style="margin-top:0">Prepare application package</h2>
        <p class="muted">Creates a tailored CV (truthfulness-guarded) and then a cover letter. In manual AI mode you'll paste the JSON responses in <a href="{{ route('ai-tasks') }}">AI Tasks</a>. Nothing is submitted to the employer.</p>
        <label>Persona</label>
        <select wire:model="personaId">
            <option value="">(default / first persona)</option>
            @foreach($personas as $persona)<option value="{{ $persona->id }}">{{ $persona->name }}</option>@endforeach
        </select>
        <div class="row"><button class="btn" wire:click="prepareApplication">Prepare application</button>
        @if($job->url)<a class="btn secondary" href="{{ $job->url }}" target="_blank" rel="noopener">Open original job ↗</a>@endif</div>
        @if($job->applications->isNotEmpty())
            <p>Packages: @foreach($job->applications as $app)<a href="{{ route('applications.show', $app) }}">Application #{{ $app->id }}</a> ({{ $app->status }}) @endforeach</p>
        @endif
    </div>

    <div class="card">
        <h2 style="margin-top:0">Description</h2>
        @if($job->salary_text)<p><strong>Salary:</strong> {{ $job->salary_text }}</p>@endif
        @foreach(preg_split("/\n\s*\n/", (string) $job->description) ?: [] as $paragraph)
            @if(trim($paragraph) !== '')<p>{{ trim($paragraph) }}</p>@endif
        @endforeach
    </div>
</div>
