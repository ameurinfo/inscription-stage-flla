<?php

namespace App\Exports;

use App\Models\Application;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ApplicationsExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(private readonly Collection $applications) {}

    public function collection(): Collection
    {
        return $this->applications->map(function (Application $application) {
            return [
                'id' => $application->id,
                'passport_number' => $application->eligibleCandidate?->passport_number,
                'dossier_number' => $application->eligibleCandidate?->dossier_number,
                'candidate_name_fr' => trim(($application->eligibleCandidate?->first_name_fr ?? '').' '.($application->eligibleCandidate?->last_name_fr ?? '')),
                'category' => $application->category,
                'destination_type' => $application->destination_type,
                'destination_label' => $application->destination_label,
                'proposed_date' => optional($application->proposed_date)->toDateString(),
                'duration_days' => $application->duration_days,
                'is_first_training' => $application->is_first_training ? 'yes' : 'no',
                'status' => $application->status,
                'submitted_at' => optional($application->submitted_at)->toDateTimeString(),
                'base_total' => $application->scoreTotal?->base_total,
                'admin_extra_points' => $application->scoreTotal?->admin_extra_points,
                'final_total' => $application->scoreTotal?->final_total,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'id',
            'passport_number',
            'dossier_number',
            'candidate_name_fr',
            'category',
            'destination_type',
            'destination_label',
            'proposed_date',
            'duration_days',
            'is_first_training',
            'status',
            'submitted_at',
            'base_total',
            'admin_extra_points',
            'final_total',
        ];
    }
}
