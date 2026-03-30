<div>
    <x-admin.page-header
        title="قواعد التنقيط"
        subtitle="عرض القواعد المعتمدة حاليًا لكل صنف، مع تهيئة بنية قابلة للتوسعة لاحقًا نحو CRUD كامل."
    />

    <x-admin.section-card title="قائمة القواعد" subtitle="عرض مرتب حسب الصنف والترتيب الداخلي لكل قاعدة.">
        <div class="grid gap-4 border-b border-slate-200 pb-5 md:grid-cols-3">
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
                <select wire:model.live="isActive" class="admin-input mt-2">
                    <option value="all">الكل</option>
                    <option value="1">مفعلة</option>
                    <option value="0">غير مفعلة</option>
                </select>
            </div>
        </div>

        <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-primary text-right text-white">
                        <tr>
                            <th class="px-4 py-3">الصنف</th>
                            <th class="px-4 py-3">الترتيب</th>
                            <th class="px-4 py-3">الرمز</th>
                            <th class="px-4 py-3">العنوان</th>
                            <th class="px-4 py-3">نوع الإدخال</th>
                            <th class="px-4 py-3">النقاط</th>
                            <th class="px-4 py-3">الملف</th>
                            <th class="px-4 py-3">الحالة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($scoreRules as $rule)
                            <tr>
                                <td class="px-4 py-3 text-slate-600">{{ ['professors' => 'أساتذة', 'assistants' => 'أساتذة مساعدين', 'admins' => 'إداريون'][$rule->category] ?? $rule->category }}</td>
                                <td class="px-4 py-3 font-bold text-primary">{{ $rule->display_order }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $rule->code }}</td>
                                <td class="px-4 py-3 font-semibold text-primary">{{ $rule->label }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $rule->input_type }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ number_format((float) $rule->points, 2) }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $rule->requires_file ? 'مطلوب' : 'غير مطلوب' }}</td>
                                <td class="px-4 py-3">{{ $rule->is_active ? 'مفعلة' : 'معطلة' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-12 text-center text-slate-500">لا توجد قواعد تنقيط مطابقة للمعايير الحالية.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </x-admin.section-card>
</div>
