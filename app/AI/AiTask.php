<?php

namespace App\AI;

class AiTask
{
    /**
     * @param  array  $context  ids needed to apply the result later (job_id, application_id, ...)
     */
    public function __construct(
        public readonly string $name,
        public readonly string $system,
        public readonly string $user,
        public readonly ?string $jsonSchemaHint = null,
        public readonly array $context = [],
    ) {}

    public function fullPrompt(): string
    {
        return $this->system."\n\n".$this->user;
    }
}
