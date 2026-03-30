@props(['title', 'subtitle' => null, 'actions' => null])

<div class="mb-6 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
    <div>
        <h2 class="text-3xl font-extrabold text-primary">{{ $title }}</h2>
        @if ($subtitle)
            <p class="mt-2 text-sm leading-7 text-slate-600">{{ $subtitle }}</p>
        @endif
    </div>

    @if ($actions)
        <div>{{ $actions }}</div>
    @endif
</div>
