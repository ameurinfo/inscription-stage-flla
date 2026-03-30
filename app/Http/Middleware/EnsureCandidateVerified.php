<?php

namespace App\Http\Middleware;

use App\Models\EligibleCandidate;
use App\Services\CandidateVerificationService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCandidateVerified
{
    public function __construct(private readonly CandidateVerificationService $verificationService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?: $request->header('X-Candidate-Token');

        if (! $token) {
            return new JsonResponse([
                'message' => 'Unauthorized.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $accessData = $this->verificationService->getAccessData($token);

        if (! $accessData) {
            return new JsonResponse([
                'message' => 'Unauthorized.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $candidate = EligibleCandidate::query()
            ->whereKey($accessData->eligibleCandidateId)
            ->where('is_active', true)
            ->first();

        if (! $candidate) {
            return new JsonResponse([
                'message' => 'Unauthorized.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $request->attributes->set('eligibleCandidate', $candidate);
        $request->attributes->set('candidateAccessData', $accessData);

        return $next($request);
    }
}
