<?php

namespace App\Http\Requests\Candidate;

use Illuminate\Foundation\Http\FormRequest;

class VerifyCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'passport_number' => ['required', 'string', 'max:255'],
            'dossier_number' => ['required', 'string', 'max:255'],
            'birth_date' => ['required', 'date'],
        ];
    }
}
