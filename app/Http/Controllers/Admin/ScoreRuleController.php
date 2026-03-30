<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListScoreRulesRequest;
use App\Http\Resources\Admin\ScoreRuleResource;
use App\Services\AdminScoreRuleService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ScoreRuleController extends Controller
{
    public function __construct(private readonly AdminScoreRuleService $scoreRuleService) {}

    public function index(ListScoreRulesRequest $request): AnonymousResourceCollection
    {
        return ScoreRuleResource::collection($this->scoreRuleService->list($request->validated()));
    }
}
