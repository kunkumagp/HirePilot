<div>
    <h1>Settings</h1>
    @if($flash)<div class="flash">{{ $flash }}</div>@endif

    <div class="card">
        <h2 style="margin-top:0">AI provider</h2>
        <p class="muted">Manual mode is $0 and needs no API key: prompts are created as tasks to paste into any AI chat. The OpenAI-compatible provider calls <code>{base_url}/chat/completions</code> directly when configured.</p>
        <label>Provider</label>
        <select wire:model="provider">
            <option value="manual">Manual (copy/paste JSON — $0)</option>
            <option value="openai_compatible">OpenAI-compatible API</option>
        </select>
        <label>Base URL</label><input type="text" wire:model="baseUrl" placeholder="https://api.openai.com/v1">
        <label>API key {{ $hasApiKey ? '(saved — leave blank to keep)' : '' }}</label>
        <input type="password" wire:model="apiKeyInput" autocomplete="off" placeholder="{{ $hasApiKey ? '•••••••• (saved encrypted)' : 'sk-…' }}">
        @if($hasApiKey)<div class="row"><button class="btn small danger" wire:click="clearApiKey">Clear saved key</button></div>@endif
        <label>Model</label><input type="text" wire:model="model" placeholder="e.g. gpt-4o-mini">
        <label>Monthly call cap (0 = unlimited)</label><input type="number" min="0" wire:model="monthlyCap">
        <p class="muted">Secrets are stored encrypted in the database (key in <code>.env</code>); they are never shown again or logged. On provider errors the app falls back to a manual pending task.</p>
    </div>

    <div class="card">
        <h2 style="margin-top:0">Job preferences</h2>
        <label>Target roles (comma separated)</label><input type="text" wire:model="prefRolesText">
        <div class="grid3">
            <div><label>Remote preferred</label><select wire:model="prefRemote"><option value="1">Yes</option><option value="0">No</option></select></div>
            <div><label>Minimum salary (optional)</label><input type="number" wire:model="prefMinSalary"></div>
            <div><label>Countries OK</label><input type="text" wire:model="prefCountriesText"></div>
        </div>
    </div>

    <div class="row"><button class="btn" wire:click="save">Save settings</button></div>
</div>
