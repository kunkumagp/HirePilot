<div>
    <h1>Sources</h1>
    <p class="muted">Only legal public APIs / ATS JSON are used — no LinkedIn/Indeed/Glassdoor scraping. One failing source never blocks the others.</p>
    @if($messages)<div class="flash">@foreach($messages as $key => $msg)<div>{{ $msg }}</div>@endforeach</div>@endif

    <div class="row"><button class="btn" wire:click="fetchAll">Fetch now (all enabled)</button></div>

    <table>
        <thead><tr><th>Type</th><th>Name</th><th>Enabled</th><th>Last fetched</th><th>Jobs</th><th></th></tr></thead>
        <tbody>
        @foreach($sources as $source)
            <tr>
                <td>{{ $source->type }}</td>
                <td>{{ $source->name ?? $source->type }}
                    @if($source->type === 'greenhouse')<br><span class="muted">Boards: {{ $source->configList('tokens') ? implode(', ', $source->configList('tokens')) : '—' }}</span>@endif
                    @if($source->type === 'lever')<br><span class="muted">Companies: {{ $source->configList('companies') ? implode(', ', $source->configList('companies')) : '—' }}</span>@endif
                </td>
                <td>{{ $source->enabled ? 'Yes' : 'No' }}</td>
                <td>{{ $source->last_fetched_at?->format('Y-m-d H:i') ?? 'never' }}</td>
                <td>{{ $source->jobs()->count() }}</td>
                <td><span class="inline">
                    <button class="btn small secondary" wire:click="toggleSource({{ $source->id }})">{{ $source->enabled ? 'Disable' : 'Enable' }}</button>
                    <button class="btn small" wire:click="fetchOne({{ $source->id }})">Fetch now</button>
                </span></td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="grid2">
        <div class="card">
            <h3 style="margin-top:0">Company watchlist — Greenhouse</h3>
            <p class="muted">Add a Greenhouse board token (from <code>boards.greenhouse.io/&lt;token&gt;</code>).</p>
            <label>Board token</label><input type="text" wire:model="greenhouseToken" placeholder="e.g. hubspot">
            <div class="row"><button class="btn secondary" wire:click="addGreenhouseToken">Add token</button></div>
            @foreach(\App\Models\Source::where('type', 'greenhouse')->get() as $gs)
                @foreach($gs->configList('tokens') as $token)
                    <span class="pill">{{ $token }} <button class="btn small danger" wire:click="removeGreenhouseToken('{{ $token }}')">×</button></span>
                @endforeach
            @endforeach
        </div>
        <div class="card">
            <h3 style="margin-top:0">Company watchlist — Lever</h3>
            <p class="muted">Add a Lever company slug (from <code>jobs.lever.co/&lt;slug&gt;</code>).</p>
            <label>Company slug</label><input type="text" wire:model="leverCompany" placeholder="e.g. acme">
            <div class="row"><button class="btn secondary" wire:click="addLeverCompany">Add company</button></div>
            @foreach(\App\Models\Source::where('type', 'lever')->get() as $ls)
                @foreach($ls->configList('companies') as $company)
                    <span class="pill">{{ $company }} <button class="btn small danger" wire:click="removeLeverCompany('{{ $company }}')">×</button></span>
                @endforeach
            @endforeach
        </div>
    </div>

    <div class="card">
        <h3 style="margin-top:0">Paste a job manually</h3>
        <p class="muted">For jobs found anywhere: paste the title/link/text you already have. The app detects eligibility and runs the local scorer.</p>
        <button class="btn secondary" wire:click="$toggle('showPaste')">{{ $showPaste ? 'Hide form' : 'Show paste form' }}</button>
        @if($showPaste)
            <label>Title *</label><input type="text" wire:model="pasteTitle">
            <div class="grid2">
                <div><label>Company</label><input type="text" wire:model="pasteCompany"></div>
                <div><label>Location</label><input type="text" wire:model="pasteLocation" placeholder="Remote — Worldwide"></div>
            </div>
            <div class="grid3">
                <div><label>URL</label><input type="url" wire:model="pasteUrl"></div>
                <div><label>Salary text</label><input type="text" wire:model="pasteSalary"></div>
                <div><label>Type</label><select wire:model="pasteRemoteType"><option value="remote">remote</option><option value="hybrid">hybrid</option><option value="onsite">onsite</option><option value="">unknown</option></select></div>
            </div>
            <label>Description text *</label><textarea wire:model="pasteDescription" rows="8"></textarea>
            <div class="row"><button class="btn" wire:click="submitPaste">Save job</button></div>
        @endif
    </div>
</div>
