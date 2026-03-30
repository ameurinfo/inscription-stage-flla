<div>
    <x-admin.page-header
        title="تفاصيل الطلب"
        subtitle="مراجعة بيانات المترشح، الوثائق المرفوعة، التنقيط، وتحيين الحالة النهائية بوضوح أكبر للاستخدام اليومي."
    >
        <x-slot:actions>
            <a href="{{ route('admin.applications.index') }}" wire:navigate class="admin-button-secondary">العودة إلى القائمة</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-6 xl:grid-cols-[1.35fr_0.9fr]">
        <div class="space-y-6">
            <x-admin.section-card title="بيانات المترشح" subtitle="مرجع الهوية والسجل الأساسي المعتمد من اللائحة البيضاء.">
                <div class="grid gap-4 md:grid-cols-2">
                    <div class="admin-info-item"><span>الاسم بالعربية</span><strong>{{ $application->eligibleCandidate?->last_name_ar }} {{ $application->eligibleCandidate?->first_name_ar }}</strong></div>
                    <div class="admin-info-item"><span>الاسم بالفرنسية</span><strong>{{ $application->eligibleCandidate?->last_name_fr }} {{ $application->eligibleCandidate?->first_name_fr }}</strong></div>
                    <div class="admin-info-item"><span>رقم الجواز</span><strong>{{ $application->eligibleCandidate?->passport_number }}</strong></div>
                    <div class="admin-info-item"><span>رقم الملف</span><strong>{{ $application->eligibleCandidate?->dossier_number }}</strong></div>
                    <div class="admin-info-item"><span>الصنف</span><strong>{{ ['professors' => 'أساتذة', 'assistants' => 'أساتذة مساعدين', 'admins' => 'إداريون'][$application->category] ?? $application->category }}</strong></div>
                    <div class="admin-info-item"><span>الكلية / المصلحة</span><strong>{{ $application->eligibleCandidate?->faculty ?? 'غير محدد' }}</strong></div>
                    <div class="admin-info-item"><span>الرتبة</span><strong>{{ $application->eligibleCandidate?->grade ?? 'غير محدد' }}</strong></div>
                    <div class="admin-info-item"><span>الهاتف</span><strong>{{ $application->eligibleCandidate?->phone ?? 'غير متوفر' }}</strong></div>
                </div>
            </x-admin.section-card>

            <x-admin.section-card title="بيانات الطلب" subtitle="معلومات البرنامج والمدة والوجهة المقترحة.">
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <div class="admin-info-item"><span>نوع الوجهة</span><strong>{{ $application->destination_type === 'anglo' ? 'أنجلو ساكسون' : 'عام' }}</strong></div>
                    <div class="admin-info-item"><span>الوجهة</span><strong>{{ $application->destination_label }}</strong></div>
                    <div class="admin-info-item"><span>التاريخ المقترح</span><strong>{{ optional($application->proposed_date)->format('Y-m-d') ?? 'غير محدد' }}</strong></div>
                    <div class="admin-info-item"><span>عدد الأيام</span><strong>{{ $application->duration_days }}</strong></div>
                    <div class="admin-info-item"><span>أول تربص</span><strong>{{ $application->is_first_training ? 'نعم' : 'لا' }}</strong></div>
                    <div class="admin-info-item"><span>الحالة الحالية</span><strong><x-admin.status-badge :value="$application->status" /></strong></div>
                </div>
            </x-admin.section-card>

            <x-admin.section-card title="الوثائق المرفوعة" subtitle="الملفات المؤرشفة ضمن التخزين الداخلي الآمن، مع تنزيل مباشر للمراجعة.">
                <div class="space-y-3">
                    @forelse ($application->files as $file)
                        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 md:flex-row md:items-center md:justify-between">
                            <div>
                                <div class="font-bold text-primary">{{ $file->file_type }}</div>
                                <div class="mt-1 text-sm text-slate-600">{{ $file->original_name }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $file->mime_type }} • {{ number_format($file->size_bytes / 1024, 1) }} KB</div>
                            </div>
                            <a href="{{ route('admin.files.download', $file) }}" class="admin-button-secondary">تنزيل الملف</a>
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-slate-500">لم يتم رفع أي وثائق لهذا الطلب بعد.</div>
                    @endforelse
                </div>
            </x-admin.section-card>
        </div>

        <div class="space-y-6 xl:sticky xl:top-6 xl:self-start">
            <x-admin.section-card title="ملخص التنقيط" subtitle="عرض مباشر للمجموع الحالي وأثر النقاط الإضافية الإدارية.">
                <div class="rounded-3xl bg-primary px-6 py-8 text-white shadow-lg shadow-slate-900/15">
                    <div class="text-sm font-semibold text-slate-300">المجموع النهائي المباشر</div>
                    <div class="mt-3 text-5xl font-extrabold text-accent">{{ number_format($liveFinalTotal, 2) }}</div>
                    <div class="mt-4 grid gap-3 text-sm text-slate-100">
                        <div class="flex items-center justify-between rounded-2xl bg-white/8 px-4 py-3">
                            <span>المجموع الأساسي</span>
                            <strong>{{ number_format($baseTotal, 2) }}</strong>
                        </div>
                        <div class="flex items-center justify-between rounded-2xl bg-white/8 px-4 py-3">
                            <span>إضافة إدارية مباشرة</span>
                            <strong>{{ number_format($liveExtraPoints, 2) }}</strong>
                        </div>
                    </div>
                </div>

                @if ($selectedRule)
                    <div class="mt-4 rounded-2xl border border-accent/50 bg-amber-50 px-4 py-4 text-sm text-amber-900">
                        <div class="font-extrabold">القاعدة المختارة حاليًا</div>
                        <div class="mt-2">{{ $selectedRule->display_order }}. {{ $selectedRule->label }}</div>
                        <div class="mt-1 text-xs text-amber-800">نوع الإدخال: {{ $selectedRule->input_type }} | النقاط المرجعية: {{ number_format((float) $selectedRule->points, 2) }}</div>
                    </div>
                @endif
            </x-admin.section-card>

            <x-admin.section-card title="قسم التنقيط" subtitle="إدخال واضح مع سجل منظم للنقاط المحفوظة.">
                <form wire:submit="saveScore" class="space-y-4">
                    <div>
                        <label class="admin-label">قاعدة التنقيط</label>
                        <select wire:model.live="score_rule_id" class="admin-input mt-2">
                            <option value="">اختر قاعدة</option>
                            @foreach ($scoreRules as $rule)
                                <option value="{{ $rule->id }}">{{ $rule->display_order }}. {{ $rule->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="admin-label">القيمة المدخلة</label>
                        <input type="text" wire:model.live="input_value" class="admin-input mt-2" placeholder="مثال: 1 أو yes أو excellent">
                    </div>
                    <div>
                        <label class="admin-label">نقاط إضافية إدارية</label>
                        <input type="number" min="0" step="0.01" wire:model.live="admin_extra_points" class="admin-input mt-2">
                    </div>
                    <div>
                        <label class="admin-label">ملاحظات</label>
                        <textarea wire:model.live="note" rows="4" class="admin-input mt-2" placeholder="أضف تعليقًا مختصرًا يوضح أساس القرار إن لزم."></textarea>
                    </div>
                    <button type="submit" class="admin-button-primary w-full justify-center" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="saveScore">حفظ التنقيط</span>
                        <span wire:loading wire:target="saveScore">جارٍ الحفظ...</span>
                    </button>
                </form>

                <div class="mt-6 admin-table-wrap">
                    <div class="overflow-x-auto">
                        <table class="admin-table min-w-full">
                            <thead>
                                <tr>
                                    <th>الترتيب</th>
                                    <th>القاعدة</th>
                                    <th>القيمة</th>
                                    <th>النقطة</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($application->scores as $score)
                                    <tr>
                                        <td class="font-bold text-slate-500">{{ $score->scoreRule?->display_order ?? '—' }}</td>
                                        <td class="font-semibold text-primary">{{ $score->scoreRule?->label }}</td>
                                        <td class="text-slate-600">{{ $score->input_value ?? '—' }}</td>
                                        <td class="font-extrabold text-primary">{{ number_format((float) $score->computed_score, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">لم يتم إدخال أي نقاط بعد.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </x-admin.section-card>

            <x-admin.section-card title="تحديث الحالة" subtitle="يُفضّل استعمال هذا القسم بعد استكمال المراجعة والتنقيط.">
                <div x-data="{ confirmStatus: false }" class="space-y-4">
                    <div class="admin-warning-card">
                        تغيير الحالة يؤثر على المتابعة الإدارية للملف. راجع المجموع والوثائق قبل تثبيت القرار النهائي.
                    </div>

                    <div>
                        <label class="admin-label">الحالة الجديدة</label>
                        <select wire:model.live="status" class="admin-input mt-2">
                            @foreach ($statusOptions as $option)
                                <option value="{{ $option->value }}">{{ ['draft' => 'مسودة', 'submitted' => 'مصرح به', 'under_review' => 'قيد الدراسة', 'accepted' => 'مقبول', 'rejected' => 'مرفوض'][$option->value] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <button type="button" @click="confirmStatus = true" class="admin-button-primary w-full justify-center">تحديث الحالة</button>

                    <div x-cloak x-show="confirmStatus" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 px-4">
                        <div @click.outside="confirmStatus = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                            <h3 class="text-xl font-extrabold text-primary">تأكيد تغيير الحالة</h3>
                            <p class="mt-3 text-sm leading-7 text-slate-600">سيتم اعتماد الحالة المحددة لهذا الملف وحفظها مباشرة في النظام.</p>
                            <div class="mt-3 rounded-2xl bg-slate-50 px-4 py-3 text-sm font-bold text-primary">الحالة المختارة: {{ ['draft' => 'مسودة', 'submitted' => 'مصرح به', 'under_review' => 'قيد الدراسة', 'accepted' => 'مقبول', 'rejected' => 'مرفوض'][$status] ?? $status }}</div>
                            <div class="mt-6 flex gap-3">
                                <button type="button" @click="confirmStatus = false" class="admin-button-secondary flex-1 justify-center">إلغاء</button>
                                <button type="button" @click="$wire.updateStatus(); confirmStatus = false" class="admin-button-primary flex-1 justify-center">تأكيد</button>
                            </div>
                        </div>
                    </div>
                </div>
            </x-admin.section-card>
        </div>
    </div>
</div>
