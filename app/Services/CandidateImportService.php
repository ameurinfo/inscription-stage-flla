<?php

namespace App\Services;

use App\Enums\CandidateCategory;
use App\Imports\EligibleCandidatesImport;
use App\Models\EligibleCandidate;
use App\Models\User;
use App\Support\IdentityNormalizer;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class CandidateImportService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly SettingsService $settingsService,
    ) {}

    public function import(UploadedFile $file, User $actor, Request $request): array
    {
        $this->settingsService->ensureImportEnabled();

        $importedAt = now()->toDateTimeString();
        $import = new EligibleCandidatesImport($this, $importedAt);

        Excel::import($import, $file);

        $this->auditLogService->log('eligible_candidates.imported', $request, $actor, EligibleCandidate::class, null, [
            'rows' => $import->processedRows,
            'inserted_count' => $import->insertedCount,
            'updated_count' => $import->updatedCount,
            'imported_at' => $importedAt,
            'file_name' => $file->getClientOriginalName(),
        ]);

        return [
            'rows' => $import->processedRows,
            'inserted_count' => $import->insertedCount,
            'updated_count' => $import->updatedCount,
            'imported_at' => $importedAt,
        ];
    }

    public function upsertRows(Collection $rows, string $importedAt): array
    {
        if ($rows->isEmpty()) {
            throw ValidationException::withMessages([
                'file' => ['The uploaded file is empty.'],
            ]);
        }

        $rows = $rows->map(fn ($row) => $this->normalizeRowKeys($row instanceof Collection ? $row->toArray() : (array) $row));

        $requiredColumns = ['passport_number', 'dossier_number', 'birth_date'];
        $firstRow = $rows->first() ?? [];

        foreach ($requiredColumns as $column) {
            if (! array_key_exists($column, $firstRow)) {
                throw ValidationException::withMessages([
                    'file' => ["Missing required column: {$column}"],
                ]);
            }
        }

        return DB::transaction(function () use ($rows, $importedAt) {
            $insertedCount = 0;
            $updatedCount = 0;

            foreach ($rows as $row) {
                $passportNumber = IdentityNormalizer::identifier((string) ($row['passport_number'] ?? ''));
                $dossierNumber = IdentityNormalizer::identifier((string) ($row['dossier_number'] ?? ''));
                $category = IdentityNormalizer::identifier((string) ($row['category'] ?? ''));

                if ($passportNumber === '' || $dossierNumber === '') {
                    continue;
                }

                validator(['category' => $category], [
                    'category' => ['required', Rule::in(CandidateCategory::values())],
                ])->validate();

                $candidate = EligibleCandidate::query()
                    ->where('passport_number', $passportNumber)
                    ->orWhere('dossier_number', $dossierNumber)
                    ->first();

                $payload = [
                    'passport_number' => $passportNumber,
                    'dossier_number' => $dossierNumber,
                    'birth_date' => IdentityNormalizer::date((string) $row['birth_date']),
                    'first_name_ar' => IdentityNormalizer::text($row['first_name_ar'] ?? null),
                    'last_name_ar' => IdentityNormalizer::text($row['last_name_ar'] ?? null),
                    'first_name_fr' => IdentityNormalizer::text($row['first_name_fr'] ?? null),
                    'last_name_fr' => IdentityNormalizer::text($row['last_name_fr'] ?? null),
                    'phone' => IdentityNormalizer::text($row['phone'] ?? null),
                    'category' => $category,
                    'faculty' => IdentityNormalizer::text($row['faculty'] ?? null),
                    'grade' => IdentityNormalizer::text($row['grade'] ?? null),
                    'address' => IdentityNormalizer::text($row['address'] ?? null),
                    'is_active' => filter_var($row['is_active'] ?? true, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? true,
                    'imported_at' => $importedAt,
                ];

                if ($candidate) {
                    $candidate->update($payload);
                    $updatedCount++;
                } else {
                    EligibleCandidate::query()->create($payload);
                    $insertedCount++;
                }
            }

            return [
                'inserted_count' => $insertedCount,
                'updated_count' => $updatedCount,
            ];
        });
    }

    /**
     * Accept a few stable aliases so existing institutional Excel files can be imported
     * without forcing admins to rename columns manually before the template export exists.
     */
    private function normalizeRowKeys(array $row): array
    {
        $normalized = [];

        foreach ($row as $key => $value) {
            $normalizedKey = $this->columnAliases()[$key] ?? $key;
            $normalized[$normalizedKey] = $value;
        }

        return $normalized;
    }

    private function columnAliases(): array
    {
        return [
            'passport' => 'passport_number',
            'passport_no' => 'passport_number',
            'passport_number' => 'passport_number',
            'dossier' => 'dossier_number',
            'dossier_no' => 'dossier_number',
            'dossier_number' => 'dossier_number',
            'date_naissance' => 'birth_date',
            'birthdate' => 'birth_date',
            'birth_date' => 'birth_date',
            'name_ar' => 'first_name_ar',
            'first_name_ar' => 'first_name_ar',
            'last_ar' => 'last_name_ar',
            'last_name_ar' => 'last_name_ar',
            'name_fr' => 'first_name_fr',
            'first_name_fr' => 'first_name_fr',
            'last_fr' => 'last_name_fr',
            'last_name_fr' => 'last_name_fr',
            'faculte' => 'faculty',
            'faculty' => 'faculty',
            'adresse' => 'address',
            'address' => 'address',
        ];
    }
}