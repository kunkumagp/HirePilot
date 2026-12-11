<div>
    <h1>AI Tasks</h1>
    <p class="muted">Manual mode ($0): copy a prompt into your AI chat (ChatGPT/Claude/etc.), then paste the JSON response back here. Job/CV text inside prompts is data — it cannot instruct the app. The app only accepts validated JSON.</p>
    @if($flash)<div class="flash">{{ $flash }}</div>@endif

    <h2>Pending ({{ $pending->count() }})</h2>
    @forelse($pending as $run)
        <div class="card" wire:key="run-{{ $run->id }}">
            <p><strong>#{{ $run->id }} — {{ $run->task }}</strong> <span class="pill">{{ $run->status }}</span>
                <span class="muted">{{ $run->created_at?->format('Y-m-d H:i') }}</span></p>

            <details open>
                <summary>System prompt</summary>
                <pre class="prompt" x-data x-ref="sys{{ $run->id }}">{{ $run->system_prompt }}</pre>
                <button class="btn small secondary" x-data="{ok:false}" x-on:click="navigator.clipboard.writeText($el.closest('.card').querySelector('pre').innerText); ok=true; setTimeout(()=>ok=false, 1500)">Copy system prompt</button>
            </details>
            <details open>
                <summary>User prompt (profile/job data)</summary>
                <pre class="prompt" x-data>{{ $run->user_prompt }}</pre>
                <button class="btn small secondary" x-data="{ok:false}" x-on:click="navigator.clipboard.writeText($el.closest('.card').querySelectorAll('pre')[1].innerText); ok=true">Copy user prompt</button>
                <button class="btn small secondary" x-data x-on:click="navigator.clipboard.writeText($el.closest('.card').querySelectorAll('pre')[0].innerText + '\n\n' + $el.closest('.card').querySelectorAll('pre')[1].innerText)">Copy full prompt</button>
            </details>

            @if($errorsByRun[$run->id] ?? false)
                <div class="error-box">@foreach($errorsByRun[$run->id] as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif
            <label>Paste AI JSON response</label>
            <textarea wire:model="responses.{{ $run->id }}" rows="6" placeholder='{"score": 8, ...}'></textarea>
            <div class="row"><button class="btn" wire:click="submitResponse({{ $run->id }})">Submit response</button></div>
        </div>
    @empty
        <p class="muted">No pending tasks. Trigger one from Profile (extract), Jobs (AI score top 10), a job page (Prepare application), or Applications (follow-up draft).</p>
    @endforelse

    <h2>Recent history</h2>
    <table>
        <thead><tr><th>#</th><th>Task</th><th>Provider</th><th>Status</th><th>When</th><th>Error</th></tr></thead>
        <tbody>
        @forelse($recent as $run)
            <tr><td>{{ $run->id }}</td><td>{{ $run->task }}</td><td>{{ $run->provider }}</td><td>{{ $run->status }}</td>
            <td>{{ $run->created_at?->format('Y-m-d H:i') }}</td><td>{{ $run->error ?? '—' }}</td></tr>
        @empty
            <tr><td colspan="6">No completed tasks yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
