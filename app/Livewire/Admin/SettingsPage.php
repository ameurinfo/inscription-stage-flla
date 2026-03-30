<?php

namespace App\Livewire\Admin;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

class SettingsPage extends Component
{
    public bool $application_window_enabled = false;

    public ?string $application_start_at = null;

    public ?string $application_end_at = null;

    public int $max_file_size_mb = 5;

    public string $allowed_mime_types = '';

    public bool $candidate_verification_enabled = true;

    public bool $import_enabled = true;

    public function mount(SettingsService $settingsService): void
    {
        $this->fillFromSettings($settingsService->all());
    }

    public function save(SettingsService $settingsService): void
    {
        $payload = [
            'application_window_enabled' => $this->application_window_enabled,
            'application_start_at' => $this->application_start_at ?: null,
            'application_end_at' => $this->application_end_at ?: null,
            'max_file_size_mb' => $this->max_file_size_mb,
            'allowed_mime_types' => $this->normalizedMimeTypes(),
            'candidate_verification_enabled' => $this->candidate_verification_enabled,
            'import_enabled' => $this->import_enabled,
        ];

        $validator = Validator::make($payload, [
            'application_window_enabled' => ['required', 'boolean'],
            'application_start_at' => ['nullable', 'date'],
            'application_end_at' => ['nullable', 'date'],
            'max_file_size_mb' => ['required', 'integer', 'min:1', 'max:50'],
            'allowed_mime_types' => ['required', 'array'],
            'allowed_mime_types.*' => ['string', 'max:255'],
            'candidate_verification_enabled' => ['required', 'boolean'],
            'import_enabled' => ['required', 'boolean'],
        ]);

        $validator->after(function ($validator) use ($payload) {
            if ($payload['application_start_at'] && $payload['application_end_at'] && strtotime($payload['application_start_at']) > strtotime($payload['application_end_at'])) {
                $validator->errors()->add('application_end_at', 'يجب أن يكون تاريخ نهاية الاستقبال بعد تاريخ البداية.');
            }
        });

        $validated = $validator->validate();
        $settings = $settingsService->update($validated, auth()->user(), request());

        $this->fillFromSettings($settings);
        session()->flash('status', 'تم تحديث الإعدادات التشغيلية.');
    }

    public function render()
    {
        return view('livewire.admin.settings-page')->layout('layouts.admin', [
            'title' => 'الإعدادات',
        ]);
    }

    private function fillFromSettings(array $settings): void
    {
        $this->application_window_enabled = (bool) ($settings['application_window_enabled'] ?? false);
        $this->application_start_at = $this->formatDateTime($settings['application_start_at'] ?? null);
        $this->application_end_at = $this->formatDateTime($settings['application_end_at'] ?? null);
        $this->max_file_size_mb = (int) ($settings['max_file_size_mb'] ?? 5);
        $this->allowed_mime_types = implode(PHP_EOL, (array) ($settings['allowed_mime_types'] ?? []));
        $this->candidate_verification_enabled = (bool) ($settings['candidate_verification_enabled'] ?? true);
        $this->import_enabled = (bool) ($settings['import_enabled'] ?? true);
    }

    private function formatDateTime(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        return str_replace(' ', 'T', substr($value, 0, 16));
    }

    private function normalizedMimeTypes(): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $this->allowed_mime_types) ?: [])
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->values()
            ->all();
    }
}
