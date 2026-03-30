<?php

namespace App\Http\Resources\Candidate;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CandidateProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'passport_number' => $this->passport_number,
            'dossier_number' => $this->dossier_number,
            'birth_date' => optional($this->birth_date)->toDateString(),
            'first_name_ar' => $this->first_name_ar,
            'last_name_ar' => $this->last_name_ar,
            'first_name_fr' => $this->first_name_fr,
            'last_name_fr' => $this->last_name_fr,
            'phone' => $this->phone,
            'category' => $this->category,
            'faculty' => $this->faculty,
            'grade' => $this->grade,
            'address' => $this->address,
        ];
    }
}
