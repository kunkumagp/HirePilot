<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    use HasFactory;

    public const STATUSES = ['saved', 'applied', 'interview', 'offer', 'rejected'];

    protected $fillable = [
        'job_id', 'persona_id', 'cv_json', 'cv_path', 'cover_letter', 'cover_letter_path',
        'status', 'applied_at', 'follow_up_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'cv_json' => 'array',
            'applied_at' => 'date',
            'follow_up_at' => 'date',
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
