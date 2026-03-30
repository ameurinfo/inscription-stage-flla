<?php

namespace App\Livewire\Candidate;

use App\Services\CandidatePortalAccessService;
use App\Services\CandidateVerificationService;
use App\Services\SettingsService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class VerifyPage extends Component
{
    public string $passport_number = '';

    public string $dossier_number = '';

    public string $birth_date = '';

    public ?string $feedbackType = null;

    public ?string $feedbackMessage = null;

    public function mount(CandidatePortalAccessService $candidatePortalAccessService)
    {
        if ($candidatePortalAccessService->currentCandidate(request())) {
            return redirect()->route('candidate.portal');
        }

        return null;
    }

    public function verifyCandidate(
        CandidateVerificationService $candidateVerificationService,
        CandidatePortalAccessService $candidatePortalAccessService,
    ) {
        $this->resetErrorBag();
        $this->feedbackType = null;
        $this->feedbackMessage = null;

        $validated = $this->validate([
            'passport_number' => ['required', 'string', 'max:50'],
            'dossier_number' => ['required', 'string', 'max:50'],
            'birth_date' => ['required', 'date'],
        ], [], [
            'passport_number' => 'رقم جواز السفر',
            'dossier_number' => 'رقم الملف',
            'birth_date' => 'تاريخ الميلاد',
        ]);

        try {
            $result = $candidateVerificationService->verify($validated, request());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $this->translateVerificationError($message));
                }
            }

            $this->feedbackType = 'error';
            $this->feedbackMessage = collect($exception->errors())
                ->flatten()
                ->map(fn ($message) => $this->translateVerificationError((string) $message))
                ->first() ?: 'تعذر إتمام عملية التحقق. يرجى مراجعة البيانات والمحاولة من جديد.';

            return null;
        }

        $candidatePortalAccessService->store(request(), $result['access_data']);
        session()->flash('status', 'تم التحقق من بياناتكم بنجاح. يمكنكم الآن متابعة تعبئة الطلب.');

        return redirect()->route('candidate.portal');
    }

    public function render(SettingsService $settingsService)
    {
        return view('livewire.candidate.verify-page', [
            'verificationEnabled' => (bool) $settingsService->get('candidate_verification_enabled'),
        ])->layout('layouts.candidate', [
            'title' => 'بوابة المترشح',
        ]);
    }

    private function translateVerificationError(string $message): string
    {
        return match (true) {
            str_contains($message, 'Candidate verification is currently disabled') => 'تم إيقاف خدمة التحقق مؤقتًا. يرجى المحاولة لاحقًا.',
            str_contains($message, 'Too many attempts') => 'تم تجاوز عدد المحاولات المسموح بها. يرجى إعادة المحاولة لاحقًا.',
            default => 'بيانات التحقق غير صحيحة.',
        };
    }
}