<?php

namespace App\Http\Controllers\Web;

use App\Services\AdminAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAuthController
{
    public function __construct(private readonly AdminAuthService $adminAuthService) {}

    public function create(Request $request): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        try {
            $user = $this->adminAuthService->loginForWeb($credentials, $request);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([
                'username' => ['ÈíÇäÇÊ ÇáÏÎæá ÛíÑ ÕÍíÍÉ.'],
            ]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();

        $this->adminAuthService->logoutFromWeb($request, $user);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'Êã ÊÓÌíá ÇáÎÑæÌ ÈäÌÇÍ.');
    }
}
