<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class SettingsService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function all(): array
    {
        $definitions = config('settings.definitions', []);
        $storedSettings = Setting::query()->get()->keyBy('key');
        $payload = [];

        foreach ($definitions as $key => $definition) {
            $payload[$key] = $this->normalizeValue($key, $storedSettings->get($key)?->value_json['value'] ?? $definition['default']);
        }

        return $payload;
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    public function update(array $payload, User $actor, Request $request): array
    {
        $updatedKeys = [];

        foreach (Arr::only($payload, array_keys(config('settings.definitions', []))) as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value_json' => ['value' => $this->normalizeValue($key, $value)],
                    'updated_by' => $actor->id,
                ],
            );

            $updatedKeys[] = $key;
        }

        $this->auditLogService->log('settings.updated', $request, $actor, Setting::class, null, [
            'updated_keys' => $updatedKeys,
        ]);

        return $this->all();
    }

    public function ensureCandidateVerificationEnabled(): void
    {
        if (! $this->get('candidate_verification_enabled')) {
            throw ValidationException::withMessages([
                'settings' => ['Candidate verification is currently disabled.'],
            ]);
        }
    }

    public function ensureImportEnabled(): void
    {
        if (! $this->get('import_enabled')) {
            throw ValidationException::withMessages([
                'settings' => ['Candidate import is currently disabled.'],
            ]);
        }
    }

    public function ensureApplicationSubmissionAllowed(): void
    {
        if (! $this->get('application_window_enabled')) {
            return;
        }

        $now = Carbon::now();
        $startAt = $this->get('application_start_at');
        $endAt = $this->get('application_end_at');

        if ($startAt && $now->lt(Carbon::parse($startAt))) {
            throw ValidationException::withMessages([
                'settings' => ['Application submissions are currently closed.'],
            ]);
        }

        if ($endAt && $now->gt(Carbon::parse($endAt))) {
            throw ValidationException::withMessages([
                'settings' => ['Application submissions are currently closed.'],
            ]);
        }
    }

    public function currentMaxFileSizeKb(): int
    {
        return ((int) $this->get('max_file_size_mb')) * 1024;
    }

    public function currentAllowedMimeTypes(): array
    {
        return array_values((array) $this->get('allowed_mime_types'));
    }

    private function normalizeValue(string $key, mixed $value): mixed
    {
        return match ($key) {
            'application_window_enabled', 'candidate_verification_enabled', 'import_enabled' => (bool) $value,
            'application_start_at', 'application_end_at' => $value ? Carbon::parse($value)->toDateTimeString() : null,
            'max_file_size_mb' => (int) $value,
            'allowed_mime_types' => array_values((array) $value),
            default => $value,
        };
    }
}
