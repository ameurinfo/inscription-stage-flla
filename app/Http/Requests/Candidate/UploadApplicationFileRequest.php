<?php

namespace App\Http\Requests\Candidate;

use App\Services\SettingsService;
use Illuminate\Foundation\Http\FormRequest;

class UploadApplicationFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $settingsService = app(SettingsService::class);
        $mimeTypes = implode(',', $settingsService->currentAllowedMimeTypes());

        return [
            'file_type' => ['required', 'string', 'max:100'],
            'file' => ['required', 'file', 'max:'.$settingsService->currentMaxFileSizeKb(), 'mimetypes:'.$mimeTypes],
        ];
    }
}
