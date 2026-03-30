<?php

namespace App\Livewire\Admin;

use App\Enums\CandidateCategory;
use App\Services\AdminScoreRuleService;
use Livewire\Component;

class ScoreRulesPage extends Component
{
    public string $category = '';

    public string $isActive = 'all';

    public function render(AdminScoreRuleService $adminScoreRuleService)
    {
        $filters = [];

        if ($this->category !== '') {
            $filters['category'] = $this->category;
        }

        if ($this->isActive !== 'all') {
            $filters['is_active'] = $this->isActive;
        }

        return view('livewire.admin.score-rules-page', [
            'scoreRules' => $adminScoreRuleService->list($filters),
            'categoryOptions' => CandidateCategory::cases(),
        ])->layout('layouts.admin', [
            'title' => 'قواعد التنقيط',
        ]);
    }
}
