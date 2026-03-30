<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ScoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'score_rule_id' => ['required', 'integer', 'exists:score_rules,id'],
            'input_value' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
            'admin_extra_points' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
