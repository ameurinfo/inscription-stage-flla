<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\EligibleCandidate;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdminSettingsAndRuntimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_fetch_settings(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);

        $this->getJson('/api/admin/settings')
            ->assertOk()
            ->assertJsonPath('application_window_enabled', false)
            ->assertJsonPath('candidate_verification_enabled', true)
            ->assertJsonPath('import_enabled', true)
            ->assertJsonPath('max_file_size_mb', 5);
    }

    public function test_admin_can_update_settings(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);

        $response = $this->putJson('/api/admin/settings', [
            'application_window_enabled' => true,
            'application_start_at' => '2026-04-01 08:00:00',
            'application_end_at' => '2026-04-30 18:00:00',
            'max_file_size_mb' => 8,
            'allowed_mime_types' => ['application/pdf', 'image/png'],
            'candidate_verification_enabled' => true,
            'import_enabled' => false,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('application_window_enabled', true)
            ->assertJsonPath('max_file_size_mb', 8)
            ->assertJsonPath('allowed_mime_types.0', 'application/pdf')
            ->assertJsonPath('import_enabled', false);

        $this->assertDatabaseHas('settings', [
            'key' => 'application_window_enabled',
            'updated_by' => $admin->id,
        ]);
    }

    public function test_unauthorized_users_cannot_access_settings(): void
    {
        $this->getJson('/api/admin/settings')->assertUnauthorized();
        $this->putJson('/api/admin/settings', [
            'import_enabled' => false,
        ])->assertUnauthorized();
    }

    public function test_candidate_verification_is_blocked_when_disabled(): void
    {
        $this->storeSetting('candidate_verification_enabled', false);

        EligibleCandidate::query()->create([
            'passport_number' => 'block-pass',
            'dossier_number' => 'block-dos',
            'birth_date' => '1990-01-01',
            'category' => 'professors',
            'is_active' => true,
            'imported_at' => now(),
        ]);

        $this->postJson('/api/verify-candidate', [
            'passport_number' => 'block-pass',
            'dossier_number' => 'block-dos',
            'birth_date' => '1990-01-01',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['settings']);
    }

    public function test_application_submission_is_blocked_outside_allowed_window(): void
    {
        $this->storeSetting('application_window_enabled', true);
        $this->storeSetting('application_start_at', now()->subDays(10)->toDateTimeString());
        $this->storeSetting('application_end_at', now()->subDay()->toDateTimeString());

        [$candidate, $token] = $this->verifiedCandidate();

        $this->withToken($token)->postJson('/api/applications', [
            'destination_type' => 'general',
            'destination_label' => 'Closed Window University',
            'proposed_date' => now()->addWeek()->toDateString(),
            'duration_days' => 5,
            'is_first_training' => true,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['settings']);

        $this->assertDatabaseMissing('applications', [
            'eligible_candidate_id' => $candidate->id,
        ]);
    }

    public function test_import_is_blocked_when_disabled(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);
        $this->storeSetting('import_enabled', false, $admin->id);

        $file = $this->makeExcelUpload([
            ['passport_number', 'dossier_number', 'birth_date', 'category'],
            ['AA1234', 'DOS-1', '1990-01-01', 'professors'],
        ]);

        $this->postJson('/api/admin/import-candidates', [
            'file' => $file,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['settings']);
    }

    public function test_logout_revokes_current_token(): void
    {
        $admin = $this->createAdmin();
        $loginResponse = $this->postJson('/api/login', [
            'username' => $admin->username,
            'password' => 'secret123',
        ])->assertOk();

        $token = $loginResponse->json('access_token');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout successful.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_revoked_token_cannot_access_admin_endpoints(): void
    {
        $admin = $this->createAdmin();
        $loginResponse = $this->postJson('/api/login', [
            'username' => $admin->username,
            'password' => 'secret123',
        ])->assertOk();

        $token = $loginResponse->json('access_token');

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        app('auth')->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/admin/settings')
            ->assertUnauthorized();
    }

    public function test_audit_logs_are_created_for_settings_update_and_logout(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);

        $this->putJson('/api/admin/settings', [
            'import_enabled' => false,
        ])->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'settings.updated',
            'entity_type' => Setting::class,
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'username' => $admin->username,
            'password' => 'secret123',
        ])->assertOk();

        $token = $loginResponse->json('access_token');

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'admin.logout',
            'entity_type' => User::class,
            'entity_id' => $admin->id,
        ]);
    }

    private function createAdmin(): User
    {
        return User::query()->create([
            'username' => fake()->unique()->userName(),
            'name' => 'Settings Admin',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'secret123',
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);
    }

    private function storeSetting(string $key, mixed $value, ?int $updatedBy = null): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value_json' => ['value' => $value],
                'updated_by' => $updatedBy,
            ],
        );
    }

    private function verifiedCandidate(): array
    {
        $candidate = EligibleCandidate::query()->create([
            'passport_number' => 'settings-pass',
            'dossier_number' => 'settings-dos',
            'birth_date' => '1991-01-01',
            'first_name_fr' => 'Settings',
            'last_name_fr' => 'Candidate',
            'category' => 'assistants',
            'is_active' => true,
            'imported_at' => now(),
        ]);

        $response = $this->postJson('/api/verify-candidate', [
            'passport_number' => $candidate->passport_number,
            'dossier_number' => $candidate->dossier_number,
            'birth_date' => $candidate->birth_date->toDateString(),
        ])->assertOk();

        return [$candidate, $response->json('access_token')];
    }

    private function makeExcelUpload(array $rows, string $originalName = 'settings-import.xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                $sheet->setCellValue(chr(65 + $columnIndex).($rowIndex + 1), $value);
            }
        }

        $basePath = tempnam(sys_get_temp_dir(), 'xlsx');
        $path = $basePath.'.xlsx';
        rename($basePath, $path);

        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile(
            $path,
            $originalName,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }
}
