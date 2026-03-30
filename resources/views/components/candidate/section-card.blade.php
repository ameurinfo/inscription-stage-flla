@props(['title', 'subtitle' => null])

<section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm shadow-slate-900/5">
    <div class="mb-5">
        <h3 class="text-xl font-extrabold text-primary">{{ $title }}</h3>
        @if ($subtitle)
            <p class="mt-2 text-sm leading-7 text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>

    {{ $slot }}
</section>