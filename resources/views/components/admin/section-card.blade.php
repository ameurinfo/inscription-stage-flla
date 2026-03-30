@props(['title', 'subtitle' => null])

<section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-900/5">
    <div class="mb-5 flex items-center justify-between gap-3">
        <div>
            <h3 class="text-xl font-extrabold text-primary">{{ $title }}</h3>
            @if ($subtitle)
                <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    {{ $slot }}
</section>
