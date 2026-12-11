<div>
    <h1>Profile</h1>
    <p class="muted">Your master profile is the single source of truth for tailored CVs. Nothing may be invented beyond it.</p>
    @if($flash)<div class="flash">{{ $flash }}</div>@endif

    <div class="card">
        <h2 style="margin-top:0">CV upload</h2>
        <p class="muted">Upload a PDF or DOCX (your CV, or a LinkedIn “Save to PDF” export). @if($rawChars) Current extracted text: {{ $rawChars }} characters. @endif</p>
        <label>CV file (PDF/DOCX)</label>
        <input type="file" wire:model="cvFile" accept=".pdf,.docx">
        @error('cvFile')<div class="error-box">{{ $message }}</div>@enderror
        <div class="row">
            <button class="btn" wire:click="uploadCv">Upload &amp; extract text</button>
            <button class="btn secondary" wire:click="extractWithAi">Extract master profile with AI</button>
        </div>
        <details>
            <summary>Or paste master-profile JSON manually</summary>
            <textarea wire:model="importJsonText" rows="8" placeholder='{"identity": {...}, "skills": [...]}'></textarea>
            <div class="row"><button class="btn secondary" wire:click="importJson">Import JSON</button></div>
        </details>
        <details>
            <summary>Current saved profile JSON</summary>
            <pre class="prompt">{{ $profileJson }}</pre>
        </details>
    </div>

    <div class="card">
        <h2 style="margin-top:0">Master profile (editable)</h2>
        <div class="grid2">
            <div><label>Full name</label><input type="text" wire:model="identityName"></div>
            <div><label>Location</label><input type="text" wire:model="identityLocation"></div>
            <div><label>Email</label><input type="text" wire:model="identityEmail"></div>
            <div><label>Phone</label><input type="text" wire:model="identityPhone"></div>
        </div>
        <label>Links (one per line)</label><textarea wire:model="linksText" rows="3"></textarea>
        <label>Summary</label><textarea wire:model="summary" rows="3"></textarea>

        <h3>Skills</h3>
        @foreach($skills as $i => $skill)
            <div class="grid4">
                <div><label>Name</label><input type="text" wire:model="skills.{{ $i }}.name"></div>
                <div><label>Years</label><input type="number" wire:model="skills.{{ $i }}.years"></div>
                <div><label>Level</label><input type="text" wire:model="skills.{{ $i }}.level" placeholder="expert / advanced…"></div>
                <div><label>&nbsp;</label><button class="btn small danger" wire:click="removeSkill({{ $i }})">Remove</button></div>
            </div>
        @endforeach
        <div class="row"><button class="btn secondary small" wire:click="addSkill">+ Add skill</button></div>

        <h3>Experience</h3>
        @foreach($experience as $i => $exp)
            <div class="card">
                <div class="grid2">
                    <div><label>Company</label><input type="text" wire:model="experience.{{ $i }}.company"></div>
                    <div><label>Title</label><input type="text" wire:model="experience.{{ $i }}.title"></div>
                    <div><label>Start</label><input type="text" wire:model="experience.{{ $i }}.start"></div>
                    <div><label>End</label><input type="text" wire:model="experience.{{ $i }}.end" placeholder="present"></div>
                </div>
                <label>Bullets (one per line adds a new bullet; ids are kept)</label>
                @foreach($exp['bullets'] as $j => $bullet)
                    <div class="row">
                        <div style="flex:3"><input type="text" wire:model="experience.{{ $i }}.bullets.{{ $j }}.text"></div>
                        <button class="btn small danger" wire:click="removeBullet({{ $i }}, {{ $j }})">Remove</button>
                    </div>
                @endforeach
                <div class="row">
                    <button class="btn small secondary" wire:click="addBullet({{ $i }})">+ Add bullet</button>
                    <button class="btn small danger" wire:click="removeExperience({{ $i }})">Remove experience</button>
                </div>
            </div>
        @endforeach
        <div class="row"><button class="btn secondary small" wire:click="addExperience">+ Add experience</button></div>

        <h3>Education</h3>
        @foreach($education as $i => $edu)
            <div class="grid3">
                <div><label>Name</label><input type="text" wire:model="education.{{ $i }}.name"></div>
                <div><label>Year</label><input type="text" wire:model="education.{{ $i }}.year"></div>
                <div><label>&nbsp;</label><button class="btn small danger" wire:click="removeEducation({{ $i }})">Remove</button></div>
            </div>
        @endforeach
        <div class="row"><button class="btn secondary small" wire:click="addEducation">+ Add education</button></div>

        <h3>Certifications</h3>
        @foreach($certifications as $i => $cert)
            <div class="grid2">
                <div><label>Name</label><input type="text" wire:model="certifications.{{ $i }}.name"></div>
                <div><label>&nbsp;</label><button class="btn small danger" wire:click="removeCertification({{ $i }})">Remove</button></div>
            </div>
        @endforeach
        <div class="row"><button class="btn secondary small" wire:click="addCertification">+ Add certification</button></div>

        <h3>Preferences</h3>
        <label>Target roles (comma separated)</label><input type="text" wire:model="prefRolesText">
        <div class="grid3">
            <div><label>Remote preferred</label><select wire:model="prefRemote"><option value="1">Yes</option><option value="0">No</option></select></div>
            <div><label>Minimum salary (optional)</label><input type="number" wire:model="prefMinSalary"></div>
            <div><label>Countries OK (comma separated)</label><input type="text" wire:model="prefCountriesText"></div>
        </div>

        <div class="row"><button class="btn" wire:click="saveProfile">Save profile</button></div>
    </div>

    <div class="card">
        <h2 style="margin-top:0">Personas (up to 3 recommended)</h2>
        <p class="muted">Example: Laravel Dev, HubSpot Dev, Product Owner/ERP. Emphasis keywords help title matching and tailoring.</p>
        @foreach($personas as $persona)
            <p><strong>{{ $persona->name }}</strong> — {{ implode(', ', $persona->keywords()) }}
                <button class="btn small danger" wire:click="deletePersona({{ $persona->id }})">Delete</button></p>
        @endforeach
        <label>New persona name</label><input type="text" wire:model="newPersonaName" placeholder="Laravel Dev">
        <label>Emphasis keywords (comma separated)</label><input type="text" wire:model="newPersonaEmphasis" placeholder="Laravel, PHP, Livewire">
        <div class="row"><button class="btn secondary" wire:click="addPersona">Add persona</button></div>
    </div>
</div>
