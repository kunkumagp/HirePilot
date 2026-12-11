<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Profile extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'headline', 'summary', 'location', 'links', 'data', 'raw_cv_text',
    ];

    protected function casts(): array
    {
        return [
            'links' => 'array',
            'data' => 'array',
        ];
    }

    public function personas(): HasMany
    {
        return $this->hasMany(Persona::class);
    }

    public static function singleton(): self
    {
        return self::query()->firstOrCreate([], [
            'data' => null,
        ]);
    }
}
