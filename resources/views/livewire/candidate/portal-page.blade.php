<div class="space-y-6">
    <x-admin.page-header
        title="بوابة المترشح"
        subtitle="راجعوا بياناتكم الرسمية، أكملوا معطيات الطلب، ثم ارفعوا الوثائق المطلوبة ضمن نفس المسار الآمن."
    />

    <div class="grid gap-6 xl:grid-cols-[1.2fr_0.85fr]">
        <div class="space-y-6">
            <x-candidate.section-card title="بيانات المترشح" subtitle="هذه المعطيات مرجعية ومأخوذة مباشرة من القائمة المعتمدة، لذلك لا يمكن تعديلها من هذه الواجهة.">
                <div class="mb-5 rounded-2xl border border-accent/30 bg-amber-50 px-4 py-4 text-sm leading-7 text-amber-900">
                    <div class="font-extrabold">الفئة الرسمية: {{ $categoryLabel }}</div>
                    <div class="mt-1">{{ $categoryHint }}</div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <x-candidate.readonly-field label="الاسم بالعربية" :value="trim(($candidate->last_name_ar ?? '').' '.($candidate->first_name_ar ?? ''))" />
                    <x-candidate.readonly-field label="الاسم بالفرنسية" :value="trim(($candidate->last_name_fr ?? '').' '.($candidate->first_name_fr ?? ''))" />
                    <x-candidate.readonly-field label="رقم جواز السفر" :value="$candidate->passport_number" />
                    <x-candidate.readonly-field label="رقم الملف" :value="$candidate->dossier_number" />
                    <x-candidate.readonly-field label="الفئة" :value="$categoryLabel" />
                    <x-candidate.readonly-field label="الكلية / المصلحة" :value="$candidate->faculty" />
                    <x-candidate.readonly-field label="الرتبة" :value="$candidate->grade" />
                    <x-candidate.readonly-field label="الهاتف" :value="$candidate->phone" />
                    <x-candidate.readonly-field label="العنوان" :value="$candidate->address" />
                    <x-candidate.readonly-field label="تاريخ الميلاد" :value="optional($candidate->birth_date)->format('Y-m-d')" />
                </div>
            </x-candidate.section-card>

            <x-candidate.section-card title="استمارة الطلب" subtitle="يتم حفظ الطلب باسمكم مباشرة، ولا يمكن إنشاء ملف مترشح مستقل خارج السجل المرجعي.">
                @if ($submissionWindowEnabled)
                    <div class="mb-5 {{ $submissionAllowed ? 'admin-alert admin-alert-warning' : 'admin-alert admin-alert-error' }}">
                        <div class="font-extrabold">فترة استقبال الطلبات</div>
                        <div class="mt-1">{{ $submissionWindowMessage }}</div>
                        @if ($applicationWindowStartsAt || $applicationWindowEndsAt)
                            <div class="mt-2 text-sm">
                                @if ($applicationWindowStartsAt)
                                    <div>بداية الفترة: {{ $applicationWindowStartsAt }}</div>
                                @endif
                                @if ($applicationWindowEndsAt)
                                    <div>نهاية الفترة: {{ $applicationWindowEndsAt }}</div>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif

                <form wire:submit="saveApplication" class="space-y-5">
                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label class="admin-label">الفئة</label>
                            <input type="text" value="{{ $categoryLabel }}" class="admin-input mt-2 bg-slate-100 text-slate-500" disabled>
                        </div>

                        <div>
                            <label class="admin-label" for="destination_type">نوع الوجهة</label>
                            <select id="destination_type" wire:model.defer="destination_type" class="admin-input mt-2">
                                <option value="">اختر نوع الوجهة</option>
                                @foreach ($destinationTypeOptions as $option)
                                    <option value="{{ $option->value }}">{{ $option->value === 'anglo' ? 'أنجلو ساكسون' : 'عام' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label class="admin-label" for="destination_label">الوجهة المقترحة</label>
                            <input id="destination_label" type="text" wire:model.defer="destination_label" class="admin-input mt-2" placeholder="مثال: جامعة أو مركز بحث أو مؤسسة استقبال">
                        </div>

                        <div>
                            <label class="admin-label" for="proposed_date">التاريخ المقترح</label>
                            <input id="proposed_date" type="date" wire:model.defer="proposed_date" class="admin-input mt-2">
                        </div>

                        <div>
                            <label class="admin-label" for="duration_days">عدد الأيام</label>
                            <input id="duration_days" type="number" min="1" max="365" wire:model.defer="duration_days" class="admin-input mt-2" placeholder="أدخل مدة الحركية بالأيام">
                        </div>

                        <div class="md:col-span-2">
                            <label class="admin-label" for="is_first_training">هل هذه أول حركية؟</label>
                            <select id="is_first_training" wire:model.defer="is_first_training" class="admin-input mt-2">
                                <option value="1">نعم، هذه أول حركية</option>
                                <option value="0">لا، سبق لي الاستفادة</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="admin-button-primary w-full justify-center" @disabled($submissionWindowEnabled && ! $submissionAllowed) wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="saveApplication">حفظ الطلب</span>
                        <span wire:loading wire:target="saveApplication">جارٍ الحفظ...</span>
                    </button>
                </form>
            </x-candidate.section-card>

            <x-candidate.section-card title="رفع الوثائق" subtitle="ترفع الوثائق إلى التخزين الداخلي الآمن وتربط مباشرة بالطلب المحفوظ.">
                <div class="mb-5 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 text-sm leading-7 text-slate-600">
                    <div class="font-extrabold text-primary">قيود الرفع المعتمدة</div>
                    <div class="mt-1">الحد الأقصى لحجم الملف: {{ $maxFileSizeMb }} MB</div>
                    <div>الأنواع المسموح بها: {{ implode('، ', $allowedMimeTypes) }}</div>
                </div>

                @if (! $application)
                    <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-10 text-center text-slate-500">
                        لا يوجد طلب محفوظ بعد. يمكنكم تعبئة النموذج أعلاه وحفظه أولًا، ثم العودة إلى هذا القسم لرفع الوثائق.
                    </div>
                @else
                    <form wire:submit="uploadCandidateFile" class="grid gap-5 lg:grid-cols-[1fr_1fr_auto] lg:items-end">
                        <div>
                            <label class="admin-label" for="file_type">نوع الوثيقة</label>
                            <input id="file_type" type="text" wire:model.defer="file_type" class="admin-input mt-2" placeholder="مثال: شهادة عمل، دعوة، برنامج تنقل">
                        </div>

                        <div>
                            <label class="admin-label" for="file">اختيار الملف</label>
                            <input id="file" type="file" wire:model="file" class="admin-input mt-2 file:ml-4 file:rounded-xl file:border-0 file:bg-primary file:px-4 file:py-2 file:text-sm file:font-bold file:text-white hover:file:bg-slate-700">
                        </div>

                        <button type="submit" class="admin-button-secondary w-full justify-center lg:w-auto" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="uploadCandidateFile,file">رفع الوثيقة</span>
                            <span wire:loading wire:target="uploadCandidateFile,file">جارٍ الرفع...</span>
                        </button>
                    </form>

                    <div class="mt-6 space-y-3">
                        @forelse ($application->files as $file)
                            <div class="rounded-2xl border border-slate-200 bg-white px-4 py-4 shadow-sm shadow-slate-900/5">
                                <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                                    <div>
                                        <div class="font-extrabold text-primary">{{ $file->file_type }}</div>
                                        <div class="mt-1 text-sm text-slate-600">{{ $file->original_name }}</div>
                                        <div class="mt-1 text-xs text-slate-500">{{ $file->mime_type }} • {{ number_format($file->size_bytes / 1024, 1) }} KB • {{ $file->created_at?->format('Y-m-d H:i') }}</div>
                                    </div>
                                    <div class="text-xs font-bold text-slate-500">تم حفظ الوثيقة داخل النظام</div>
                                </div>
                            </div>
                        @empty
                            <div class="rounded-2xl border border-dashed border-slate-300 px-4 py-8 text-center text-slate-500">
                                لم يتم رفع أي وثيقة بعد.
                            </div>
                        @endforelse
                    </div>
                @endif
            </x-candidate.section-card>
        </div>

        <div class="space-y-6 xl:sticky xl:top-6 xl:self-start">
            <x-candidate.section-card title="ملخص الطلب" subtitle="متابعة سريعة لحالة الملف وآخر المعطيات المسجلة.">
                <div class="space-y-4">
                    <div class="rounded-3xl bg-primary px-6 py-7 text-white shadow-lg shadow-slate-900/15">
                        <div class="text-sm font-semibold text-slate-300">الحالة الحالية</div>
                        <div class="mt-3 flex items-center gap-3">
                            <x-candidate.status-badge :value="$application?->status ?? 'draft'" />
                            <span class="text-sm text-slate-200">{{ $application ? 'تم إنشاء طلب باسمكم داخل النظام' : 'لم يتم حفظ طلب بعد' }}</span>
                        </div>
                        @if ($application?->submitted_at)
                            <div class="mt-4 text-sm text-slate-200">تاريخ الحفظ: {{ $application->submitted_at->format('Y-m-d H:i') }}</div>
                        @endif
                    </div>

                    <div class="grid gap-4">
                        <x-candidate.readonly-field label="الوجهة الحالية" :value="$application?->destination_label" />
                        <x-candidate.readonly-field label="نوع الوجهة" :value="$application ? ($application->destination_type === 'anglo' ? 'أنجلو ساكسون' : 'عام') : null" />
                        <x-candidate.readonly-field label="عدد الأيام" :value="$application?->duration_days ? (string) $application->duration_days : null" />
                        <x-candidate.readonly-field label="الوثائق المرفوعة" :value="$application ? (string) $application->files->count() : '0'" />
                        <x-candidate.readonly-field label="المجموع النهائي" :value="$application?->scoreTotal?->final_total !== null ? number_format((float) $application->scoreTotal->final_total, 2) : 'قيد المعالجة'" />
                    </div>
                </div>
            </x-candidate.section-card>

            <x-candidate.section-card title="المراجعة النهائية" subtitle="راجعوا هذه النقاط قبل إنهاء الجلسة أو انتظار معالجة الملف.">
                <div class="space-y-4 text-sm leading-7 text-slate-600">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <div class="font-extrabold text-primary">ما الذي يحدث بعد الحفظ؟</div>
                        <ul class="mt-2 space-y-2">
                            <li>يتم تسجيل الطلب مباشرة باسمكم وربطه بالهوية المرجعية المستوردة مسبقًا.</li>
                            <li>يمكن للإدارة مراجعة الوثائق ثم الانتقال إلى دراسة الملف والتنقيط وتحديث الحالة.</li>
                            <li>إذا احتجتم إلى تعديل المعطيات قبل انتهاء الفترة المسموح بها، يمكنكم الرجوع إلى نفس الجلسة وتحديث الطلب.</li>
                        </ul>
                    </div>

                    <div class="rounded-2xl border border-accent/30 bg-amber-50 px-4 py-4 text-amber-900">
                        <div class="font-extrabold">تذكير مهم</div>
                        <div class="mt-1">لا يتم قبول أي مترشح من خارج اللائحة المعتمدة، كما لا تكشف المنصة أسباب الرفض التفصيلية حفاظًا على سرية التحقق.</div>
                    </div>
                </div>
            </x-candidate.section-card>
        </div>
    </div>
</div>