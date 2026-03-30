<div class="grid gap-6 lg:grid-cols-[1fr_1.1fr] lg:items-start">
    <x-candidate.section-card title="الولوج إلى بوابة المترشح" subtitle="يرجى إدخال المعطيات الرسمية المطابقة تمامًا للبيانات المستوردة في اللائحة المعتمدة.">
        <div class="space-y-5 text-sm leading-8 text-slate-600">
            <p>
                هذه البوابة غير مفتوحة للترشح الحر. لا يمكن الولوج إلا للمترشحين الموجودين مسبقًا ضمن قاعدة البيانات المرجعية.
            </p>

            <div class="rounded-2xl border border-accent/40 bg-amber-50 px-4 py-4 text-amber-900">
                <div class="font-extrabold">قبل البدء</div>
                <ul class="mt-2 space-y-2 text-sm leading-7">
                    <li>استعملوا رقم جواز السفر ورقم الملف وتاريخ الميلاد كما هي واردة في السجل الرسمي.</li>
                    <li>في حالة عدم المطابقة، سيظهر إشعار عام فقط من دون كشف سبب الرفض حفاظًا على سرية البيانات.</li>
                    <li>بعد التحقق الناجح، يمكنكم تعبئة الطلب ورفع الوثائق داخل نفس الجلسة.</li>
                </ul>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="admin-info-item"><span>نوع الولوج</span><strong>تحقق مسبق</strong></div>
                <div class="admin-info-item"><span>مصدر البيانات</span><strong>القائمة المعتمدة</strong></div>
                <div class="admin-info-item sm:col-span-2"><span>ملاحظة</span><strong>لا يمكن إنشاء حساب أو ملف مترشح جديد من هذه الواجهة.</strong></div>
            </div>
        </div>
    </x-candidate.section-card>

    <x-candidate.section-card title="التحقق من الهوية" subtitle="أدخلوا البيانات الثلاثة المطلوبة كما وردت في الوثائق الرسمية.">
        @unless ($verificationEnabled)
            <div class="admin-alert admin-alert-warning mb-5">
                <div class="font-extrabold">خدمة التحقق متوقفة مؤقتًا</div>
                <div class="mt-1">تم إيقاف التحقق من المترشحين وفق الإعدادات الحالية. يرجى المحاولة لاحقًا.</div>
            </div>
        @endunless

        @if ($feedbackMessage)
            <div class="mb-5 rounded-2xl border px-5 py-4 shadow-sm {{ $feedbackType === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
                <div class="font-extrabold">
                    {{ $feedbackType === 'success' ? 'تم التحقق بنجاح' : 'تعذر إتمام عملية الولوج' }}
                </div>
                <p class="mt-2 text-sm leading-7">{{ $feedbackMessage }}</p>
            </div>
        @endif

        <form wire:submit="verifyCandidate" class="space-y-5">
            <div>
                <label class="admin-label" for="passport_number">رقم جواز السفر</label>
                <input id="passport_number" type="text" wire:model.defer="passport_number" class="admin-input mt-2" placeholder="أدخل رقم جواز السفر" autocomplete="off">
                @error('passport_number')
                    <p class="mt-2 text-sm font-bold text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="admin-label" for="dossier_number">رقم الملف</label>
                <input id="dossier_number" type="text" wire:model.defer="dossier_number" class="admin-input mt-2" placeholder="أدخل رقم الملف" autocomplete="off">
                @error('dossier_number')
                    <p class="mt-2 text-sm font-bold text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="admin-label" for="birth_date">تاريخ الميلاد</label>
                <input id="birth_date" type="date" wire:model.defer="birth_date" class="admin-input mt-2">
                @error('birth_date')
                    <p class="mt-2 text-sm font-bold text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            @error('credentials')
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-bold text-rose-800">{{ $message }}</div>
            @enderror

            @error('settings')
                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-bold text-amber-900">{{ $message }}</div>
            @enderror

            <button type="submit" class="admin-button-primary w-full justify-center" @disabled(! $verificationEnabled) wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="verifyCandidate">التحقق والمتابعة</span>
                <span wire:loading wire:target="verifyCandidate">جارٍ التحقق...</span>
            </button>
        </form>
    </x-candidate.section-card>
</div>