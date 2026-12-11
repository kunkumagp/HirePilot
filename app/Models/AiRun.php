<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiRun extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'done', 'error'];

    protected $fillable = [
        'task', 'provider', 'model', 'prompt', 'system_prompt', 'user_prompt',
        'response', 'status', 'context', 'error',
    ];

    protected function casts(): array
    {
        return ['context' => 'array'];
    }
}
