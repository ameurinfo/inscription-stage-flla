<div>
    <x-admin.page-header
        title="الإعدادات التشغيلية"
        subtitle="إدارة القواعد الزمنية وخيارات التحقق والرفع مع شروحات وتحذيرات أوضح للمستخدم الإداري."
    />

    <form wire:submit="save" class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <x-admin.section-card title="فترة استقبال الطلبات" subtitle="تحديد ما إذا كانت المنصة تقبل الإيداع حاليًا وربط ذلك بنافذة زمنية مضبوطة.">
            <div class="space-y-5">
                <label class="flex items-center justify-between rounded-2xl border border-slate-200 px-4 py-4">
                    <div>
                        <div class="font-bold text-primary">تفعيل نافذة الاستقبال</div>
                        <div class="text-sm text-slate-500">عند التفعيل يتم احترام تاريخ البداية والنهاية قبل قبول الطلبات من المترشحين المتحقق منهم.</div>
                    </div>
                    <input type="checkbox" wire:model="application_window_enabled" class="h-5 w-5 rounded border-slate-300 text-accent focus:ring-accent">
                </label>

                <div class="admin-warning-card">
                    تعطيل هذه النافذة يسمح باستقبال الطلبات في أي وقت. استخدم هذا الخيار فقط عندما تكون سياسة الاستقبال مفتوحة إداريًا.
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="admin-label">تاريخ البداية</label>
                        <input type="datetime-local" wire:model="application_start_at" class="admin-input mt-2">
                        <p class="mt-2 text-xs text-slate-500">أول توقيت يصبح فيه الإيداع مسموحًا عند تفعيل النافذة.</p>
                    </div>
                    <div>
                        <label class="admin-label">تاريخ النهاية</label>
                        <input type="datetime-local" wire:model="application_end_at" class="admin-input mt-2">
                        <p class="mt-2 text-xs text-slate-500">آخر توقيت يبقى فيه الإيداع متاحًا للمترشحين.</p>
                    </div>
                </div>
            </div>
        </x-admin.section-card>

        <x-admin.section-card title="التحكم في المزايا" subtitle="تفعيل وتعطيل الوظائف الحساسة في وقت التشغيل مع تنبيه واضح حول أثر كل خيار.">
            <div class="space-y-4">
                <label class="flex items-center justify-between rounded-2xl border border-slate-200 px-4 py-4">
                    <div>
                        <span class="block font-bold text-primary">التحقق من المترشحين</span>
                        <span class="mt-1 block text-sm text-slate-500">عند التعطيل، لن يتمكن أي مترشح من الولوج عبر بيانات التحقق الثلاثية.</span>
                    </div>
                    <input type="checkbox" wire:model="candidate_verification_enabled" class="h-5 w-5 rounded border-slate-300 text-accent focus:ring-accent">
                </label>
                <label class="flex items-center justify-between rounded-2xl border border-slate-200 px-4 py-4">
                    <div>
                        <span class="block font-bold text-primary">السماح بالاستيراد</span>
                        <span class="mt-1 block text-sm text-slate-500">عند التعطيل، يتم حظر استيراد ملفات Excel الخاصة باللائحة البيضاء بالكامل.</span>
                    </div>
                    <input type="checkbox" wire:model="import_enabled" class="h-5 w-5 rounded border-slate-300 text-accent focus:ring-accent">
                </label>
                <div class="admin-warning-card">
                    هذه المفاتيح حساسة تشغيليًا. أي تعديل غير مدروس قد يوقف التحقق أو الاستيراد عن المستخدمين الإداريين والمترشحين.
                </div>
            </div>
        </x-admin.section-card>

        <x-admin.section-card title="إعدادات الملفات" subtitle="ضبط الحدود الحالية لرفع الوثائق المرفقة من طرف المترشحين.">
            <div class="space-y-5">
                <div>
                    <label class="admin-label">أقصى حجم ملف بالميغابايت</label>
                    <input type="number" min="1" max="50" wire:model="max_file_size_mb" class="admin-input mt-2">
                    <p class="mt-2 text-xs text-slate-500">يُطبق هذا الحد مباشرة على واجهات رفع الملفات الخاصة بالمترشحين.</p>
                </div>
                <div>
                    <label class="admin-label">أنواع MIME المسموح بها</label>
                    <textarea wire:model="allowed_mime_types" rows="6" class="admin-input mt-2" placeholder="application/pdf&#10;image/jpeg&#10;image/png"></textarea>
                    <p class="mt-2 text-xs text-slate-500">اكتب كل نوع في سطر مستقل. مثال: PDF أو صور JPEG/PNG.</p>
                </div>
            </div>
        </x-admin.section-card>

        <x-admin.section-card title="حفظ التغييرات" subtitle="تُحفظ الإعدادات في جدول settings ويُسجل المستخدم الذي أجرى التعديل في السجل الداخلي.">
            <div class="space-y-4 text-sm leading-7 text-slate-600">
                <p>هذه الإعدادات تُطبَّق مباشرة على التحقق من المترشحين، الاستيراد، ورفع الملفات.</p>
                <div class="admin-warning-card">
                    راجع التواريخ والمفاتيح الحساسة قبل الحفظ، خاصة في فترات استقبال الملفات أو أثناء العمل الميداني اليومي.
                </div>
                <button type="submit" class="admin-button-primary w-full justify-center" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">حفظ الإعدادات</span>
                    <span wire:loading wire:target="save">جارٍ الحفظ...</span>
                </button>
            </div>
        </x-admin.section-card>
    </form>
</div>
