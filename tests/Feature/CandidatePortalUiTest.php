<?php

namespace Tests\Feature;

use App\Enums\CandidateCategory;
use App\Models\EligibleCandidate;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CandidatePortalUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_verification_page_loads_correctly(): void
    {
        $this->get('/candidate')
            ->assertOk()
            ->assertSee($this->ar('\u0628\u0648\u0627\u0628\u0629 \u0627\u0644\u0645\u062a\u0631\u0634\u062d'))
            ->assertSee($this->ar('\u0631\u0642\u0645 \u062c\u0648\u0627\u0632 \u0627\u0644\u0633\u0641\u0631'))
            ->assertSee('wire:submit="verifyCandidate"', false);
    }

    public function test_valid_candidate_verification_succeeds(): void
    {
        $candidate = $this->createCandidate();

        $this->postJson('/api/verify-candidate', [
            'passport_number' => $candidate->passport_number,
            'dossier_number' => $candidate->dossier_number,
            'birth_date' => $candidate->birth_date->toDateString(),
        ])
            ->assertOk()
            ->assertJsonPath('candidate.passport_number', $candidate->passport_number)
            ->assertJsonStructure(['access_token', 'candidate']);
    }

    public function test_invalid_verification_shows_generic_error_without_revealing_details(): void
    {
        $this->createCandidate();

        $this->postJson('/api/verify-candidate', [
            'passport_number' => 'wrong-passport',
            'dossier_number' => 'wrong-dossier',
            'birth_date' => '1999-01-01',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['credentials'])
            ->assertJsonPath('errors.credentials.0', 'Invalid credentials');
    }

    public function test_candidate_verification_component_sets_clear_error_message_on_failed_login(): void
    {
        $this->createCandidate();

        $component = app(\App\Livewire\Candidate\VerifyPage::class);
        $component->passport_number = 'wrong-passport';
        $component->dossier_number = 'wrong-dossier';
        $component->birth_date = '1999-01-01';

        $component->verifyCandidate(
            app(\App\Services\CandidateVerificationService::class),
            app(\App\Services\CandidatePortalAccessService::class),
        );

        $this->assertSame('error', $component->feedbackType);
        $this->assertSame($this->ar('\u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u062a\u062d\u0642\u0642 \u063a\u064a\u0631 \u0635\u062d\u064a\u062d\u0629.'), $component->feedbackMessage);
    }
    public function test_verified_candidate_can_access_the_portal_page(): void
    {
        $candidate = $this->createCandidate();
        $token = $this->verifyCandidateAndGetToken($candidate);

        $this->withSession([
            'candidate_portal.access_token' => $token,
        ])->get('/candidate/portal')
            ->assertOk()
            ->assertSee($this->ar('\u0628\u064a\u0627\u0646\u0627\u062a \u0627\u0644\u0645\u062a\u0631\u0634\u062d'))
            ->assertSee($this->ar('\u0627\u0633\u062a\u0645\u0627\u0631\u0629 \u0627\u0644\u0637\u0644\u0628'));
    }

    public function test_unverified_candidate_cannot_access_the_portal_page(): void
    {
        $this->get('/candidate/portal')
            ->assertRedirect(route('candidate.verify'));
    }

    public function test_candidate_can_save_and_update_application_data_and_see_it_in_portal(): void
    {
        $candidate = $this->createCandidate();
        $token = $this->verifyCandidateAndGetToken($candidate);

        $this->withToken($token)->postJson('/api/applications', [
            'destination_type' => 'general',
            'destination_label' => 'University of Tunis',
            'proposed_date' => now()->addDays(10)->toDateString(),
            'duration_days' => 15,
            'is_first_training' => true,
        ])->assertCreated();

        $this->withToken($token)->postJson('/api/applications', [
            'destination_type' => 'anglo',
            'destination_label' => 'London School',
            'proposed_date' => now()->addDays(20)->toDateString(),
            'duration_days' => 21,
            'is_first_training' => false,
        ])->assertOk();

        $this->assertDatabaseHas('applications', [
            'eligible_candidate_id' => $candidate->id,
            'destination_type' => 'anglo',
            'destination_label' => 'London School',
            'duration_days' => 21,
        ]);

        $this->withSession([
            'candidate_portal.access_token' => $token,
        ])->get('/candidate/portal')
            ->assertOk()
            ->assertSee('London School')
            ->assertDontSee('University of Tunis');
    }

    public function test_candidate_file_upload_interaction_works_and_is_visible_in_portal(): void
    {
        Storage::fake('applications');

        $candidate = $this->createCandidate();
        $token = $this->verifyCandidateAndGetToken($candidate);

        $this->withToken($token)->postJson('/api/applications', [
            'destination_type' => 'general',
            'destination_label' => 'University of Rabat',
            'proposed_date' => now()->addDays(7)->toDateString(),
            'duration_days' => 12,
            'is_first_training' => true,
        ])->assertCreated();

        $applicationId = $candidate->application()->value('id');

        $this->withToken($token)->postJson('/api/applications/'.$applicationId.'/files', [
            'file_type' => 'Invitation Letter',
            'file' => UploadedFile::fake()->create('invitation.pdf', 200, 'application/pdf'),
        ])->assertCreated();

        $this->withSession([
            'candidate_portal.access_token' => $token,
        ])->get('/candidate/portal')
            ->assertOk()
            ->assertSee('Invitation Letter')
            ->assertSee('invitation.pdf');
    }

    public function test_candidate_portal_reflects_runtime_restriction_messages_when_relevant(): void
    {
        $candidate = $this->createCandidate();
        $token = $this->verifyCandidateAndGetToken($candidate);

        Setting::query()->updateOrCreate(
            ['key' => 'application_window_enabled'],
            ['value_json' => ['value' => true], 'updated_by' => null],
        );
        Setting::query()->updateOrCreate(
            ['key' => 'application_start_at'],
            ['value_json' => ['value' => now()->addDays(2)->toDateTimeString()], 'updated_by' => null],
        );
        Setting::query()->updateOrCreate(
            ['key' => 'application_end_at'],
            ['value_json' => ['value' => now()->addDays(10)->toDateTimeString()], 'updated_by' => null],
        );

        $this->withSession([
            'candidate_portal.access_token' => $token,
        ])->get('/candidate/portal')
            ->assertOk()
            ->assertSee($this->ar('\u0641\u062a\u0631\u0629 \u0627\u0633\u062a\u0642\u0628\u0627\u0644 \u0627\u0644\u0637\u0644\u0628\u0627\u062a'))
            ->assertSee($this->ar('\u0644\u0645 \u064a\u062a\u0645 \u0641\u062a\u062d \u0641\u062a\u0631\u0629 \u0627\u0633\u062a\u0642\u0628\u0627\u0644 \u0627\u0644\u0637\u0644\u0628\u0627\u062a \u0628\u0639\u062f.'));
    }

    public function test_candidate_identity_and_category_remain_read_only_in_ui(): void
    {
        $candidate = $this->createCandidate(category: CandidateCategory::Professors->value);
        $token = $this->verifyCandidateAndGetToken($candidate);

        $this->withSession([
            'candidate_portal.access_token' => $token,
        ])->get('/candidate/portal')
            ->assertOk()
            ->assertSee($this->ar('\u0627\u0644\u0641\u0626\u0629 \u0627\u0644\u0631\u0633\u0645\u064a\u0629'))
            ->assertSee($this->ar('\u0623\u0633\u0627\u062a\u0630\u0629'))
            ->assertDontSee('wire:model.defer="passport_number"', false)
            ->assertDontSee('wire:model.defer="dossier_number"', false)
            ->assertDontSee('wire:model.defer="category"', false);
    }

    private function createCandidate(string $category = CandidateCategory::Assistants->value): EligibleCandidate
    {
        return EligibleCandidate::query()->create([
            'passport_number' => Str::lower(Str::random(2)).'12345',
            'dossier_number' => Str::lower(Str::random(3)).'-001',
            'birth_date' => '1990-05-10',
            'first_name_ar' => 'Amine',
            'last_name_ar' => 'Belkheir',
            'first_name_fr' => 'Amine',
            'last_name_fr' => 'Belkheir',
            'phone' => '0550123456',
            'category' => $category,
            'faculty' => 'Faculty of Science',
            'grade' => 'Maitre Assistant',
            'address' => 'Algiers',
            'is_active' => true,
            'imported_at' => now(),
        ]);
    }

    private function verifyCandidateAndGetToken(EligibleCandidate $candidate): string
    {
        $response = $this->postJson('/api/verify-candidate', [
            'passport_number' => $candidate->passport_number,
            'dossier_number' => $candidate->dossier_number,
            'birth_date' => $candidate->birth_date->toDateString(),
        ])->assertOk();

        return (string) data_get($response->json(), 'access_token');
    }

    private function ar(string $escaped): string
    {
        return json_decode('"'.$escaped.'"', true, 512, JSON_THROW_ON_ERROR);
    }
}