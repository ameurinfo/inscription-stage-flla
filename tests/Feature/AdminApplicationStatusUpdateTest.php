<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\EligibleCandidate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminApplicationStatusUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_status(): void
    {
        $admin = $this->createAdmin();
        $application = $this->makeApplication();

        Sanctum::actingAs($admin, ['admin']);

        $response = $this->postJson("/api/admin/applications/{$application->id}/status", [
            'status' => ApplicationStatus::Accepted->value,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('status', ApplicationStatus::Accepted->value);

        $this->assertDatabaseHas('applications', [
            'id' => $application->id,
            'status' => ApplicationStatus::Accepted->value,
        ]);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $admin = $this->createAdmin();
        $application = $this->makeApplication();

        Sanctum::actingAs($admin, ['admin']);

        $this->postJson("/api/admin/applications/{$application->id}/status", [
            'status' => 'archived',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_unauthorized_access_is_rejected(): void
    {
        $application = $this->makeApplication();

        $this->postJson("/api/admin/applications/{$application->id}/status", [
            'status' => ApplicationStatus::Rejected->value,
        ])->assertUnauthorized();
    }

    public function test_audit_log_is_created_for_status_update(): void
    {
        $admin = $this->createAdmin();
        $application = $this->makeApplication();

        Sanctum::actingAs($admin, ['admin']);

        $this->postJson("/api/admin/applications/{$application->id}/status", [
            'status' => ApplicationStatus::UnderReview->value,
        ])->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'application.status_updated',
            'entity_type' => Application::class,
            'entity_id' => $application->id,
        ]);
    }

    public function test_status_is_persisted_correctly(): void
    {
        $admin = $this->createAdmin();
        $application = $this->makeApplication();

        Sanctum::actingAs($admin, ['admin']);

        $this->postJson("/api/admin/applications/{$application->id}/status", [
            'status' => ApplicationStatus::Rejected->value,
        ])->assertOk();

        $application->refresh();

        $this->assertSame(ApplicationStatus::Rejected->value, $application->status);
    }

    private function createAdmin(): User
    {
        return User::query()->create([
            'username' => fake()->unique()->userName(),
            'name' => 'Status Admin',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'secret123',
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);
    }

    private function makeApplication(): Application
    {
        $candidate = EligibleCandidate::query()->create([
            'passport_number' => strtolower(fake()->bothify('??####')),
            'dossier_number' => strtolower(fake()->bothify('dos-####')),
            'birth_date' => '1990-01-01',
            'first_name_fr' => 'Status',
            'last_name_fr' => 'Candidate',
            'category' => 'professors',
            'is_active' => true,
            'imported_at' => now(),
        ]);

        return Application::query()->create([
            'eligible_candidate_id' => $candidate->id,
            'category' => $candidate->category,
            'destination_type' => 'general',
            'destination_label' => 'Partner University',
            'proposed_date' => now()->addWeek()->toDateString(),
            'duration_days' => 10,
            'is_first_training' => true,
            'status' => ApplicationStatus::Submitted->value,
            'submitted_at' => now(),
        ]);
    }
}
