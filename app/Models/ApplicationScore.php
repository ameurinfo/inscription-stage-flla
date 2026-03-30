<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationScore extends Model
{
    protected $fillable = [
        'application_id',
        'score_rule_id',
        'input_value',
        'computed_score',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'computed_score' => 'decimal:2',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function scoreRule(): BelongsTo
    {
        return $this->belongsTo(ScoreRule::class);
    }
}
