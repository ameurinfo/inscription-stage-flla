<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCandidatesRequest;
use App\Services\CandidateImportService;
use Illuminate\Http\JsonResponse;

class CandidateImportController extends Controller
{
    public function __construct(private readonly CandidateImportService $importService) {}

    public function store(ImportCandidatesRequest $request): JsonResponse
    {
        $result = $this->importService->import($request->file('file'), $request->user(), $request);

        return response()->json([
            'message' => 'Candidates imported successfully.',
            'data' => $result,
        ]);
    }
}
