<?php

namespace App\Http\Requests\Candidate;

use App\Enums\DestinationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'destination_type' => ['required', Rule::in(DestinationType::values())],
            'destination_label' => ['required', 'string', 'max:255'],
            'proposed_date' => ['required', 'date', 'after_or_equal:today'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'is_first_training' => ['required', 'boolean'],
        ];
    }
}
