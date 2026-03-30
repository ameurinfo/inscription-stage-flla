@props(['value'])

@php
    $map = [
        'draft' => ['label' => 'مسودة', 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
        'submitted' => ['label' => 'مصرح به', 'class' => 'bg-slate-100 text-slate-800 border-slate-300'],
        'under_review' => ['label' => 'قيد الدراسة', 'class' => 'bg-amber-50 text-amber-900 border-amber-300'],
        'accepted' => ['label' => 'مقبول', 'class' => 'bg-emerald-50 text-emerald-800 border-emerald-300'],
        'rejected' => ['label' => 'مرفوض', 'class' => 'bg-red-50 text-red-700 border-red-300'],
    ];
    $current = $map[$value] ?? ['label' => $value, 'class' => 'bg-slate-100 text-slate-700 border-slate-200'];
@endphp

<span class="inline-flex rounded-full border px-3 py-1 text-xs font-extrabold shadow-sm {{ $current['class'] }}">
    {{ $current['label'] }}
</span>
