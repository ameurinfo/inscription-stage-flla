<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SettingsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'application_window_enabled' => (bool) data_get($this->resource, 'application_window_enabled'),
            'application_start_at' => data_get($this->resource, 'application_start_at'),
            'application_end_at' => data_get($this->resource, 'application_end_at'),
            'max_file_size_mb' => (int) data_get($this->resource, 'max_file_size_mb'),
            'allowed_mime_types' => array_values((array) data_get($this->resource, 'allowed_mime_types', [])),
            'candidate_verification_enabled' => (bool) data_get($this->resource, 'candidate_verification_enabled'),
            'import_enabled' => (bool) data_get($this->resource, 'import_enabled'),
        ];
    }
}
