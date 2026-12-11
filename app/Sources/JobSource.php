<?php

namespace App\Sources;

use App\Models\Source;

interface JobSource
{
    public function key(): string;

    public function label(): string;

    public function termsUrl(): ?string;

    /**
     * Returns normalized jobs:
     * [external_id, title, company, location_text, remote_type, salary_text, description, url, posted_at]
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetch(Source $source): array;
}
