<?php

namespace App\Services;

use App\Models\EligibleCandidate;
use App\Support\CandidateAccessData;
use App\Support\IdentityNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CandidateVerificationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly SettingsService $settingsService,
    ) {}

    public function verify(array $payload, Request $request): array
    {
        $this->settingsService->ensureCandidateVerificationEnabled();

        $passportNumber = IdentityNormalizer::identifier($payload['passport_number']);
        $dossierNumber = IdentityNormalizer::identifier($payload['dossier_number']);
        $birthDate = IdentityNormalizer::date($payload['birth_date']);
        $lockKey = $this->lockKey($request, $passportNumber, $dossierNumber);
        $attemptKey = $this->attemptKey($request, $passportNumber, $dossierNumber);

        if (Cache::has($lockKey)) {
            throw ValidationException::withMessages([
                'credentials' => ['Too many attempts. Try again later.'],
            ]);
        }

        $candidate = EligibleCandidate::query()
            ->where('passport_number', $passportNumber)
            ->where('dossier_number', $dossierNumber)
            ->whereDate('birth_date', $birthDate)
            ->where('is_active', true)
            ->first();

        if (! $candidate) {
            $failedAttempts = (int) Cache::increment($attemptKey);
            Cache::put($attemptKey, $failedAttempts, now()->addMinutes(config('mobility.candidate_access.lock_minutes')));

            if ($failedAttempts >= config('mobility.candidate_access.max_failed_attempts')) {
                Cache::put($lockKey, true, now()->addMinutes(config('mobility.candidate_access.lock_minutes')));
            }

            $this->auditLogService->log('candidate.verification.failed', $request, null, EligibleCandidate::class, null, [
                'passport_number' => $passportNumber,
                'dossier_number' => $dossierNumber,
                'birth_date' => $birthDate,
            ]);

            throw ValidationException::withMessages([
                'credentials' => ['Invalid credentials'],
            ]);
        }

        Cache::forget($attemptKey);
        Cache::forget($lockKey);

        $token = Str::random(80);
        $accessData = new CandidateAccessData(
            eligibleCandidateId: $candidate->id,
            passportNumber: $candidate->passport_number,
            dossierNumber: $candidate->dossier_number,
            birthDate: $candidate->birth_date->toDateString(),
            token: $token,
        );

        Cache::put(
            $this->tokenKey($token),
            $accessData->toArray(),
            now()->addMinutes(config('mobility.candidate_access.ttl_minutes')),
        );

        $this->auditLogService->log('candidate.verification.succeeded', $request, null, EligibleCandidate::class, $candidate->id, [
            'passport_number' => $candidate->passport_number,
        ]);

        return [
            'candidate' => $candidate,
            'access_data' => $accessData,
        ];
    }

    public function getAccessData(string $token): ?CandidateAccessData
    {
        $payload = Cache::get($this->tokenKey($token));

        if (! is_array($payload)) {
            return null;
        }

        return new CandidateAccessData(
            eligibleCandidateId: $payload['eligible_candidate_id'],
            passportNumber: $payload['passport_number'],
            dossierNumber: $payload['dossier_number'],
            birthDate: $payload['birth_date'],
            token: $payload['token'],
        );
    }

    private function tokenKey(string $token): string
    {
        return 'candidate_access:'.$token;
    }

    private function attemptKey(Request $request, string $passportNumber, string $dossierNumber): string
    {
        return 'candidate_verify_attempts:'.sha1($request->ip().'|'.$passportNumber.'|'.$dossierNumber);
    }

    private function lockKey(Request $request, string $passportNumber, string $dossierNumber): string
    {
        return 'candidate_verify_lock:'.sha1($request->ip().'|'.$passportNumber.'|'.$dossierNumber);
    }
}
