<?php

namespace App\AI;

use App\Models\AiRun;

class AiResult
{
    /**
     * status: pending (manual mode, awaiting pasted JSON) | done | error
     */
    public function __construct(
        public readonly string $status,
        public readonly ?array $data = null,
        public readonly ?AiRun $run = null,
        public readonly ?string $error = null,
        public readonly array $meta = [],
    ) {}

    public static function pending(AiRun $run): self
    {
        return new self('pending', null, $run);
    }

    public static function done(array $data, ?AiRun $run = null, array $meta = []): self
    {
        return new self('done', $data, $run, null, $meta);
    }

    public static function error(string $message, ?AiRun $run = null): self
    {
        return new self('error', null, $run, $message);
    }
}
