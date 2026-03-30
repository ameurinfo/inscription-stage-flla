<?php

namespace App\Http\Controllers\Candidate;

use App\Http\Controllers\Controller;
use App\Http\Requests\Candidate\StoreApplicationRequest;
use App\Http\Requests\Candidate\UploadApplicationFileRequest;
use App\Http\Resources\Candidate\ApplicationFileResource;
use App\Http\Resources\Candidate\ApplicationResource;
use App\Models\Application;
use App\Models\EligibleCandidate;
use App\Services\ApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function __construct(private readonly ApplicationService $applicationService) {}

    public function store(StoreApplicationRequest $request): ApplicationResource
    {
        /** @var EligibleCandidate $candidate */
        $candidate = $request->attributes->get('eligibleCandidate');

        return new ApplicationResource(
            $this->applicationService->submitForCandidate($candidate, $request->validated(), $request)
        );
    }

    public function show(Request $request, string $passport): ApplicationResource
    {
        /** @var EligibleCandidate $candidate */
        $candidate = $request->attributes->get('eligibleCandidate');

        return new ApplicationResource($this->applicationService->getByPassport($candidate, $passport));
    }

    public function upload(UploadApplicationFileRequest $request, Application $application): JsonResponse
    {
        /** @var EligibleCandidate $candidate */
        $candidate = $request->attributes->get('eligibleCandidate');
        $this->applicationService->assertCandidateOwnsApplication($candidate, $application);

        $file = $this->applicationService->uploadFile(
            $application,
            $request->file('file'),
            $request->validated()['file_type'],
            'candidate',
            $request,
        );

        return response()->json([
            'message' => 'File uploaded successfully.',
            'data' => new ApplicationFileResource($file),
        ], 201);
    }
}
