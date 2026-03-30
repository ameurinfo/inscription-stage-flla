<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListApplicationsRequest;
use App\Http\Requests\Admin\ScoreApplicationRequest;
use App\Http\Requests\Admin\UpdateApplicationStatusRequest;
use App\Http\Resources\Admin\AdminApplicationResource;
use App\Models\Application;
use App\Services\AdminApplicationService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApplicationController extends Controller
{
    public function __construct(private readonly AdminApplicationService $applicationService) {}

    public function index(ListApplicationsRequest $request): AnonymousResourceCollection
    {
        return AdminApplicationResource::collection($this->applicationService->list($request->validated()));
    }

    public function show(int $id): AdminApplicationResource
    {
        return new AdminApplicationResource($this->applicationService->get($id));
    }

    public function score(ScoreApplicationRequest $request, Application $application): AdminApplicationResource
    {
        return new AdminApplicationResource(
            $this->applicationService->score($application, $request->validated(), $request->user(), $request)
        );
    }

    public function updateStatus(UpdateApplicationStatusRequest $request, Application $application): AdminApplicationResource
    {
        return new AdminApplicationResource(
            $this->applicationService->updateStatus($application, $request->validated()['status'], $request->user(), $request)
        );
    }

    public function export(ListApplicationsRequest $request)
    {
        return $this->applicationService->export($request->validated());
    }
}
