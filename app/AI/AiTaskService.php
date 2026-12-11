<?php

namespace App\AI;

use App\Models\AiRun;
use App\Models\Application;
use App\Models\Job;
use App\Models\JobScore;
use App\Models\Persona;
use App\Models\Profile;
use App\Models\Setting;
use App\Services\ProfileDataValidator;
use App\Services\TruthfulnessGuard;

/**
 * Single entry point for every AI task.
 * - manual provider: creates a pending ai_runs row; completeManualRun() applies the pasted JSON later.
 * - openai_compatible: runs immediately; on provider error it falls back to a manual pending row.
 */
class AiTaskService
{
    public function dispatch(AiTask $task): AiResult
    {
        $providerName = (string) Setting::get('ai_provider', 'manual');

        if ($providerName === 'openai_compatible') {
            try {
                $result = app(OpenAiCompatibleProvider::class)->run($task);
                $meta = $this->applyResult($task->name, $task->context, $result->data ?? []);

                return AiResult::done($result->data ?? [], $result->run, $meta);
            } catch (AiValidationException $e) {
                return AiResult::error($e->getMessage(), null);
            } catch (\Throwable $e) {
                // Provider/config error: fall back to ManualProvider (never lose the task).
                $pending = app(ManualProvider::class)->run($task);

                return new AiResult('pending', null, $pending, $e->getMessage());
            }
        }

        return app(ManualProvider::class)->run($task);
    }

    /**
     * Validates and applies JSON pasted back for a pending manual run.
     *
     * @return array{ok: bool, errors: string[], message: string, meta: array}
     */
    public function completeManualRun(AiRun $run, string $rawResponse): array
    {
        $data = OpenAiCompatibleProvider::decodeJsonPayload($rawResponse);
        if ($data === null) {
            $errors = ['Response is not valid JSON. Paste only the JSON object returned by the AI.'];
            $run->update(['status' => 'error', 'response' => $rawResponse, 'error' => implode(' ', $errors)]);

            return ['ok' => false, 'errors' => $errors, 'message' => $errors[0], 'meta' => []];
        }

        try {
            $meta = $this->applyResult($run->task, $run->context ?? [], $data);
        } catch (AiValidationException $e) {
            $run->update(['status' => 'error', 'response' => $rawResponse, 'error' => $e->getMessage()]);

            return ['ok' => false, 'errors' => $e->errors, 'message' => $e->getMessage(), 'meta' => []];
        }

        $run->update(['status' => 'done', 'response' => $rawResponse, 'error' => null]);

        return ['ok' => true, 'errors' => [], 'message' => 'Saved.', 'meta' => $meta];
    }

    /**
     * Applies a validated AI JSON payload for its task type.
     *
     * @return array meta (e.g. application_id created by tailor_cv, chained cover-letter pending run id)
     *
     * @throws AiValidationException
     */
    public function applyResult(string $taskName, array $context, array $data): array
    {
        return match ($taskName) {
            'extract_profile' => $this->applyExtractProfile($context, $data),
            'score_job' => $this->applyScoreJob($context, $data),
            'tailor_cv' => $this->applyTailorCv($context, $data),
            'cover_letter' => $this->applyCoverLetter($context, $data),
            'followup_draft' => $this->applyFollowupDraft($context, $data),
            default => throw new AiValidationException(["Unknown AI task '{$taskName}'."]),
        };
    }

    private function applyExtractProfile(array $context, array $data): array
    {
        $errors = (new ProfileDataValidator)->validate($data);
        if ($errors !== []) {
            throw new AiValidationException($errors);
        }

        $profile = isset($context['profile_id']) ? Profile::find($context['profile_id']) : null;
        $profile ??= Profile::singleton();
        $identity = is_array($data['identity'] ?? null) ? $data['identity'] : [];

        $profile->update([
            'name' => $identity['name'] ?? $profile->name,
            'location' => $identity['location'] ?? $profile->location,
            'summary' => $data['summary'] ?? $profile->summary,
            'links' => $identity['links'] ?? [],
            'data' => $data,
        ]);

        return ['profile_id' => $profile->id];
    }

    private function applyScoreJob(array $context, array $data): array
    {
        $job = Job::find($context['job_id'] ?? null);
        if (! $job) {
            throw new AiValidationException(['Job not found for score_job task.']);
        }
        if (! isset($data['score']) || ! is_numeric($data['score'])) {
            throw new AiValidationException(['AI score response is missing a numeric "score".']);
        }

        $eligibility = mb_strtolower(trim((string) ($data['eligibility'] ?? 'unknown')));
        $eligibility = match ($eligibility) {
            'region', 'region_limited' => 'region_limited',
            'worldwide' => 'worldwide',
            'excluded' => 'excluded',
            default => 'unknown',
        };

        $score = (int) round(max(0, min(10, (float) $data['score'])));
        if ($eligibility === 'excluded') {
            $score = min($score, 3);
            $job->eligibility = 'excluded';
        } else {
            $job->eligibility = $eligibility;
        }
        $job->save();

        $personaId = $context['persona_id'] ?? null;
        $bestPersona = trim((string) ($data['best_persona'] ?? ''));
        if ($bestPersona !== '') {
            $persona = Persona::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($bestPersona)])->first();
            $personaId ??= $persona?->id;
        }

        $row = JobScore::query()->where('job_id', $job->id)->orderByDesc('id')->first()
            ?? new JobScore(['job_id' => $job->id]);
        $row->fill([
            'ai_score' => $score,
            'matched' => array_values((array) ($data['matched'] ?? [])),
            'missing' => array_values((array) ($data['missing'] ?? [])),
            'reasons' => array_values((array) ($data['reasons'] ?? [])),
            'persona_id' => $personaId,
            'scored_at' => now(),
        ]);
        $row->save();

        return ['job_id' => $job->id, 'ai_score' => $score, 'eligibility' => $eligibility];
    }

    private function applyTailorCv(array $context, array $data): array
    {
        $job = Job::find($context['job_id'] ?? null);
        if (! $job) {
            throw new AiValidationException(['Job not found for tailor_cv task.']);
        }
        foreach (['headline', 'summary', 'skills', 'experience'] as $key) {
            if (! array_key_exists($key, $data)) {
                throw new AiValidationException(["Tailored CV is missing required key '{$key}'."]);
            }
        }

        $profile = Profile::singleton();
        $errors = (new TruthfulnessGuard)->validate((array) ($profile->data ?? []), $data);
        if ($errors !== []) {
            throw new AiValidationException($errors);
        }

        $application = Application::create([
            'job_id' => $job->id,
            'persona_id' => $context['persona_id'] ?? null,
            'cv_json' => $data,
            'cover_letter' => null,
            'status' => 'saved',
        ]);

        if ($job->status === 'new') {
            $job->update(['status' => 'saved']);
        }

        // Chain the cover-letter task: manual mode creates a pending row to paste next.
        $coverTask = AiPrompts::coverLetter($profile, $job, $application->id);
        $coverResult = $this->dispatch($coverTask);

        return [
            'application_id' => $application->id,
            'cover_letter_run_id' => $coverResult->run?->id,
            'cover_letter_status' => $coverResult->status,
        ];
    }

    private function applyCoverLetter(array $context, array $data): array
    {
        $application = Application::find($context['application_id'] ?? null);
        if (! $application) {
            throw new AiValidationException(['Application not found for cover_letter task.']);
        }
        $text = trim((string) ($data['cover_letter'] ?? ''));
        if ($text === '') {
            throw new AiValidationException(['Cover letter response is missing "cover_letter".']);
        }
        $application->update(['cover_letter' => $text]);

        return ['application_id' => $application->id];
    }

    private function applyFollowupDraft(array $context, array $data): array
    {
        $text = trim((string) ($data['follow_up'] ?? $data['draft'] ?? $data['followup'] ?? ''));
        if ($text === '') {
            throw new AiValidationException(['Follow-up response is missing "follow_up".']);
        }

        return ['application_id' => $context['application_id'] ?? null, 'follow_up' => $text];
    }
}
