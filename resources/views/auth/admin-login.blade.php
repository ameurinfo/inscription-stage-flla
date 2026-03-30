<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>تسجيل الدخول | منصة الحركية</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="admin-body min-h-screen bg-[radial-gradient(circle_at_top,#fff8e6,transparent_24%),linear-gradient(180deg,#f8f5ee_0%,#efe9de_100%)]">
        <div class="mx-auto flex min-h-screen max-w-7xl items-center px-4 py-10 lg:px-6">
            <div class="grid w-full gap-8 lg:grid-cols-[1.1fr_0.9fr]">
                <section class="hidden rounded-[2rem] border border-white/40 bg-primary px-10 py-12 text-white shadow-2xl shadow-slate-900/20 lg:block">
                    <p class="text-sm font-semibold tracking-[0.3em] text-accent/80">MOBILITY PLATFORM</p>
                    <h1 class="mt-6 text-4xl font-extrabold leading-tight">منصة الإدارة الخاصة ببرامج الحركية الجامعية</h1>
                    <p class="mt-5 max-w-2xl text-lg leading-8 text-slate-200">
                        واجهة داخلية مخصصة لمعالجة ملفات المترشحين المعتمدين مسبقًا، مع احترام الهوية المؤسسية والطابع الإداري للمنظومة الأصلية.
                    </p>
                    <div class="mt-10 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-2xl border border-white/10 bg-white/10 p-5">
                            <div class="text-sm text-accent">استيراد القوائم</div>
                            <div class="mt-2 text-lg font-bold">رفع ملفات Excel ومعالجة اللائحة البيضاء</div>
                        </div>
                        <div class="rounded-2xl border border-white/10 bg-white/10 p-5">
                            <div class="text-sm text-accent">التنقيط والمتابعة</div>
                            <div class="mt-2 text-lg font-bold">مراجعة الطلبات وتحيين الحالات والمجاميع</div>
                        </div>
                    </div>
                </section>

                <section class="rounded-[2rem] border border-slate-200/80 bg-white/95 p-8 shadow-2xl shadow-slate-900/10 backdrop-blur lg:p-10">
                    <div class="mx-auto max-w-md">
                        <div class="text-center">
                            <p class="text-sm font-semibold tracking-[0.28em] text-primary/60">لوحة الإدارة</p>
                            <h2 class="mt-3 text-3xl font-extrabold text-primary">تسجيل الدخول</h2>
                            <p class="mt-3 text-sm leading-7 text-slate-600">يُسمح بالدخول فقط للمستخدمين الإداريين المفعلين داخل النظام.</p>
                        </div>

                        @if (session('status'))
                            <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if ($errors->has('auth'))
                            <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
                                {{ $errors->first('auth') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-8 space-y-5">
                            @csrf
                            <div>
                                <label for="username" class="admin-label">اسم المستخدم</label>
                                <input id="username" name="username" type="text" value="{{ old('username') }}" class="admin-input mt-2" required autofocus>
                                @error('username')
                                    <p class="mt-2 text-sm font-semibold text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password" class="admin-label">كلمة المرور</label>
                                <input id="password" name="password" type="password" class="admin-input mt-2" required>
                                @error('password')
                                    <p class="mt-2 text-sm font-semibold text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="admin-button-primary w-full justify-center py-3 text-base">
                                الدخول إلى المنصة
                            </button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </body>
</html>
