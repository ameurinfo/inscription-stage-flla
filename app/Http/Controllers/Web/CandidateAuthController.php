<?php

namespace App\Http\Controllers\Web;

use App\Services\CandidatePortalAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CandidateAuthController
{
    public function __construct(private readonly CandidatePortalAccessService $candidatePortalAccessService) {}

    public function destroy(Request $request): RedirectResponse
    {
        $this->candidatePortalAccessService->clear($request);

        return redirect()->route('candidate.verify')->with('status', 'تم إنهاء جلسة المترشح بنجاح.');
    }
}