<?php

namespace App\Services;

use App\Enums\ScoreRuleInputType;
use App\Exports\ApplicationsExport;
use App\Models\Application;
use App\Models\ApplicationScore;
use App\Models\ScoreRule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AdminApplicationService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function list(array $filters): LengthAwarePaginator
    {
        return $this->query($filters)
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 15));
    }

    public function get(int $id): Application
    {
        return Application::query()
            ->with(['eligibleCandidate', 'files', 'scores.scoreRule', 'scoreTotal'])
            ->findOrFail($id);
    }

    public function score(Application $application, array $payload, User $actor, Request $request): Application
    {
        $rule = ScoreRule::query()->whereKey($payload['score_rule_id'])->where('is_active', true)->first();

        if (! $rule) {
            throw new NotFoundHttpException('Score rule not found.');
        }

        if ($rule->category !== $application->category) {
            throw ValidationException::withMessages([
                'score_rule_id' => ['Selected score rule does not match the application category.'],
            ]);
        }

        $computedScore = $this->computeScore($rule, $payload['input_value'] ?? null);

        DB::transaction(function () use ($application, $payload, $rule, $computedScore, $actor, $request) {
            ApplicationScore::query()->updateOrCreate(
                [
                    'application_id' => $application->id,
                    'score_rule_id' => $rule->id,
                ],
                [
                    'input_value' => $payload['input_value'] ?? null,
                    'computed_score' => $computedScore,
                    'note' => $payload['note'] ?? null,
                ],
            );

            $baseTotal = (float) $application->scores()->sum('computed_score');
            $adminExtraPoints = (float) ($payload['admin_extra_points'] ?? $application->scoreTotal?->admin_extra_points ?? 0);

            $application->scoreTotal()->updateOrCreate(
                ['application_id' => $application->id],
                [
                    'base_total' => $baseTotal,
                    'admin_extra_points' => $adminExtraPoints,
                    'final_total' => $baseTotal + $adminExtraPoints,
                    'calculated_at' => Carbon::now(),
                ],
            );

            $this->auditLogService->log('application.scored', $request, $actor, Application::class, $application->id, [
                'score_rule_id' => $rule->id,
                'computed_score' => $computedScore,
                'admin_extra_points' => $adminExtraPoints,
            ]);
        });

        return $application->fresh(['eligibleCandidate', 'files', 'scores.scoreRule', 'scoreTotal']);
    }

    public function updateStatus(Application $application, string $status, User $actor, Request $request): Application
    {
        $application->update([
            'status' => $status,
        ]);

        $this->auditLogService->log('application.status_updated', $request, $actor, Application::class, $application->id, [
            'status' => $status,
        ]);

        return $application->fresh(['eligibleCandidate', 'files', 'scores.scoreRule', 'scoreTotal']);
    }

    public function export(array $filters)
    {
        $applications = $this->query($filters)
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get();

        return Excel::download(new ApplicationsExport($applications), 'applications-export.xlsx');
    }

    private function query(array $filters): Builder
    {
        return Application::query()
            ->with(['eligibleCandidate', 'files', 'scores.scoreRule', 'scoreTotal'])
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function (Builder $query, string $search) {
                $query->whereHas('eligibleCandidate', function (Builder $candidateQuery) use ($search) {
                    $candidateQuery
                        ->where('passport_number', 'like', "%{$search}%")
                        ->orWhere('dossier_number', 'like', "%{$search}%")
                        ->orWhere('first_name_fr', 'like', "%{$search}%")
                        ->orWhere('last_name_fr', 'like', "%{$search}%");
                });
            });
    }

    private function computeScore(ScoreRule $rule, mixed $inputValue): float
    {
        return match ($rule->input_type) {
            ScoreRuleInputType::Boolean->value => filter_var($inputValue, FILTER_VALIDATE_BOOL) ? (float) $rule->points : 0.0,
            ScoreRuleInputType::Number->value => min((float) $inputValue, (float) $rule->max_count) * (float) $rule->points,
            ScoreRuleInputType::Select->value => (float) data_get($rule->metadata_json, 'options.'.(string) $inputValue.'.points', $rule->points),
            default => 0.0,
        };
    }
}
