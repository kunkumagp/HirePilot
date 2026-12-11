<?php

namespace App\Sources\Concerns;

use Illuminate\Support\Carbon;

trait NormalizesJob
{
    protected function plainText(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }
        $text = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = strip_tags($text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return mb_substr(trim($text), 0, 50000);
    }

    protected function postedAt(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            if (is_numeric($value)) {
                $timestamp = (int) $value;
                if ($timestamp > 9999999999) { // milliseconds
                    $timestamp = (int) ($timestamp / 1000);
                }

                return Carbon::createFromTimestamp($timestamp)->toDateTimeString();
            }

            return Carbon::parse((string) $value)->toDateTimeString();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function http()
    {
        return \Illuminate\Support\Facades\Http::timeout(20)
            ->withUserAgent('HirePilot/1.0 (single-user job search; Laravel)');
    }
}
