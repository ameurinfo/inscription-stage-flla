<div>
    <x-admin.page-header
        title="لوحة القيادة"
        subtitle="نظرة سريعة على حركة الملفات والمترشحين داخل المنصة الإدارية."
    />

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        <x-admin.stat-card title="إجمالي المترشحين" :value="$stats['total_candidates']" hint="القائمة البيضاء المعتمدة" />
        <x-admin.stat-card title="الطلبات المودعة" :value="$stats['submitted']" hint="في انتظار المعالجة" />
        <x-admin.stat-card title="قيد الدراسة" :value="$stats['under_review']" hint="ملفات قيد التقييم" />
        <x-admin.stat-card title="المقبولة" :value="$stats['accepted']" hint="تمت الموافقة عليها" />
        <x-admin.stat-card title="المرفوضة" :value="$stats['rejected']" hint="قرارات نهائية بالرفض" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <x-admin.section-card title="أحدث الطلبات" subtitle="آخر الملفات المرسلة أو المحينة داخل النظام.">
            <div class="overflow-hidden rounded-2xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-right text-slate-600">
                        <tr>
                            <th class="px-4 py-3 font-extrabold">المترشح</th>
                            <th class="px-4 py-3 font-extrabold">الصنف</th>
                            <th class="px-4 py-3 font-extrabold">الحالة</th>
                            <th class="px-4 py-3 font-extrabold">المجموع</th>
                            <th class="px-4 py-3 font-extrabold">الإرسال</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($recentApplications as $application)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-primary">
                                    <a href="{{ route('admin.applications.show', $application) }}" wire:navigate class="hover:text-accent">
                                        {{ $application->eligibleCandidate?->last_name_ar }} {{ $application->eligibleCandidate?->first_name_ar }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ ['professors' => 'أساتذة', 'assistants' => 'أساتذة مساعدين', 'admins' => 'إداريون'][$application->category] ?? $application->category }}</td>
                                <td class="px-4 py-3"><x-admin.status-badge :value="$application->status" /></td>
                                <td class="px-4 py-3 font-bold text-primary">{{ number_format((float) ($application->scoreTotal?->final_total ?? 0), 2) }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ optional($application->submitted_at)->format('Y-m-d') ?? 'غير محدد' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">لا توجد طلبات حديثة بعد.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.section-card>

        <x-admin.section-card title="آخر الأحداث" subtitle="سجل مختصر للعمليات الأخيرة داخل المنصة.">
            <div class="space-y-3">
                @forelse ($recentLogs as $log)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3">
                        <div class="text-sm font-bold text-primary">{{ $log->action }}</div>
                        <div class="mt-1 text-xs text-slate-500">{{ $log->created_at?->format('Y-m-d H:i') }}</div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-8 text-center text-slate-500">لا توجد أحداث مسجلة لعرضها.</div>
                @endforelse
            </div>
        </x-admin.section-card>
    </div>
</div>
