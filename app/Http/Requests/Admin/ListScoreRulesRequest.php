<?php

namespace App\Http\Requests\Admin;

use App\Enums\CandidateCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListScoreRulesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => ['nullable', Rule::in(CandidateCategory::values())],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
