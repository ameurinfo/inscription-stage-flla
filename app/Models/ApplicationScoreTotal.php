<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationScoreTotal extends Model
{
    protected $fillable = [
        'application_id',
        'base_total',
        'admin_extra_points',
        'final_total',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'base_total' => 'decimal:2',
            'admin_extra_points' => 'decimal:2',
            'final_total' => 'decimal:2',
            'calculated_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
