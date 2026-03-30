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
        <div class="min-h-screen bg-[radial-gradient(circle_at_top,#fff8e6,transparent_28%),linear-gradient(180deg,#faf7f0_0%,#f5f2eb_100%)]">
            <header class="border-b border-slate-800/10 bg-primary text-white shadow-lg shadow-slate-900/10">
                <div class="mx-auto flex max-w-7xl flex-col gap-5 px-4 py-5 lg:flex-row lg:items-center lg:justify-between lg:px-6">
                    <div>
                        <p class="text-sm font-semibold tracking-[0.28em] text-accent/80">MOBILITY PLATFORM</p>
                        <h1 class="mt-2 text-2xl font-extrabold text-white">منصة إدارة الحركية الجامعية</h1>
                        <p class="mt-1 text-sm text-slate-200">نظام إداري داخلي لمتابعة الملفات، التنقيط، والاستيراد.</p>
                    </div>

                    <div class="flex items-center justify-between gap-4 rounded-2xl border border-white/10 bg-white/10 px-4 py-3 backdrop-blur-sm">
                        <div class="text-sm text-slate-100">
                            <div class="font-bold">{{ auth()->user()?->name }}</div>
                            <div class="text-slate-300">آخر دخول: {{ optional(auth()->user()?->last_login_at)->format('Y-m-d H:i') ?? 'غير متوفر' }}</div>
                        </div>

                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center rounded-xl border border-accent/60 bg-accent px-4 py-2 text-sm font-bold text-slate-950 transition hover:bg-[#f0c767]">
                                تسجيل الخروج
                            </button>
                        </form>
                    </div>
                </div>

                <nav class="border-t border-white/10 bg-primary/95">
                    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-2 px-4 py-3 lg:px-6">
                        @php
                            $links = [
                                ['route' => 'admin.dashboard', 'label' => 'الرئيسية'],
                                ['route' => 'admin.applications.index', 'label' => 'الطلبات'],
                                ['route' => 'admin.import', 'label' => 'الاستيراد'],
                                ['route' => 'admin.score-rules.index', 'label' => 'قواعد التنقيط'],
                                ['route' => 'admin.settings.index', 'label' => 'الإعدادات'],
                            ];
                        @endphp

                        @foreach ($links as $link)
                            <a
                                href="{{ route($link['route']) }}"
                                wire:navigate
                                class="admin-nav-link {{ request()->routeIs($link['route']) ? 'admin-nav-link-active' : '' }}"
                            >
                                {{ $link['label'] }}
                            </a>
                        @endforeach
                    </div>
                </nav>
            </header>

            <main class="mx-auto max-w-7xl px-4 py-8 lg:px-6">
                <div wire:loading.delay.flex class="admin-loading-indicator fixed inset-x-0 top-0 z-50 hidden items-center justify-center">
                    <div class="mt-3 rounded-full bg-primary px-4 py-2 text-sm font-bold text-white shadow-lg">جارٍ تنفيذ العملية...</div>
                </div>

                @if (session('status'))
                    <div class="admin-alert admin-alert-success mb-6">
                        <div class="font-extrabold">تمت العملية بنجاح</div>
                        <div class="mt-1">{{ session('status') }}</div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="admin-alert admin-alert-error mb-6">
                        <div class="font-extrabold">تعذر إتمام العملية</div>
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>

        @livewireScripts
    </body>
</html>
