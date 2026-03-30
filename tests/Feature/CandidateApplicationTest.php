<?php

namespace Tests\Feature;

use App\Models\EligibleCandidate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CandidateApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_candidate_can_submit_and_retrieve_application(): void
    {
        $candidate = EligibleCandidate::query()->create([
            'passport_number' => 'xy9988',
            'dossier_number' => 'd-500',
            'birth_date' => '1988-01-15',
            'first_name_fr' => 'Sara',
            'last_name_fr' => 'Doe',
            'category' => 'assistants',
            'is_active' => true,
            'imported_at' => now(),
        ]);

        $verifyResponse = $this->postJson('/api/verify-candidate', [
            'passport_number' => 'xy9988',
            'dossier_number' => 'd-500',
            'birth_date' => '1988-01-15',
        ])->assertOk();

        $token = $verifyResponse->json('access_token');

        $this->withToken($token)->postJson('/api/applications', [
            'destination_type' => 'general',
            'destination_label' => 'Paris University',
            'proposed_date' => now()->addWeek()->toDateString(),
            'duration_days' => 10,
            'is_first_training' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('candidate.id', $candidate->id)
            ->assertJsonPath('category', 'assistants');

        $this->assertDatabaseHas('applications', [
            'eligible_candidate_id' => $candidate->id,
            'category' => 'assistants',
            'status' => 'submitted',
        ]);

        $this->withToken($token)
            ->getJson('/api/applications/XY9988')
            ->assertOk()
            ->assertJsonPath('candidate.passport_number', 'xy9988');
    }
}
