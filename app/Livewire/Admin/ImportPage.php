<?php

namespace App\Livewire\Admin;

use App\Services\CandidateImportService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\WithFileUploads;
use Throwable;

class ImportPage extends Component
{
    use WithFileUploads;

    public $file;

    public ?array $importResult = null;

    public ?string $feedbackType = null;

    public ?string $feedbackMessage = null;

    public function importCandidates(CandidateImportService $candidateImportService): void
    {
        $this->resetErrorBag();
        $this->feedbackType = null;
        $this->feedbackMessage = null;

        $validated = $this->validate([
            'file' => ['required', 'file', 'mimes:xlsx'],
        ]);

        try {
            $this->importResult = $candidateImportService->import($validated['file'], auth()->user(), request());
            $this->feedbackType = 'success';
            $this->feedbackMessage = sprintf(
                'تم تنفيذ عملية الاستيراد بنجاح. تمت إضافة %d سجل جديد وتحيين %d سجل.',
                (int) ($this->importResult['inserted_count'] ?? 0),
                (int) ($this->importResult['updated_count'] ?? 0),
            );
            $this->reset('file');
            session()->flash('status', $this->feedbackMessage);
        } catch (ValidationException $exception) {
            $this->importResult = null;
            $this->feedbackType = 'error';
            $this->feedbackMessage = $this->translateImportError($exception);
            $this->addError('file', $this->feedbackMessage);
        } catch (Throwable $exception) {
            report($exception);

            $this->importResult = null;
            $this->feedbackType = 'error';
            $this->feedbackMessage = 'تعذر تنفيذ عملية الاستيراد. يرجى التحقق من الملف والمحاولة من جديد.';
            $this->addError('file', $this->feedbackMessage);
        }
    }

    public function render()
    {
        return view('livewire.admin.import-page')->layout('layouts.admin', [
            'title' => 'الاستيراد',
        ]);
    }

    private function translateImportError(ValidationException $exception): string
    {
        $message = collect($exception->errors())->flatten()->first() ?: 'تعذر تنفيذ عملية الاستيراد.';

        return match (true) {
            str_contains($message, 'Candidate import is currently disabled') => 'تم تعطيل الاستيراد حاليًا من الإعدادات.',
            str_contains($message, 'The uploaded file is empty') => 'الملف المرفوع فارغ ولا يحتوي على أي سجلات قابلة للمعالجة.',
            str_contains($message, 'Missing required column:') => 'الملف لا يحتوي على أحد الأعمدة الإلزامية المطلوبة للاستيراد.',
            str_contains($message, 'category') => 'توجد قيمة فئة غير صالحة داخل الملف. يرجى مراجعة عمود category.',
            default => $message,
        };
    }
}