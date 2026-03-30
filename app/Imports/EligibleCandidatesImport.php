<?php

namespace App\Imports;

use App\Services\CandidateImportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class EligibleCandidatesImport implements ToCollection, WithHeadingRow
{
    public int $processedRows = 0;

    public int $insertedCount = 0;

    public int $updatedCount = 0;

    public function __construct(
        private readonly CandidateImportService $importService,
        private readonly string $importedAt,
    ) {}

    public function collection(Collection $rows): void
    {
        $this->processedRows = $rows->count();

        $result = $this->importService->upsertRows($rows, $this->importedAt);

        $this->insertedCount = (int) ($result['inserted_count'] ?? 0);
        $this->updatedCount = (int) ($result['updated_count'] ?? 0);
    }
}
