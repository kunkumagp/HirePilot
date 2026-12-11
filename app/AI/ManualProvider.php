<?php

namespace App\AI;

use App\Models\AiRun;

class ManualProvider implements AiProvider
{
    /** Creates a pending ai_runs row; the user copies the prompt and pastes JSON back on the AI Tasks page. */
    public function run(AiTask $task): AiResult
    {
        $run = AiRun::create([
            'task' => $task->name,
            'provider' => 'manual',
            'model' => null,
            'prompt' => $task->fullPrompt(),
            'system_prompt' => $task->system,
            'user_prompt' => $task->user,
            'response' => null,
            'status' => 'pending',
            'context' => $task->context,
            'error' => null,
        ]);

        return AiResult::pending($run);
    }
}
