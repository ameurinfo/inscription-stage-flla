<?php

namespace App\Livewire\Admin;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\EligibleCandidate;
use Livewire\Component;

class DashboardPage extends Component
{
    public function render()
    {
        return view('livewire.admin.dashboard-page', [
            'stats' => [
                'total_candidates' => EligibleCandidate::query()->count(),
                'submitted' => Application::query()->where('status', 'submitted')->count(),
                'under_review' => Application::query()->where('status', 'under_review')->count(),
                'accepted' => Application::query()->where('status', 'accepted')->count(),
                'rejected' => Application::query()->where('status', 'rejected')->count(),
            ],
            'recentApplications' => Application::query()
                ->with(['eligibleCandidate', 'scoreTotal'])
                ->latest('submitted_at')
                ->latest('id')
                ->limit(6)
                ->get(),
            'recentLogs' => AuditLog::query()
                ->latest('id')
                ->limit(6)
                ->get(),
        ])->layout('layouts.admin', [
            'title' => 'الرئيسية',
        ]);
    }
}
