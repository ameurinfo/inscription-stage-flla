<?php

namespace App\Http\Middleware;

use App\Services\CandidatePortalAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCandidateWebVerified
{
    public function __construct(private readonly CandidatePortalAccessService $candidatePortalAccessService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $candidate = $this->candidatePortalAccessService->currentCandidate($request);
        $accessData = $this->candidatePortalAccessService->currentAccessData($request);

        if (! $candidate || ! $accessData) {
            return redirect()->route('candidate.verify')->withErrors([
                'verification' => 'انتهت جلسة التحقق أو لم يتم التعرف على المترشح. يرجى إعادة التحقق من جديد.',
            ]);
        }

        $request->attributes->set('eligibleCandidate', $candidate);
        $request->attributes->set('candidateAccessData', $accessData);

        return $next($request);
    }
}