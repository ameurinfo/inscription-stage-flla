<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\EligibleCandidate;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CandidateFileUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_file_upload_succeeds(): void
    {
        Storage::fake('applications');

        [$candidate, $application, $token] = $this->verifiedCandidateApplication();
        $file = UploadedFile::fake()->create('document.pdf', 200, 'application/pdf');

        $response = $this->withToken($token)->postJson("/api/applications/{$application->id}/files", [
            'file_type' => 'passport_copy',
            'file' => $file,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.file_type', 'passport_copy')
            ->assertJsonPath('data.uploaded_by_type', 'candidate');

        $record = $application->files()->first();
        $this->assertNotNull($record);
        $this->assertSame($application->id, $record->application_id);
    }

    public function test_invalid_mime_type_is_rejected(): void
    {
        Storage::fake('applications');

        [, $application, $token] = $this->verifiedCandidateApplication();
        $file = UploadedFile::fake()->create('notes.txt', 10, 'text/plain');

        $this->withToken($token)->postJson("/api/applications/{$application->id}/files", [
            'file_type' => 'notes',
            'file' => $file,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_oversized_file_is_rejected(): void
    {
        Storage::fake('applications');

        Setting::query()->updateOrCreate(
            ['key' => 'max_file_size_mb'],
            ['value_json' => ['value' => 1]],
        );

        [, $application, $token] = $this->verifiedCandidateApplication();
        $file = UploadedFile::fake()->create('large.pdf', 2048, 'application/pdf');

        $this->withToken($token)->postJson("/api/applications/{$application->id}/files", [
            'file_type' => 'supporting_doc',
            'file' => $file,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_file_is_stored_correctly_in_storage(): void
    {
        Storage::fake('applications');

        [, $application, $token] = $this->verifiedCandidateApplication();
        $file = UploadedFile::fake()->create('evidence.pdf', 100, 'application/pdf');

        $this->withToken($token)->postJson("/api/applications/{$application->id}/files", [
            'file_type' => 'evidence',
            'file' => $file,
        ])->assertCreated();

        $record = $application->files()->firstOrFail();
        Storage::disk('applications')->assertExists($record->storage_path);
    }

    public function test_unauthorized_upload_is_rejected(): void
    {
        Storage::fake('applications');

        [, $application] = $this->verifiedCandidateApplication();
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $this->postJson("/api/applications/{$application->id}/files", [
            'file_type' => 'passport_copy',
            'file' => $file,
        ])->assertUnauthorized();
    }

    public function test_file_is_linked_to_the_correct_application(): void
    {
        Storage::fake('applications');

        [$candidate, $application, $token] = $this->verifiedCandidateApplication();
        $otherApplication = $this->makeApplication($candidate->category, 'other-passport', 'other-dossier');
        $file = UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf');

        $this->withToken($token)->postJson("/api/applications/{$application->id}/files", [
            'file_type' => 'passport_copy',
            'file' => $file,
        ])->assertCreated();

        $this->assertDatabaseHas('application_files', [
            'application_id' => $application->id,
            'file_type' => 'passport_copy',
        ]);

        $this->assertDatabaseMissing('application_files', [
            'application_id' => $otherApplication->id,
            'file_type' => 'passport_copy',
        ]);
    }

    private function verifiedCandidateApplication(): array
    {
        $candidate = EligibleCandidate::query()->create([
            'passport_number' => 'cand-pass',
            'dossier_number' => 'cand-dos',
            'birth_date' => '1990-01-01',
            'first_name_fr' => 'Candidate',
            'last_name_fr' => 'User',
            'category' => 'assistants',
            'is_active' => true,
            'imported_at' => now(),
        ]);

        $application = Application::query()->create([
            'eligible_candidate_id' => $candidate->id,
            'category' => $candidate->category,
            'destination_type' => 'general',
            'destination_label' => 'Partner University',
            'proposed_date' => now()->addWeek()->toDateString(),
            'duration_days' => 7,
            'is_first_training' => true,
            'status' => ApplicationStatus::Submitted->value,
            'submitted_at' => now(),
        ]);

        $verifyResponse = $this->postJson('/api/verify-candidate', [
            'passport_number' => $candidate->passport_number,
            'dossier_number' => $candidate->dossier_number,
            'birth_date' => $candidate->birth_date->toDateString(),
        ])->assertOk();

        return [$candidate, $application, $verifyResponse->json('access_token')];
    }

    private function makeApplication(string $category, string $passport, string $dossier): Application
    {
        $candidate = EligibleCandidate::query()->create([
            'passport_number' => $passport,
            'dossier_number' => $dossier,
            'birth_date' => '1991-01-01',
            'first_name_fr' => 'Other',
            'last_name_fr' => 'Candidate',
            'category' => $category,
            'is_active' => true,
            'imported_at' => now(),
        ]);

        return Application::query()->create([
            'eligible_candidate_id' => $candidate->id,
            'category' => $category,
            'destination_type' => 'general',
            'destination_label' => 'Other Partner',
            'proposed_date' => now()->addDays(10)->toDateString(),
            'duration_days' => 5,
            'is_first_training' => false,
            'status' => ApplicationStatus::Submitted->value,
            'submitted_at' => now(),
        ]);
    }
}
