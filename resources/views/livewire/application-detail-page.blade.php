<div>
    <p><a href="{{ route('applications') }}">← Back to applications</a> · <a href="{{ route('jobs.show', $application->job) }}">Job detail</a></p>
    <h1>{{ $application->job?->title }}</h1>
    <p class="muted">{{ $application->job?->company }} · status {{ $application->status }} · persona {{ $application->persona?->name ?? '—' }}</p>
    @if($flash)<div class="flash">{{ $flash }}</div>@endif
    @if($errors)<div class="error-box"><strong>Truthfulness guard rejected these edits:</strong><ul>@foreach($errors as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @if($omitted)
        <div class="error-box"><strong>Job requirements your profile cannot support:</strong><ul>@foreach($omitted as $o)<li>{{ $o }}</li>@endforeach</ul></div>
    @endif

    <div class="card">
        <h2 style="margin-top:0">Tailored CV — review &amp; edit bullets</h2>
        <p><strong>{{ $application->cv_json['headline'] ?? '' }}</strong></p>
        <p>{{ $application->cv_json['summary'] ?? '' }}</p>
        @if($application->cv_json['skills'] ?? false)
            <p><strong>Skills:</strong> @foreach($application->cv_json['skills'] as $sid) {{ $skillById[$sid] ?? $sid }} @endforeach</p>
        @endif

        @foreach(($application->cv_json['experience'] ?? []) as $i => $exp)
            <h3>{{ $exp['id'] ?? '' }}</h3>
            @foreach(($exp['bullets'] ?? []) as $j => $bullet)
                <label class="muted">Master: {{ $sourceById[$bullet['source_id'] ?? ''] ?? '(source not found)' }} <span class="pill">{{ $bullet['source_id'] ?? '' }}</span></label>
                <textarea wire:model="bulletEdits.{{ $i }}-{{ $j }}" rows="2"></textarea>
            @endforeach
        @endforeach

        <h3>Cover letter</h3>
        <textarea wire:model="coverLetterText" rows="10" placeholder="No cover letter yet — complete the cover_letter task in AI Tasks."></textarea>

        <div class="row">
            <button class="btn" wire:click="saveEdits">Save edits (re-runs truthfulness guard)</button>
            <button class="btn secondary" wire:click="markApplied">Mark applied</button>
            <select wire:change="setStatus($event.target.value)" style="width:auto">
                @foreach($statuses as $s)<option value="{{ $s }}" {{ $application->status === $s ? 'selected' : '' }}>{{ $s }}</option>@endforeach
            </select>
        </div>
    </div>

    <div class="card">
        <h2 style="margin-top:0">Export &amp; download</h2>
        <div class="row">
            <button class="btn secondary" wire:click="exportCv('docx')">Export CV DOCX</button>
            <button class="btn secondary" wire:click="exportCv('pdf')">Export CV PDF</button>
            <button class="btn secondary" wire:click="exportCover('docx')">Export cover DOCX</button>
            <button class="btn secondary" wire:click="exportCover('pdf')">Export cover PDF</button>
        </div>
        <p>
            <a href="{{ route('applications.download', [$application, 'cv', 'docx']) }}">Download CV (DOCX)</a> ·
            <a href="{{ route('applications.download', [$application, 'cv', 'pdf']) }}">Download CV (PDF)</a>
            @if($application->cover_letter) · <a href="{{ route('applications.download', [$application, 'cover', 'docx']) }}">Download cover (DOCX)</a> ·
            <a href="{{ route('applications.download', [$application, 'cover', 'pdf']) }}">Download cover (PDF)</a> @endif
        </p>
        <p class="muted">Exports use a clean single-column ATS-friendly layout (no tables, no images).</p>
    </div>
</div>
