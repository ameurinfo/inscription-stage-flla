<?php

namespace Tests\Feature;

use App\Enums\CandidateCategory;
use App\Enums\UserRole;
use App\Livewire\Admin\Applications\ShowPage;
use App\Livewire\Admin\ImportPage;
use App\Livewire\Admin\SettingsPage;
use App\Models\Application;
use App\Models\EligibleCandidate;
use App\Models\ScoreRule;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdminWebUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_loads(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('name="username"', false)
            ->assertSee('name="password"', false)
            ->assertSee('action="'.route('admin.login.store').'"', false);
    }

    public function test_admin_can_log_in_through_web_ui(): void
    {
        $admin = $this->createAdmin();

        $this->post('/admin/login', [
            'username' => $admin->username,
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_admin_can_navigate_to_dashboard(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin, 'web')
            ->get('/admin')
            ->assertOk()
            ->assertSee('wire:name="admin.dashboard-page"', false)
            ->assertSee('MOBILITY PLATFORM');
    }

    public function test_admin_can_open_applications_list(): void
    {
        $admin = $this->createAdmin();
        $application = $this->makeApplication();

        $this->actingAs($admin, 'web')
            ->get('/admin/applications')
            ->assertOk()
            ->assertSee('wire:name="admin.applications.index-page"', false)
            ->assertSee($application->eligibleCandidate->passport_number);
    }

    public function test_admin_can_open_application_review_page(): void
    {
        $admin = $this->createAdmin();
        $application = $this->makeApplication();

        $this->actingAs($admin, 'web')
            ->get(route('admin.applications.show', $application))
            ->assertOk()
            ->assertSee('wire:name="admin.applications.show-page"', false)
            ->assertSee($application->eligibleCandidate->passport_number);
    }

    public function test_admin_scoring_interaction_works_at_component_level(): void
    {
        $admin = $this->createAdmin();
        $application = $this->makeApplication();
        $rule = ScoreRule::query()->create([
            'category' => $application->category,
            'code' => 'ui-scoring-rule',
            'label' => 'Publication UI Rule',
            'input_type' => 'number',
            'points' => 5,
            'max_count' => 10,
            'requires_file' => false,
            'metadata_json' => [],
            'display_order' => 1,
            'is_active' => true,
        ]);

        Livewire::actingAs($admin, 'web')
            ->test(ShowPage::class, ['application' => $application])
            ->set('score_rule_id', $rule->id)
            ->set('input_value', '2')
            ->set('note', 'Reviewed in UI test')
            ->set('admin_extra_points', '1.50')
            ->call('saveScore')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('application_scores', [
            'application_id' => $application->id,
            'score_rule_id' => $rule->id,
            'input_value' => '2',
        ]);

        $this->assertDatabaseHas('application_score_totals', [
            'application_id' => $application->id,
            'admin_extra_points' => 1.5,
        ]);
    }

    public function test_import_page_confirmation_flow_works(): void
    {
        $admin = $this->createAdmin();
        $file = $this->makeExcelUpload([
            ['passport_number', 'dossier_number', 'birth_date', 'category', 'first_name_fr'],
            ['AA1000', 'DOS-1000', '1991-01-01', 'assistants', 'Amina'],
        ]);

        $this->actingAs($admin, 'web')
            ->get('/admin/import')
            ->assertOk()
            ->assertSee('confirmImport = true', false)
            ->assertSee('wire:target="importCandidates"', false);

        Livewire::actingAs($admin, 'web')
            ->test(ImportPage::class)
            ->set('file', $file)
            ->call('importCandidates')
            ->assertSet('importResult.rows', 1)
            ->assertSet('feedbackType', 'success')
            ->assertSee('تم تنفيذ عملية الاستيراد')
            ->assertSee('عدد السجلات الجديدة');

        $this->assertDatabaseHas('eligible_candidates', [
            'passport_number' => 'aa1000',
            'dossier_number' => 'dos-1000',
        ]);
    }

    public function test_settings_update_flow_works(): void
    {
        $admin = $this->createAdmin();

        Livewire::actingAs($admin, 'web')
            ->test(SettingsPage::class)
            ->set('application_window_enabled', true)
            ->set('application_start_at', now()->addDay()->format('Y-m-d\TH:i'))
            ->set('application_end_at', now()->addDays(3)->format('Y-m-d\TH:i'))
            ->set('max_file_size_mb', 8)
            ->set('allowed_mime_types', "application/pdf\nimage/png")
            ->set('candidate_verification_enabled', true)
            ->set('import_enabled', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(8, data_get(Setting::query()->where('key', 'max_file_size_mb')->first()?->value_json, 'value'));
        $this->assertFalse((bool) data_get(Setting::query()->where('key', 'import_enabled')->first()?->value_json, 'value'));
    }

    public function test_unauthorized_admin_pages_redirect_correctly(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/applications')->assertRedirect(route('admin.login'));
        $this->get('/admin/settings')->assertRedirect(route('admin.login'));
    }

    private function createAdmin(): User
    {
        return User::query()->create([
            'username' => 'admin-web',
            'name' => 'Web Admin',
            'email' => 'admin-web@example.com',
            'password' => 'secret123',
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);
    }

    private function makeApplication(): Application
    {
        $candidate = EligibleCandidate::query()->create([
            'passport_number' => 'web-pass-1',
            'dossier_number' => 'web-dos-1',
            'birth_date' => '1990-04-12',
            'first_name_ar' => 'Sara',
            'last_name_ar' => 'Benyoussef',
            'first_name_fr' => 'Sara',
            'last_name_fr' => 'Benyoussef',
            'phone' => '0555000000',
            'category' => CandidateCategory::Professors->value,
            'faculty' => 'Faculty of Letters',
            'grade' => 'Professor',
            'address' => 'Oran',
            'is_active' => true,
            'imported_at' => now(),
        ]);

        return Application::query()->create([
            'eligible_candidate_id' => $candidate->id,
            'category' => $candidate->category,
            'destination_type' => 'general',
            'destination_label' => 'Paris University',
            'proposed_date' => now()->addDays(14)->toDateString(),
            'duration_days' => 10,
            'is_first_training' => true,
            'status' => 'submitted',
            'submitted_at' => now(),
        ])->load('eligibleCandidate');
    }

    private function makeExcelUpload(array $rows, string $originalName = 'admin-web-import.xlsx'): UploadedFile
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

        return UploadedFile::fake()->createWithContent(
            $originalName,
            file_get_contents($path),
        );
    }
}