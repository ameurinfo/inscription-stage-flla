<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationFile;
use App\Models\EligibleCandidate;
use App\Support\IdentityNormalizer;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ApplicationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly SettingsService $settingsService,
    ) {}

    public function submitForCandidate(EligibleCandidate $candidate, array $payload, Request $request): Application
    {
        $this->settingsService->ensureApplicationSubmissionAllowed();

        return DB::transaction(function () use ($candidate, $payload, $request) {
            $application = Application::query()->updateOrCreate(
                ['eligible_candidate_id' => $candidate->id],
                [
                    'category' => $candidate->category,
                    'destination_type' => $payload['destination_type'],
                    'destination_label' => $payload['destination_label'],
                    'proposed_date' => $payload['proposed_date'],
                    'duration_days' => $payload['duration_days'],
                    'is_first_training' => $payload['is_first_training'],
                    'status' => ApplicationStatus::Submitted->value,
                    'submitted_at' => now(),
                ],
            );

            $this->auditLogService->log('application.submitted', $request, null, Application::class, $application->id, [
                'eligible_candidate_id' => $candidate->id,
            ]);

            return $application->load(['eligibleCandidate', 'files', 'scores.scoreRule', 'scoreTotal']);
        });
    }

    public function getByPassport(EligibleCandidate $candidate, string $passportNumber): Application
    {
        $normalizedPassport = IdentityNormalizer::identifier($passportNumber);

        if ($normalizedPassport !== $candidate->passport_number) {
            throw new AccessDeniedHttpException('Unauthorized access to application.');
        }

        $application = Application::query()
            ->with(['eligibleCandidate', 'files', 'scores.scoreRule', 'scoreTotal'])
            ->where('eligible_candidate_id', $candidate->id)
            ->first();

        if (! $application) {
            throw new NotFoundHttpException('Application not found.');
        }

        return $application;
    }

    public function uploadFile(Application $application, UploadedFile $file, string $fileType, string $uploadedByType, Request $request): ApplicationFile
    {
        $extension = $file->guessExtension() ?: $file->extension() ?: 'bin';
        $storedName = Str::uuid()->toString().'.'.$extension;
        $storagePath = $application->id.'/'.$storedName;

        Storage::disk(config('mobility.uploads.disk'))->putFileAs((string) $application->id, $file, $storedName);

        $applicationFile = $application->files()->create([
            'file_type' => $fileType,
            'original_name' => $file->getClientOriginalName(),
            'storage_path' => $storagePath,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size_bytes' => $file->getSize(),
            'uploaded_by_type' => $uploadedByType,
        ]);

        $this->auditLogService->log('application.file_uploaded', $request, $request->user(), ApplicationFile::class, $applicationFile->id, [
            'application_id' => $application->id,
            'uploaded_by_type' => $uploadedByType,
        ]);

        return $applicationFile;
    }

    public function assertCandidateOwnsApplication(EligibleCandidate $candidate, Application $application): void
    {
        if ($application->eligible_candidate_id !== $candidate->id) {
            throw new AccessDeniedHttpException('Unauthorized access to application.');
        }
    }
}
