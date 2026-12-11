<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Persona extends Model
{
    use HasFactory;

    protected $fillable = ['profile_id', 'name', 'emphasis'];

    protected function casts(): array
    {
        return ['emphasis' => 'array'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function jobScores(): HasMany
    {
        return $this->hasMany(JobScore::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** @return string[] */
    public function keywords(): array
    {
        $emphasis = $this->emphasis ?? [];
        if (is_string($emphasis)) {
            $emphasis = array_map('trim', explode(',', $emphasis));
        }

        return array_values(array_filter(array_map(
            fn ($v) => is_string($v) ? trim($v) : '',
            (array) $emphasis
        )));
    }
}
