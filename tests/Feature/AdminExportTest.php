<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\EligibleCandidate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AdminExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_returns_valid_file(): void
    {
        $admin = $this->createAdmin();
        $this->makeApplication('professors', 'aa1111', 'dos-1');

        Sanctum::actingAs($admin, ['admin']);

        $response = $this->get('/api/admin/export');

        $response
            ->assertOk()
            ->assertDownload('applications-export.xlsx');
    }

    public function test_filters_are_applied_correctly(): void
    {
        $admin = $this->createAdmin();
        $this->makeApplication('professors', 'aa1111', 'dos-1');
        $this->makeApplication('assistants', 'bb2222', 'dos-2');

        Sanctum::actingAs($admin, ['admin']);

        $response = $this->get('/api/admin/export?category=professors');
        $spreadsheet = IOFactory::load($response->baseResponse->getFile()->getPathname());
        $rows = $spreadsheet->getActiveSheet()->toArray();

        $this->assertCount(2, $rows);
        $this->assertSame('professors', $rows[1][4]);
    }

    public function test_only_admin_can_access_export(): void
    {
        $this->getJson('/api/admin/export')->assertUnauthorized();
    }

    public function test_export_file_structure_is_correct(): void
    {
        $admin = $this->createAdmin();
        $this->makeApplication('admins', 'cc3333', 'dos-3');

        Sanctum::actingAs($admin, ['admin']);

        $response = $this->get('/api/admin/export');
        $spreadsheet = IOFactory::load($response->baseResponse->getFile()->getPathname());
        $rows = $spreadsheet->getActiveSheet()->toArray();

        $this->assertSame([
            'id',
            'passport_number',
            'dossier_number',
            'candidate_name_fr',
            'category',
            'destination_type',
            'destination_label',
            'proposed_date',
            'duration_days',
            'is_first_training',
            'status',
            'submitted_at',
            'base_total',
            'admin_extra_points',
            'final_total',
        ], $rows[0]);
    }

    private function createAdmin(): User
    {
        return User::query()->create([
            'username' => fake()->unique()->userName(),
            'name' => 'Export Admin',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'secret123',
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);
    }

    private function makeApplication(string $category, string $passport, string $dossier): Application
    {
        $candidate = EligibleCandidate::query()->create([
            'passport_number' => $passport,
            'dossier_number' => $dossier,
            'birth_date' => '1990-01-01',
            'first_name_fr' => 'Export',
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
            'duration_days' => 12,
            'is_first_training' => true,
            'status' => ApplicationStatus::Submitted->value,
            'submitted_at' => now(),
        ]);
    }
}
