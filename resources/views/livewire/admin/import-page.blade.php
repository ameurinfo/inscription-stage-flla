<div>
    <x-admin.page-header
        title="استيراد المترشحين"
        subtitle="رفع ملف Excel بصيغة xlsx لتحديث اللائحة البيضاء، مع تأكيد قبل التنفيذ وملخص واضح للنتيجة."
    />

    @if ($feedbackMessage)
        <div class="mb-6 rounded-2xl border px-5 py-4 shadow-sm {{ $feedbackType === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            <div class="text-base font-extrabold">
                {{ $feedbackType === 'success' ? 'تم تنفيذ عملية الاستيراد' : 'تعذر تنفيذ عملية الاستيراد' }}
            </div>
            <p class="mt-2 text-sm leading-7">{{ $feedbackMessage }}</p>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1.05fr_0.95fr]">
        <x-admin.section-card title="رفع الملف" subtitle="الحقول الإلزامية داخل الملف: passport_number و dossier_number و birth_date.">
            <div x-data="{ confirmImport: false }" class="space-y-5">
                <form class="space-y-5" @submit.prevent="confirmImport = true">
                    <div>
                        <label class="admin-label">ملف Excel</label>
                        <input type="file" wire:model="file" accept=".xlsx" class="admin-input mt-2 file:ml-4 file:rounded-xl file:border-0 file:bg-accent file:px-4 file:py-2 file:font-bold file:text-slate-950">
                        <div wire:loading wire:target="file" class="mt-2 text-sm font-semibold text-slate-500">جارٍ رفع الملف...</div>
                    </div>
                    <div class="admin-warning-card">
                        سيقوم النظام بتحديث السجلات الموجودة أو إنشاء سجلات جديدة فقط داخل جدول اللائحة البيضاء. راجع الملف قبل المتابعة.
                    </div>
                    <button type="submit" class="admin-button-primary justify-center" wire:loading.attr="disabled">تنفيذ الاستيراد</button>
                </form>

                <div x-cloak x-show="confirmImport" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 px-4">
                    <div @click.outside="confirmImport = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
                        <h3 class="text-xl font-extrabold text-primary">تأكيد عملية الاستيراد</h3>
                        <p class="mt-3 text-sm leading-7 text-slate-600">سيتم تحليل الملف وتطبيق التحديثات مباشرة على قائمة المترشحين المؤهلين.</p>
                        <div class="mt-6 flex gap-3">
                            <button type="button" @click="confirmImport = false" class="admin-button-secondary flex-1 justify-center">إلغاء</button>
                            <button type="button" @click="$wire.importCandidates(); confirmImport = false" class="admin-button-primary flex-1 justify-center">
                                <span wire:loading.remove wire:target="importCandidates">تأكيد الاستيراد</span>
                                <span wire:loading wire:target="importCandidates">جارٍ التنفيذ...</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </x-admin.section-card>

        <x-admin.section-card title="ملاحظات عملية" subtitle="إرشادات سريعة قبل الاستيراد والنتيجة بعد اكتماله.">
            <ul class="space-y-3 text-sm leading-7 text-slate-600">
                <li>يجب أن تكون الأرقام المرجعية موحدة وخالية من الفراغات غير الضرورية.</li>
                <li>الاستيراد يعتمد على upsert ويحدّث السجلات السابقة عند تطابق رقم الجواز أو رقم الملف.</li>
                <li>يتم تسجيل عملية الاستيراد في سجل التدقيق الداخلي مع وقت التنفيذ وعدد الصفوف المعالجة.</li>
            </ul>

            @if ($importResult)
                <div class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4 text-sm text-emerald-800">
                    <div class="font-bold">تم الاستيراد بنجاح</div>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-2xl bg-white/70 px-4 py-3">
                            <div class="text-xs font-bold text-emerald-700">عدد السجلات الجديدة</div>
                            <div class="mt-1 text-2xl font-extrabold">{{ $importResult['inserted_count'] ?? 0 }}</div>
                        </div>
                        <div class="rounded-2xl bg-white/70 px-4 py-3">
                            <div class="text-xs font-bold text-emerald-700">عدد السجلات المحينة</div>
                            <div class="mt-1 text-2xl font-extrabold">{{ $importResult['updated_count'] ?? 0 }}</div>
                        </div>
                    </div>
                    <div class="mt-3">عدد الصفوف المعالجة: {{ $importResult['rows'] }}</div>
                    <div>وقت التنفيذ: {{ $importResult['imported_at'] }}</div>
                </div>
            @else
                <div class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm leading-7 text-slate-500">
                    بعد تنفيذ الاستيراد سيعرض النظام هنا عدد السجلات الجديدة، وعدد السجلات التي تم تحيينها، ووقت العملية.
                </div>
            @endif
        </x-admin.section-card>
    </div>
</div>