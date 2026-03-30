<?php

namespace App\Livewire\Candidate;

use App\Enums\CandidateCategory;
use App\Enums\DestinationType;
use App\Models\Application;
use App\Models\EligibleCandidate;
use App\Services\ApplicationService;
use App\Services\CandidatePortalAccessService;
use App\Services\SettingsService;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;

class PortalPage extends Component
{
    use WithFileUploads;

    public ?string $destination_type = null;

    public string $destination_label = '';

    public string $proposed_date = '';

    public ?int $duration_days = null;

    public bool $is_first_training = true;

    public string $file_type = '';

    public $file;

    public function mount(CandidatePortalAccessService $candidatePortalAccessService): void
    {
        $candidate = $this->candidateOrFail($candidatePortalAccessService);
        $application = $candidate->application()->with(['eligibleCandidate', 'files', 'scores.scoreRule', 'scoreTotal'])->first();

        if ($application) {
            $this->fillFromApplication($application);
        }
    }

    public function saveApplication(
        ApplicationService $applicationService,
        CandidatePortalAccessService $candidatePortalAccessService,
    ) {
        $validated = $this->validate([
            'destination_type' => ['required', Rule::in(DestinationType::values())],
            'destination_label' => ['required', 'string', 'max:255'],
            'proposed_date' => ['required', 'date', 'after_or_equal:today'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'is_first_training' => ['required', 'boolean'],
        ], [
            'proposed_date.after_or_equal' => 'يجب أن يكون التاريخ المقترح ابتداءً من اليوم أو بعده.',
        ], [
            'destination_type' => 'نوع الوجهة',
            'destination_label' => 'اسم الوجهة',
            'proposed_date' => 'التاريخ المقترح',
            'duration_days' => 'عدد الأيام',
            'is_first_training' => 'هل هذه أول حركية',
        ]);

        try {
            $application = $applicationService->submitForCandidate(
                $this->candidateOrFail($candidatePortalAccessService),
                $validated,
                request(),
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $this->translatePortalError($message));
                }
            }

            return null;
        }

        $this->fillFromApplication($application);
        session()->flash('status', 'تم حفظ الطلب بنجاح. يمكنكم الآن متابعة رفع الوثائق أو مراجعة البيانات.');

        return null;
    }

    public function uploadCandidateFile(
        ApplicationService $applicationService,
        CandidatePortalAccessService $candidatePortalAccessService,
        SettingsService $settingsService,
    ) {
        $candidate = $this->candidateOrFail($candidatePortalAccessService);
        $application = $candidate->application()->with('files')->first();

        if (! $application) {
            $this->addError('file', 'يرجى حفظ الطلب أولًا قبل رفع الوثائق.');

            return null;
        }

        $mimeTypes = implode(',', $settingsService->currentAllowedMimeTypes());

        $validated = $this->validate([
            'file_type' => ['required', 'string', 'max:100'],
            'file' => ['required', 'file', 'max:'.$settingsService->currentMaxFileSizeKb(), 'mimetypes:'.$mimeTypes],
        ], [
            'file.required' => 'يرجى اختيار ملف للرفع.',
            'file.max' => 'حجم الملف يتجاوز الحد الأقصى المسموح به.',
            'file.mimetypes' => 'نوع الملف غير مسموح به حسب الإعدادات الحالية.',
        ], [
            'file_type' => 'نوع الوثيقة',
            'file' => 'الملف',
        ]);

        try {
            $applicationService->uploadFile(
                $application,
                $validated['file'],
                $validated['file_type'],
                'candidate',
                request(),
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $this->translatePortalError($message));
                }
            }

            return null;
        }

        $this->reset('file', 'file_type');
        session()->flash('status', 'تم رفع الوثيقة بنجاح.');

        return null;
    }

    public function render(
        CandidatePortalAccessService $candidatePortalAccessService,
        SettingsService $settingsService,
    ) {
        $candidate = $this->candidateOrFail($candidatePortalAccessService);
        $application = $candidate->application()->with(['eligibleCandidate', 'files', 'scores.scoreRule', 'scoreTotal'])->first();
        $windowState = $this->submissionWindowState($settingsService);

        return view('livewire.candidate.portal-page', [
            'candidate' => $candidate,
            'application' => $application,
            'categoryLabel' => $this->categoryLabel($candidate->category),
            'categoryHint' => $this->categoryHint($candidate->category),
            'destinationTypeOptions' => DestinationType::cases(),
            'allowedMimeTypes' => $settingsService->currentAllowedMimeTypes(),
            'maxFileSizeMb' => (int) ceil($settingsService->currentMaxFileSizeKb() / 1024),
            'submissionWindowEnabled' => $windowState['enabled'],
            'submissionAllowed' => $windowState['allowed'],
            'submissionWindowMessage' => $windowState['message'],
            'applicationWindowStartsAt' => $windowState['starts_at'],
            'applicationWindowEndsAt' => $windowState['ends_at'],
        ])->layout('layouts.candidate', [
            'title' => 'بوابة المترشح',
            'showCandidateNav' => true,
        ]);
    }

    private function candidateOrFail(CandidatePortalAccessService $candidatePortalAccessService): EligibleCandidate
    {
        $candidate = $candidatePortalAccessService->currentCandidate(request());

        abort_unless($candidate, 403);

        return $candidate;
    }

    private function fillFromApplication(Application $application): void
    {
        $this->destination_type = $application->destination_type;
        $this->destination_label = (string) $application->destination_label;
        $this->proposed_date = optional($application->proposed_date)->format('Y-m-d') ?? '';
        $this->duration_days = $application->duration_days;
        $this->is_first_training = (bool) $application->is_first_training;
    }

    private function categoryLabel(string $category): string
    {
        return match ($category) {
            CandidateCategory::Professors->value => 'أساتذة',
            CandidateCategory::Assistants->value => 'أساتذة مساعدين',
            CandidateCategory::Admins->value => 'إداريون',
            default => $category,
        };
    }

    private function categoryHint(string $category): string
    {
        return match ($category) {
            CandidateCategory::Professors->value => 'تم تحديد فئتكم الرسمية ضمن قائمة الأساتذة، لذلك ستظهر لكم الاستمارة بالمعطيات المرجعية الخاصة بهذه الفئة.',
            CandidateCategory::Assistants->value => 'تم تحديد فئتكم الرسمية ضمن قائمة الأساتذة المساعدين، ولن يكون بالإمكان تغيير هذه الصفة من الواجهة.',
            CandidateCategory::Admins->value => 'تم تحديد فئتكم الرسمية ضمن الفئة الإدارية اعتمادًا على القائمة المعتمدة مسبقًا.',
            default => 'يتم تحديد الفئة تلقائيًا من قاعدة البيانات المرجعية المعتمدة.',
        };
    }

    private function submissionWindowState(SettingsService $settingsService): array
    {
        $enabled = (bool) $settingsService->get('application_window_enabled');
        $startAt = $settingsService->get('application_start_at');
        $endAt = $settingsService->get('application_end_at');

        if (! $enabled) {
            return [
                'enabled' => false,
                'allowed' => true,
                'message' => null,
                'starts_at' => null,
                'ends_at' => null,
            ];
        }

        $now = Carbon::now();
        $start = $startAt ? Carbon::parse($startAt) : null;
        $end = $endAt ? Carbon::parse($endAt) : null;
        $allowed = true;
        $message = 'يمكنكم حفظ الطلب خلال الفترة الزمنية المعلنة.';

        if ($start && $now->lt($start)) {
            $allowed = false;
            $message = 'لم يتم فتح فترة استقبال الطلبات بعد. يرجى العودة عند بداية الفترة المحددة.';
        } elseif ($end && $now->gt($end)) {
            $allowed = false;
            $message = 'انتهت فترة استقبال الطلبات وفق الإعدادات الحالية. لا يمكن حفظ الطلب حاليًا.';
        }

        return [
            'enabled' => true,
            'allowed' => $allowed,
            'message' => $message,
            'starts_at' => $start?->format('Y-m-d H:i'),
            'ends_at' => $end?->format('Y-m-d H:i'),
        ];
    }

    private function translatePortalError(string $message): string
    {
        return match (true) {
            str_contains($message, 'Application submissions are currently closed') => 'فترة استقبال الطلبات مغلقة حاليًا حسب الإعدادات المعتمدة.',
            str_contains($message, 'Unauthorized') => 'لا يمكن تنفيذ هذه العملية على هذا الطلب.',
            default => $message,
        };
    }
}