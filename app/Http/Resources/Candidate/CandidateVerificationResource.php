<?php

namespace App\Http\Resources\Candidate;

use App\Support\CandidateAccessData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CandidateVerificationResource extends JsonResource
{
    public function __construct($resource, private readonly CandidateAccessData $accessData)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'access_token' => $this->accessData->token,
            'token_type' => 'Bearer',
            'expires_in_minutes' => (int) config('mobility.candidate_access.ttl_minutes'),
            'candidate' => new CandidateProfileResource($this->resource),
        ];
    }
}
