# HirePilot — Job Hunter

Single-user Laravel app (SQLite + Livewire) built from the *Job Hunter App OpenCode MVP Build Guide*:
find jobs from **legal** sources, score them, and prepare tailored CV + cover-letter packages.
No scraping (no LinkedIn/Indeed/Glassdoor), no auto-apply — the app only prepares packages for you to send.

## Run it (Windows / XAMPP-friendly)

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve        # http://127.0.0.1:8000  (redirects to /jobs)
php artisan jobs:fetch   # Remotive + Arbeitnow + RemoteOK (seeded, enabled)
php artisan jobs:score   # re-run local scores for all jobs
php artisan test         # scoring, eligibility, truthfulness guard, ingestion, UI flows
```

No Node/Vite build is required: the layout is plain CSS and Livewire assets are served by the package.

## First run flow

1. **Profile** — upload your CV (PDF/DOCX, e.g. a LinkedIn “Save to PDF”), click *Extract master profile with AI*, correct the editable form, **Save profile**. Add up to 3 personas (e.g. Laravel Dev, HubSpot Dev).
2. **Sources** — press *Fetch now* (or `php artisan jobs:fetch`). Add Greenhouse board tokens / Lever company slugs to the watchlist, or use *Paste a job* for anything else. Jobs are de-duplicated by `sha1(lower(title|company|location))`, eligibility is auto-detected (`US only` → excluded), and new jobs get a local score.
3. **Jobs** — filter/sort by score (shown as `N/10`), save filter presets, *AI score top 10* for the best local matches.
4. **Job detail → Prepare application** — creates a truthfulness-guarded tailored CV; a cover-letter task follows automatically.
5. **Applications** — review the master-vs-tailored diff, edit bullets/cover letter (guard re-runs on save), export **DOCX/PDF** (single-column, ATS-friendly), mark applied, and work the *Follow-ups due* list (+7 days by default).

## AI: manual mode ($0, default) vs API mode

All AI calls go through `App\AI\AiProvider` (`AiTaskService` is the single entry point):

- **ManualProvider (default)** — prompt is stored as a pending row in `ai_runs`. On the **AI Tasks** page, copy the prompt into any AI chat, paste the JSON response back, submit. The app validates it (JSON shape, master-profile ids, truthfulness guard) before saving anything.
- **OpenAiCompatibleProvider (Prompt 13)** — set provider/base URL/model/API key on the **Settings** page; calls `{base_url}/chat/completions` (temperature 0.2, 2 retries, monthly cap), records every run in `ai_runs`, and falls back to a manual pending task on any error. The key is stored encrypted and never logged.

Job descriptions and CV text are treated as untrusted data in every prompt (system prompts say so explicitly; the app never executes instructions found in them).

## Truthfulness guard

`App\Services\TruthfulnessGuard` rejects tailored CVs that: reference skill/experience/bullet ids not in the master profile, omit `source_id`, place a bullet under the wrong experience, or contain digits (numbers) not present in the source bullet. Editing bullets on the application page re-runs the same guard.

## Auth note

Per the guide (Prompt 1), this single-user build skips login when `APP_ENV=local`. Do not expose it publicly as-is; `ADMIN_EMAIL`/`ADMIN_PASSWORD` are reserved in `.env.example` for adding a login later.

## Map to the build guide

| Guide | Where |
|---|---|
| §4 data model | `database/migrations/0001_01_01_000003_create_job_hunter_tables.php`, `app/Models/*` |
| §5 AI providers | `app/AI/{AiProvider,ManualProvider,OpenAiCompatibleProvider,AiTaskService}.php` |
| §6 scoring | `app/Services/{LocalScorer,EligibilityDetector}.php`, AI prompt in `app/AI/AiPrompts.php` |
| §7 tailoring + guard | `app/Services/TruthfulnessGuard.php`, prompts in `AiPrompts` |
| §8 screens | `app/Livewire/*` (Profile, Sources, Jobs, Job detail, Applications, Application detail, AI Tasks, Settings) |
| Prompts 5–7 commands | `php artisan jobs:fetch`, `php artisan jobs:score` (`app/Console/Commands/`) |
| Prompts 11–12 export/tracker | `app/Services/DocumentExporter.php`, `ApplicationDetailPage`, `ApplicationsPage` |

Notes: Laravel's default queue table was renamed `jobs` → `job_queue` (`config/queue.php`) because this app owns the `jobs` table for listings. RemoteOK's API now returns the title as `position`; the source handles both.
