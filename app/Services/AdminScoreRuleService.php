<?php

namespace App\Services;

use App\Models\ScoreRule;
use Illuminate\Database\Eloquent\Collection;

class AdminScoreRuleService
{
    public function list(array $filters): Collection
    {
        return ScoreRule::query()
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->when(array_key_exists('is_active', $filters), fn ($query) => $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOL)))
            ->orderBy('category')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();
    }
}
