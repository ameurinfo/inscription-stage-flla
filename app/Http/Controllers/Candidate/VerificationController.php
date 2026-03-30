<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\VerifyCandidateRequest;
use App\Http\Resources\Candidate\CandidateVerificationResource;
use App\Services\CandidateVerificationService;

class VerificationController extends Controller
{
    public function __construct(private readonly CandidateVerificationService $verificationService) {}

    public function store(VerifyCandidateRequest $request): CandidateVerificationResource
    {
        $result = $this->verificationService->verify($request->validated(), $request);

        return new CandidateVerificationResource($result['candidate'], $result['access_data']);
    }
}
