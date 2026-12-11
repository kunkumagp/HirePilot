<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'job_id', 'local_score', 'ai_score', 'matched', 'missing', 'reasons', 'persona_id', 'scored_at',
    ];

    protected function casts(): array
    {
        return [
            'local_score' => 'decimal:2',
            'ai_score' => 'integer',
            'matched' => 'array',
            'missing' => 'array',
            'reasons' => 'array',
            'scored_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }
}
