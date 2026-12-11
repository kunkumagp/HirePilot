<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Filter extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'include_keywords', 'exclude_keywords', 'remote_only',
        'eligibility_required', 'min_local_score',
    ];

    protected function casts(): array
    {
        return [
            'include_keywords' => 'array',
            'exclude_keywords' => 'array',
            'remote_only' => 'boolean',
            'min_local_score' => 'integer',
        ];
    }
}
