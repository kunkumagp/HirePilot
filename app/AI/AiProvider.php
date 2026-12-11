<?php

namespace App\AI;

interface AiProvider
{
    public function run(AiTask $task): AiResult;
}
