<?php

namespace App\Support;

class CandidateAccessData
{
    public function __construct(
        public readonly int $eligibleCandidateId,
        public readonly string $passportNumber,
        public readonly string $dossierNumber,
        public readonly string $birthDate,
        public readonly string $token,
    ) {}

    public function toArray(): array
    {
        return [
            'eligible_candidate_id' => $this->eligibleCandidateId,
            'passport_number' => $this->passportNumber,
            'dossier_number' => $this->dossierNumber,
            'birth_date' => $this->birthDate,
            'token' => $this->token,
        ];
    }
}
