<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\EligibleCandidate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdminImportCandidatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_import_of_valid_excel_file(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);

        $file = $this->makeExcelUpload([
            ['passport_number', 'dossier_number', 'birth_date', 'category', 'first_name_fr', 'last_name_fr'],
            ['AA1234', 'DOS-1', '1990-01-01', 'professors', 'Amina', 'Belaid'],
            ['BB5678', 'DOS-2', '1992-02-02', 'assistants', 'Samir', 'Khaled'],
        ]);

        $response = $this->postJson('/api/admin/import-candidates', [
            'file' => $file,
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.rows', 2);

        $this->assertDatabaseHas('eligible_candidates', [
            'passport_number' => 'aa1234',
            'dossier_number' => 'dos-1',
            'category' => 'professors',
            'first_name_fr' => 'Amina',
        ]);

        $this->assertDatabaseHas('eligible_candidates', [
            'passport_number' => 'bb5678',
            'dossier_number' => 'dos-2',
            'category' => 'assistants',
        ]);
    }

    public function test_import_accepts_supported_header_aliases_from_existing_excel_files(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);

        $file = $this->makeExcelUpload([
            ['passport', 'dossier', 'name_ar', 'last_ar', 'name_fr', 'last_fr', 'phone', 'category', 'grade', 'date_naissance', 'faculte', 'adresse'],
            ['PA7788', 'DOS-7788', 'ط£ظ…ظٹظ†', 'ط¨ظ† ط³ط§ظ„ظ…', 'Amine', 'Ben Salem', '0555001122', 'professors', 'MCA', '1987-03-15', 'Facultأ© des lettres', 'Oran'],
        ], 'existing-format.xlsx');

        $this->postJson('/api/admin/import-candidates', [
            'file' => $file,
        ])
            ->assertOk()
            ->assertJsonPath('data.rows', 1)
            ->assertJsonPath('data.inserted_count', 1);

        $this->assertDatabaseHas('eligible_candidates', [
            'passport_number' => 'pa7788',
            'dossier_number' => 'dos-7788',
            'birth_date' => '1987-03-15 00:00:00',
            'first_name_ar' => 'ط£ظ…ظٹظ†',
            'last_name_ar' => 'ط¨ظ† ط³ط§ظ„ظ…',
            'first_name_fr' => 'Amine',
            'last_name_fr' => 'Ben Salem',
            'faculty' => 'Facultأ© des lettres',
            'address' => 'Oran',
        ]);
    }

    public function test_invalid_file_format_is_rejected(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);

        $file = UploadedFile::fake()->create('candidates.csv', 10, 'text/csv');

        $this->postJson('/api/admin/import-candidates', [
            'file' => $file,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_missing_required_columns_are_rejected(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);

        $file = $this->makeExcelUpload([
            ['dossier_number', 'birth_date', 'category'],
            ['DOS-1', '1990-01-01', 'professors'],
        ]);

        $this->postJson('/api/admin/import-candidates', [
            'file' => $file,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_duplicate_records_are_upserted_correctly(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);

        $initialFile = $this->makeExcelUpload([
            ['passport_number', 'dossier_number', 'birth_date', 'category', 'first_name_fr'],
            ['CC9999', 'DOS-9', '1989-09-09', 'admins', 'Old Name'],
        ], 'initial.xlsx');

        $updatedFile = $this->makeExcelUpload([
            ['passport_number', 'dossier_number', 'birth_date', 'category', 'first_name_fr'],
            ['CC9999', 'DOS-9', '1989-09-09', 'admins', 'Updated Name'],
        ], 'updated.xlsx');

        $this->postJson('/api/admin/import-candidates', ['file' => $initialFile])->assertOk();
        $this->postJson('/api/admin/import-candidates', ['file' => $updatedFile])->assertOk();

        $this->assertSame(1, EligibleCandidate::query()->count());
        $this->assertDatabaseHas('eligible_candidates', [
            'passport_number' => 'cc9999',
            'first_name_fr' => 'Updated Name',
        ]);
    }

    public function test_category_validation_is_enforced(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);

        $file = $this->makeExcelUpload([
            ['passport_number', 'dossier_number', 'birth_date', 'category'],
            ['DD1234', 'DOS-5', '1993-05-05', 'students'],
        ]);

        $this->postJson('/api/admin/import-candidates', [
            'file' => $file,
        ])
            ->assertUnprocessable();
    }

    public function test_import_creates_audit_log_entry(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin, ['admin']);

        $file = $this->makeExcelUpload([
            ['passport_number', 'dossier_number', 'birth_date', 'category'],
            ['EE1234', 'DOS-6', '1994-06-06', 'professors'],
        ]);

        $this->postJson('/api/admin/import-candidates', [
            'file' => $file,
        ])->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'eligible_candidates.imported',
            'entity_type' => EligibleCandidate::class,
        ]);
    }

    private function createAdmin(): User
    {
        return User::query()->create([
            'username' => 'admin-import',
            'name' => 'Import Admin',
            'email' => 'admin-import@example.com',
            'password' => 'secret123',
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);
    }

    private function makeExcelUpload(array $rows, string $originalName = 'candidates.xlsx'): UploadedFile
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
