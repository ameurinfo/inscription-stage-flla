<?php

namespace App\Services;

use App\Models\EligibleCandidate;
use App\Support\CandidateAccessData;
use Illuminate\Http\Request;

class CandidatePortalAccessService
{
    private const SESSION_TOKEN_KEY = 'candidate_portal.access_token';

    public function __construct(private readonly CandidateVerificationService $verificationService) {}

    public function store(Request $request, CandidateAccessData $accessData): void
    {
        $request->session()->put(self::SESSION_TOKEN_KEY, $accessData->token);
        $request->session()->regenerate();
    }

    public function clear(Request $request): void
    {
        $request->session()->forget(self::SESSION_TOKEN_KEY);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function currentAccessData(Request $request): ?CandidateAccessData
    {
        $token = (string) $request->session()->get(self::SESSION_TOKEN_KEY, '');

        if ($token === '') {
            return null;
        }

        return $this->verificationService->getAccessData($token);
    }

    public function currentCandidate(Request $request): ?EligibleCandidate
    {
        $accessData = $this->currentAccessData($request);

        if (! $accessData) {
            return null;
        }

        return EligibleCandidate::query()
            ->whereKey($accessData->eligibleCandidateId)
            ->where('is_active', true)
            ->first();
    }
}