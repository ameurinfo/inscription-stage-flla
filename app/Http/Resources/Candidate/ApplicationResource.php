<?php

namespace App\Http\Resources\Candidate;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'destination_type' => $this->destination_type,
            'destination_label' => $this->destination_label,
            'proposed_date' => optional($this->proposed_date)->toDateString(),
            'duration_days' => $this->duration_days,
            'is_first_training' => $this->is_first_training,
            'status' => $this->status,
            'submitted_at' => optional($this->submitted_at)->toDateTimeString(),
            'candidate' => new CandidateProfileResource($this->whenLoaded('eligibleCandidate')),
            'files' => ApplicationFileResource::collection($this->whenLoaded('files')),
            'scores' => $this->whenLoaded('scores', function () {
                return $this->scores->map(fn ($score) => [
                    'id' => $score->id,
                    'score_rule_id' => $score->score_rule_id,
                    'score_rule_code' => $score->scoreRule?->code,
                    'score_rule_label' => $score->scoreRule?->label,
                    'input_value' => $score->input_value,
                    'computed_score' => (float) $score->computed_score,
                    'note' => $score->note,
                ]);
            }),
            'score_total' => $this->whenLoaded('scoreTotal', function () {
                return [
                    'base_total' => (float) $this->scoreTotal->base_total,
                    'admin_extra_points' => (float) $this->scoreTotal->admin_extra_points,
                    'final_total' => (float) $this->scoreTotal->final_total,
                    'calculated_at' => optional($this->scoreTotal->calculated_at)->toDateTimeString(),
                ];
            }),
        ];
    }
}
