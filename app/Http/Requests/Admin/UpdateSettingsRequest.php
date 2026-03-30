<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'application_window_enabled' => ['sometimes', 'boolean'],
            'application_start_at' => ['sometimes', 'nullable', 'date'],
            'application_end_at' => ['sometimes', 'nullable', 'date'],
            'max_file_size_mb' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'allowed_mime_types' => ['sometimes', 'array'],
            'allowed_mime_types.*' => ['string', 'max:255'],
            'candidate_verification_enabled' => ['sometimes', 'boolean'],
            'import_enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $startAt = $this->input('application_start_at');
            $endAt = $this->input('application_end_at');

            if ($startAt && $endAt && strtotime($startAt) > strtotime($endAt)) {
                $validator->errors()->add('application_end_at', 'The application end time must be after the start time.');
            }
        });
    }
}
