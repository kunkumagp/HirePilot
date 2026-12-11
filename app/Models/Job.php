<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_id', 'external_id', 'title', 'company', 'location_text', 'remote_type',
        'eligibility', 'salary_text', 'description', 'url', 'posted_at', 'fetched_at',
        'hash', 'status',
    ];

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(JobScore::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function latestScore(): ?JobScore
    {
        return $this->scores()->latest('id')->first();
    }

    /** Final displayed score: ai_score if present, else local_score. */
    public function finalScore(): ?float
    {
        $score = $this->latestScore();

        if ($score === null) {
            return null;
        }

        return $score->ai_score !== null
            ? (float) $score->ai_score
            : ($score->local_score !== null ? (float) $score->local_score : null);
    }

    public function displayScore(): string
    {
        $score = $this->finalScore();

        if ($score === null) {
            return '—';
        }

        $formatted = rtrim(rtrim(number_format($score, 1, '.', ''), '0'), '.');

        return ($formatted === '' ? '0' : $formatted).'/10';
    }

    public static function computeHash(?string $title, ?string $company, ?string $location): string
    {
        $raw = mb_strtolower(trim((string) $title).'|'.trim((string) $company).'|'.trim((string) $location));

        return sha1($raw);
    }

    public function isRemote(): bool
    {
        return str_contains(mb_strtolower($this->remote_type.' '.$this->location_text), 'remote');
    }
}
