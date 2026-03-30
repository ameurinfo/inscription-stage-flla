<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Http\Resources\Admin\SettingsResource;
use App\Services\SettingsService;

class SettingsController extends Controller
{
    public function __construct(private readonly SettingsService $settingsService) {}

    public function index(): SettingsResource
    {
        return new SettingsResource($this->settingsService->all());
    }

    public function update(UpdateSettingsRequest $request): SettingsResource
    {
        return new SettingsResource($this->settingsService->update($request->validated(), $request->user(), $request));
    }
}
