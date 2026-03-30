@props(['title', 'value', 'hint' => null])

<div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-900/5">
    <div class="text-sm font-semibold text-slate-500">{{ $title }}</div>
    <div class="mt-3 text-3xl font-extrabold text-primary">{{ $value }}</div>
    @if ($hint)
        <div class="mt-2 text-xs font-semibold text-slate-400">{{ $hint }}</div>
    @endif
</div>
