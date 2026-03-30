<div>
    <x-admin.page-header
        title="ملفات الترشح"
        subtitle="واجهة أوضح للبحث والمتابعة اليومية مع تحسين التباعد والوضوح البصري وترقيم الصفحات."
    >
        <x-slot:actions>
            <a href="{{ route('admin.import') }}" wire:navigate class="admin-button-secondary">استيراد مترشحين</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.section-card title="قائمة الطلبات" subtitle="يمكنك التصفية حسب الصنف أو الحالة أو بيانات التعريف، مع إظهار النتائج الحالية بوضوح.">
        <div class="grid gap-4 border-b border-slate-200 pb-5 md:grid-cols-4">
            <div class="md:col-span-2">
                <label class="admin-label">بحث</label>
                <input type="text" wire:model.live.debounce.400ms="search" class="admin-input mt-2" placeholder="الاسم أو رقم الجواز أو رقم الملف">
            </div>
            <div>
                <label class="admin-label">الصنف</label>
                <select wire:model.live="category" class="admin-input mt-2">
                    <option value="">الكل</option>
                    @foreach ($categoryOptions as $option)
                        <option value="{{ $option->value }}">{{ ['professors' => 'أساتذة', 'assistants' => 'أساتذة مساعدين', 'admins' => 'إداريون'][$option->value] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="admin-label">الحالة</label>
                <select wire:model.live="status" class="admin-input mt-2">
                    <option value="">الكل</option>
                    @foreach ($statusOptions as $option)
                        <option value="{{ $option->value }}">{{ ['draft' => 'مسودة', 'submitted' => 'مصرح به', 'under_review' => 'قيد الدراسة', 'accepted' => 'مقبول', 'rejected' => 'مرفوض'][$option->value] }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-col gap-3 rounded-2xl bg-slate-50 px-4 py-3 text-sm text-slate-600 md:flex-row md:items-center md:justify-between">
            <div class="font-semibold text-primary">إجمالي النتائج الحالية: {{ $applications->total() }}</div>
            <div>الصفحة {{ $applications->currentPage() }} من {{ $applications->lastPage() }}</div>
        </div>

        <div class="mt-5 admin-table-wrap">
            <div class="overflow-x-auto">
                <table class="admin-table min-w-full">
                    <thead>
                        <tr>
                            <th>اسم المترشح</th>
                            <th>الجواز / الملف</th>
                            <th>الصنف</th>
                            <th>الحالة</th>
                            <th>المجموع النهائي</th>
                            <th>تاريخ الإيداع</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($applications as $application)
                            <tr>
                                <td class="font-semibold text-primary">
                                    {{ $application->eligibleCandidate?->last_name_ar }} {{ $application->eligibleCandidate?->first_name_ar }}
                                    <div class="mt-1 text-xs font-normal text-slate-500">{{ $application->eligibleCandidate?->last_name_fr }} {{ $application->eligibleCandidate?->first_name_fr }}</div>
                                </td>
                                <td class="text-slate-600">
                                    <div class="font-semibold">{{ $application->eligibleCandidate?->passport_number }}</div>
                                    <div class="mt-1 text-xs text-slate-500">{{ $application->eligibleCandidate?->dossier_number }}</div>
                                </td>
                                <td class="text-slate-600">{{ ['professors' => 'أساتذة', 'assistants' => 'أساتذة مساعدين', 'admins' => 'إداريون'][$application->category] ?? $application->category }}</td>
                                <td><x-admin.status-badge :value="$application->status" /></td>
                                <td class="font-extrabold text-primary">{{ number_format((float) ($application->scoreTotal?->final_total ?? 0), 2) }}</td>
                                <td class="text-slate-500">{{ optional($application->submitted_at)->format('Y-m-d') ?? 'غير محدد' }}</td>
                                <td>
                                    <a href="{{ route('admin.applications.show', $application) }}" wire:navigate class="admin-button-secondary">
                                        عرض ومراجعة
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-slate-500">لا توجد نتائج مطابقة للبحث الحالي.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-5 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-4 text-sm text-slate-600 md:flex-row md:items-center md:justify-between">
            <div>
                عرض {{ $applications->firstItem() ?? 0 }} إلى {{ $applications->lastItem() ?? 0 }} من أصل {{ $applications->total() }} ملف.
            </div>
            <div class="pagination-wrap">
                {{ $applications->links() }}
            </div>
        </div>
    </x-admin.section-card>
</div>
