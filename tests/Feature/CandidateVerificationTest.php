<?php

namespace Tests\Feature;

use App\Models\EligibleCandidate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_verify_using_whitelisted_credentials(): void
    {
        EligibleCandidate::query()->create([
            'passport_number' => 'ab12345',
            'dossier_number' => 'dos-100',
            'birth_date' => '1990-05-10',
            'first_name_fr' => 'Ali',
            'last_name_fr' => 'Ben',
            'category' => 'professors',
            'is_active' => true,
            'imported_at' => now(),
        ]);

        $response = $this->postJson('/api/verify-candidate', [
            'passport_number' => ' AB12345 ',
            'dossier_number' => 'DOS-100',
            'birth_date' => '1990-05-10',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('candidate.passport_number', 'ab12345')
            ->assertJsonStructure(['access_token', 'candidate']);
    }

    public function test_candidate_verification_returns_generic_error_for_invalid_credentials(): void
    {
        $response = $this->postJson('/api/verify-candidate', [
            'passport_number' => 'nope',
            'dossier_number' => 'bad',
            'birth_date' => '1990-05-10',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['credentials']);

        $this->assertSame('Invalid credentials', data_get($response->json(), 'errors.credentials.0'));
    }
}
