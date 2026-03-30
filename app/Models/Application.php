<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    protected $fillable = [
        'eligible_candidate_id',
        'category',
        'destination_type',
        'destination_label',
        'proposed_date',
        'duration_days',
        'is_first_training',
        'status',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'proposed_date' => 'date',
            'is_first_training' => 'boolean',
            'submitted_at' => 'datetime',
            'duration_days' => 'integer',
        ];
    }

    public function eligibleCandidate(): BelongsTo
    {
        return $this->belongsTo(EligibleCandidate::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(ApplicationFile::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(ApplicationScore::class);
    }

    public function scoreTotal(): HasOne
    {
        return $this->hasOne(ApplicationScoreTotal::class);
    }
}
