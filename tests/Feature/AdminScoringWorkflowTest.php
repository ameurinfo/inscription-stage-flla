<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\CandidateCategory;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\ApplicationScore;
use App\Models\ApplicationScoreTotal;
use App\Models\EligibleCandidate;
use App\Models\ScoreRule;
use App\Models\User;
use Database\Seeders\ScoreRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminScoringWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_score_an_application_successfully(): void
    {
        $this->seed(ScoreRuleSeeder::class);

        $admin = $this->createAdmin();
        $application = $this->buildApplication(CandidateCategory::Assistants->value);
        $rule = ScoreRule::query()->where('code', 'assistants_certifications_count')->firstOrFail();

        Sanctum::actingAs($admin, ['admin']);

        $response = $this->postJson("/api/admin/applications/{$application->id}/score", [
            'score_rule_id' => $rule->id,
            'input_value' => '2',
            'note' => 'Two accepted certifications.',
            'admin_extra_points' => 1.5,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('scores.0.score_rule_id', $rule->id)
            ->assertJsonPath('scores.0.computed_score', 6)
            ->assertJsonPath('score_total.base_total', 6)
            ->assertJsonPath('score_total.admin_extra_points', 1.5)
            ->assertJsonPath('score_total.final_total', 7.5);

        $score = ApplicationScore::query()
            ->where('application_id', $application->id)
            ->where('score_rule_id', $rule->id)
            ->first();

        $this->assertNotNull($score);
        $this->assertSame('2', $score->input_value);
        $this->assertSame('6.00', $score->computed_score);

        $totals = ApplicationScoreTotal::query()->where('application_id', $application->id)->first();

        $this->assertNotNull($totals);
        $this->assertSame('6.00', $totals->base_total);
        $this->assertSame('1.50', $totals->admin_extra_points);
        $this->assertSame('7.50', $totals->final_total);
    }

    public function test_unauthorized_users_cannot_score_an_application(): void
    {
        $application = $this->buildApplication(CandidateCategory::Professors->value);

        $this->postJson("/api/admin/applications/{$application->id}/score", [
            'score_rule_id' => 999,
        ])->assertUnauthorized();
    }

    public function test_invalid_score_payload_is_rejected(): void
    {
        $this->seed(ScoreRuleSeeder::class);

        $admin = $this->createAdmin();
        $application = $this->buildApplication(CandidateCategory::Admins->value);

        Sanctum::actingAs($admin, ['admin']);

        $this->postJson("/api/admin/applications/{$application->id}/score", [
            'score_rule_id' => 'bad-value',
            'admin_extra_points' => -1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['score_rule_id', 'admin_extra_points']);
    }

    public function test_score_rule_category_mismatch_is_rejected(): void
    {
        $this->seed(ScoreRuleSeeder::class);

        $admin = $this->createAdmin();
        $application = $this->buildApplication(CandidateCategory::Professors->value);
        $assistantRule = ScoreRule::query()->where('code', 'assistants_certifications_count')->firstOrFail();

        Sanctum::actingAs($admin, ['admin']);

        $this->postJson("/api/admin/applications/{$application->id}/score", [
            'score_rule_id' => $assistantRule->id,
            'input_value' => '1',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['score_rule_id']);
    }

    public function test_admin_can_list_seeded_score_rules_with_filters(): void
    {
        $this->seed(ScoreRuleSeeder::class);

        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);

        $response = $this->getJson('/api/admin/score-rules?category=assistants&is_active=1');

        $response
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonPath('0.category', CandidateCategory::Assistants->value);
    }

    private function createAdmin(): User
    {
        return User::query()->create([
            'username' => 'admin-tester',
            'name' => 'Admin Tester',
            'email' => 'admin-tester@example.com',
            'password' => 'secret123',
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);
    }

    private function buildApplication(string $category): Application
    {
        $candidate = EligibleCandidate::query()->create([
            'passport_number' => strtolower(fake()->bothify('??####')),
            'dossier_number' => strtolower(fake()->bothify('dos-####')),
            'birth_date' => '1990-01-01',
            'first_name_fr' => 'Test',
            'last_name_fr' => 'Candidate',
            'category' => $category,
            'is_active' => true,
            'imported_at' => now(),
        ]);

        return Application::query()->create([
            'eligible_candidate_id' => $candidate->id,
            'category' => $category,
            'destination_type' => 'general',
            'destination_label' => 'Partner University',
            'proposed_date' => now()->addWeek()->toDateString(),
            'duration_days' => 7,
            'is_first_training' => true,
            'status' => ApplicationStatus::Submitted->value,
            'submitted_at' => now(),
        ]);
    }
}
