<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScoreRule extends Model
{
    protected $fillable = [
        'category',
        'code',
        'label',
        'input_type',
        'points',
        'max_count',
        'requires_file',
        'metadata_json',
        'display_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'decimal:2',
            'requires_file' => 'boolean',
            'metadata_json' => 'array',
            'is_active' => 'boolean',
            'max_count' => 'integer',
            'display_order' => 'integer',
        ];
    }

    public function applicationScores(): HasMany
    {
        return $this->hasMany(ApplicationScore::class);
    }
}
