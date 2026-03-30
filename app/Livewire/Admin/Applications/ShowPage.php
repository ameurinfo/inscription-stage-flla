<?php

namespace App\Livewire\Admin\Applications;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ScoreRule;
use App\Services\AdminApplicationService;
use App\Services\AdminScoreRuleService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ShowPage extends Component
{
    public int $applicationId;

    public ?int $score_rule_id = null;

    public ?string $input_value = null;

    public ?string $note = null;

    public ?string $admin_extra_points = null;

    public string $status = '';

    public function mount(Application $application): void
    {
        $this->applicationId = $application->id;
        $this->status = (string) $application->status;
        $this->admin_extra_points = $application->scoreTotal?->admin_extra_points !== null
            ? (string) $application->scoreTotal->admin_extra_points
            : '0';
    }

    public function saveScore(AdminApplicationService $adminApplicationService): void
    {
        $validated = $this->validate([
            'score_rule_id' => ['required', 'integer', 'exists:score_rules,id'],
            'input_value' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
            'admin_extra_points' => ['nullable', 'numeric', 'min:0'],
        ]);

        $application = Application::query()->findOrFail($this->applicationId);
        $freshApplication = $adminApplicationService->score($application, $validated, auth()->user(), request());

        $this->admin_extra_points = (string) ($freshApplication->scoreTotal?->admin_extra_points ?? 0);
        $this->reset('score_rule_id', 'input_value', 'note');
        session()->flash('status', ' „ Õ›Ÿ «· ‰ﬁÌÿ Ê ÕœÌÀ «·„Ã„Ê⁄ «·‰Â«∆Ì.');
    }

    public function updateStatus(AdminApplicationService $adminApplicationService): void
    {
        $validated = $this->validate([
            'status' => ['required', Rule::in(ApplicationStatus::values())],
        ]);

        $application = Application::query()->findOrFail($this->applicationId);
        $adminApplicationService->updateStatus($application, $validated['status'], auth()->user(), request());

        session()->flash('status', ' „  ÕœÌÀ Õ«·… «·ÿ·» »‰Ã«Õ.');
    }

    public function render(AdminApplicationService $adminApplicationService, AdminScoreRuleService $adminScoreRuleService)
    {
        $application = $adminApplicationService->get($this->applicationId);
        $scoreRules = $adminScoreRuleService->list([
            'category' => $application->category,
            'is_active' => true,
        ]);
        $liveExtraPoints = is_numeric($this->admin_extra_points) ? (float) $this->admin_extra_points : 0.0;
        $baseTotal = (float) ($application->scoreTotal?->base_total ?? 0);
        $selectedRule = $this->score_rule_id ? $scoreRules->firstWhere('id', $this->score_rule_id) : null;

        return view('livewire.admin.applications.show-page', [
            'application' => $application,
            'scoreRules' => $scoreRules,
            'statusOptions' => ApplicationStatus::cases(),
            'baseTotal' => $baseTotal,
            'liveExtraPoints' => $liveExtraPoints,
            'liveFinalTotal' => $baseTotal + $liveExtraPoints,
            'selectedRule' => $selectedRule instanceof ScoreRule ? $selectedRule : null,
        ])->layout('layouts.admin', [
            'title' => ' ›«’Ì· «·ÿ·»',
        ]);
    }
}
