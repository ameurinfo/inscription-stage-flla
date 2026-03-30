<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ? $title.' | منصة الحركية' : 'منصة الحركية' }}</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="admin-body">
        <div class="min-h-screen bg-[radial-gradient(circle_at_top,#fff8e6,transparent_22%),linear-gradient(180deg,#faf7f0_0%,#f3efe6_100%)]">
            <header class="border-b border-slate-800/10 bg-primary text-white shadow-lg shadow-slate-900/10">
                <div class="mx-auto max-w-6xl px-4 py-6 lg:px-6">
                    <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <p class="text-sm font-semibold tracking-[0.3em] text-accent/80">MOBILITY PLATFORM</p>
                            <h1 class="mt-2 text-2xl font-extrabold">بوابة المترشح للحركية الجامعية</h1>
                            <p class="mt-1 text-sm text-slate-200">منصة داخلية مخصصة للمترشحين الواردة أسماؤهم ضمن القوائم المعتمدة فقط.</p>
                        </div>

                        @if (($showCandidateNav ?? false) === true)
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                                <a href="{{ route('candidate.portal') }}" class="inline-flex items-center justify-center rounded-2xl border border-white/15 bg-white/5 px-4 py-2 text-sm font-bold text-white transition hover:bg-white/10">
                                    بوابة الطلب
                                </a>
                                <form method="POST" action="{{ route('candidate.logout') }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center rounded-2xl border border-accent/50 bg-accent px-4 py-2 text-sm font-extrabold text-slate-950 transition hover:bg-[#f0c767]">
                                        إنهاء الجلسة
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </header>

            <main class="mx-auto max-w-6xl px-4 py-8 lg:px-6">
                @php($candidateFlashStatus = app()->bound('session.store') ? app('session.store')->get('status') : null)
                @if ($candidateFlashStatus)
                    <div class="admin-alert admin-alert-success mb-6">
                        <div class="font-extrabold">تمت العملية بنجاح</div>
                        <div class="mt-1">{{ $candidateFlashStatus }}</div>
                    </div>
                @endif

                @php($candidateErrors = isset($errors) ? $errors->all() : [])
                @if (! empty($candidateErrors))
                    <div class="admin-alert admin-alert-error mb-6">
                        <div class="font-extrabold">تعذر إتمام العملية</div>
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($candidateErrors as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>

            <footer class="border-t border-slate-200 bg-white/80 py-5 text-center text-sm text-slate-500">
                هذه البوابة مخصصة للمترشحين المسجلين مسبقًا في القوائم الرسمية فقط.
            </footer>
        </div>

        @livewireScripts
    </body>
</html>