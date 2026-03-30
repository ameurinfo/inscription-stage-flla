<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EligibleCandidate extends Model
{
    protected $fillable = [
        'passport_number',
        'dossier_number',
        'birth_date',
        'first_name_ar',
        'last_name_ar',
        'first_name_fr',
        'last_name_fr',
        'phone',
        'category',
        'faculty',
        'grade',
        'address',
        'is_active',
        'imported_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_active' => 'boolean',
            'imported_at' => 'datetime',
        ];
    }

    public function application(): HasOne
    {
        return $this->hasOne(Application::class);
    }
}
