<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScoreRuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category,
            'code' => $this->code,
            'label' => $this->label,
            'input_type' => $this->input_type,
            'points' => (float) $this->points,
            'max_count' => $this->max_count,
            'requires_file' => $this->requires_file,
            'metadata_json' => $this->metadata_json,
            'display_order' => $this->display_order,
            'is_active' => $this->is_active,
        ];
    }
}
